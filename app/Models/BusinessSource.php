<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessSource extends Model
{
    protected $fillable = [
        'project_id',
        'type',
        'platform',
        'label',
        'url',
        'file_path',
        'original_filename',
        'mime_type',
        'file_role',
        'scrape_status',
        'scrape_note',
        'raw_content',
        'extracted_data',
    ];

    protected $casts = [
        'extracted_data' => 'array',
    ];

    protected $appends = ['public_url'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class, 'source_id');
    }

    public function getPublicUrlAttribute(): ?string
    {
        if (empty($this->file_path)) {
            return null;
        }

        return '/storage/' . ltrim($this->file_path, '/');
    }
}
