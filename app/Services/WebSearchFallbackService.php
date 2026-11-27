<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WebSearchFallbackService
{
    public function __construct(protected LinkScraperService $scraper)
    {
    }

    /**
     * Performs a lightweight public web search via DuckDuckGo HTML & OpenStreetMap Nominatim
     * so business discovery still has real grounded snippets if Gemini's google_search tool hits free-tier quota.
     *
     * @return array<int, array{title: string, url: string, snippet: string}>
     */
    public function search(string $query, int $limit = 6): array
    {
        $results = [];

        // 1. DuckDuckGo HTML search
        try {
            $resp = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                ])
                ->asForm()
                ->post('https://html.duckduckgo.com/html/', ['q' => $query]);

            if ($resp->successful()) {
                $html = (string) $resp->body();
                libxml_use_internal_errors(true);
                $dom = new \DOMDocument();
                $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
                libxml_clear_errors();
                $xpath = new \DOMXPath($dom);

                foreach ($xpath->query('//div[contains(@class,"result")]') ?: [] as $node) {
                    $linkNode = $xpath->query('.//a[contains(@class,"result__a")]', $node)?->item(0);
                    $snippetNode = $xpath->query('.//*[contains(@class,"result__snippet")]', $node)?->item(0);
                    if (!$linkNode) {
                        continue;
                    }
                    $href = trim((string) $linkNode->attributes?->getNamedItem('href')?->nodeValue);
                    $url = $this->unwrapDuckDuckGoUrl($href);
                    $title = trim((string) $linkNode->textContent);
                    $snippet = trim((string) ($snippetNode?->textContent ?? ''));

                    if ($url !== '' && $title !== '') {
                        $results[] = [
                            'title' => $title,
                            'url' => $url,
                            'snippet' => $snippet,
                        ];
                    }
                    if (count($results) >= $limit) {
                        break;
                    }
                }
            }
        } catch (\Throwable) {
            // Silently continue to Nominatim fallback
        }

        // 2. OpenStreetMap Nominatim for physical address/place disambiguation
        try {
            $osm = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'MorphWeb-WebsiteBuilder/1.0 (https://github.com/Gurpreet-pixel-hue/MorphWeb)',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'extratags' => 1,
                    'limit' => 5,
                ]);

            if ($osm->successful() && is_array($osm->json())) {
                foreach ($osm->json() as $place) {
                    if (!is_array($place) || empty($place['display_name'])) {
                        continue;
                    }
                    $extra = $place['extratags'] ?? [];
                    $parts = array_filter([
                        !empty($place['type']) ? 'Category: ' . str_replace('_', ' ', (string) $place['type']) : null,
                        'Address: ' . $place['display_name'],
                        !empty($extra['phone']) ? 'Phone: ' . $extra['phone'] : null,
                        !empty($extra['website']) ? 'Website: ' . $extra['website'] : null,
                        !empty($extra['opening_hours']) ? 'Hours: ' . $extra['opening_hours'] : null,
                    ]);

                    $results[] = [
                        'title' => (string) ($place['name'] ?: strtok((string) $place['display_name'], ',')),
                        'url' => 'https://www.openstreetmap.org/' . ($place['osm_type'] ?? 'node') . '/' . ($place['osm_id'] ?? ''),
                        'snippet' => implode(' | ', $parts),
                    ];
                }
            }
        } catch (\Throwable) {
            // Ignore
        }

        return array_slice($results, 0, $limit + 3);
    }

    protected function unwrapDuckDuckGoUrl(string $href): string
    {
        if (str_contains($href, 'uddg=')) {
            $query = parse_url($href, PHP_URL_QUERY);
            if (is_string($query)) {
                parse_str($query, $params);
                if (!empty($params['uddg']) && is_string($params['uddg'])) {
                    return $params['uddg'];
                }
            }
        }

        return str_starts_with($href, '//') ? 'https:' . $href : $href;
    }
}
