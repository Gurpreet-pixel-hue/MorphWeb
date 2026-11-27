<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactConflict extends Model
{
    protected $fillable = [
        'project_id',
        'fact_key',
        'label',
        'candidates_json',
        'status',
        'resolved_value_json',
        'resolution_note',
    ];

    protected $casts = [
        'candidates_json' => 'array',
        'resolved_value_json' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
