<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\DomainCategory;
use App\Models\LabMilestone;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\SupervisorNote;
use App\Services\AchievementService;
use App\Services\AdGuardSyncService;
use App\Services\MonitoringAutoSyncService;
use App\Services\RadiusSyncService;
use App\Services\RegistrationApprovalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DosenApiController extends Controller
{
    public function dashboard(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): JsonResponse {
        $autoSync->syncIfStale();
        $supervisor = $request->user()->supervisor;
        $rule = LabRule::current();

        $students = $supervisor
            ? $supervisor->students()
                ->where('approval_status', 'approved')
                ->whereIn('academic_status', ['aktif', 'cuti'])
                ->with(['user', 'attendances' => fn ($q) => $q->whereDate('date', today())])
                ->get()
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

    public function liveLab(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): JsonResponse {
        $autoSync->syncIfStale();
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

    public function students(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): JsonResponse {
        $autoSync->syncIfStale();
        $supervisor = $request->user()->supervisor;
        $rule = LabRule::current();

        $students = $supervisor
            ? $supervisor->students()
                ->where('approval_status', 'approved')
                ->whereIn('academic_status', ['aktif', 'cuti'])
                ->with(['user', 'badges', 'attendances' => fn ($q) => $q->whereDate('date', today())])
                ->get()
                ->sortBy(fn (Student $s) => ($s->academic_status ?? 'aktif') === 'cuti' ? 1 : 0)
                ->values()
            : collect();

        $liveByNim = $radiusService->getLiveSessions($students->pluck('nim'))->keyBy('nim');
        $todayLeavesByStudent = StudentLeave::whereIn('student_id', $students->pluck('id'))
            ->where('status', 'approved')
            ->whereDate('date', today())
            ->get()
            ->keyBy('student_id');
        $leaveLabels = ['sakit' => 'Sakit hari ini', 'izin' => 'Izin hari ini', 'bimbingan_luar' => 'Bimbingan luar'];

        $data = $students->map(function (Student $st) use ($liveByNim, $todayLeavesByStudent, $leaveLabels, $rule) {
            $today = $st->attendances->first();
            $live = $liveByNim->get($st->nim);
            $todayLeave = $todayLeavesByStudent->get($st->id);
            $todayMinutes = max((int) ($today?->total_presence_minutes ?? 0), (int) ($live?->today_total_minutes ?? 0));
            $hasActivity = $todayMinutes > 0 || (($today?->productive_hits ?? 0) + ($today?->neutral_hits ?? 0) + ($today?->distraction_hits ?? 0)) > 0;
            $focusScore = $hasActivity
                ? (int) ($today?->focus_score ?? $live?->focus_score ?? 100)
                : 0;

            return [
                'id' => $st->id,
                'nim' => $st->nim,
                'name' => $st->user->name,
                'thesis_title' => $st->thesis_title,
                'stage' => Student::normalizeStage($st->current_stage),
                'stage_label' => $st->stageLabel(),
                'academic_status' => $st->academic_status ?? 'aktif',
                'academic_status_label' => $st->academicStatusLabel(),
                'badges_count' => $st->badges->count(),
                'badge_points' => (int) $st->badges->sum('points'),
                'is_online' => $live !== null,
                'today_minutes' => $todayMinutes,
                'target_minutes' => $rule->min_presence_minutes,
                'focus_score' => $focusScore,
                'status' => $todayLeave ? 'izin' : ($today?->status ?? ($live !== null ? 'kurang_jam' : 'tidak_hadir')),
                'today_leave_type' => $todayLeave?->type,
                'today_leave_label' => $todayLeave ? ($leaveLabels[$todayLeave->type] ?? 'Izin hari ini') : null,
                'today_leave_reason' => $todayLeave?->reason,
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

    public function studentHistory(
        Request $request,
        Student $student,
        MonitoringAutoSyncService $autoSync
    ): JsonResponse {
        $autoSync->syncIfStale();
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

        $rawDnsDate = (string) $request->query('dns_date', '');
        try {
            $dnsDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDnsDate)
                ? Carbon::createFromFormat('Y-m-d', $rawDnsDate)->startOfDay()
                : today();
        } catch (\Throwable) {
            $dnsDate = today();
        }

        $domainCategories = DomainCategory::all();
        $dnsSummary = DnsActivityLog::where('student_id', $student->id)
            ->whereDate('date', $dnsDate->toDateString())
            ->orderByDesc('last_seen_at')
            ->orderByDesc('updated_at')
            ->limit(150)
            ->get(['domain', 'category', 'hit_count', 'date', 'first_seen_at', 'last_seen_at'])
            ->filter(fn ($d) => ! AdGuardSyncService::isNoiseDomain((string) $d->domain, $domainCategories))
            ->take(100)
            ->values()
            ->map(fn ($d) => [
                'domain' => $d->domain,
                'category' => $d->category,
                'hit_count' => (int) $d->hit_count,
                'date' => $d->date?->toDateString(),
                'first_seen_time' => $d->first_seen_at?->format('H:i'),
                'last_seen_time' => $d->last_seen_at?->format('H:i'),
                'is_primary' => AdGuardSyncService::isPrimaryDisplayDomain((string) $d->domain, $domainCategories),
            ]);

        $lineChart = DailyAttendance::studentLineChart($student, (string) $request->query('range', 'month'));
        $progress = $student->progressSummary();
        $todayLeave = StudentLeave::where('student_id', $student->id)
            ->where('status', 'approved')
            ->whereDate('date', today())
            ->first();
        $leaveLabels = ['sakit' => 'Sakit hari ini', 'izin' => 'Izin hari ini', 'bimbingan_luar' => 'Bimbingan luar'];

        return response()->json([
            'student' => [
                'id' => $student->id,
                'nim' => $student->nim,
                'name' => $student->user->name,
                'thesis_title' => $student->thesis_title,
                'stage' => Student::normalizeStage($student->current_stage),
                'stage_label' => $student->stageLabel(),
                'academic_status' => $student->academic_status ?? 'aktif',
                'academic_status_label' => $student->academicStatusLabel(),
                'today_leave_type' => $todayLeave?->type,
                'today_leave_label' => $todayLeave ? ($leaveLabels[$todayLeave->type] ?? 'Izin hari ini') : null,
                'today_leave_reason' => $todayLeave?->reason,
                'progress_actual' => $progress['actual'],
            ],
            'stages' => collect($progress['stages'])->map(fn ($s) => [
                'key' => $s['key'],
                'label' => $s['label'],
                'is_reached' => $s['is_reached'],
                'is_current' => $s['is_current'],
            ])->values(),
            'line_chart' => $lineChart,
            'attendances' => $attendances,
            'dns_date' => $dnsDate->toDateString(),
            'dns_date_label' => $dnsDate->isToday() ? 'Hari Ini' : $dnsDate->translatedFormat('d M Y'),
            'dns_summary' => $dnsSummary,
        ]);
    }

    public function updateStage(
        Request $request,
        Student $student,
        AchievementService $achievementService
    ): JsonResponse {
        $supervisor = $request->user()->supervisor;
        if (! $supervisor || ! $supervisor->students()->where('students.id', $student->id)->exists()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'current_stage' => ['required', 'in:'.implode(',', array_keys(Student::STAGES))],
        ]);

        $oldStage = Student::normalizeStage($student->current_stage);
        $newStage = $data['current_stage'];

        $student->update(['current_stage' => $newStage]);

        if ($newStage !== $oldStage) {
            $student->loadMissing(['user', 'supervisors']);
            $achievementService->handleStageAdvance($student, $oldStage, $newStage);
        }

        $progress = $student->fresh()->progressSummary();

        return response()->json([
            'message' => "Tahap skripsi diperbarui ke {$student->fresh()->stageLabel()}.",
            'stage' => $newStage,
            'stage_label' => $student->fresh()->stageLabel(),
            'progress_actual' => $progress['actual'],
            'stages' => collect($progress['stages'])->map(fn ($s) => [
                'key' => $s['key'],
                'label' => $s['label'],
                'is_reached' => $s['is_reached'],
                'is_current' => $s['is_current'],
            ])->values(),
        ]);
    }

    public function updateAcademicStatus(
        Request $request,
        Student $student,
        RadiusSyncService $radiusService
    ): JsonResponse {
        $supervisor = $request->user()->supervisor;
        if (! $supervisor || ! $supervisor->students()->where('students.id', $student->id)->exists()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'academic_status' => ['required', 'in:aktif,cuti,lulus'],
        ]);

        $newStatus = $data['academic_status'];
        $updates = [
            'academic_status' => $newStatus,
            'wifi_active' => $newStatus === 'aktif',
        ];
        if ($newStatus === 'lulus') {
            $updates['current_stage'] = 'revisi_skripsi';
        }

        $student->update($updates);
        $fresh = $student->fresh();
        $radiusService->syncStudent($fresh);

        return response()->json([
            'message' => $newStatus === 'lulus'
                ? "{$fresh->user->name} ditandai Lulus, Wi-Fi dinonaktifkan, dan dihapus dari daftar bimbingan aktif."
                : "Status {$fresh->user->name} diubah ke {$fresh->academicStatusLabel()}.",
            'academic_status' => $fresh->academic_status,
            'academic_status_label' => $fresh->academicStatusLabel(),
            'removed_from_active' => $newStatus === 'lulus',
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

    public function reports(
        Request $request,
        RadiusSyncService $radiusService,
        MonitoringAutoSyncService $autoSync
    ): JsonResponse {
        $autoSync->syncIfStale();
        $supervisor = $request->user()->supervisor;
        $preset = (string) $request->query('preset', 'month');
        $today = today();
        $to = $today->copy();

        if ($preset === 'today') {
            $from = $today->copy();
            $label = 'Hari ini';
        } elseif ($preset === 'week') {
            $from = $today->copy()->startOfWeek();
            $label = 'Minggu ini';
        } elseif ($preset === '6months') {
            $from = $today->copy()->subMonths(6)->startOfDay();
            $label = '6 Bulan Terakhir';
        } elseif ($preset === 'custom' && $request->filled('from') && $request->filled('to')) {
            try {
                $from = Carbon::parse($request->query('from'))->startOfDay();
                $to = Carbon::parse($request->query('to'))->startOfDay();
                if ($to->lt($from)) {
                    [$from, $to] = [$to, $from];
                }
                $label = 'Rentang Khusus';
            } catch (\Throwable) {
                $preset = 'month';
                $from = $today->copy()->startOfMonth();
                $label = 'Bulan ini';
            }
        } else {
            $preset = 'month';
            $from = $today->copy()->startOfMonth();
            $label = 'Bulan ini';
        }

        $studentId = $request->filled('student_id') ? (int) $request->query('student_id') : null;

        $studentsQuery = $supervisor
            ? $supervisor->students()
                ->with('user')
                ->where('approval_status', 'approved')
                ->where(function ($q) {
                    $q->whereIn('academic_status', ['aktif', 'cuti'])
                        ->orWhereNull('academic_status');
                })
                ->orderBy('nim')
            : null;
        if ($studentsQuery && $studentId !== null) {
            $studentsQuery->where('students.id', $studentId);
        }
        $students = $studentsQuery ? $studentsQuery->get() : collect();
        $studentIds = $students->pluck('id');

        $attendances = DailyAttendance::whereIn('student_id', $studentIds)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->groupBy('student_id');

        $approvedLeaves = StudentLeave::whereIn('student_id', $studentIds)
            ->where('status', 'approved')
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->groupBy('student_id');

        $includesToday = $today->between($from, $to);
        $liveByNim = $includesToday
            ? $radiusService->getLiveSessions($students->pluck('nim'))->keyBy('nim')
            : collect();
        $todayStr = $today->toDateString();

        $rows = [];
        $totalHoursAll = 0.0;
        $behindCount = 0;

        foreach ($students as $student) {
            $list = $attendances->get($student->id, collect());
            $live = $liveByNim->get($student->nim);
            $todayAtt = $list->first(fn ($a) => $a->date->toDateString() === $todayStr);

            $extraTodayMinutes = 0;
            $hasLiveOnlyDay = false;
            if ($live) {
                $recordedToday = (int) ($todayAtt?->total_presence_minutes ?? 0);
                $liveMins = (int) $live->today_total_minutes;
                if ($liveMins > $recordedToday) {
                    $extraTodayMinutes = $liveMins - $recordedToday;
                }
                if ($recordedToday === 0 && $liveMins > 0) {
                    $hasLiveOnlyDay = true;
                }
            }

            $presentDays = $list->filter(fn ($a) => $a->total_presence_minutes > 0 || $a->status === 'hadir_penuh')->count()
                + ($hasLiveOnlyDay ? 1 : 0);
            $fullDays = $list->where('status', 'hadir_penuh')->count();
            $totalMinutes = (int) $list->sum('total_presence_minutes') + $extraTodayMinutes;
            $hours = round($totalMinutes / 60, 1);

            $leaveList = $approvedLeaves->get($student->id, collect());
            $leaveDays = max($leaveList->count(), $list->where('status', 'izin')->count());
            $leaveParts = [];
            if (($c = $leaveList->where('type', 'sakit')->count()) > 0) {
                $leaveParts[] = "{$c} sakit";
            }
            if (($c = $leaveList->where('type', 'izin')->count()) > 0) {
                $leaveParts[] = "{$c} izin";
            }
            if (($c = $leaveList->where('type', 'bimbingan_luar')->count()) > 0) {
                $leaveParts[] = "{$c} bimb. luar";
            }
            $leaveDetail = implode(', ', $leaveParts);

            $focusSamples = $list
                ->filter(fn ($a) => $a->total_presence_minutes > 0 || ($a->productive_hits + $a->neutral_hits + $a->distraction_hits) > 0)
                ->pluck('focus_score')
                ->all();
            if ($hasLiveOnlyDay && $live) {
                $focusSamples[] = (int) $live->focus_score;
            }
            $avgFocus = count($focusSamples) > 0 ? (int) round(array_sum($focusSamples) / count($focusSamples)) : 0;

            $progress = $student->progressSummary();
            if ($progress['is_behind']) {
                $behindCount++;
            }
            $totalHoursAll += $hours;

            $rows[] = [
                'id' => $student->id,
                'nim' => $student->nim,
                'name' => $student->user->name,
                'academic_status' => $student->academicStatusLabel(),
                'stage_label' => $student->stageLabel(),
                'present_days' => $presentDays,
                'full_days' => $fullDays,
                'leave_days' => $leaveDays,
                'leave_detail' => $leaveDetail,
                'total_minutes' => $totalMinutes,
                'total_hours' => $hours,
                'avg_focus' => $avgFocus,
                'progress_actual' => $progress['actual'],
                'progress_expected' => $progress['expected'],
                'is_behind' => $progress['is_behind'],
            ];
        }

        return response()->json([
            'preset' => $preset,
            'range_label' => $label,
            'period_text' => $from->format('d M Y').' s.d. '.$to->format('d M Y'),
            'summary' => [
                'total_students' => count($rows),
                'behind_count' => $behindCount,
                'total_hours' => round($totalHoursAll, 1),
            ],
            'rows' => $rows,
        ]);
    }
}
