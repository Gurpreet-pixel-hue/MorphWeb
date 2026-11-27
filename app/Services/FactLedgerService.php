<?php

namespace App\Services;

use App\Models\BusinessFact;
use App\Models\BusinessSource;
use App\Models\Project;

class FactLedgerService
{
    /**
     * @var array<string, string>
     */
    public const FACT_LABELS = [
        'business_name' => 'Business Name',
        'category' => 'Category',
        'tagline' => 'Tagline',
        'description' => 'Business Description',
        'phone' => 'Phone Number',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email Address',
        'address' => 'Street Address',
        'city' => 'City',
        'hours' => 'Opening Hours',
        'service_mode' => 'Service Mode',
        'founded_year' => 'Founded Year',
        'services' => 'Services & Price List',
        'google_maps_url' => 'Google Maps Link',
        'social_links' => 'Social Profiles',
    ];

    /**
     * Comparable scalar keys where disagreements across sources must be surfaced to the owner.
     *
     * @var array<int, string>
     */
    protected const CONFLICT_KEYS = [
        'business_name',
        'phone',
        'whatsapp',
        'email',
        'address',
        'hours',
        'founded_year',
    ];

    /**
     * Rebuilds automated facts, detects cross-source conflicts (Edge Case 2),
     * and generates Golden-Rule verification questions for missing essential facts.
     */
    public function rebuildLedger(Project $project): void
    {
        // Preserve manually verified/edited facts and already-resolved/omitted items
        $manualFacts = $project->facts()
            ->where('source_label', 'Owner Verified')
            ->get()
            ->keyBy('fact_key');

        $project->facts()->where('source_label', '!=', 'Owner Verified')->delete();

        $observations = $this->collectObservations($project);

        // Group scalar observations by fact_key to check agreement vs conflict
        foreach (self::FACT_LABELS as $key => $label) {
            if ($key === 'services') {
                $this->storeMergedServices($project, $observations['services'] ?? []);
                continue;
            }
            if ($key === 'social_links') {
                $this->storeSocialLinksFact($project);
                continue;
            }

            $entries = $observations[$key] ?? [];
            if ($entries === []) {
                continue;
            }

            // If owner already verified/resolved this key, keep owner truth and mark any conflict resolved
            if ($manualFacts->has($key)) {
                continue;
            }

            // Deduplicate by normalized value
            $grouped = [];
            foreach ($entries as $entry) {
                $norm = $this->normalizeForComparison($key, (string) $entry['value']);
                if ($norm === '') {
                    continue;
                }
                if (!isset($grouped[$norm])) {
                    $grouped[$norm] = $entry;
                }
            }

            if ($grouped === []) {
                continue;
            }

            if (count($grouped) === 1 || !in_array($key, self::CONFLICT_KEYS, true)) {
                $best = reset($grouped);
                $project->facts()->create([
                    'fact_key' => $key,
                    'label' => $label,
                    'value_json' => ['value' => $best['value']],
                    'display_value' => (string) $best['value'],
                    'source_id' => $best['source_id'],
                    'source_label' => $best['source_label'],
                    'source_url' => $best['source_url'],
                    'confidence' => $best['confidence'],
                    'verification_status' => 'verified',
                ]);
            } else {
                // Edge Case 2: Sources disagree! Store facts as 'conflicted' and create/update FactConflict
                $candidates = [];
                foreach ($grouped as $entry) {
                    $project->facts()->create([
                        'fact_key' => $key,
                        'label' => $label,
                        'value_json' => ['value' => $entry['value']],
                        'display_value' => (string) $entry['value'],
                        'source_id' => $entry['source_id'],
                        'source_label' => $entry['source_label'],
                        'source_url' => $entry['source_url'],
                        'confidence' => $entry['confidence'],
                        'verification_status' => 'conflicted',
                    ]);
                    $candidates[] = [
                        'value' => $entry['value'],
                        'display_value' => (string) $entry['value'],
                        'source_id' => $entry['source_id'],
                        'source_label' => $entry['source_label'],
                        'source_url' => $entry['source_url'],
                    ];
                }

                $existingConflict = $project->conflicts()
                    ->where('fact_key', $key)
                    ->where('status', 'unresolved')
                    ->first();

                if ($existingConflict) {
                    $existingConflict->update(['candidates_json' => $candidates]);
                } else {
                    $project->conflicts()->create([
                        'fact_key' => $key,
                        'label' => $label,
                        'candidates_json' => $candidates,
                        'status' => 'unresolved',
                    ]);
                }
            }
        }

        $this->refreshVerificationQuestions($project);
        $this->syncProjectStatus($project);
    }

    public function syncProjectStatus(Project $project): string
    {
        if ($project->status === 'published') {
            return 'published';
        }

        $hasMultipleUnselected = $project->candidates()->count() > 1
            && !$project->candidates()->where('is_selected', true)->exists();
        $hasUnresolvedConflicts = $project->conflicts()->where('status', 'unresolved')->exists();
        $hasPendingQuestions = $project->questions()->where('status', 'pending')->exists();
        $hasBlockedUnhandled = $project->sources()
            ->where('scrape_status', 'blocked_by_platform')
            ->exists();

        $nextStatus = ($hasMultipleUnselected || $hasUnresolvedConflicts || $hasPendingQuestions || $hasBlockedUnhandled)
            ? 'needs_verification'
            : 'ready';

        $project->update(['status' => $nextStatus]);

        return $nextStatus;
    }

    public function normalizeForComparison(string $factKey, string $value): string
    {
        $clean = trim($value);
        if ($clean === '') {
            return '';
        }

        if (in_array($factKey, ['phone', 'whatsapp'], true)) {
            $digits = preg_replace('/\D+/', '', $clean) ?? '';
            // Compare last 10 digits when country codes differ (+91 vs 0 vs 10-digit)
            if (strlen($digits) >= 10) {
                return substr($digits, -10);
            }

            return $digits;
        }

        if ($factKey === 'email') {
            return strtolower($clean);
        }

        if ($factKey === 'business_name') {
            return strtolower(preg_replace('/[^a-z0-9]+/i', '', $clean) ?? '');
        }

        return strtolower(preg_replace('/\s+/', ' ', $clean) ?? '');
    }

    /**
     * @return array<string, array<int, array{value: mixed, source_id: ?int, source_label: string, source_url: ?string, confidence: float}>>
     */
    protected function collectObservations(Project $project): array
    {
        $obs = [];

        $add = function (string $key, mixed $value, ?int $sourceId, string $sourceLabel, ?string $sourceUrl, float $confidence) use (&$obs): void {
            if ($key === 'services') {
                if (is_array($value) && $value !== []) {
                    $obs['services'][] = [
                        'value' => $value,
                        'source_id' => $sourceId,
                        'source_label' => $sourceLabel,
                        'source_url' => $sourceUrl,
                        'confidence' => $confidence,
                    ];
                }

                return;
            }

            $str = is_string($value) ? trim($value) : '';
            if ($str === '') {
                return;
            }

            $obs[$key][] = [
                'value' => $str,
                'source_id' => $sourceId,
                'source_label' => $sourceLabel,
                'source_url' => $sourceUrl,
                'confidence' => $confidence,
            ];
        };

        if (trim((string) $project->business_name) !== '') {
            $add('business_name', $project->business_name, null, 'Owner Input', null, 0.95);
        }
        if (trim((string) $project->city) !== '') {
            $add('city', $project->city, null, 'Owner Input', null, 0.95);
        }
        if (trim((string) $project->owner_notes) !== '') {
            $add('description', $project->owner_notes, null, 'Owner Notes', null, 0.95);
        }

        foreach ($project->sources()->get() as $source) {
            /** @var BusinessSource $source */
            $data = $source->extracted_data ?? [];
            if (!is_array($data)) {
                continue;
            }

            if ($source->type === 'google_business' && !empty($source->url)) {
                $add('google_maps_url', $source->url, $source->id, $source->label, $source->url, 0.95);
            }

            // Structured facts parsed from owner notes
            if ($source->type === 'owner_input' && is_array($data['parsed_facts'] ?? null)) {
                foreach (['business_name', 'category', 'tagline', 'phone', 'whatsapp', 'email', 'address', 'city', 'hours', 'service_mode', 'services'] as $k) {
                    if (!empty($data['parsed_facts'][$k])) {
                        $add($k, $data['parsed_facts'][$k], $source->id, 'Owner Notes', null, 0.95);
                    }
                }
            }

            // Scraped web/social HTML payload
            if (in_array($source->type, ['website_link', 'social_link', 'google_business'], true)) {
                if (is_array($data['parsed_facts'] ?? null)) {
                    foreach (['business_name', 'category', 'tagline', 'description', 'phone', 'whatsapp', 'email', 'address', 'city', 'hours', 'service_mode', 'services'] as $k) {
                        if (!empty($data['parsed_facts'][$k])) {
                            $add($k, $data['parsed_facts'][$k], $source->id, $source->label, $source->url, 0.86);
                        }
                    }
                }
                if (!empty($data['title']) && empty($project->business_name)) {
                    $add('business_name', $data['title'], $source->id, $source->label, $source->url, 0.70);
                }
                if (!empty($data['description'])) {
                    $add('description', $data['description'], $source->id, $source->label, $source->url, 0.80);
                }
                foreach (($data['phones'] ?? []) as $phone) {
                    $add('phone', $phone, $source->id, $source->label, $source->url, 0.85);
                }
                foreach (($data['emails'] ?? []) as $email) {
                    $add('email', $email, $source->id, $source->label, $source->url, 0.85);
                }
                foreach (($data['json_ld'] ?? []) as $ld) {
                    if (!is_array($ld)) {
                        continue;
                    }
                    $add('phone', $ld['telephone'] ?? '', $source->id, $source->label . ' (Schema)', $source->url, 0.90);
                    $add('email', $ld['email'] ?? '', $source->id, $source->label . ' (Schema)', $source->url, 0.90);
                    if (is_array($ld['address'] ?? null)) {
                        $addrParts = array_filter([
                            $ld['address']['streetAddress'] ?? null,
                            $ld['address']['addressLocality'] ?? null,
                            $ld['address']['addressRegion'] ?? null,
                            $ld['address']['postalCode'] ?? null,
                        ]);
                        $add('address', implode(', ', $addrParts), $source->id, $source->label . ' (Schema)', $source->url, 0.90);
                    }
                    if (!empty($ld['openingHours'])) {
                        $hours = is_array($ld['openingHours']) ? implode('; ', $ld['openingHours']) : (string) $ld['openingHours'];
                        $add('hours', $hours, $source->id, $source->label . ' (Schema)', $source->url, 0.88);
                    }
                }
                // Also inspect manual fallback facts extracted from pasted social bio
                if (is_array($data['manual_facts'] ?? null)) {
                    foreach ($data['manual_facts'] as $k => $v) {
                        $add((string) $k, $v, $source->id, $source->label . ' (Owner Bio)', $source->url, 0.95);
                    }
                }
            }

            // Uploaded files (PDF, CSV, images)
            if ($source->type === 'uploaded_file') {
                foreach (['business_name', 'category', 'description', 'phone', 'whatsapp', 'email', 'address', 'city', 'hours', 'services'] as $k) {
                    if (!empty($data[$k])) {
                        $add($k, $data[$k], $source->id, 'File: ' . ($source->original_filename ?: $source->label), null, 0.92);
                    }
                }
            }

            // Web search grounding
            if ($source->type === 'web_search') {
                $facts = $data['facts'] ?? [];
                $citationUrl = $data['citations'][0]['url'] ?? $source->url;
                if (is_array($facts)) {
                    foreach (array_keys(self::FACT_LABELS) as $k) {
                        if (!empty($facts[$k])) {
                            $add($k, $facts[$k], $source->id, 'Web Search', $citationUrl, 0.78);
                        }
                    }
                    foreach (($facts['observed_variants'] ?? []) as $variant) {
                        if (is_array($variant) && !empty($variant['fact_key']) && !empty($variant['value'])) {
                            $add(
                                (string) $variant['fact_key'],
                                (string) $variant['value'],
                                $source->id,
                                'Web Search Variant',
                                (string) ($variant['source_url'] ?? $citationUrl),
                                0.70
                            );
                        }
                    }
                }
            }
        }

        // Confirmed disambiguation candidate adds high-confidence name/address/category/phone
        $selectedCandidate = $project->candidates()->where('is_selected', true)->first();
        if ($selectedCandidate) {
            $add('business_name', $selectedCandidate->name, null, 'Confirmed Listing', $selectedCandidate->source_url, 0.96);
            $add('address', $selectedCandidate->address, null, 'Confirmed Listing', $selectedCandidate->source_url, 0.92);
            $add('category', $selectedCandidate->category, null, 'Confirmed Listing', $selectedCandidate->source_url, 0.90);
            $add('phone', $selectedCandidate->phone_snippet, null, 'Confirmed Listing', $selectedCandidate->source_url, 0.85);
        }

        return $obs;
    }

    /**
     * @param  array<int, array{value: mixed, source_id: ?int, source_label: string, source_url: ?string, confidence: float}>  $serviceBatches
     */
    protected function storeMergedServices(Project $project, array $serviceBatches): void
    {
        if ($serviceBatches === []) {
            return;
        }

        // Skip if owner manually replaced services
        if ($project->facts()->where('fact_key', 'services')->where('source_label', 'Owner Verified')->exists()) {
            return;
        }

        $merged = [];
        $sourceLabels = [];
        $firstSourceId = null;

        foreach ($serviceBatches as $batch) {
            $firstSourceId ??= $batch['source_id'];
            $sourceLabels[] = $batch['source_label'];
            foreach ((array) $batch['value'] as $item) {
                if (!is_array($item) || empty($item['name'])) {
                    continue;
                }
                $key = strtolower(trim((string) $item['name']));
                if (!isset($merged[$key])) {
                    $merged[$key] = [
                        'name' => trim((string) $item['name']),
                        'price' => trim((string) ($item['price'] ?? '')),
                        'description' => trim((string) ($item['description'] ?? '')),
                    ];
                } elseif ($merged[$key]['price'] === '' && !empty($item['price'])) {
                    $merged[$key]['price'] = trim((string) $item['price']);
                }
            }
        }

        if ($merged === []) {
            return;
        }

        $items = array_values($merged);
        $summary = implode(', ', array_map(
            fn (array $s) => $s['name'] . ($s['price'] !== '' ? " ({$s['price']})" : ''),
            array_slice($items, 0, 8)
        ));

        $project->facts()->create([
            'fact_key' => 'services',
            'label' => self::FACT_LABELS['services'],
            'value_json' => ['items' => $items],
            'display_value' => $summary . (count($items) > 8 ? ' +' . (count($items) - 8) . ' more' : ''),
            'source_id' => $firstSourceId,
            'source_label' => implode(' + ', array_unique($sourceLabels)),
            'source_url' => null,
            'confidence' => 0.90,
            'verification_status' => 'verified',
        ]);
    }

    protected function storeSocialLinksFact(Project $project): void
    {
        $links = $project->sources()
            ->whereIn('type', ['social_link', 'google_business', 'website_link'])
            ->whereNotNull('url')
            ->get()
            ->map(fn (BusinessSource $s) => [
                'platform' => $s->platform ?: 'website',
                'label' => $s->label,
                'url' => $s->url,
            ])
            ->values()
            ->all();

        if ($links === []) {
            return;
        }

        $project->facts()->create([
            'fact_key' => 'social_links',
            'label' => self::FACT_LABELS['social_links'],
            'value_json' => ['links' => $links],
            'display_value' => implode(' · ', array_map(fn ($l) => ucfirst(str_replace('_', ' ', $l['platform'])), $links)),
            'source_id' => null,
            'source_label' => 'Owner Links',
            'source_url' => null,
            'confidence' => 1.0,
            'verification_status' => 'verified',
        ]);
    }

    protected function refreshVerificationQuestions(Project $project): void
    {
        $essentialChecks = [
            'business_name' => [
                'question' => 'What is the exact public name of your business?',
                'reason' => 'No verified business name was found across your inputs yet.',
                'placeholder' => 'e.g. Bombay RoastHouse',
            ],
            'description' => [
                'question' => 'How would you describe what your business offers in 1–2 factual sentences?',
                'reason' => 'We never invent brand stories. Share a real summary or omit the About section.',
                'placeholder' => 'e.g. Specialty coffee roastery and all-day bakery in Bandra West since 2019.',
            ],
            'phone' => [
                'question' => 'What public phone number or WhatsApp should visitors use to reach you?',
                'reason' => 'No verified phone number was found (or you can choose to omit it and rely on the contact form).',
                'placeholder' => 'e.g. +91 98200 12345',
            ],
            'address' => [
                'question' => 'What street address or service area should appear on the website?',
                'reason' => 'No verified street address was confirmed across sources.',
                'placeholder' => 'e.g. 14 Chapel Road, Bandra West, Mumbai 400050',
            ],
            'hours' => [
                'question' => 'What are your opening hours?',
                'reason' => 'Opening hours were not explicitly confirmed; we will omit hours unless provided.',
                'placeholder' => 'e.g. Mon–Sun, 8:00 AM – 10:30 PM',
            ],
            'services' => [
                'question' => 'List your core services or products (with prices if applicable).',
                'reason' => 'No price list or service catalog was uploaded or extracted yet.',
                'placeholder' => 'e.g. Pour-Over Coffee - Rs. 240; Sourdough Loaf - Rs. 320',
            ],
        ];

        foreach ($essentialChecks as $factKey => $meta) {
            $hasVerifiedOrConflicted = $project->facts()
                ->where('fact_key', $factKey)
                ->whereIn('verification_status', ['verified', 'conflicted', 'omitted'])
                ->exists();

            // Phone is satisfied if whatsapp or email is verified too? Still useful to ask once unless answered/omitted.
            if ($factKey === 'phone' && !$hasVerifiedOrConflicted) {
                $hasAltContact = $project->facts()
                    ->whereIn('fact_key', ['whatsapp', 'email'])
                    ->where('verification_status', 'verified')
                    ->exists();
                if ($hasAltContact) {
                    $project->questions()->where('fact_key', 'phone')->where('status', 'pending')->delete();
                    continue;
                }
            }

            if ($hasVerifiedOrConflicted) {
                $project->questions()->where('fact_key', $factKey)->where('status', 'pending')->delete();
                continue;
            }

            $alreadyHandled = $project->questions()
                ->where('fact_key', $factKey)
                ->whereIn('status', ['answered', 'omitted'])
                ->exists();

            if ($alreadyHandled) {
                continue;
            }

            $project->questions()->firstOrCreate(
                ['fact_key' => $factKey, 'status' => 'pending'],
                [
                    'question' => $meta['question'],
                    'reason' => $meta['reason'],
                    'suggested_placeholder' => $meta['placeholder'],
                ]
            );
        }
    }
}
