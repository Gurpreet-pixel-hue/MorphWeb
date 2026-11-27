<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SiteSection extends Model
{
    protected $fillable = [
        'project_id',
        'section_key',
        'title',
        'sort_order',
        'is_visible',
        'content_json',
        'cited_fact_ids',
        'version',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'content_json' => 'array',
        'cited_fact_ids' => 'array',
        'sort_order' => 'integer',
        'version' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SectionRevision::class)->orderByDesc('version');
    }
}
