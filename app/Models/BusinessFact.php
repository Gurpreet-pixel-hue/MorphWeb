<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFact extends Model
{
    protected $fillable = [
        'project_id',
        'fact_key',
        'label',
        'value_json',
        'display_value',
        'source_id',
        'source_label',
        'source_url',
        'confidence',
        'verification_status',
    ];

    protected $casts = [
        'value_json' => 'array',
        'confidence' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'source_id');
    }
}
