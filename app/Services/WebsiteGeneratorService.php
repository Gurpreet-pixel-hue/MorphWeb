<?php

namespace App\Services;

use App\Models\BusinessFact;
use App\Models\BusinessSource;
use App\Models\Project;
use App\Models\SiteSection;
use Illuminate\Support\Facades\DB;

class WebsiteGeneratorService
{
    public function __construct(protected GeminiClient $gemini)
    {
    }

    /**
     * Generates a complete, multi-section website strictly from verified facts and uploaded media.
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

        $hydrated = $this->hydrateAndEnforceSections($project, $generated, $facts->all(), $media, $omittedKeys);

        $this->persistGeneratedWebsite($project, $hydrated, $facts->pluck('id')->all(), $media);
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
                        'lead_statement' => ['type' => 'string'],
                        'body' => ['type' => 'string'],
                        'intro' => ['type' => 'string'],
                        'cta_label' => ['type' => 'string'],
                        'cta_href' => ['type' => 'string'],
                        'secondary_cta_label' => ['type' => 'string'],
                        'secondary_cta_href' => ['type' => 'string'],
                        'key_points' => ['type' => 'array', 'items' => ['type' => 'string']],
                        'items' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'label' => ['type' => 'string'],
                                    'value' => ['type' => 'string'],
                                    'price' => ['type' => 'string'],
                                    'detail' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                ],
                            ],
                        ],
                        'address' => ['type' => 'string'],
                        'hours' => ['type' => 'string'],
                        'service_mode' => ['type' => 'string'],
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
                $incoming = array_filter(
                    $json['content'],
                    fn ($v) => $v !== null && $v !== '' && $v !== []
                );
                if (isset($incoming['body']) && !isset($incoming['subheading']) && $section->section_key === 'hero') {
                    $incoming['subheading'] = $incoming['body'];
                    unset($incoming['body']);
                }
                $updatedContent = array_merge($section->content_json, $incoming);
                if (!empty($json['title'])) {
                    $updatedTitle = (string) $json['title'];
                }
                if (is_array($json['cited_fact_ids'] ?? null)) {
                    $validIds = $facts->pluck('id')->all();
                    $citedIds = array_values(array_intersect(array_map('intval', $json['cited_fact_ids']), $validIds));
                }
            }
        }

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
                                    'lead_statement' => ['type' => 'string'],
                                    'body' => ['type' => 'string'],
                                    'intro' => ['type' => 'string'],
                                    'cta_label' => ['type' => 'string'],
                                    'cta_href' => ['type' => 'string'],
                                    'secondary_cta_label' => ['type' => 'string'],
                                    'secondary_cta_href' => ['type' => 'string'],
                                    'key_points' => ['type' => 'array', 'items' => ['type' => 'string']],
                                    'items' => [
                                        'type' => 'array',
                                        'items' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'name' => ['type' => 'string'],
                                                'label' => ['type' => 'string'],
                                                'value' => ['type' => 'string'],
                                                'price' => ['type' => 'string'],
                                                'detail' => ['type' => 'string'],
                                                'description' => ['type' => 'string'],
                                            ],
                                        ],
                                    ],
                                    'address' => ['type' => 'string'],
                                    'hours' => ['type' => 'string'],
                                    'service_mode' => ['type' => 'string'],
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

        $prompt = "Build a complete, publication-ready business website (typically 6–8 sections) using ONLY the verified facts below.\n"
            . 'Omitted keys (do NOT include these fields): ' . json_encode($omittedKeys) . "\n"
            . "Include every applicable section from: hero, highlights (3-4 verified factual highlights), about (with lead_statement, body, and key_points), offerings (services/products backed by verified facts, leaving price empty if no price was stated), gallery (if photos uploaded), hours_location (if address/city/hours/maps_url exist), faq (3-4 practical visitor questions answered strictly from verified facts), and contact.\n\n"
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
            'You are MorphWeb, an editorial website architect and copywriter.',
            'STRICT GOLDEN RULE: Never invent facts. Use ONLY facts present in the Verified Fact Ledger and uploaded media captions.',
            'Never fabricate ratings, star counts, testimonials, awards, founding years, phone numbers, addresses, opening hours, or prices.',
            'Write clear, substantial, human-sounding website copy that organizes verified facts into a complete multi-section site.',
            'Strictly avoid AI cliché phrases ("elevate your", "seamlessly", "unlock the future", "it\'s not just X, it\'s Y", "welcome to the future") and strictly avoid emojis.',
            'Attach cited_fact_ids referencing the exact integer fact IDs used in each section.',
        ]);
    }

    /**
     * Ensures every generated site has complete, well-structured sections backed strictly by verified facts,
     * even if Gemini returned minimal sections or fell back deterministically.
     *
     * @param  array<string, mixed>  $generated
     * @param  array<int, BusinessFact>  $facts
     * @param  array<string, mixed>  $media
     * @param  array<int, string>  $omittedKeys
     * @return array<string, mixed>
     */
    protected function hydrateAndEnforceSections(
        Project $project,
        array $generated,
        array $facts,
        array $media,
        array $omittedKeys,
    ): array {
        $byKey = [];
        foreach ($facts as $fact) {
            $byKey[$fact->fact_key] = $fact;
        }

        $name = $byKey['business_name']->display_value ?? ($project->business_name ?: 'Local Business');
        $city = $byKey['city']->display_value ?? ($project->city ?: '');
        $category = $byKey['category']->display_value ?? '';
        $description = $byKey['description']->display_value ?? '';
        $tagline = $byKey['tagline']->display_value ?? '';
        $phone = $byKey['phone']->display_value ?? '';
        $whatsapp = $byKey['whatsapp']->display_value ?? '';
        $email = $byKey['email']->display_value ?? '';
        $address = $byKey['address']->display_value ?? '';
        $hours = $byKey['hours']->display_value ?? '';
        $serviceMode = $byKey['service_mode']->display_value ?? '';
        $mapsUrl = $byKey['google_maps_url']->display_value ?? '';
        $services = $byKey['services']->value_json['items'] ?? [];

        $existingByKey = [];
        foreach (($generated['sections'] ?? []) as $sec) {
            $k = (string) ($sec['section_key'] ?? '');
            if ($k !== '' && !isset($existingByKey[$k])) {
                $existingByKey[$k] = $sec;
            }
        }

        $fallback = $this->buildDeterministicFallback($project, $facts, $media, $omittedKeys);
        $fallbackByKey = [];
        foreach ($fallback['sections'] as $sec) {
            $fallbackByKey[$sec['section_key']] = $sec;
        }

        $orderedKeys = ['hero', 'highlights', 'about', 'offerings', 'gallery', 'hours_location', 'faq', 'contact'];
        $finalSections = [];

        foreach ($orderedKeys as $key) {
            $aiSec = $existingByKey[$key] ?? null;
            $fbSec = $fallbackByKey[$key] ?? null;

            if (!$aiSec && !$fbSec) {
                continue;
            }

            if ($aiSec && $fbSec) {
                $aiContent = is_array($aiSec['content'] ?? null) ? $aiSec['content'] : [];
                // Normalize hero.body -> hero.subheading
                if ($key === 'hero' && !empty($aiContent['body']) && empty($aiContent['subheading'])) {
                    $aiContent['subheading'] = $aiContent['body'];
                    unset($aiContent['body']);
                }
                $mergedContent = array_merge($fbSec['content'], array_filter(
                    $aiContent,
                    fn ($v) => $v !== null && $v !== '' && $v !== []
                ));

                // Never allow AI to drop verified contact fields or verified price-list items
                if ($key === 'offerings' && $services !== [] && count($mergedContent['items'] ?? []) < count($services)) {
                    $mergedContent['items'] = $services;
                }
                if ($key === 'contact') {
                    if ($phone !== '' && empty($mergedContent['phone'])) $mergedContent['phone'] = $phone;
                    if ($whatsapp !== '' && empty($mergedContent['whatsapp'])) $mergedContent['whatsapp'] = $whatsapp;
                    if ($email !== '' && empty($mergedContent['email'])) $mergedContent['email'] = $email;
                    if ($address !== '' && empty($mergedContent['address'])) $mergedContent['address'] = $address;
                    if ($hours !== '' && empty($mergedContent['hours'])) $mergedContent['hours'] = $hours;
                }
                if ($key === 'hours_location') {
                    if ($address !== '' && empty($mergedContent['address'])) $mergedContent['address'] = $address;
                    if ($hours !== '' && empty($mergedContent['hours'])) $mergedContent['hours'] = $hours;
                    if ($serviceMode !== '' && empty($mergedContent['service_mode'])) $mergedContent['service_mode'] = $serviceMode;
                    if ($mapsUrl !== '' && empty($mergedContent['maps_url'])) $mergedContent['maps_url'] = $mapsUrl;
                }

                $finalSections[] = [
                    'section_key' => $key,
                    'title' => (string) ($aiSec['title'] ?? $fbSec['title']),
                    'cited_fact_ids' => !empty($aiSec['cited_fact_ids']) ? $aiSec['cited_fact_ids'] : $fbSec['cited_fact_ids'],
                    'content' => $mergedContent,
                ];
            } else {
                $finalSections[] = $aiSec ?? $fbSec;
            }
        }

        $brandMeta = array_merge($fallback['brand_meta'], array_filter(
            is_array($generated['brand_meta'] ?? null) ? $generated['brand_meta'] : [],
            fn ($v) => $v !== null && $v !== ''
        ));

        return [
            'brand_meta' => $brandMeta,
            'sections' => $finalSections,
        ];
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
        $tagline = $byKey['tagline']->display_value ?? '';
        $phone = $byKey['phone']->display_value ?? '';
        $whatsapp = $byKey['whatsapp']->display_value ?? '';
        $email = $byKey['email']->display_value ?? '';
        $address = $byKey['address']->display_value ?? '';
        $hours = $byKey['hours']->display_value ?? '';
        $serviceMode = $byKey['service_mode']->display_value ?? '';
        $mapsUrl = $byKey['google_maps_url']->display_value ?? '';
        $services = $byKey['services']->value_json['items'] ?? [];

        $locationDisplay = trim(implode(', ', array_filter([$city, $address && $address !== $city ? $address : null])));
        $quickFacts = array_values(array_filter([
            $category !== '' ? ['label' => 'Specialty', 'value' => $category] : null,
            $serviceMode !== '' ? ['label' => 'Format', 'value' => $serviceMode] : null,
            $hours !== '' ? ['label' => 'Hours', 'value' => $hours] : null,
            $locationDisplay !== '' ? ['label' => 'Location', 'value' => $locationDisplay] : null,
            $phone !== '' ? ['label' => 'Direct Line', 'value' => $phone] : null,
        ]));

        $sections = [];

        // 1. Hero
        $sections[] = [
            'section_key' => 'hero',
            'title' => 'Overview',
            'cited_fact_ids' => array_values(array_filter([
                $byKey['business_name']->id ?? null,
                $byKey['category']->id ?? null,
                $byKey['city']->id ?? null,
                $byKey['hours']->id ?? null,
            ])),
            'content' => [
                'eyebrow' => trim(implode(' · ', array_filter([$category ?: null, $city ?: null, $serviceMode ?: null]))),
                'heading' => $name,
                'subheading' => $tagline ?: ($description ?: trim("{$name}" . ($locationDisplay ? " serving {$locationDisplay}." : '.'))),
                'cta_label' => 'Send an Inquiry',
                'cta_href' => '#section-contact',
                'secondary_cta_label' => $services !== [] ? 'Explore Services' : ($phone !== '' ? 'Call ' . $phone : 'Contact Details'),
                'secondary_cta_href' => $services !== [] ? '#section-offerings' : ($phone !== '' ? 'tel:' . preg_replace('/\s+/', '', $phone) : '#section-contact'),
                'quick_facts' => array_slice($quickFacts, 0, 4),
            ],
        ];

        // 2. Contrast Highlights Band (when >=2 verified facts exist)
        $highlightItems = [];
        if ($category !== '') {
            $highlightItems[] = ['label' => 'Focus', 'value' => $category, 'detail' => 'Verified core specialty'];
        }
        if ($hours !== '' && !in_array('hours', $omittedKeys, true)) {
            $highlightItems[] = ['label' => 'Availability', 'value' => $hours, 'detail' => 'Confirmed operating schedule'];
        }
        if ($serviceMode !== '') {
            $highlightItems[] = ['label' => 'Delivery', 'value' => $serviceMode, 'detail' => 'Confirmed service format'];
        } elseif ($locationDisplay !== '' && !in_array('address', $omittedKeys, true)) {
            $highlightItems[] = ['label' => 'Location', 'value' => $city ?: $address, 'detail' => $address ?: 'Verified service area'];
        }
        if ($phone !== '' || $email !== '') {
            $highlightItems[] = [
                'label' => 'Direct Contact',
                'value' => $phone ?: $email,
                'detail' => $email && $phone ? $email : 'Direct owner channel',
            ];
        }

        if (count($highlightItems) >= 2) {
            $sections[] = [
                'section_key' => 'highlights',
                'title' => 'At a Glance',
                'cited_fact_ids' => array_values(array_filter([
                    $byKey['category']->id ?? null,
                    $byKey['hours']->id ?? null,
                    $byKey['service_mode']->id ?? null,
                    $byKey['phone']->id ?? null,
                ])),
                'content' => [
                    'heading' => 'Verified Details at a Glance',
                    'items' => array_slice($highlightItems, 0, 4),
                ],
            ];
        }

        // 3. About
        if (($description !== '' || $category !== '') && !in_array('description', $omittedKeys, true)) {
            $keyPoints = array_values(array_filter([
                $category !== '' ? "Focused on {$category}" : null,
                $serviceMode !== '' ? "Operates {$serviceMode}" : null,
                $locationDisplay !== '' ? "Based in {$locationDisplay}" : null,
                $hours !== '' ? "Hours: {$hours}" : null,
            ]));

            $sections[] = [
                'section_key' => 'about',
                'title' => 'About',
                'cited_fact_ids' => array_values(array_filter([
                    $byKey['description']->id ?? null,
                    $byKey['category']->id ?? null,
                    $byKey['city']->id ?? null,
                ])),
                'content' => [
                    'eyebrow' => 'Who We Are',
                    'heading' => 'About ' . $name,
                    'lead_statement' => $tagline ?: ($category !== '' ? "{$name} — {$category}" . ($city ? " in {$city}." : '.') : $name),
                    'body' => $description !== '' ? $description : "{$name} serves clients" . ($locationDisplay ? " from {$locationDisplay}." : '.'),
                    'key_points' => $keyPoints,
                ],
            ];
        }

        // 4. Offerings / Services (from price list OR explicit category/services)
        $offeringItems = $services;
        if ($offeringItems === [] && $category !== '' && !in_array('services', $omittedKeys, true)) {
            $offeringItems = [
                [
                    'name' => $category,
                    'price' => '',
                    'description' => $description !== '' ? $description : "Inquire directly with {$name} for scope and availability.",
                ],
            ];
        }
        if ($offeringItems !== [] && !in_array('services', $omittedKeys, true)) {
            $sections[] = [
                'section_key' => 'offerings',
                'title' => 'Services',
                'cited_fact_ids' => array_values(array_filter([
                    $byKey['services']->id ?? null,
                    $byKey['category']->id ?? null,
                ])),
                'content' => [
                    'eyebrow' => 'What We Offer',
                    'heading' => 'Services & Offerings',
                    'intro' => 'Every service listed below comes directly from verified business records. Reach out for custom quotes or availability.',
                    'items' => $offeringItems,
                ],
            ];
        }

        // 5. Gallery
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

        // 6. Hours & Location
        if (($address !== '' || $city !== '' || $hours !== '' || $mapsUrl !== '' || $serviceMode !== '')
            && !(in_array('address', $omittedKeys, true) && in_array('hours', $omittedKeys, true))) {
            $sections[] = [
                'section_key' => 'hours_location',
                'title' => 'Hours & Location',
                'cited_fact_ids' => array_values(array_filter([
                    $byKey['address']->id ?? null,
                    $byKey['city']->id ?? null,
                    $byKey['hours']->id ?? null,
                    $byKey['service_mode']->id ?? null,
                    $byKey['google_maps_url']->id ?? null,
                ])),
                'content' => [
                    'heading' => 'Availability & Location',
                    'address' => $locationDisplay,
                    'city' => $city,
                    'hours' => $hours,
                    'service_mode' => $serviceMode,
                    'maps_url' => $mapsUrl,
                ],
            ];
        }

        // 7. Grounded FAQ (strictly derived from verified facts — zero invented policies)
        $faqs = [];
        if ($offeringItems !== []) {
            $names = implode(', ', array_map(fn ($i) => $i['name'], array_slice($offeringItems, 0, 5)));
            $faqs[] = [
                'q' => "What services does {$name} offer?",
                'a' => "{$name} offers {$names}. Use the inquiry form below to discuss your requirements directly.",
            ];
        }
        if ($hours !== '' && !in_array('hours', $omittedKeys, true)) {
            $faqs[] = [
                'q' => 'What are your operating hours?',
                'a' => "Confirmed hours: {$hours}.",
            ];
        }
        if ($locationDisplay !== '' || $serviceMode !== '') {
            $faqs[] = [
                'q' => "Where is {$name} located and how do you work?",
                'a' => trim(implode(' ', array_filter([
                    $locationDisplay !== '' ? "Based in {$locationDisplay}." : null,
                    $serviceMode !== '' ? "Service format: {$serviceMode}." : null,
                ]))),
            ];
        }
        if ($phone !== '' || $email !== '' || $whatsapp !== '') {
            $channels = array_values(array_filter([
                $phone !== '' ? "phone at {$phone}" : null,
                $whatsapp !== '' ? "WhatsApp at {$whatsapp}" : null,
                $email !== '' ? "email at {$email}" : null,
            ]));
            $faqs[] = [
                'q' => "How can I reach {$name} directly?",
                'a' => 'You can reach us via ' . implode(', ', $channels) . ', or send a message using the inquiry form on this page.',
            ];
        }

        if (count($faqs) >= 2) {
            $sections[] = [
                'section_key' => 'faq',
                'title' => 'FAQ',
                'cited_fact_ids' => array_values(array_filter([
                    $byKey['services']->id ?? null,
                    $byKey['hours']->id ?? null,
                    $byKey['address']->id ?? null,
                    $byKey['phone']->id ?? null,
                ])),
                'content' => [
                    'heading' => 'Common Questions',
                    'faqs' => $faqs,
                ],
            ];
        }

        // 8. Contact
        $sections[] = [
            'section_key' => 'contact',
            'title' => 'Contact',
            'cited_fact_ids' => array_values(array_filter([
                $byKey['phone']->id ?? null,
                $byKey['whatsapp']->id ?? null,
                $byKey['email']->id ?? null,
                $byKey['address']->id ?? null,
                $byKey['social_links']->id ?? null,
            ])),
            'content' => [
                'heading' => 'Get in Touch',
                'intro' => "Send an inquiry to {$name} or reach out directly using our verified contact channels.",
                'phone' => $phone,
                'whatsapp' => $whatsapp,
                'email' => $email,
                'address' => $locationDisplay,
                'hours' => $hours,
            ],
        ];

        return [
            'brand_meta' => [
                'business_name' => $name,
                'category' => $category,
                'tagline' => $tagline ?: ($category !== '' ? "{$category}" . ($city ? " · {$city}" : '') : ''),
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
        $slug = \Illuminate\Support\Str::slug($base) ?: 'business-site';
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
