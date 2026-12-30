<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    public const STAGES = [
        'proposal' => 'Pengajuan Proposal',
        'revisi_proposal' => 'Revisi Proposal',
        'skripsi' => 'Pengerjaan Skripsi',
        'revisi_skripsi' => 'Revisi Skripsi',
        'lulus' => 'Lulus Skripsi',
    ];

    public const PRODI_LIST = [
        'Teknik Informatika',
        'Sistem Informasi',
        'Teknik Industri',
        'Teknik Mesin',
        'Teknik Mekatronika',
        'Teknik Elektro',
    ];

    public const ACADEMIC_STATUSES = [
        'aktif' => 'Aktif',
        'cuti' => 'Cuti',
        'lulus' => 'Lulus',
        'nonaktif' => 'Nonaktif',
    ];

    public const PROGRESS_STAGES = [
        'proposal' => ['label' => 'Pengajuan Proposal', 'weight' => 20],
        'revisi_proposal' => ['label' => 'Revisi Proposal', 'weight' => 20],
        'skripsi' => ['label' => 'Pengerjaan Skripsi', 'weight' => 20],
        'revisi_skripsi' => ['label' => 'Revisi Skripsi', 'weight' => 20],
        'lulus' => ['label' => 'Lulus Skripsi', 'weight' => 20],
    ];

    protected $fillable = [
        'user_id',
        'nim',
        'prodi',
        'angkatan',
        'thesis_title',
        'current_stage',
        'approval_status',
        'academic_status',
        'lab_start_date',
        'target_finish_date',
        'stage_progress',
        'wifi_active',
        'pending_wifi_secret',
        'verification_code_hash',
        'verification_expires_at',
        'verification_attempts',
        'rejection_reason',
        'max_devices',
        'registered_macs',
        'approved_by',
        'approved_at',
    ];

    protected $hidden = [
        'pending_wifi_secret',
        'verification_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'wifi_active' => 'boolean',
            'registered_macs' => 'array',
            'stage_progress' => 'array',
            'lab_start_date' => 'date',
            'target_finish_date' => 'date',
            'approved_at' => 'datetime',
            'verification_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function supervisors(): BelongsToMany
    {
        return $this->belongsToMany(Supervisor::class, 'student_supervisors')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(DailyAttendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(StudentLeave::class);
    }

    public function dnsLogs(): HasMany
    {
        return $this->hasMany(DnsActivityLog::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'student_badges')
            ->withPivot('awarded_at')
            ->withTimestamps();
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(LabMilestone::class);
    }

    public static function normalizeStage(?string $stage): string
    {
        return match ($stage) {
            'proposal' => 'proposal',
            'revisi_proposal', 'sempro' => 'revisi_proposal',
            'skripsi', 'bab1', 'bab2', 'bab3', 'bab4', 'bab5' => 'skripsi',
            'revisi_skripsi', 'revisi', 'sidang' => 'revisi_skripsi',
            'lulus', 'lulus_sidang' => 'lulus',
            default => 'proposal',
        };
    }

    public function stageLabel(): string
    {
        $key = self::normalizeStage($this->current_stage);

        return self::STAGES[$key];
    }

    public function academicStatusLabel(): string
    {
        return self::ACADEMIC_STATUSES[$this->academic_status ?? 'aktif'] ?? ucfirst((string) $this->academic_status);
    }

    public function progressSummary(): array
    {
        $currentKey = self::normalizeStage($this->current_stage);
        $stageKeys = array_keys(self::PROGRESS_STAGES);
        $currentIdx = (int) array_search($currentKey, $stageKeys, true);

        $start = ($this->lab_start_date ?? $this->created_at ?? today())->copy()->startOfDay();
        $end = ($this->target_finish_date ?? $start->copy()->addMonths(6))->copy()->startOfDay();
        if ($end->lte($start)) {
            $end = $start->copy()->addMonths(6);
        }

        $totalDays = max(1, (int) $start->diffInDays($end));
        $elapsedDays = max(0, min($totalDays, (int) $start->diffInDays(today(), false)));
        $expected = round(($elapsedDays / $totalDays) * 100, 1);

        $stages = [];
        $actual = 0.0;
        $cursorWeight = 0;
        $completedCount = 0;

        foreach (self::PROGRESS_STAGES as $key => $meta) {
            $idx = (int) array_search($key, $stageKeys, true);
            $isReached = $idx <= $currentIdx;
            $pct = $isReached ? 100 : 0;
            $actual += ($meta['weight'] * $pct) / 100;
            if ($isReached) {
                $completedCount++;
            }

            $stageEndDays = (int) round((($cursorWeight + $meta['weight']) / 100) * $totalDays);
            $stages[] = [
                'key' => $key,
                'label' => $meta['label'],
                'weight' => $meta['weight'],
                'progress' => $pct,
                'is_reached' => $isReached,
                'is_current' => $idx === $currentIdx,
                'bar_start_pct' => $cursorWeight,
                'bar_width_pct' => $meta['weight'],
                'target_date' => $start->copy()->addDays($stageEndDays),
            ];
            $cursorWeight += $meta['weight'];
        }

        $actual = round($actual, 1);
        $delta = round($actual - $expected, 1);

        return [
            'current_stage' => $currentKey,
            'current_stage_label' => self::STAGES[$currentKey],
            'actual' => $actual,
            'expected' => $expected,
            'delta' => $delta,
            'is_behind' => $delta < -10 && $actual < 100,
            'start_date' => $start,
            'end_date' => $end,
            'today_pct' => $expected,
            'completed_count' => $completedCount,
            'total_stages' => count($stages),
            'stages' => $stages,
        ];
    }
}
