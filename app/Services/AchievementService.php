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
        ['stage_revisi_proposal', 'Revisi Proposal', 'Berhasil memasuki tahap Revisi Proposal', 'milestone', 'teal', 30],
        ['stage_skripsi', 'Pengerjaan Skripsi', 'Masuk tahap Pengerjaan Skripsi utama', 'milestone', 'amber', 50],
        ['stage_revisi_skripsi', 'Revisi Skripsi', 'Menyelesaikan sidang dan masuk Revisi Skripsi', 'milestone', 'teal', 75],
        ['stage_lulus', 'Lulus Skripsi', 'Resmi menuntaskan skripsi dan dinyatakan lulus', 'milestone', 'teal', 100],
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

    public const TIERED_BADGES = [
        [
            'key' => 'pejuang_pagi',
            'name' => 'Pejuang Pagi',
            'description' => 'Tiba di lab sebelum pukul 08.00',
            'icon' => 'sunrise',
            'unit' => 'hari',
            'thresholds' => [5, 15, 30, 60],
        ],
        [
            'key' => 'master_fokus',
            'name' => 'Master Fokus',
            'description' => 'Sesi Wi-Fi dengan skor fokus di atas 85%',
            'icon' => 'target',
            'unit' => 'sesi',
            'thresholds' => [10, 30, 60, 100],
        ],
        [
            'key' => 'konsisten',
            'name' => 'Konsisten',
            'description' => 'Hadir di lab berturut-turut tanpa putus',
            'icon' => 'flame',
            'unit' => 'hari',
            'thresholds' => [3, 7, 14, 30],
        ],
        [
            'key' => 'penulis_logbook',
            'name' => 'Penulis Logbook',
            'description' => 'Logbook harian terisi lengkap',
            'icon' => 'book',
            'unit' => 'catatan',
            'thresholds' => [5, 20, 50, 100],
        ],
        [
            'key' => 'maraton_jam',
            'name' => 'Maraton Jam',
            'description' => 'Total jam kehadiran di lab',
            'icon' => 'clock',
            'unit' => 'jam',
            'thresholds' => [50, 150, 300, 600],
        ],
        [
            'key' => 'rajin_bimbingan',
            'name' => 'Rajin Bimbingan',
            'description' => 'Bimbingan tercatat bersama dosen pembimbing',
            'icon' => 'chat',
            'unit' => 'kali',
            'thresholds' => [2, 6, 12, 20],
        ],
    ];

    public const LEVEL_NAMES = [
        0 => 'Belum terbuka',
        1 => 'Perunggu',
        2 => 'Perak',
        3 => 'Emas',
        4 => 'Zamrud',
    ];

    public function tieredProgress(Student $student): array
    {
        $attendances = DailyAttendance::where('student_id', $student->id)
            ->orderBy('date')
            ->get(['id', 'date', 'first_login_at', 'total_presence_minutes', 'focus_score', 'status', 'logbook_summary']);

        $earlyDays = $attendances->filter(
            fn ($a) => $a->first_login_at && (int) $a->first_login_at->format('H') < 8
        )->count();

        $focusSessions = $attendances->filter(
            fn ($a) => $a->total_presence_minutes > 0 && $a->focus_score > 85
        )->count();

        $bestStreak = 0;
        $run = 0;
        foreach ($attendances as $a) {
            if ($a->total_presence_minutes >= 60 || $a->status === 'hadir_penuh') {
                $run++;
                $bestStreak = max($bestStreak, $run);
            } elseif ($a->status === 'tidak_hadir') {
                $run = 0;
            }
        }

        $logbookCount = $attendances->filter(
            fn ($a) => is_string($a->logbook_summary) && trim($a->logbook_summary) !== ''
        )->count();

        $totalHours = intdiv((int) $attendances->sum('total_presence_minutes'), 60);

        $bimbinganCount = \App\Models\SupervisorNote::whereIn('daily_attendance_id', $attendances->pluck('id'))->count();

        $values = [
            'pejuang_pagi' => $earlyDays,
            'master_fokus' => $focusSessions,
            'konsisten' => $bestStreak,
            'penulis_logbook' => $logbookCount,
            'maraton_jam' => $totalHours,
            'rajin_bimbingan' => $bimbinganCount,
        ];

        $tracks = [];
        $earnedLevels = 0;

        foreach (self::TIERED_BADGES as $meta) {
            $val = $values[$meta['key']] ?? 0;
            $level = 0;
            foreach ($meta['thresholds'] as $idx => $t) {
                if ($val >= $t) {
                    $level = $idx + 1;
                }
            }
            $earnedLevels += $level;

            $isMax = $level >= 4;
            $nextTarget = $isMax ? $meta['thresholds'][3] : $meta['thresholds'][$level];
            $pct = $isMax ? 100 : min(99, (int) round(($val / max(1, $nextTarget)) * 100));
            $remaining = $isMax ? 0 : max(0, $nextTarget - $val);

            $tracks[] = [
                'key' => $meta['key'],
                'name' => $meta['name'],
                'description' => $meta['description'],
                'icon' => $meta['icon'],
                'unit' => $meta['unit'],
                'thresholds' => $meta['thresholds'],
                'value' => $val,
                'level' => $level,
                'level_label' => $level === 0 ? 'Belum terbuka' : "Level {$level} · ".self::LEVEL_NAMES[$level],
                'next_level_num' => $isMax ? 4 : $level + 1,
                'next_level_name' => $isMax ? self::LEVEL_NAMES[4] : self::LEVEL_NAMES[$level + 1],
                'next_target' => $nextTarget,
                'remaining' => $remaining,
                'pct' => $pct,
                'is_max' => $isMax,
            ];
        }

        return [
            'earned_levels' => $earnedLevels,
            'max_levels' => count(self::TIERED_BADGES) * 4,
            'tracks' => $tracks,
        ];
    }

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
        $oldNorm = Student::normalizeStage($oldStage);
        $newNorm = Student::normalizeStage($newStage);
        $oldIdx = array_search($oldNorm, $stages, true);
        $newIdx = array_search($newNorm, $stages, true);

        if ($newIdx === false || ($oldIdx !== false && $newIdx <= $oldIdx)) {
            return null;
        }

        $badgeCode = "stage_{$newNorm}";
        $badge = Badge::where('code', $badgeCode)->first();
        if ($badge && ! $student->badges()->where('badges.id', $badge->id)->exists()) {
            $student->badges()->attach($badge->id, ['awarded_at' => now()]);
        }

        $stageLabel = Student::STAGES[$newNorm] ?? $newNorm;
        $studentName = $student->user->name;

        $milestone = LabMilestone::create([
            'student_id' => $student->id,
            'badge_id' => $badge?->id,
            'type' => 'stage',
            'title' => "{$studentName} mencapai tahap {$stageLabel}",
            'message' => "{$studentName} ({$student->nim}) baru saja mencapai tahap {$stageLabel}. Yuk kejar progres skripsimu hari ini!",
        ]);

        $this->broadcastToPeersAndSupervisors(
            $student,
            'peer_milestone',
            "Pencapaian Lab: {$studentName} ({$stageLabel})",
            "{$studentName} baru saja mencapai tahap {$stageLabel}" . ($badge ? " dan meraih badge {$badge->name}." : '.') . ' Jangan mau ketinggalan, lanjutkan progresmu!',
            ['student_id' => $student->id, 'milestone_id' => $milestone->id, 'stage' => $newNorm]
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
