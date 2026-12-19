<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainCategory extends Model
{
    protected $fillable = [
        'domain_pattern',
        'label',
        'category',
        'block_during_lab',
    ];

    protected function casts(): array
    {
        return [
            'block_during_lab' => 'boolean',
        ];
    }
}
