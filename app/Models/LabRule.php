<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabRule extends Model
{
    protected $fillable = [
        'name',
        'active_days',
        'min_presence_minutes',
        'min_active_minutes',
        'min_weekly_minutes',
        'idle_timeout_minutes',
        'max_devices_per_student',
        'absent_alert_days',
        'block_distractions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'active_days' => 'array',
            'block_distractions' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::where('is_active', true)->first() ?? self::create([
            'name' => 'Aturan Standar Lab Skripsi',
            'active_days' => [1, 2, 3, 4, 5],
            'min_presence_minutes' => 360,
            'min_active_minutes' => 180,
            'min_weekly_minutes' => 1800,
            'idle_timeout_minutes' => 60,
            'max_devices_per_student' => 2,
            'absent_alert_days' => 3,
            'block_distractions' => false,
            'is_active' => true,
        ]);
    }
}
