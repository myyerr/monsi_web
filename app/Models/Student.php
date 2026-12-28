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
        'sempro' => 'Lulus Sempro',
        'bab1' => 'Selesai Bab 1',
        'bab2' => 'Selesai Bab 2',
        'bab3' => 'Selesai Bab 3',
        'bab4' => 'Selesai Bab 4',
        'bab5' => 'Selesai Bab 5',
        'revisi' => 'Tahap Revisi',
        'sidang' => 'Siap Sidang Akhir',
        'lulus_sidang' => 'Lulus Sidang Skripsi',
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
        'proposal' => ['label' => 'Penyusunan Proposal', 'weight' => 10],
        'sempro' => ['label' => 'Seminar Proposal', 'weight' => 5],
        'literatur' => ['label' => 'Studi Literatur & Bab 1–2', 'weight' => 10],
        'perancangan' => ['label' => 'Analisis & Perancangan (Bab 3)', 'weight' => 15],
        'implementasi' => ['label' => 'Implementasi Sistem & Pengujian', 'weight' => 30],
        'pembahasan' => ['label' => 'Pembahasan & Bab 4–5', 'weight' => 15],
        'semhas' => ['label' => 'Seminar Hasil', 'weight' => 5],
        'sidang' => ['label' => 'Revisi & Sidang Akhir', 'weight' => 10],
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

    public function stageLabel(): string
    {
        return self::STAGES[$this->current_stage] ?? ucfirst($this->current_stage);
    }

    public function academicStatusLabel(): string
    {
        return self::ACADEMIC_STATUSES[$this->academic_status ?? 'aktif'] ?? ucfirst((string) $this->academic_status);
    }

    public function progressSummary(): array
    {
        $saved = is_array($this->stage_progress) ? $this->stage_progress : [];
        $fallback = $this->defaultStageProgressFromCurrentStage();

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
            $pct = max(0, min(100, (int) ($saved[$key] ?? $fallback[$key] ?? 0)));
            $actual += ($meta['weight'] * $pct) / 100;
            if ($pct >= 100) {
                $completedCount++;
            }

            $stageEndDays = (int) round((($cursorWeight + $meta['weight']) / 100) * $totalDays);
            $stages[] = [
                'key' => $key,
                'label' => $meta['label'],
                'weight' => $meta['weight'],
                'progress' => $pct,
                'bar_start_pct' => $cursorWeight,
                'bar_width_pct' => $meta['weight'],
                'target_date' => $start->copy()->addDays($stageEndDays),
            ];
            $cursorWeight += $meta['weight'];
        }

        $actual = round($actual, 1);
        $delta = round($actual - $expected, 1);

        return [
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

    private function defaultStageProgressFromCurrentStage(): array
    {
        $completed = match ($this->current_stage) {
            'lulus_sidang' => ['proposal', 'sempro', 'literatur', 'perancangan', 'implementasi', 'pembahasan', 'semhas', 'sidang'],
            'sidang' => ['proposal', 'sempro', 'literatur', 'perancangan', 'implementasi', 'pembahasan', 'semhas'],
            'revisi', 'bab5' => ['proposal', 'sempro', 'literatur', 'perancangan', 'implementasi', 'pembahasan'],
            'bab4' => ['proposal', 'sempro', 'literatur', 'perancangan', 'implementasi'],
            'bab3' => ['proposal', 'sempro', 'literatur', 'perancangan'],
            'bab2', 'bab1' => ['proposal', 'sempro', 'literatur'],
            'sempro' => ['proposal', 'sempro'],
            default => [],
        };

        $map = [];
        foreach (array_keys(self::PROGRESS_STAGES) as $k) {
            $map[$k] = in_array($k, $completed, true) ? 100 : 0;
        }

        return $map;
    }
}
