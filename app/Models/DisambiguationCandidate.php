<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisambiguationCandidate extends Model
{
    protected $fillable = [
        'project_id',
        'name',
        'address',
        'category',
        'phone_snippet',
        'summary',
        'source_url',
        'confidence',
        'is_selected',
        'raw_payload',
    ];

    protected $casts = [
        'confidence' => 'float',
        'is_selected' => 'boolean',
        'raw_payload' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
