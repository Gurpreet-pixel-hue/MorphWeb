<?php

namespace App\Services;

use App\Models\BusinessFact;
use App\Models\BusinessSource;
use App\Models\Project;
use App\Models\SiteSection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebsiteGeneratorService
{
    public function __construct(protected GeminiClient $gemini)
    {
    }

    /**
     * Generates the full website strictly from verified facts and uploaded media.
     */
    public function generateWebsite(Project $project): void
    {
        $facts = $project->facts()->where('verification_status', 'verified')->get();
        $omittedKeys = $project->questions()->where('status', 'omitted')->pluck('fact_key')->all();
        $media = $this->collectMediaAssets($project);

        $ledgerPayload = $facts->map(fn (BusinessFact $f) => [
            'id' => $f->id,
            'key' => $f->fact_key,
            'label' => $f->label,
            'value' => $f->value_json,
            'display' => $f->display_value,
            'source' => $f->source_label,
        ])->values()->all();

        $generated = null;
        if ($this->gemini->isConfigured()) {
            try {
                $generated = $this->generateViaGemini($project, $ledgerPayload, $media, $omittedKeys);
            } catch (GeminiException $e) {
                if (!$e->isQuotaOrTransient()) {
                    throw $e;
                }
            }
        }

        if (!is_array($generated) || empty($generated['sections'])) {
            $generated = $this->buildDeterministicFallback($project, $facts->all(), $media, $omittedKeys);
        }

        $this->persistGeneratedWebsite($project, $generated, $facts->pluck('id')->all(), $media);
    }

    /**
     * Regenerates a single section using only the verified Fact Ledger + owner instruction.
     */
    public function regenerateSection(SiteSection $section, string $instruction): SiteSection
    {
        $project = $section->project;
        $facts = $project->facts()->where('verification_status', 'verified')->get();
        $media = $this->collectMediaAssets($project);

        $ledgerPayload = $facts->map(fn (BusinessFact $f) => [
            'id' => $f->id,
            'key' => $f->fact_key,
            'label' => $f->label,
            'value' => $f->value_json,
            'display' => $f->display_value,
            'source' => $f->source_label,
        ])->values()->all();

        $schema = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'cited_fact_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                'content' => [
                    'type' => 'object',
                    'properties' => [
                        'eyebrow' => ['type' => 'string'],
                        'heading' => ['type' => 'string'],
                        'subheading' => ['type' => 'string'],
                        'body' => ['type' => 'string'],
                        'cta_label' => ['type' => 'string'],
                        'cta_href' => ['type' => 'string'],
                        'highlights' => ['type' => 'array', 'items' => ['type' => 'string']],
                        'items' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'price' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                ],
                                'required' => ['name'],
                            ],
                        ],
                        'address' => ['type' => 'string'],
                        'hours' => ['type' => 'string'],
                        'maps_url' => ['type' => 'string'],
                        'phone' => ['type' => 'string'],
                        'whatsapp' => ['type' => 'string'],
                        'email' => ['type' => 'string'],
                        'faqs' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'q' => ['type' => 'string'],
                                    'a' => ['type' => 'string'],
                                ],
                                'required' => ['q', 'a'],
                            ],
                        ],
                    ],
                ],
            ],
            'required' => ['title', 'content'],
        ];

        $prompt = "Rewrite ONLY the '{$section->section_key}' section for the business website.\n"
            . "Owner instruction: {$instruction}\n\n"
            . 'Current section JSON: ' . json_encode($section->content_json, JSON_UNESCAPED_SLASHES) . "\n\n"
            . 'Verified Fact Ledger (ONLY source of truth): ' . json_encode($ledgerPayload, JSON_UNESCAPED_SLASHES) . "\n\n"
            . 'Uploaded Media: ' . json_encode($media, JSON_UNESCAPED_SLASHES);

        $updatedContent = $section->content_json;
        $updatedTitle = $section->title;
        $citedIds = $section->cited_fact_ids ?? [];

        if ($this->gemini->isConfigured()) {
            $res = $this->gemini->createInteraction(
                input: $prompt,
                systemInstruction: $this->goldenRuleSystemPrompt(),
                jsonSchema: $schema,
            );
            $json = $res['json'] ?? [];
            if (is_array($json['content'] ?? null)) {
                $updatedContent = array_merge($section->content_json, array_filter(
                    $json['content'],
                    fn ($v) => $v !== null && $v !== '' && $v !== []
                ));
                if (!empty($json['title'])) {
                    $updatedTitle = (string) $json['title'];
                }
                if (is_array($json['cited_fact_ids'] ?? null)) {
                    $validIds = $facts->pluck('id')->all();
                    $citedIds = array_values(array_intersect(array_map('intval', $json['cited_fact_ids']), $validIds));
                }
            }
        }

        // Preserve uploaded image bindings on hero & gallery
        if ($section->section_key === 'hero' && !empty($media['hero_url'])) {
            $updatedContent['image_url'] = $media['hero_url'];
        }
        if ($section->section_key === 'gallery' && !empty($media['gallery'])) {
            $updatedContent['photos'] = $media['gallery'];
        }

        DB::transaction(function () use ($section, $updatedTitle, $updatedContent, $citedIds, $instruction): void {
            $nextVersion = $section->version + 1;
            $section->update([
                'title' => $updatedTitle,
                'content_json' => $updatedContent,
                'cited_fact_ids' => $citedIds,
                'version' => $nextVersion,
            ]);

            $section->revisions()->create([
                'version' => $nextVersion,
                'content_json' => $updatedContent,
                'instruction' => $instruction,
                'change_source' => 'ai_regenerate',
                'created_at' => now(),
            ]);
        });

        return $section->fresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $ledgerPayload
     * @param  array<string, mixed>  $media
     * @param  array<int, string>  $omittedKeys
     * @return array<string, mixed>
     */
    protected function generateViaGemini(Project $project, array $ledgerPayload, array $media, array $omittedKeys): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'brand_meta' => [
                    'type' => 'object',
                    'properties' => [
                        'business_name' => ['type' => 'string'],
                        'category' => ['type' => 'string'],
                        'tagline' => ['type' => 'string'],
                        'seo_title' => ['type' => 'string'],
                        'seo_description' => ['type' => 'string'],
                    ],
                    'required' => ['business_name'],
                ],
                'sections' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'section_key' => ['type' => 'string'],
                            'title' => ['type' => 'string'],
                            'cited_fact_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                            'content' => [
                                'type' => 'object',
                                'properties' => [
                                    'eyebrow' => ['type' => 'string'],
                                    'heading' => ['type' => 'string'],
                                    'subheading' => ['type' => 'string'],
                                    'body' => ['type' => 'string'],
                                    'cta_label' => ['type' => 'string'],
                                    'cta_href' => ['type' => 'string'],
                                    'highlights' => ['type' => 'array', 'items' => ['type' => 'string']],
                                    'items' => [
                                        'type' => 'array',
                                        'items' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'name' => ['type' => 'string'],
                                                'price' => ['type' => 'string'],
                                                'description' => ['type' => 'string'],
                                            ],
                                            'required' => ['name'],
                                        ],
                                    ],
                                    'address' => ['type' => 'string'],
                                    'hours' => ['type' => 'string'],
                                    'maps_url' => ['type' => 'string'],
                                    'phone' => ['type' => 'string'],
                                    'whatsapp' => ['type' => 'string'],
                                    'email' => ['type' => 'string'],
                                    'faqs' => [
                                        'type' => 'array',
                                        'items' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'q' => ['type' => 'string'],
                                                'a' => ['type' => 'string'],
                                            ],
                                            'required' => ['q', 'a'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'required' => ['section_key', 'title', 'content'],
                    ],
                ],
            ],
            'required' => ['brand_meta', 'sections'],
        ];

        $prompt = "Build a clean, publication-ready business website structure using ONLY these verified facts.\n"
            . 'Omitted keys (do NOT include these fields or sections): ' . json_encode($omittedKeys) . "\n"
            . 'Available section_keys: hero, about, offerings, gallery, hours_location, contact, faq. Only emit a section if backed by verified facts or uploaded photos.' . "\n\n"
            . 'Verified Fact Ledger: ' . json_encode($ledgerPayload, JSON_UNESCAPED_SLASHES) . "\n\n"
            . 'Uploaded Photos: ' . json_encode($media, JSON_UNESCAPED_SLASHES);

        $res = $this->gemini->createInteraction(
            input: $prompt,
            systemInstruction: $this->goldenRuleSystemPrompt(),
            jsonSchema: $schema,
        );

        return $res['json'] ?? [];
    }

    protected function goldenRuleSystemPrompt(): string
    {
        return implode("\n", [
            'You are MorphWeb, an editorial website copywriter and information architect.',
            'STRICT GOLDEN RULE: Never invent facts. Use ONLY facts present in the Verified Fact Ledger and uploaded media captions.',
            'Never fabricate ratings, star counts, testimonials, awards, founding years, phone numbers, addresses, opening hours, or prices.',
            'If a section has no verified backing (for example, no services/price list and no hours/address), omit that section completely.',
            'Write direct, grounded, human copy. Strictly avoid AI cliché phrases ("elevate your", "seamlessly", "unlock the future", "it\'s not just X, it\'s Y", "welcome to the future") and strictly avoid emojis.',
            'Attach cited_fact_ids referencing the exact integer fact IDs used in each section.',
        ]);
    }

    /**
     * @param  array<int, BusinessFact>  $facts
     * @param  array<string, mixed>  $media
     * @param  array<int, string>  $omittedKeys
     * @return array<string, mixed>
     */
    protected function buildDeterministicFallback(Project $project, array $facts, array $media, array $omittedKeys): array
    {
        $byKey = [];
        foreach ($facts as $fact) {
            $byKey[$fact->fact_key] = $fact;
        }

        $name = $byKey['business_name']->display_value ?? ($project->business_name ?: 'Local Business');
        $city = $byKey['city']->display_value ?? ($project->city ?: '');
        $category = $byKey['category']->display_value ?? '';
        $description = $byKey['description']->display_value ?? '';
        $phone = $byKey['phone']->display_value ?? '';
        $whatsapp = $byKey['whatsapp']->display_value ?? '';
        $email = $byKey['email']->display_value ?? '';
        $address = $byKey['address']->display_value ?? '';
        $hours = $byKey['hours']->display_value ?? '';
        $mapsUrl = $byKey['google_maps_url']->display_value ?? '';
        $services = $byKey['services']->value_json['items'] ?? [];

        $sections = [];

        $sections[] = [
            'section_key' => 'hero',
            'title' => 'Hero',
            'cited_fact_ids' => array_values(array_filter([
                $byKey['business_name']->id ?? null,
                $byKey['category']->id ?? null,
                $byKey['city']->id ?? null,
            ])),
            'content' => [
                'eyebrow' => trim(implode(' · ', array_filter([$category, $city]))),
                'heading' => $name,
                'subheading' => $byKey['tagline']->display_value ?? $description,
                'cta_label' => 'Send an Inquiry',
                'cta_href' => '#contact',
            ],
        ];

        if ($description !== '' && !in_array('description', $omittedKeys, true)) {
            $sections[] = [
                'section_key' => 'about',
                'title' => 'About',
                'cited_fact_ids' => array_values(array_filter([$byKey['description']->id ?? null])),
                'content' => [
                    'heading' => 'About ' . $name,
                    'body' => $description,
                ],
            ];
        }

        if ($services !== [] && !in_array('services', $omittedKeys, true)) {
            $sections[] = [
                'section_key' => 'offerings',
                'title' => 'Offerings & Pricing',
                'cited_fact_ids' => array_values(array_filter([$byKey['services']->id ?? null])),
                'content' => [
                    'heading' => 'Offerings & Rate Card',
                    'items' => $services,
                ],
            ];
        }

        if (!empty($media['gallery'])) {
            $sections[] = [
                'section_key' => 'gallery',
                'title' => 'Gallery',
                'cited_fact_ids' => [],
                'content' => [
                    'heading' => 'Photos',
                    'photos' => $media['gallery'],
                ],
            ];
        }

        if (($address !== '' || $hours !== '' || $mapsUrl !== '') && !(in_array('address', $omittedKeys, true) && in_array('hours', $omittedKeys, true))) {
            $sections[] = [
                'section_key' => 'hours_location',
                'title' => 'Hours & Location',
                'cited_fact_ids' => array_values(array_filter([
                    $byKey['address']->id ?? null,
                    $byKey['hours']->id ?? null,
                    $byKey['google_maps_url']->id ?? null,
                ])),
                'content' => [
                    'heading' => 'Visit Us',
                    'address' => $address,
                    'hours' => $hours,
                    'maps_url' => $mapsUrl,
                ],
            ];
        }

        $sections[] = [
            'section_key' => 'contact',
            'title' => 'Contact',
            'cited_fact_ids' => array_values(array_filter([
                $byKey['phone']->id ?? null,
                $byKey['whatsapp']->id ?? null,
                $byKey['email']->id ?? null,
                $byKey['social_links']->id ?? null,
            ])),
            'content' => [
                'heading' => 'Get in Touch',
                'phone' => $phone,
                'whatsapp' => $whatsapp,
                'email' => $email,
            ],
        ];

        return [
            'brand_meta' => [
                'business_name' => $name,
                'category' => $category,
                'tagline' => $byKey['tagline']->display_value ?? '',
                'seo_title' => trim($name . ($city !== '' ? " — {$city}" : '')),
                'seo_description' => mb_substr($description ?: $name, 0, 155),
            ],
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<string, mixed>  $generated
     * @param  array<int, int>  $validFactIds
     * @param  array<string, mixed>  $media
     */
    protected function persistGeneratedWebsite(Project $project, array $generated, array $validFactIds, array $media): void
    {
        $brandMeta = array_merge($project->brand_meta ?? [], $generated['brand_meta'] ?? []);
        if (!empty($media['logo_url'])) {
            $brandMeta['logo_url'] = $media['logo_url'];
        }
        $brandMeta['social_links'] = $project->facts()
            ->where('fact_key', 'social_links')
            ->where('verification_status', 'verified')
            ->first()?->value_json['links'] ?? [];

        $slug = $project->slug ?: $this->uniqueSlug($brandMeta['business_name'] ?? $project->business_name ?? ('site-' . $project->id), $project->id);

        DB::transaction(function () use ($project, $brandMeta, $slug, $generated, $validFactIds, $media): void {
            $project->sections()->delete();

            $order = 1;
            $hasGallerySection = false;

            foreach (($generated['sections'] ?? []) as $sec) {
                $key = (string) ($sec['section_key'] ?? '');
                if ($key === '') {
                    continue;
                }
                $content = is_array($sec['content'] ?? null) ? $sec['content'] : [];
                if ($key === 'hero' && !empty($media['hero_url'])) {
                    $content['image_url'] = $media['hero_url'];
                }
                if ($key === 'gallery') {
                    $hasGallerySection = true;
                    if (!empty($media['gallery'])) {
                        $content['photos'] = $media['gallery'];
                    } elseif (empty($content['photos'])) {
                        continue;
                    }
                }

                $citedIds = array_values(array_intersect(
                    array_map('intval', (array) ($sec['cited_fact_ids'] ?? [])),
                    $validFactIds
                ));

                $sectionModel = $project->sections()->create([
                    'section_key' => $key,
                    'title' => (string) ($sec['title'] ?? ucfirst(str_replace('_', ' ', $key))),
                    'sort_order' => $order++,
                    'is_visible' => true,
                    'content_json' => $content,
                    'cited_fact_ids' => $citedIds,
                    'version' => 1,
                ]);

                $sectionModel->revisions()->create([
                    'version' => 1,
                    'content_json' => $content,
                    'instruction' => 'Initial grounded build from Verified Fact Ledger.',
                    'change_source' => 'ai_initial',
                    'created_at' => now(),
                ]);
            }

            // Ensure uploaded gallery photos always appear even if model omitted gallery section
            if (!$hasGallerySection && !empty($media['gallery'])) {
                $galleryContent = [
                    'heading' => 'Photos',
                    'photos' => $media['gallery'],
                ];
                $sectionModel = $project->sections()->create([
                    'section_key' => 'gallery',
                    'title' => 'Gallery',
                    'sort_order' => $order++,
                    'is_visible' => true,
                    'content_json' => $galleryContent,
                    'cited_fact_ids' => [],
                    'version' => 1,
                ]);
                $sectionModel->revisions()->create([
                    'version' => 1,
                    'content_json' => $galleryContent,
                    'instruction' => 'Attached owner-uploaded photos.',
                    'change_source' => 'ai_initial',
                    'created_at' => now(),
                ]);
            }

            $project->update([
                'slug' => $slug,
                'brand_meta' => $brandMeta,
                'status' => $project->status === 'published' ? 'published' : 'ready',
            ]);
        });
    }

    /**
     * @return array{logo_url: ?string, hero_url: ?string, gallery: array<int, array{url: string, caption: string}>}
     */
    protected function collectMediaAssets(Project $project): array
    {
        $logo = $project->sources()
            ->where('type', 'uploaded_file')
            ->where('file_role', 'logo')
            ->first();

        $hero = $project->sources()
            ->where('type', 'uploaded_file')
            ->where('file_role', 'hero')
            ->first();

        $photos = $project->sources()
            ->where('type', 'uploaded_file')
            ->whereIn('file_role', ['gallery', 'hero'])
            ->where('mime_type', 'like', 'image/%')
            ->get();

        $gallery = [];
        foreach ($photos as $photo) {
            /** @var BusinessSource $photo */
            if ($photo->public_url) {
                $gallery[] = [
                    'url' => $photo->public_url,
                    'caption' => (string) ($photo->extracted_data['photo_caption'] ?? $photo->original_filename ?? 'Business photo'),
                ];
            }
        }

        if (!$hero && !empty($gallery)) {
            $heroUrl = $gallery[0]['url'];
        } else {
            $heroUrl = $hero?->public_url;
        }

        return [
            'logo_url' => $logo?->public_url,
            'hero_url' => $heroUrl,
            'gallery' => $gallery,
        ];
    }

    public function uniqueSlug(string $base, ?int $ignoreProjectId = null): string
    {
        $slug = Str::slug($base) ?: 'business-site';
        $candidate = $slug;
        $i = 2;

        while (Project::where('slug', $candidate)
            ->when($ignoreProjectId, fn ($q) => $q->where('id', '!=', $ignoreProjectId))
            ->exists()) {
            $candidate = "{$slug}-{$i}";
            $i++;
        }

        return $candidate;
    }
}
