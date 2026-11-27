<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SectionRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'site_section_id',
        'version',
        'content_json',
        'instruction',
        'change_source',
        'created_at',
    ];

    protected $casts = [
        'content_json' => 'array',
        'version' => 'integer',
        'created_at' => 'datetime',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(SiteSection::class, 'site_section_id');
    }
}
