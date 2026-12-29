<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyAttendance extends Model
{
    protected $fillable = [
        'student_id',
        'date',
        'first_login_at',
        'last_activity_at',
        'total_presence_minutes',
        'active_minutes',
        'productive_hits',
        'neutral_hits',
        'distraction_hits',
        'focus_score',
        'status',
        'daily_goal',
        'logbook_summary',
        'evidence_path',
        'evidence_link',
        'logbook_submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'first_login_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'logbook_submitted_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(SupervisorNote::class);
    }

    public function formattedPresence(): string
    {
        $hours = intdiv($this->total_presence_minutes, 60);
        $mins = $this->total_presence_minutes % 60;

        return $hours > 0 ? "{$hours}j {$mins}m" : "{$mins}m";
    }

    public static function monthlyCalendar(Student $student, ?string $month = null, ?LabRule $rule = null): array
    {
        $rule ??= LabRule::current();
        $activeDays = $rule->active_days ?? [1, 2, 3, 4, 5];

        try {
            $cursor = $month && preg_match('/^\d{4}-\d{2}$/', $month)
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth()
                : today()->startOfMonth();
        } catch (\Throwable) {
            $cursor = today()->startOfMonth();
        }

        $start = $cursor->copy()->startOfMonth();
        $end = $cursor->copy()->endOfMonth();

        $records = self::where('student_id', $student->id)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get()
            ->keyBy(fn ($r) => $r->date->toDateString());

        $holidays = Holiday::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->pluck('name', 'date')
            ->mapWithKeys(fn ($name, $d) => [\Carbon\Carbon::parse($d)->toDateString() => $name])
            ->all();

        $cells = [];
        for ($pad = 1; $pad < $start->dayOfWeekIso; $pad++) {
            $cells[] = null;
        }

        $workDays = 0;
        $presentDays = 0;
        $totalMinutes = 0;
        $inMinutesSum = 0;
        $inCount = 0;
        $outMinutesSum = 0;
        $outCount = 0;
        $today = today();

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $key = $day->toDateString();
            $att = $records->get($key);
            $isHoliday = array_key_exists($key, $holidays);
            $isWorkday = in_array($day->dayOfWeekIso, $activeDays, true) && ! $isHoliday;
            $isPastOrToday = $day->lte($today);
            $mins = (int) ($att?->total_presence_minutes ?? 0);

            if ($isWorkday && $isPastOrToday) {
                $workDays++;
                if ($mins >= 60 || in_array($att?->status, ['hadir_penuh', 'izin'], true)) {
                    $presentDays++;
                }
            }

            if ($mins > 0) {
                $totalMinutes += $mins;
            }
            if ($att?->first_login_at) {
                $inMinutesSum += ($att->first_login_at->hour * 60) + $att->first_login_at->minute;
                $inCount++;
            }
            if ($att?->last_activity_at) {
                $outMinutesSum += ($att->last_activity_at->hour * 60) + $att->last_activity_at->minute;
                $outCount++;
            }

            $bucket = match (true) {
                ! $isWorkday && $mins === 0 => 'off',
                ! $isPastOrToday => 'future',
                $att?->status === 'izin' => 'izin',
                $mins >= 360 => 'high',
                $mins >= 180 => 'mid',
                $mins >= 60 => 'low',
                $mins > 0 => 'tiny',
                default => 'absent',
            };

            $cells[] = [
                'date' => $day->copy(),
                'day' => $day->day,
                'is_today' => $day->isToday(),
                'minutes' => $mins,
                'bucket' => $bucket,
                'in' => $att?->first_login_at?->format('H:i'),
                'out' => $att?->last_activity_at?->format('H:i'),
                'status' => $att?->status,
                'holiday' => $holidays[$key] ?? null,
            ];
        }

        $fmtClock = fn (int $sum, int $cnt): string => $cnt > 0
            ? sprintf('%02d:%02d', intdiv((int) round($sum / $cnt), 60), ((int) round($sum / $cnt)) % 60)
            : '-';

        $weeksElapsed = max(1, round(min($today->day, $end->day) / 7, 1));
        if ($end->lt($today)) {
            $weeksElapsed = round($end->day / 7, 1);
        }

        return [
            'month' => $start->format('Y-m'),
            'month_label' => $start->translatedFormat('F Y'),
            'prev_month' => $start->copy()->subMonth()->format('Y-m'),
            'next_month' => $start->copy()->addMonth()->format('Y-m'),
            'cells' => $cells,
            'work_days' => $workDays,
            'present_days' => $presentDays,
            'attendance_pct' => $workDays > 0 ? round(($presentDays / $workDays) * 100, 1) : 0,
            'total_hours' => round($totalMinutes / 60, 1),
            'avg_in' => $fmtClock($inMinutesSum, $inCount),
            'avg_out' => $fmtClock($outMinutesSum, $outCount),
            'hours_per_week' => round(($totalMinutes / 60) / max(1, $weeksElapsed), 1),
        ];
    }

    public static function dailyHeadcountChart(?array $studentIds = null, int $days = 14): array
    {
        $end = today();
        $start = $end->copy()->subDays($days - 1);

        $query = self::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->where(function ($q) {
                $q->where('total_presence_minutes', '>=', 60)
                    ->orWhere('status', 'hadir_penuh');
            });

        if ($studentIds !== null) {
            if (empty($studentIds)) {
                $counts = collect();
            } else {
                $counts = $query->whereIn('student_id', $studentIds)
                    ->get(['date', 'student_id'])
                    ->groupBy(fn ($r) => $r->date->toDateString())
                    ->map(fn ($g) => $g->pluck('student_id')->unique()->count());
            }
        } else {
            $counts = $query->get(['date', 'student_id'])
                ->groupBy(fn ($r) => $r->date->toDateString())
                ->map(fn ($g) => $g->pluck('student_id')->unique()->count());
        }

        $max = max(1, (int) $counts->max());
        $bars = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $cnt = (int) ($counts->get($key) ?? 0);
            $bars[] = [
                'date' => $d->format('d M'),
                'day' => $d->format('d'),
                'weekday' => $d->translatedFormat('D'),
                'is_weekend' => $d->isWeekend(),
                'count' => $cnt,
                'pct' => (int) round(($cnt / $max) * 100),
            ];
        }

        return ['bars' => $bars, 'max' => $max, 'days' => $days];
    }

    public static function labMonthlyCalendar(?array $studentIds = null, ?string $month = null): array
    {
        try {
            $cursor = $month && preg_match('/^\d{4}-\d{2}$/', $month)
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth()
                : today()->startOfMonth();
        } catch (\Throwable) {
            $cursor = today()->startOfMonth();
        }

        $start = $cursor->copy()->startOfMonth();
        $end = $cursor->copy()->endOfMonth();

        $query = self::with('student.user')
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->where(function ($q) {
                $q->where('total_presence_minutes', '>', 0)
                    ->orWhereIn('status', ['hadir_penuh', 'izin']);
            });

        if ($studentIds !== null) {
            $rows = empty($studentIds) ? collect() : $query->whereIn('student_id', $studentIds)->get();
        } else {
            $rows = $query->get();
        }

        $dnsQuery = DnsActivityLog::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->orderByDesc('last_seen_at')
            ->orderByDesc('updated_at');
        if ($studentIds !== null) {
            $dnsRows = empty($studentIds) ? collect() : $dnsQuery->whereIn('student_id', $studentIds)->get();
        } else {
            $dnsRows = $dnsQuery->get();
        }

        $domainCategories = DomainCategory::all();
        $dnsByStudentDate = $dnsRows
            ->filter(fn ($d) => ! \App\Services\AdGuardSyncService::isNoiseDomain((string) $d->domain, $domainCategories))
            ->groupBy(fn ($d) => $d->student_id.'|'.($d->date instanceof \Carbon\Carbon ? $d->date->toDateString() : \Carbon\Carbon::parse($d->date)->toDateString()));

        $byDate = $rows->groupBy(fn ($r) => $r->date->toDateString());
        $counts = $byDate->map(fn ($g) => $g->filter(fn ($r) => $r->total_presence_minutes > 0 || $r->status === 'hadir_penuh')->pluck('student_id')->unique()->count());

        $max = max(1, (int) $counts->max());
        $cells = [];
        for ($pad = 1; $pad < $start->dayOfWeekIso; $pad++) {
            $cells[] = null;
        }

        $totalStudentDays = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $cnt = (int) ($counts->get($key) ?? 0);
            $totalStudentDays += $cnt;
            $level = $cnt === 0 ? 0 : ($cnt >= max(3, (int) ceil($max * 0.75)) ? 3 : ($cnt >= max(2, (int) ceil($max * 0.4)) ? 2 : 1));
            $attendees = ($byDate->get($key) ?? collect())
                ->sortByDesc('total_presence_minutes')
                ->values()
                ->map(function ($r) use ($dnsByStudentDate, $key) {
                    $domains = ($dnsByStudentDate->get($r->student_id.'|'.$key) ?? collect())
                        ->take(25)
                        ->values()
                        ->map(fn ($d) => [
                            'domain' => $d->domain,
                            'category' => $d->category,
                            'hit_count' => (int) $d->hit_count,
                            'last_seen_time' => $d->last_seen_at?->format('H:i'),
                        ])
                        ->all();

                    return [
                        'student_id' => $r->student_id,
                        'name' => $r->student?->user?->name ?? '-',
                        'nim' => $r->student?->nim ?? '-',
                        'minutes' => (int) $r->total_presence_minutes,
                        'duration' => $r->formattedPresence(),
                        'in' => $r->first_login_at?->format('H:i'),
                        'out' => $r->last_activity_at?->format('H:i'),
                        'focus' => (int) $r->focus_score,
                        'status' => $r->status,
                        'domains' => $domains,
                    ];
                })
                ->all();

            $cells[] = [
                'date' => $key,
                'date_label' => $d->translatedFormat('l, d F Y'),
                'day' => $d->day,
                'is_today' => $d->isToday(),
                'is_weekend' => $d->isWeekend(),
                'count' => $cnt,
                'level' => $level,
                'attendees' => $attendees,
            ];
        }

        return [
            'month' => $start->format('Y-m'),
            'month_label' => $start->translatedFormat('F Y'),
            'prev_month' => $start->copy()->subMonth()->format('Y-m'),
            'next_month' => $start->copy()->addMonth()->format('Y-m'),
            'cells' => $cells,
            'max' => $max,
            'total_student_days' => $totalStudentDays,
        ];
    }

    public static function studentLineChart(Student $student, string $range = 'month'): array
    {
        $today = today();
        $range = in_array($range, ['week', 'month', '30d', '90d'], true) ? $range : 'month';

        [$start, $end, $rangeLabel] = match ($range) {
            'week' => [$today->copy()->startOfWeek(), $today->copy(), 'Minggu ini'],
            '30d' => [$today->copy()->subDays(29), $today->copy(), '30 hari terakhir'],
            '90d' => [$today->copy()->subDays(89), $today->copy(), '3 bulan terakhir'],
            default => [$today->copy()->startOfMonth(), $today->copy(), 'Bulan ini'],
        };

        $records = self::where('student_id', $student->id)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->get(['date', 'total_presence_minutes', 'focus_score'])
            ->keyBy(fn ($r) => $r->date->toDateString());

        $points = [];
        if ($range === '90d') {
            // Group into weekly totals for readability over 3 months
            for ($cursor = $start->copy()->startOfWeek(); $cursor->lte($end); $cursor->addWeek()) {
                $wEnd = $cursor->copy()->endOfWeek();
                if ($wEnd->gt($end)) {
                    $wEnd = $end->copy();
                }
                $mins = 0;
                for ($d = $cursor->copy(); $d->lte($wEnd); $d->addDay()) {
                    $mins += (int) ($records->get($d->toDateString())?->total_presence_minutes ?? 0);
                }
                $points[] = [
                    'date' => $cursor->toDateString(),
                    'label' => $cursor->format('d/m'),
                    'minutes' => $mins,
                    'hours' => round($mins / 60, 1),
                ];
            }
        } else {
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $mins = (int) ($records->get($d->toDateString())?->total_presence_minutes ?? 0);
                $points[] = [
                    'date' => $d->toDateString(),
                    'label' => $range === 'week' ? $d->translatedFormat('D') : $d->format('d/m'),
                    'minutes' => $mins,
                    'hours' => round($mins / 60, 1),
                ];
            }
        }

        $maxHours = max(1.0, (float) collect($points)->max('hours'));
        $totalHours = round(collect($points)->sum('minutes') / 60, 1);

        return [
            'range' => $range,
            'range_label' => $rangeLabel,
            'points' => $points,
            'max_hours' => $maxHours,
            'total_hours' => $totalHours,
        ];
    }

    public static function upsertForDate(int $studentId, \Carbon\Carbon|string $date, array $attributes = [], array $createDefaults = []): self
    {
        $dateStr = $date instanceof \Carbon\Carbon ? $date->toDateString() : \Carbon\Carbon::parse($date)->toDateString();

        $record = self::where('student_id', $studentId)
            ->whereDate('date', $dateStr)
            ->first();

        if ($record) {
            if (! empty($attributes)) {
                $record->update($attributes);
            }

            return $record;
        }

        return self::create(array_merge([
            'student_id' => $studentId,
            'date' => $dateStr,
            'focus_score' => 100,
            'status' => 'kurang_jam',
        ], $createDefaults, $attributes));
    }
}
