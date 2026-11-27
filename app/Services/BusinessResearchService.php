<?php

namespace App\Services;

use App\Models\BusinessSource;
use App\Models\DisambiguationCandidate;
use App\Models\Project;

class BusinessResearchService
{
    public function __construct(
        protected GeminiClient $gemini,
        protected WebSearchFallbackService $webSearch,
    ) {
    }

    /**
     * Step A (Edge Case 1): Discover matching businesses and check for same-name ambiguity.
     *
     * @return array{ambiguous: bool, candidates_count: int, auto_selected: ?DisambiguationCandidate, note: string}
     */
    public function discoverCandidates(Project $project): array
    {
        $name = trim((string) $project->business_name);
        $city = trim((string) $project->city);
        $googleSource = $project->sources()->where('type', 'google_business')->first();

        if ($name === '' && !$googleSource) {
            return [
                'ambiguous' => false,
                'candidates_count' => 0,
                'auto_selected' => null,
                'note' => 'No business name or Google Business URL provided for web search.',
            ];
        }

        $project->candidates()->delete();

        $query = trim(implode(' ', array_filter([$name, $city, $googleSource?->url])));
        $candidates = [];

        if ($this->gemini->isConfigured()) {
            $candidates = $this->discoverViaGeminiSearch($name, $city, $googleSource?->url);
        }

        if ($candidates === []) {
            $rawHits = $this->webSearch->search($query, 6);
            if ($rawHits !== [] && $this->gemini->isConfigured()) {
                $candidates = $this->structureCandidatesFromSnippets($name, $city, $rawHits);
            } elseif ($rawHits !== []) {
                $candidates = array_map(fn (array $hit) => [
                    'name' => $hit['title'],
                    'address' => $city ?: '',
                    'category' => '',
                    'phone_snippet' => '',
                    'summary' => $hit['snippet'],
                    'source_url' => $hit['url'],
                    'confidence' => 0.65,
                ], array_slice($rawHits, 0, 5));
            }
        }

        $created = [];
        foreach (array_slice($candidates, 0, 5) as $cand) {
            $candName = trim((string) ($cand['name'] ?? ''));
            if ($candName === '') {
                continue;
            }
            $created[] = $project->candidates()->create([
                'name' => $candName,
                'address' => ($cand['address'] ?? '') !== '' ? (string) $cand['address'] : null,
                'category' => ($cand['category'] ?? '') !== '' ? (string) $cand['category'] : null,
                'phone_snippet' => ($cand['phone_snippet'] ?? '') !== '' ? (string) $cand['phone_snippet'] : null,
                'summary' => ($cand['summary'] ?? '') !== '' ? (string) $cand['summary'] : null,
                'source_url' => ($cand['source_url'] ?? '') !== '' ? (string) $cand['source_url'] : null,
                'confidence' => min(1.0, max(0.0, (float) ($cand['confidence'] ?? 0.6))),
                'is_selected' => false,
                'raw_payload' => $cand,
            ]);
        }

        if (count($created) === 1 && $created[0]->confidence >= 0.85) {
            $created[0]->update(['is_selected' => true]);

            return [
                'ambiguous' => false,
                'candidates_count' => 1,
                'auto_selected' => $created[0],
                'note' => 'Single high-confidence business match confirmed.',
            ];
        }

        if (count($created) > 1 || (count($created) === 1 && $created[0]->confidence < 0.85)) {
            return [
                'ambiguous' => true,
                'candidates_count' => count($created),
                'auto_selected' => null,
                'note' => count($created) > 1
                    ? 'Multiple matching businesses found. Please confirm which one belongs to you.'
                    : 'One possible web match found with moderate confidence. Please confirm before we import its details.',
            ];
        }

        return [
            'ambiguous' => false,
            'candidates_count' => 0,
            'auto_selected' => null,
            'note' => 'No distinct public web matches required disambiguation.',
        ];
    }

    /**
     * Step B: Deep grounded research for the confirmed business entity.
     */
    public function runDeepResearch(Project $project, ?DisambiguationCandidate $selectedCandidate = null): ?BusinessSource
    {
        $targetName = $selectedCandidate?->name ?: trim((string) $project->business_name);
        $targetAddress = $selectedCandidate?->address ?: trim((string) $project->city);

        if ($targetName === '') {
            return null;
        }

        $query = trim(implode(' ', array_filter([$targetName, $targetAddress])));
        $scrapedSnippets = $this->collectScrapedSourceSummaries($project);

        $extracted = [];
        $citations = [];
        $note = 'Web research completed.';

        if ($this->gemini->isConfigured()) {
            try {
                $res = $this->researchViaGeminiSearch($targetName, $targetAddress, $selectedCandidate?->source_url, $scrapedSnippets);
                $extracted = $res['data'];
                $citations = $res['citations'];
                $note = 'Grounded via Gemini Google Search.';
            } catch (GeminiException $e) {
                if (!$e->isQuotaOrTransient()) {
                    throw $e;
                }
                // Fallback to PHP public search + Gemini structured extraction
                $hits = $this->webSearch->search($query, 6);
                if ($hits !== []) {
                    $extracted = $this->extractFromWebSnippets($targetName, $targetAddress, $hits, $scrapedSnippets);
                    $citations = array_map(fn (array $h) => ['title' => $h['title'], 'url' => $h['url']], $hits);
                    $note = 'Grounded via web search results and Gemini synthesis.';
                }
            }
        } else {
            $hits = $this->webSearch->search($query, 5);
            if ($hits !== []) {
                $citations = array_map(fn (array $h) => ['title' => $h['title'], 'url' => $h['url']], $hits);
                $extracted = [
                    'description' => $hits[0]['snippet'] ?? '',
                ];
                $note = 'Collected public search snippets (Gemini API key not configured).';
            }
        }

        // Remove older web_search source for clean re-runs
        $project->sources()->where('type', 'web_search')->delete();

        $primaryUrl = $citations[0]['url'] ?? $selectedCandidate?->source_url;

        return $project->sources()->create([
            'type' => 'web_search',
            'platform' => 'web',
            'label' => 'Web Search Grounding (' . $targetName . ')',
            'url' => $primaryUrl,
            'scrape_status' => 'fetched',
            'scrape_note' => $note,
            'raw_content' => json_encode($citations, JSON_UNESCAPED_SLASHES),
            'extracted_data' => [
                'facts' => $extracted,
                'citations' => $citations,
                'selected_candidate' => $selectedCandidate?->only(['id', 'name', 'address', 'source_url']),
            ],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function discoverViaGeminiSearch(string $name, string $city, ?string $googleUrl): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'candidates' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'address' => ['type' => 'string'],
                            'category' => ['type' => 'string'],
                            'phone_snippet' => ['type' => 'string'],
                            'summary' => ['type' => 'string'],
                            'source_url' => ['type' => 'string'],
                            'confidence' => ['type' => 'number'],
                        ],
                        'required' => ['name'],
                    ],
                ],
            ],
            'required' => ['candidates'],
        ];

        $prompt = "Search for businesses matching: Name='{$name}'"
            . ($city !== '' ? ", City/Area='{$city}'" : '')
            . ($googleUrl ? ", Google Business URL='{$googleUrl}'" : '')
            . '. If multiple distinct businesses share this name or are in nearby areas, list up to 5 distinct candidates with their exact address, category, partial/public phone, brief factual summary, source_url, and confidence (0.0 to 1.0). Never merge different businesses into one.';

        try {
            $resp = $this->gemini->createInteraction(
                input: $prompt,
                systemInstruction: 'Return only real businesses found in search results. Never invent addresses or phone numbers.',
                tools: [['type' => 'google_search']],
                jsonSchema: $schema,
            );

            return is_array($resp['json']['candidates'] ?? null) ? $resp['json']['candidates'] : [];
        } catch (GeminiException $e) {
            if ($e->isQuotaOrTransient()) {
                return [];
            }
            throw $e;
        }
    }

    /**
     * @param  array<int, array{title: string, url: string, snippet: string}>  $hits
     * @return array<int, array<string, mixed>>
     */
    protected function structureCandidatesFromSnippets(string $name, string $city, array $hits): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'candidates' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'address' => ['type' => 'string'],
                            'category' => ['type' => 'string'],
                            'phone_snippet' => ['type' => 'string'],
                            'summary' => ['type' => 'string'],
                            'source_url' => ['type' => 'string'],
                            'confidence' => ['type' => 'number'],
                        ],
                        'required' => ['name'],
                    ],
                ],
            ],
            'required' => ['candidates'],
        ];

        $encodedHits = json_encode($hits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        try {
            $resp = $this->gemini->createInteraction(
                input: "Target business: {$name} ({$city}).\nFrom ONLY these real search results, group distinct matching businesses (up to 5). Do not invent missing details.\n\nSearch Results:\n{$encodedHits}",
                systemInstruction: 'Extract only businesses evidenced in the search snippets. Keep distinct branches/businesses separate.',
                jsonSchema: $schema,
            );

            return is_array($resp['json']['candidates'] ?? null) ? $resp['json']['candidates'] : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array{data: array<string, mixed>, citations: array<int, array{title: string, url: string}>}
     */
    protected function researchViaGeminiSearch(string $name, string $address, ?string $candidateUrl, string $scrapedContext): array
    {
        $schema = $this->factResearchSchema();

        $prompt = "Search and verify factual details for the specific business: '{$name}'"
            . ($address !== '' ? " located at/in '{$address}'" : '')
            . ($candidateUrl ? " (reference URL: {$candidateUrl})" : '')
            . ".\n\nAlready scraped context from owner-supplied URLs:\n{$scrapedContext}\n\n"
            . 'Return ONLY facts directly observed in search results or provided context. Leave any unverified field as empty string or empty array. If you observe conflicting phone numbers or addresses across sources, list them inside observed_variants.';

        $resp = $this->gemini->createInteraction(
            input: $prompt,
            systemInstruction: 'Golden Rule: Never invent facts. Only output facts grounded in real search results or supplied snippets.',
            tools: [['type' => 'google_search']],
            jsonSchema: $schema,
        );

        return [
            'data' => $resp['json'] ?? [],
            'citations' => $resp['citations'],
        ];
    }

    /**
     * @param  array<int, array{title: string, url: string, snippet: string}>  $hits
     * @return array<string, mixed>
     */
    protected function extractFromWebSnippets(string $name, string $address, array $hits, string $scrapedContext): array
    {
        $schema = $this->factResearchSchema();
        $encodedHits = json_encode($hits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        try {
            $resp = $this->gemini->createInteraction(
                input: "Business: {$name} ({$address}).\nExtract ONLY explicitly evidenced facts from these search results and scraped pages. Leave unknown fields empty.\n\nSearch snippets:\n{$encodedHits}\n\nScraped pages:\n{$scrapedContext}",
                systemInstruction: 'Golden Rule: Never invent or guess facts not explicitly present in the provided search results.',
                jsonSchema: $schema,
            );

            return $resp['json'] ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    protected function collectScrapedSourceSummaries(Project $project): string
    {
        $lines = [];
        foreach ($project->sources()->where('scrape_status', 'fetched')->get() as $src) {
            if ($src->type === 'web_search') {
                continue;
            }
            $lines[] = "- [{$src->label}] ({$src->url}): " . json_encode($src->extracted_data, JSON_UNESCAPED_SLASHES);
        }

        return $lines === [] ? 'None yet.' : mb_substr(implode("\n", $lines), 0, 10000);
    }

    /**
     * @return array<string, mixed>
     */
    protected function factResearchSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'business_name' => ['type' => 'string'],
                'category' => ['type' => 'string'],
                'tagline' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'phone' => ['type' => 'string'],
                'whatsapp' => ['type' => 'string'],
                'email' => ['type' => 'string'],
                'address' => ['type' => 'string'],
                'city' => ['type' => 'string'],
                'hours' => ['type' => 'string'],
                'founded_year' => ['type' => 'string'],
                'google_maps_url' => ['type' => 'string'],
                'services' => [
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
                'observed_variants' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'fact_key' => ['type' => 'string'],
                            'value' => ['type' => 'string'],
                            'source_url' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
