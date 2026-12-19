<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LabMilestone extends Model
{
    protected $fillable = [
        'student_id',
        'badge_id',
        'type',
        'title',
        'message',
        'cheers_count',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function cheerers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'milestone_cheers')->withTimestamps();
    }
}
