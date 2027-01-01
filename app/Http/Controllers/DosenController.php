<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\DomainCategory;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function dashboard(Request $request, RadiusSyncService $radiusService, MonitoringAutoSyncService $autoSync): View
    {
        $autoSync->syncIfStale();
        $supervisor = $request->user()->supervisor;
        $rule = LabRule::current();

        $students = $supervisor
            ? $supervisor->students()->with(['user', 'attendances' => fn ($q) => $q->whereDate('date', '>=', today()->subDays(6))->orderByDesc('date')])->get()
            : collect();

        $approvedStudents = $students
            ->where('approval_status', 'approved')
            ->filter(fn (Student $s) => in_array($s->academic_status ?? 'aktif', ['aktif', 'cuti'], true))
            ->sortBy(fn (Student $s) => ($s->academic_status ?? 'aktif') === 'cuti' ? 1 : 0)
            ->values();
        $pendingStudents = $students->whereIn('approval_status', ['pending', 'awaiting_verification'])->values();
        $nims = $approvedStudents->pluck('nim');

        $liveSessions = $radiusService->getLiveSessions($nims);
        $liveNims = $liveSessions->pluck('nim')->all();

        $pendingLeaves = StudentLeave::with('student.user')
            ->whereIn('student_id', $approvedStudents->pluck('id'))
            ->where('status', 'pending')
            ->orderBy('date')
            ->get();

        $todayLeavesByStudent = StudentLeave::whereIn('student_id', $approvedStudents->pluck('id'))
            ->where('status', 'approved')
            ->whereDate('date', today())
            ->get()
            ->keyBy('student_id');

        $notifications = AppNotification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(8)
            ->get();

        $summary = [
            'total' => $approvedStudents->count(),
            'online' => $liveSessions->count(),
            'hadir_penuh' => $approvedStudents->filter(fn ($s) => $s->attendances->firstWhere('date', today())?->status === 'hadir_penuh')->count(),
            'pending_leaves' => $pendingLeaves->count(),
        ];

        $attentionStudents = $approvedStudents->filter(function (Student $s) {
            if (($s->academic_status ?? 'aktif') !== 'aktif') {
                return false;
            }
            $progress = $s->progressSummary();
            $absentDays = $s->attendances->where('status', 'tidak_hadir')->count();

            return $progress['is_behind'] || $absentDays >= 2;
        })->map(function (Student $s) {
            $progress = $s->progressSummary();
            $absentDays = $s->attendances->where('status', 'tidak_hadir')->count();
            $reasons = [];
            if ($progress['is_behind']) {
                $reasons[] = "Progres {$progress['actual']}% (target {$progress['expected']}%)";
            }
            if ($absentDays >= 2) {
                $reasons[] = "Absen {$absentDays} hari dalam 7 hari terakhir";
            }

            return (object) [
                'student' => $s,
                'reasons' => $reasons,
            ];
        })->values();

        $labCalendar = DailyAttendance::labMonthlyCalendar($approvedStudents->pluck('id')->all(), $request->query('month'));

        return view('dosen.dashboard', compact(
            'supervisor',
            'rule',
            'approvedStudents',
            'pendingStudents',
            'liveSessions',
            'liveNims',
            'pendingLeaves',
            'todayLeavesByStudent',
            'notifications',
            'summary',
            'attentionStudents',
            'labCalendar'
        ));
    }

    public function approvals(Request $request): View
    {
        $supervisor = $request->user()->supervisor;
        $students = $supervisor ? $supervisor->students()->with('user')->get() : collect();
        $approvedIds = $students->where('approval_status', 'approved')->pluck('id');
        $pendingStudents = $students->whereIn('approval_status', ['pending', 'awaiting_verification'])->values();

        $pendingLeaves = StudentLeave::with('student.user')
            ->whereIn('student_id', $approvedIds)
            ->where('status', 'pending')
            ->orderBy('date')
            ->get();

        return view('dosen.approvals', compact('pendingStudents', 'pendingLeaves'));
    }

    public function studentDetail(
        Request $request,
        Student $student,
        AchievementService $achievementService,
        MonitoringAutoSyncService $autoSync
    ): View {
        $autoSync->syncIfStale();
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $student->id)->exists(), 403);

        $rule = LabRule::current();
        $student->load(['user', 'supervisors.user', 'badges']);

        $attendances = DailyAttendance::with(['notes.supervisor.user'])
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(14)
            ->get();

        $rawDnsDate = (string) $request->query('dns_date', '');
        try {
            $dnsDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDnsDate)
                ? Carbon::createFromFormat('Y-m-d', $rawDnsDate)->startOfDay()
                : today();
        } catch (\Throwable) {
            $dnsDate = today();
        }

        $domainCategories = DomainCategory::all();
        $dnsLogs = DnsActivityLog::where('student_id', $student->id)
            ->whereDate('date', $dnsDate->toDateString())
            ->orderByDesc('last_seen_at')
            ->orderByDesc('updated_at')
            ->limit(150)
            ->get()
            ->filter(fn ($d) => ! AdGuardSyncService::isNoiseDomain((string) $d->domain, $domainCategories))
            ->take(100)
            ->values()
            ->map(function ($d) use ($domainCategories) {
                $d->is_primary = AdGuardSyncService::isPrimaryDisplayDomain((string) $d->domain, $domainCategories);

                return $d;
            });

        $leaves = StudentLeave::where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        $todayLeave = $leaves->first(fn ($lv) => $lv->status === 'approved' && $lv->date?->isToday());

        $lineChart = DailyAttendance::studentLineChart($student, (string) $request->query('range', 'month'));
        $progress = $student->progressSummary();
        $tieredBadges = $achievementService->tieredProgress($student);

        return view('dosen.student_detail', compact('student', 'rule', 'attendances', 'dnsLogs', 'dnsDate', 'leaves', 'todayLeave', 'lineChart', 'progress', 'tieredBadges'));
    }

    public function updateProgress(Request $request, Student $student, AchievementService $achievementService): RedirectResponse
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $student->id)->exists(), 403);

        $data = $request->validate([
            'current_stage' => ['nullable', 'in:'.implode(',', array_keys(Student::STAGES))],
            'lab_start_date' => ['nullable', 'date'],
            'target_finish_date' => ['nullable', 'date', 'after_or_equal:lab_start_date'],
        ]);

        $oldStage = Student::normalizeStage($student->current_stage);
        $newStage = $data['current_stage'] ?? $oldStage;

        $student->update([
            'current_stage' => $newStage,
            'lab_start_date' => $data['lab_start_date'] ?? $student->lab_start_date,
            'target_finish_date' => $data['target_finish_date'] ?? $student->target_finish_date,
        ]);

        if ($newStage !== $oldStage) {
            $student->loadMissing(['user', 'supervisors']);
            $achievementService->handleStageAdvance($student, $oldStage, $newStage);
        }

        return back()->with('status', "Tahap skripsi {$student->user->name} diperbarui ke {$student->stageLabel()}.");
    }

    public function updateAcademicStatus(
        Request $request,
        Student $student,
        RadiusSyncService $radiusService
    ): RedirectResponse {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $student->id)->exists(), 403);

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
        $radiusService->syncStudent($student->fresh());

        if ($newStatus === 'lulus') {
            return redirect()->route('dosen.dashboard')
                ->with('status', "{$student->user->name} ditandai Lulus, Wi-Fi lab dinonaktifkan, dan dihapus dari daftar bimbingan aktif.");
        }

        return back()->with('status', "Status {$student->user->name} diubah ke {$student->fresh()->academicStatusLabel()}.");
    }

    public function storeNote(Request $request, DailyAttendance $attendance): RedirectResponse
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $attendance->student_id)->exists(), 403);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        SupervisorNote::create([
            'daily_attendance_id' => $attendance->id,
            'supervisor_id' => $supervisor->id,
            'note' => trim($data['note']),
        ]);

        AppNotification::create([
            'user_id' => $attendance->student->user_id,
            'type' => 'supervisor_note',
            'title' => "Catatan dari {$request->user()->name}",
            'body' => trim($data['note']),
            'payload' => ['attendance_id' => $attendance->id],
        ]);

        return back()->with('status', 'Catatan bimbingan tersimpan.');
    }

    public function decideLeave(Request $request, StudentLeave $leave): RedirectResponse
    {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $leave->student_id)->exists(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $leave->update([
            'status' => $data['decision'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if ($data['decision'] === 'approved') {
            DailyAttendance::upsertForDate($leave->student_id, $leave->date, ['status' => 'izin']);
        }

        return back()->with('status', 'Pengajuan izin diperbarui.');
    }

    public function approveStudent(
        Request $request,
        Student $student,
        RadiusSyncService $radiusService,
        RegistrationApprovalService $approvalService
    ): RedirectResponse {
        $supervisor = $request->user()->supervisor;
        abort_unless($supervisor && $supervisor->students()->where('students.id', $student->id)->exists(), 403);

        $data = $request->validate([
            'action' => ['nullable', 'in:approve,resend,reject'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $action = $data['action'] ?? 'approve';

        if ($action === 'reject') {
            $reason = trim((string) ($data['reason'] ?? ''));
            if ($reason === '') {
                return back()->withErrors(['reason' => 'Alasan penolakan wajib diisi agar mahasiswa mengetahui perbaikannya.']);
            }
            $res = $approvalService->rejectWithReason($student, $request->user(), $reason, $radiusService);

            return back()->with('status', $res['message']);
        }

        $res = $approvalService->approveAndSendCode($student, $request->user());

        return back()->with('status', $res['message']);
    }
}
