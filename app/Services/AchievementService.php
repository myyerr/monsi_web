<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Badge;
use App\Models\DailyAttendance;
use App\Models\LabMilestone;
use App\Models\LabRule;
use App\Models\Student;
use Illuminate\Support\Collection;

class AchievementService
{
    public const DEFAULT_BADGES = [
        ['stage_sempro', 'Lolos Sempro', 'Berhasil menyelesaikan tahap Seminar Proposal', 'milestone', 'teal', 30],
        ['stage_bab1', 'Fondasi Bab 1', 'Menyelesaikan Bab 1 Pendahuluan', 'milestone', 'teal', 20],
        ['stage_bab2', 'Pustakawan Bab 2', 'Menyelesaikan Bab 2 Tinjauan Pustaka', 'milestone', 'teal', 25],
        ['stage_bab3', 'Arsitek Bab 3', 'Menyelesaikan Bab 3 Metodologi Penelitian', 'milestone', 'amber', 30],
        ['stage_bab4', 'Penakluk Bab 4', 'Menyelesaikan Bab 4 Hasil dan Pembahasan', 'milestone', 'amber', 40],
        ['stage_bab5', 'Garis Akhir Bab 5', 'Menyelesaikan Bab 5 Kesimpulan dan Saran', 'milestone', 'amber', 45],
        ['stage_sidang', 'Siap Sidang Akhir', 'Naskah skripsi selesai dan siap maju sidang', 'milestone', 'teal', 60],
        ['stage_lulus_sidang', 'Lulus Sidang Skripsi', 'Resmi menuntaskan sidang skripsi', 'milestone', 'teal', 100],
        ['streak_5_days', 'Konsisten Senin-Jumat', 'Hadir penuh 5 hari kerja berturut-turut di lab', 'consistency', 'teal', 35],
        ['weekly_target', 'Target Mingguan Tuntas', 'Mencapai target jam lab mingguan', 'consistency', 'teal', 30],
        ['deep_focus', 'Fokus 90%+', 'Menjaga skor fokus minimal 90% pada hari hadir penuh', 'focus', 'amber', 25],
        ['early_bird', 'Pejuang Pagi', 'Mulai bekerja di lab sebelum jam 09.00', 'consistency', 'slate', 15],
        ['diligent_logbook', 'Logbook Rajin', 'Mengisi catatan progres harian minimal 5 kali', 'consistency', 'slate', 20],
    ];

    public function seedDefaultBadges(): void
    {
        foreach (self::DEFAULT_BADGES as [$code, $name, $desc, $cat, $tier, $points]) {
            Badge::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'description' => $desc,
                    'category' => $cat,
                    'tier' => $tier,
                    'points' => $points,
                ]
            );
        }
    }

    public function handleStageAdvance(Student $student, string $oldStage, string $newStage): ?LabMilestone
    {
        $stages = array_keys(Student::STAGES);
        $oldIdx = array_search($oldStage, $stages, true);
        $newIdx = array_search($newStage, $stages, true);

        if ($newIdx === false || ($oldIdx !== false && $newIdx <= $oldIdx)) {
            return null;
        }

        $badgeCode = "stage_{$newStage}";
        $badge = Badge::where('code', $badgeCode)->first();
        if ($badge && ! $student->badges()->where('badges.id', $badge->id)->exists()) {
            $student->badges()->attach($badge->id, ['awarded_at' => now()]);
        }

        $stageLabel = Student::STAGES[$newStage] ?? $newStage;
        $studentName = $student->user->name;

        $milestone = LabMilestone::create([
            'student_id' => $student->id,
            'badge_id' => $badge?->id,
            'type' => 'stage',
            'title' => "{$studentName} mencapai tahap {$stageLabel}",
            'message' => "{$studentName} ({$student->nim}) baru saja menuntaskan {$stageLabel}. Yuk kejar progres skripsimu hari ini!",
        ]);

        $this->broadcastToPeersAndSupervisors(
            $student,
            'peer_milestone',
            "Pencapaian Lab: {$studentName} ({$stageLabel})",
            "{$studentName} baru saja mencapai tahap {$stageLabel}" . ($badge ? " dan meraih badge {$badge->name}." : '.') . ' Jangan mau ketinggalan, lanjutkan progresmu!',
            ['student_id' => $student->id, 'milestone_id' => $milestone->id, 'stage' => $newStage]
        );

        return $milestone;
    }

    public function evaluatePerformanceBadges(Student $student): array
    {
        $rule = LabRule::current();
        $unlocked = [];

        // 1. Weekly target reached
        $weekStart = now()->startOfWeek();
        $weeklyMinutes = (int) DailyAttendance::where('student_id', $student->id)
            ->whereDate('date', '>=', $weekStart->toDateString())
            ->sum('total_presence_minutes');

        if ($weeklyMinutes >= max(60, (int) $rule->min_weekly_minutes)) {
            $badge = $this->awardBadgeOnce($student, 'weekly_target', 'mencapai target jam mingguan lab');
            if ($badge) {
                $unlocked[] = $badge;
            }
        }

        // 2. 5-day full attendance streak
        $recent5 = DailyAttendance::where('student_id', $student->id)
            ->whereIn('status', ['hadir_penuh', 'kurang_jam', 'tidak_hadir'])
            ->orderByDesc('date')
            ->limit(5)
            ->get();

        if ($recent5->count() === 5 && $recent5->every(fn ($r) => $r->status === 'hadir_penuh')) {
            $badge = $this->awardBadgeOnce($student, 'streak_5_days', 'konsisten hadir penuh 5 hari kerja berturut-turut');
            if ($badge) {
                $unlocked[] = $badge;
            }
        }

        // 3. Deep focus 90%+
        $hasDeepFocus = DailyAttendance::where('student_id', $student->id)
            ->where('status', 'hadir_penuh')
            ->where('focus_score', '>=', 90)
            ->exists();

        if ($hasDeepFocus) {
            $badge = $this->awardBadgeOnce($student, 'deep_focus', 'menjaga skor fokus di atas 90%');
            if ($badge) {
                $unlocked[] = $badge;
            }
        }

        // 4. Early bird (login before 09:00)
        $hasEarlyLogin = DailyAttendance::where('student_id', $student->id)
            ->whereNotNull('first_login_at')
            ->get()
            ->contains(fn ($r) => $r->first_login_at && (int) $r->first_login_at->format('H') < 9);

        if ($hasEarlyLogin) {
            $badge = $this->awardBadgeOnce($student, 'early_bird', 'mulai bekerja di lab sebelum jam 09.00');
            if ($badge) {
                $unlocked[] = $badge;
            }
        }

        // 5. Diligent logbook (>= 5 logs)
        $logCount = DailyAttendance::where('student_id', $student->id)
            ->whereNotNull('logbook_summary')
            ->where('logbook_summary', '!=', '')
            ->count();

        if ($logCount >= 5) {
            $badge = $this->awardBadgeOnce($student, 'diligent_logbook', 'rutin mengisi 5 catatan progres harian');
            if ($badge) {
                $unlocked[] = $badge;
            }
        }

        return $unlocked;
    }

    public function getWeeklyLeaderboard(int $limit = 6): Collection
    {
        $weekStart = now()->startOfWeek()->toDateString();

        return Student::with(['user', 'badges'])
            ->where('approval_status', 'approved')
            ->get()
            ->map(function (Student $student) use ($weekStart) {
                $weeklyMinutes = (int) DailyAttendance::where('student_id', $student->id)
                    ->whereDate('date', '>=', $weekStart)
                    ->sum('total_presence_minutes');

                $badgePoints = (int) $student->badges->sum('points');

                return (object) [
                    'student' => $student,
                    'weekly_minutes' => $weeklyMinutes,
                    'badge_count' => $student->badges->count(),
                    'badge_points' => $badgePoints,
                    'score' => $weeklyMinutes + ($badgePoints * 5),
                ];
            })
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    private function awardBadgeOnce(Student $student, string $badgeCode, string $reasonText): ?Badge
    {
        $badge = Badge::where('code', $badgeCode)->first();
        if (! $badge || $student->badges()->where('badges.id', $badge->id)->exists()) {
            return null;
        }

        $student->badges()->attach($badge->id, ['awarded_at' => now()]);
        $name = $student->user->name;

        $milestone = LabMilestone::create([
            'student_id' => $student->id,
            'badge_id' => $badge->id,
            'type' => 'badge',
            'title' => "{$name} meraih badge {$badge->name}",
            'message' => "{$name} ({$student->nim}) berhasil {$reasonText} dan mendapatkan badge {$badge->name} (+{$badge->points} poin).",
        ]);

        $this->broadcastToPeersAndSupervisors(
            $student,
            'peer_badge',
            "Badge Baru: {$name} meraih {$badge->name}",
            "{$name} baru saja {$reasonText}. Kejar target mingguanmu di lab hari ini!",
            ['student_id' => $student->id, 'badge_id' => $badge->id, 'milestone_id' => $milestone->id]
        );

        return $badge;
    }

    private function broadcastToPeersAndSupervisors(
        Student $achiever,
        string $type,
        string $title,
        string $body,
        array $payload
    ): void {
        // Notify all other approved students in the lab
        $peerUserIds = Student::where('approval_status', 'approved')
            ->where('id', '!=', $achiever->id)
            ->pluck('user_id');

        // Also notify achiever's supervisors
        $supervisorUserIds = $achiever->supervisors()->pluck('supervisors.user_id');

        $recipientIds = $peerUserIds->merge($supervisorUserIds)->unique();

        foreach ($recipientIds as $userId) {
            AppNotification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'payload' => $payload,
            ]);
        }
    }
}
