<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    protected $fillable = [
        'uuid',
        'slug',
        'business_name',
        'city',
        'owner_notes',
        'status',
        'theme',
        'brand_meta',
        'published_at',
    ];

    protected $casts = [
        'brand_meta' => 'array',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $project): void {
            if (empty($project->uuid)) {
                $project->uuid = (string) Str::uuid();
            }
        });
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(DisambiguationCandidate::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class);
    }

    public function conflicts(): HasMany
    {
        return $this->hasMany(FactConflict::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(VerificationQuestion::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SiteSection::class)->orderBy('sort_order');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(SiteInquiry::class)->latest();
    }

    public function displayTitle(): string
    {
        if (!empty($this->business_name)) {
            return $this->business_name;
        }

        $nameFact = $this->facts()->where('fact_key', 'business_name')->where('verification_status', 'verified')->first();

        return $nameFact?->display_value ?: 'Untitled Business';
    }
}
