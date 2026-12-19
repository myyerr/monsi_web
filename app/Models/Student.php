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

    protected $fillable = [
        'user_id',
        'nim',
        'prodi',
        'angkatan',
        'thesis_title',
        'current_stage',
        'approval_status',
        'wifi_active',
        'max_devices',
        'registered_macs',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'wifi_active' => 'boolean',
            'registered_macs' => 'array',
            'approved_at' => 'datetime',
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
}
