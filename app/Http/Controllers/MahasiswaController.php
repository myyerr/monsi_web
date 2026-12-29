<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Badge;
use App\Models\DailyAttendance;
use App\Models\DnsActivityLog;
use App\Models\DomainCategory;
use App\Models\LabMilestone;
use App\Models\LabRule;
use App\Models\Student;
use App\Models\StudentLeave;
use App\Services\AchievementService;
use App\Services\AdGuardSyncService;
use App\Services\FcmPushService;
use App\Services\MonitoringAutoSyncService;
use App\Services\RadiusSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function dashboard(
        Request $request,
        RadiusSyncService $radiusService,
        AchievementService $achievementService,
        MonitoringAutoSyncService $autoSync
    ): View {
        $autoSync->syncIfStale();
        $student = $request->user()->student()->with(['supervisors.user', 'badges'])->firstOrFail();
        $rule = LabRule::current();

        $liveSession = $radiusService->getLiveSessions(collect([$student->nim]))->first();
        $todayAttendance = DailyAttendance::upsertForDate($student->id, today());

        $history = DailyAttendance::with('notes.supervisor.user')
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        $domainCategories = DomainCategory::all();
        $todayDns = DnsActivityLog::where('student_id', $student->id)
            ->whereDate('date', today())
            ->orderByDesc('last_seen_at')
            ->orderByDesc('updated_at')
            ->limit(80)
            ->get()
            ->filter(fn ($d) => ! AdGuardSyncService::isNoiseDomain((string) $d->domain, $domainCategories))
            ->take(30)
            ->values();

        $leaves = StudentLeave::where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(5)
            ->get();

        $streak = 0;
        foreach ($history as $row) {
            if (in_array($row->status, ['hadir_penuh', 'izin', 'libur'], true)) {
                $streak++;
            } elseif (! $row->date->isToday()) {
                break;
            }
        }

        $stages = Student::STAGES;
        $allBadges = Badge::orderBy('category')->orderBy('points')->get();
        $earnedBadgeIds = $student->badges->pluck('id')->all();
        $totalPoints = (int) $student->badges->sum('points');

        $milestones = LabMilestone::with(['student.user', 'badge', 'cheerers'])
            ->latest()
            ->limit(8)
            ->get();

        $notifications = AppNotification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(6)
            ->get();

        $unreadCount = AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        $leaderboard = $achievementService->getWeeklyLeaderboard(5);
        $tieredBadges = $achievementService->tieredProgress($student);
        $progress = $student->progressSummary();

        return view('mahasiswa.dashboard', compact(
            'student',
            'rule',
            'liveSession',
            'todayAttendance',
            'streak',
            'totalPoints',
            'milestones',
            'notifications',
            'unreadCount',
            'leaderboard',
            'tieredBadges',
            'progress'
        ));
    }

    public function progressPage(Request $request): View
    {
        $student = $request->user()->student()->with('supervisors.user')->firstOrFail();
        $progress = $student->progressSummary();
        $stages = Student::STAGES;

        return view('mahasiswa.progress', compact('student', 'progress', 'stages'));
    }

    public function attendancePage(Request $request): View
    {
        $student = $request->user()->student()->firstOrFail();
        $rule = LabRule::current();
        $calendar = DailyAttendance::monthlyCalendar($student, $request->query('month'), $rule);
        $lineChart = DailyAttendance::studentLineChart($student, (string) $request->query('range', 'month'));

        $history = DailyAttendance::with('notes.supervisor.user')
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(14)
            ->get();

        $leaves = StudentLeave::where('student_id', $student->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        return view('mahasiswa.attendance', compact('student', 'rule', 'calendar', 'lineChart', 'history', 'leaves'));
    }

    public function saveLogbook(Request $request, AchievementService $achievementService): RedirectResponse
    {
        $student = $request->user()->student()->with('user')->firstOrFail();

        $data = $request->validate([
            'daily_goal' => ['nullable', 'string', 'max:255'],
            'logbook_summary' => ['required', 'string', 'max:2000'],
            'evidence_link' => ['nullable', 'url', 'max:255'],
            'evidence_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $attendance = DailyAttendance::upsertForDate($student->id, today());

        $evidencePath = $attendance->evidence_path;
        if ($request->hasFile('evidence_file')) {
            $evidencePath = $request->file('evidence_file')->store('evidences', 'public');
        }

        $attendance->update([
            'daily_goal' => $data['daily_goal'] ?? $attendance->daily_goal,
            'logbook_summary' => trim($data['logbook_summary']),
            'evidence_link' => ($data['evidence_link'] ?? null) ?: null,
            'evidence_path' => $evidencePath,
            'logbook_submitted_at' => now(),
        ]);

        $newBadges = $achievementService->evaluatePerformanceBadges($student);
        $extra = count($newBadges) > 0
            ? ' Badge baru terbuka: '.collect($newBadges)->pluck('name')->join(', ').'!'
            : '';

        return back()->with('status', 'Catatan progres harian tersimpan.'.$extra);
    }

    public function updateStage(Request $request, AchievementService $achievementService): RedirectResponse
    {
        $student = $request->user()->student()->with(['user', 'supervisors'])->firstOrFail();

        $data = $request->validate([
            'current_stage' => ['required', 'in:'.implode(',', array_keys(Student::STAGES))],
            'thesis_title' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStage = $student->current_stage;
        $newStage = $data['current_stage'];

        $student->update([
            'current_stage' => $newStage,
            'thesis_title' => $data['thesis_title'] ?? $student->thesis_title,
        ]);

        $milestone = $achievementService->handleStageAdvance($student, $oldStage, $newStage);

        $msg = $milestone
            ? 'Tahapan skripsi naik! Pencapaian dan badge kamu dibagikan ke Feed Lab.'
            : 'Tahapan skripsi diperbarui.';

        return back()->with('status', $msg);
    }

    public function updateProgress(Request $request): RedirectResponse
    {
        $student = $request->user()->student()->firstOrFail();

        $data = $request->validate([
            'lab_start_date' => ['nullable', 'date'],
            'target_finish_date' => ['nullable', 'date', 'after_or_equal:lab_start_date'],
            'stage_progress' => ['required', 'array'],
            'stage_progress.*' => ['integer', 'between:0,100'],
        ]);

        $clean = [];
        foreach (array_keys(Student::PROGRESS_STAGES) as $key) {
            $clean[$key] = (int) ($data['stage_progress'][$key] ?? 0);
        }

        $student->update([
            'lab_start_date' => $data['lab_start_date'] ?? $student->lab_start_date,
            'target_finish_date' => $data['target_finish_date'] ?? $student->target_finish_date,
            'stage_progress' => $clean,
        ]);

        return back()->with('status', 'Progres tahapan & jadwal skripsi tersimpan.');
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $student = $request->user()->student()->firstOrFail();

        $data = $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', 'in:izin,sakit,bimbingan_luar'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'attachment.required' => 'Foto atau surat bukti izin/sakit wajib dilampirkan.',
        ]);

        // Store medical/leave proof privately on local disk (served only via authenticated route)
        $attachmentPath = $request->file('attachment')->store('leaves', 'local');

        $leave = StudentLeave::create([
            'student_id' => $student->id,
            'date' => $data['date'],
            'type' => $data['type'],
            'reason' => trim($data['reason']),
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        $student->loadMissing(['user', 'supervisors.user']);
        $typeLabel = str_replace('_', ' ', $data['type']);
        $notifTitle = "Pengajuan Izin: {$student->user->name}";
        $notifBody = "{$student->user->name} ({$student->nim}) mengajukan {$typeLabel} pada {$data['date']}.";
        $fcm = app(FcmPushService::class);
        foreach ($student->supervisors as $sup) {
            AppNotification::create([
                'user_id' => $sup->user_id,
                'type' => 'new_leave',
                'title' => $notifTitle,
                'body' => $notifBody,
                'payload' => ['leave_id' => $leave->id, 'student_id' => $student->id],
            ]);
            $fcm->sendToUser($sup->user, $notifTitle, $notifBody, [
                'type' => 'new_leave',
                'leave_id' => $leave->id,
            ]);
        }

        return back()->with('status', 'Pengajuan izin dikirim ke dosen pembimbing.');
    }

    public function cheerMilestone(Request $request, LabMilestone $milestone): RedirectResponse
    {
        $userId = $request->user()->id;

        if ($milestone->cheerers()->where('users.id', $userId)->exists()) {
            $milestone->cheerers()->detach($userId);
            $milestone->decrement('cheers_count');
        } else {
            $milestone->cheerers()->attach($userId);
            $milestone->increment('cheers_count');
        }

        return back();
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
