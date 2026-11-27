<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationQuestion extends Model
{
    protected $fillable = [
        'project_id',
        'fact_key',
        'question',
        'reason',
        'suggested_placeholder',
        'status',
        'answer_text',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
