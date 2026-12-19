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
