<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\LabMilestone;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\SupervisorNote;
use App\Services\RadiusSyncService;
use App\Services\RegistrationApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DosenApiController extends Controller
{
    public function dashboard(Request $request, RadiusSyncService $radiusService): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        $rule = LabRule::current();

        $students = $supervisor
            ? $supervisor->students()->where('approval_status', 'approved')->with(['user', 'attendances' => fn ($q) => $q->whereDate('date', today())])->get()
            : collect();

        $liveSessions = $radiusService->getLiveSessions($students->pluck('nim'));

        $pendingLeaves = StudentLeave::whereIn('student_id', $students->pluck('id'))
            ->where('status', 'pending')
            ->count();

        $pendingStudents = $supervisor
            ? $supervisor->students()->where('approval_status', 'pending')->count()
            : 0;

        return response()->json([
            'rule' => [
                'min_presence_minutes' => $rule->min_presence_minutes,
                'min_active_minutes' => $rule->min_active_minutes,
            ],
            'summary' => [
                'total_students' => $students->count(),
                'online_now' => $liveSessions->count(),
                'hadir_penuh' => $students->filter(fn ($s) => $s->attendances->first()?->status === 'hadir_penuh')->count(),
                'kurang_jam' => $students->filter(fn ($s) => $s->attendances->first()?->status === 'kurang_jam')->count(),
                'pending_leaves' => $pendingLeaves,
                'pending_students' => $pendingStudents,
            ],
            'calendar' => DailyAttendance::labMonthlyCalendar($students->pluck('id')->all(), $request->query('month')),
        ]);
    }

    public function liveLab(Request $request, RadiusSyncService $radiusService): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        $nims = $supervisor
            ? $supervisor->students()->where('approval_status', 'approved')->pluck('nim')
            : collect();

        $sessions = $radiusService->getLiveSessions($nims)->map(fn ($s) => [
            'student_id' => $s->student->id,
            'nim' => $s->nim,
            'name' => $s->student->user->name,
            'framed_ip' => $s->framed_ip,
            'started_at' => $s->started_at->toIso8601String(),
            'today_total_minutes' => $s->today_total_minutes,
            'focus_score' => $s->focus_score,
            'daily_goal' => $s->daily_goal,
        ]);

        return response()->json(['data' => $sessions]);
    }

    public function students(Request $request, RadiusSyncService $radiusService): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        $rule = LabRule::current();

        $students = $supervisor
            ? $supervisor->students()->where('approval_status', 'approved')->with(['user', 'badges', 'attendances' => fn ($q) => $q->whereDate('date', today())])->get()
            : collect();

        $liveNims = $radiusService->getLiveSessions($students->pluck('nim'))->pluck('nim')->all();

        $data = $students->map(function (Student $st) use ($liveNims, $rule) {
            $today = $st->attendances->first();

            return [
                'id' => $st->id,
                'nim' => $st->nim,
                'name' => $st->user->name,
                'thesis_title' => $st->thesis_title,
                'stage' => $st->current_stage,
                'stage_label' => $st->stageLabel(),
                'badges_count' => $st->badges->count(),
                'badge_points' => (int) $st->badges->sum('points'),
                'is_online' => in_array($st->nim, $liveNims, true),
                'today_minutes' => $today?->total_presence_minutes ?? 0,
                'target_minutes' => $rule->min_presence_minutes,
                'focus_score' => $today?->focus_score ?? 100,
                'status' => $today?->status ?? 'tidak_hadir',
                'daily_goal' => $today?->daily_goal,
                'has_logbook' => ! empty($today?->logbook_summary),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function pendingStudents(Request $request): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        $items = $supervisor
            ? $supervisor->students()
                ->whereIn('approval_status', ['pending', 'awaiting_verification'])
                ->with('user')
                ->latest()
                ->get()
                ->map(fn (Student $st) => [
                    'id' => $st->id,
                    'nim' => $st->nim,
                    'name' => $st->user->name,
                    'email' => $st->user->email,
                    'prodi' => $st->prodi,
                    'angkatan' => $st->angkatan,
                    'thesis_title' => $st->thesis_title,
                    'approval_status' => $st->approval_status,
                    'created_at' => $st->created_at?->toIso8601String(),
                ])
            : collect();

        return response()->json(['data' => $items]);
    }

    public function decideStudent(
        Request $request,
        Student $student,
        RadiusSyncService $radiusService,
        RegistrationApprovalService $approvalService
    ): JsonResponse {
        $supervisor = $request->user()->supervisor;
        if (! $supervisor || ! $supervisor->students()->where('students.id', $student->id)->exists()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected,resend'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['decision'] === 'rejected') {
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($reason === '') {
                return response()->json(['message' => 'Alasan penolakan wajib diisi.'], 422);
            }
            $res = $approvalService->rejectWithReason($student, $request->user(), $reason, $radiusService);

            return response()->json([
                'message' => $res['message'],
                'approval_status' => 'rejected',
            ]);
        }

        $res = $approvalService->approveAndSendCode($student, $request->user());

        return response()->json([
            'message' => $res['message'],
            'approval_status' => 'awaiting_verification',
        ]);
    }

    public function studentHistory(Request $request, Student $student): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        if (! $supervisor || ! $supervisor->students()->where('students.id', $student->id)->exists()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $attendances = DailyAttendance::with('notes.supervisor.user')
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(14)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'date' => $a->date->toDateString(),
                'total_presence_minutes' => $a->total_presence_minutes,
                'active_minutes' => $a->active_minutes,
                'focus_score' => $a->focus_score,
                'status' => $a->status,
                'daily_goal' => $a->daily_goal,
                'logbook_summary' => $a->logbook_summary,
                'evidence_link' => $a->evidence_link,
                'notes' => $a->notes->map(fn ($n) => [
                    'id' => $n->id,
                    'supervisor' => $n->supervisor->user->name,
                    'note' => $n->note,
                    'created_at' => $n->created_at->toIso8601String(),
                ]),
            ]);

        $dnsSummary = DnsActivityLog::where('student_id', $student->id)
            ->whereDate('date', '>=', today()->subDays(6))
            ->orderByDesc('hit_count')
            ->limit(15)
            ->get(['domain', 'category', 'hit_count', 'date']);

        $lineChart = DailyAttendance::studentLineChart($student, (string) $request->query('range', 'month'));

        return response()->json([
            'student' => [
                'id' => $student->id,
                'nim' => $student->nim,
                'name' => $student->user->name,
                'thesis_title' => $student->thesis_title,
                'stage_label' => $student->stageLabel(),
            ],
            'line_chart' => $lineChart,
            'attendances' => $attendances,
            'dns_summary' => $dnsSummary,
        ]);
    }

    public function storeNote(Request $request, DailyAttendance $attendance): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        if (! $supervisor || ! $supervisor->students()->where('students.id', $attendance->student_id)->exists()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        $note = SupervisorNote::create([
            'daily_attendance_id' => $attendance->id,
            'supervisor_id' => $supervisor->id,
            'note' => trim($data['note']),
        ]);

        return response()->json(['message' => 'Catatan tersimpan.', 'data' => $note], 201);
    }

    public function leaves(Request $request): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        $studentIds = $supervisor
            ? $supervisor->students()->pluck('students.id')
            : collect();

        $items = StudentLeave::with('student.user')
            ->whereIn('student_id', $studentIds)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date')
            ->limit(30)
            ->get()
            ->map(fn ($lv) => [
                'id' => $lv->id,
                'student_name' => $lv->student->user->name,
                'nim' => $lv->student->nim,
                'date' => $lv->date->toDateString(),
                'type' => $lv->type,
                'reason' => $lv->reason,
                'attachment_url' => $lv->attachment_path ? route('api.dosen.leaves.attachment', $lv) : null,
                'status' => $lv->status,
            ]);

        return response()->json(['data' => $items]);
    }

    public function decideLeave(Request $request, StudentLeave $leave): JsonResponse
    {
        $supervisor = $request->user()->supervisor;
        if (! $supervisor || ! $supervisor->students()->where('students.id', $leave->student_id)->exists()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        $leave->update([
            'status' => $data['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if ($data['decision'] === 'approved') {
            DailyAttendance::upsertForDate($leave->student_id, $leave->date, ['status' => 'izin']);
        }

        return response()->json(['message' => 'Pengajuan izin diperbarui.', 'status' => $leave->status]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = AppNotification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(25)
            ->get();

        return response()->json(['data' => $items]);
    }

    public function milestones(): JsonResponse
    {
        $items = LabMilestone::with(['student.user', 'badge'])
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'student_name' => $m->student->user->name,
                'nim' => $m->student->nim,
                'type' => $m->type,
                'title' => $m->title,
                'message' => $m->message,
                'badge' => $m->badge?->name,
                'cheers_count' => $m->cheers_count,
                'created_at' => $m->created_at->toIso8601String(),
            ]);

        return response()->json(['data' => $items]);
    }
}
