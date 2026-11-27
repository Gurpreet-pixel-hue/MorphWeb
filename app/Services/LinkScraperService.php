<?php

namespace App\Services;

use App\Models\BusinessSource;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;

class LinkScraperService
{
    public function detectPlatform(string $url, ?string $hintType = null): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($hintType === 'google_business' || str_contains($host, 'maps.app.goo.gl') || str_contains($host, 'g.page') || (str_contains($host, 'google.') && str_contains(strtolower($url), 'maps'))) {
            return 'google_maps';
        }
        if (str_contains($host, 'instagram.com')) {
            return 'instagram';
        }
        if (str_contains($host, 'facebook.com') || str_contains($host, 'fb.com') || str_contains($host, 'fb.me')) {
            return 'facebook';
        }
        if (str_contains($host, 'linkedin.com')) {
            return 'linkedin';
        }
        if (str_contains($host, 'twitter.com') || str_contains($host, 'x.com')) {
            return 'x';
        }
        if (str_contains($host, 'youtube.com') || str_contains($host, 'youtu.be')) {
            return 'youtube';
        }
        if (str_contains($host, 'wa.me') || str_contains($host, 'whatsapp.com')) {
            return 'whatsapp';
        }

        return 'website';
    }

    public function isSafePublicUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        $resolved = @gethostbyname($host);
        if ($resolved !== $host && filter_var($resolved, FILTER_VALIDATE_IP)) {
            return filter_var($resolved, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }

    public function scrapeSource(BusinessSource $source): BusinessSource
    {
        $url = trim((string) $source->url);
        if ($url === '') {
            return $source;
        }

        $platform = $source->platform ?: $this->detectPlatform($url, $source->type);
        $source->platform = $platform;

        if (!$this->isSafePublicUrl($url)) {
            $source->scrape_status = 'failed';
            $source->scrape_note = 'Skipped unsafe or non-public URL.';
            $source->save();

            return $source;
        }

        try {
            $response = Http::timeout(10)
                ->withOptions(['allow_redirects' => ['track_redirects' => true, 'max' => 5]])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get($url);
        } catch (\Throwable $e) {
            if ($this->isKnownProtectedPlatform($platform)) {
                $source->scrape_status = 'blocked_by_platform';
                $source->scrape_note = ucfirst($platform) . ' blocked automated access (' . $e->getMessage() . '). Link is preserved; paste bio text or upload a screenshot if you want its details extracted.';
            } else {
                $source->scrape_status = 'failed';
                $source->scrape_note = 'Could not reach URL: ' . $e->getMessage();
            }
            $source->save();

            return $source;
        }

        $status = $response->status();
        $html = (string) $response->body();
        $effectiveUri = (string) ($response->effectiveUri() ?? $url);

        if ($this->detectBlock($status, $effectiveUri, $html, $platform)) {
            $source->scrape_status = 'blocked_by_platform';
            $source->scrape_note = sprintf(
                '%s blocked automated scraping (HTTP %d or login gate). We preserved the verified URL without inventing facts. Paste your bio/about text or upload a screenshot on the verification desk to extract details.',
                ucfirst(str_replace('_', ' ', $platform)),
                $status
            );
            $source->extracted_data = [
                'http_status' => $status,
                'effective_url' => $effectiveUri,
                'verified_link_only' => true,
            ];
            $source->save();

            return $source;
        }

        if ($status >= 400) {
            $source->scrape_status = 'failed';
            $source->scrape_note = "HTTP {$status} returned while reading {$url}.";
            $source->save();

            return $source;
        }

        $extracted = $this->parseHtmlContent($html, $effectiveUri);

        // Social sites often return HTTP 200 with an empty JS shell and zero metadata
        // ...or a shell titled only with the platform's own name (e.g. "Instagram") that would
        // otherwise be mistaken for the business name.
        $genericShellTitle = in_array(
            strtolower(trim((string) ($extracted['title'] ?? ''))),
            ['', 'instagram', 'facebook', 'linkedin', 'x', 'twitter', 'whatsapp', 'log in', 'login'],
            true
        );
        if ($this->isKnownProtectedPlatform($platform)
            && empty($extracted['description'])
            && empty($extracted['json_ld'])
            && ($genericShellTitle || empty($extracted['text_excerpt']))) {
            $source->scrape_status = 'blocked_by_platform';
            $source->scrape_note = ucfirst($platform) . ' returned a JavaScript-only login shell with no public metadata. Link is preserved; paste bio text or upload a screenshot to include its copy.';
            $source->extracted_data = $extracted;
            $source->save();

            return $source;
        }

        $source->scrape_status = 'fetched';
        $source->scrape_note = 'Fetched public page metadata successfully.';
        $source->raw_content = mb_substr($extracted['text_excerpt'] ?? '', 0, 12000);
        $source->extracted_data = $extracted;
        $source->save();

        return $source;
    }

    protected function isKnownProtectedPlatform(string $platform): bool
    {
        return in_array($platform, ['instagram', 'facebook', 'linkedin', 'x', 'whatsapp'], true);
    }

    protected function detectBlock(int $status, string $effectiveUri, string $html, string $platform): bool
    {
        if (in_array($status, [401, 403, 429, 999], true)) {
            return true;
        }

        // Social platforms answer bots with assorted 4xx codes (Facebook returns 400).
        // Only 404/410 mean the profile genuinely does not exist.
        if ($this->isKnownProtectedPlatform($platform) && $status >= 400 && $status < 500 && !in_array($status, [404, 410], true)) {
            return true;
        }

        $lowerUri = strtolower($effectiveUri);
        foreach (['/accounts/login', '/login', '/authwall', '/checkpoint', 'challenge'] as $gate) {
            if (str_contains($lowerUri, $gate)) {
                return true;
            }
        }

        $lowerHtml = strtolower(mb_substr($html, 0, 12000));
        $blockSignatures = [
            'log in to instagram',
            'login • instagram',
            'sign in to linkedin',
            'join linkedin',
            'you must log in to continue',
            'log into facebook',
            'just a moment...',
            'cf-browser-verification',
            'attention required! | cloudflare',
        ];

        foreach ($blockSignatures as $sig) {
            if (str_contains($lowerHtml, $sig)) {
                return true;
            }
        }

        if ($this->isKnownProtectedPlatform($platform) && trim(strip_tags($html)) === '') {
            return true;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function parseHtmlContent(string $html, string $url): array
    {
        $title = '';
        $description = '';
        $ogTitle = '';
        $ogDescription = '';
        $phones = [];
        $emails = [];
        $jsonLd = [];

        if (trim($html) === '') {
            return [
                'url' => $url,
                'title' => '',
                'description' => '',
                'phones' => [],
                'emails' => [],
                'json_ld' => [],
                'text_excerpt' => '',
            ];
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        $titleNodes = $xpath->query('//title');
        if ($titleNodes && $titleNodes->length > 0) {
            $title = trim((string) $titleNodes->item(0)?->textContent);
        }

        foreach ($xpath->query('//meta') ?: [] as $meta) {
            /** @var \DOMElement $meta */
            $name = strtolower($meta->getAttribute('name'));
            $prop = strtolower($meta->getAttribute('property'));
            $content = trim($meta->getAttribute('content'));
            if ($content === '') {
                continue;
            }
            if ($name === 'description' && $description === '') {
                $description = $content;
            }
            if ($prop === 'og:title' && $ogTitle === '') {
                $ogTitle = $content;
            }
            if ($prop === 'og:description' && $ogDescription === '') {
                $ogDescription = $content;
            }
        }

        foreach ($xpath->query('//script[@type="application/ld+json"]') ?: [] as $script) {
            $decoded = json_decode(trim((string) $script->textContent), true);
            if (is_array($decoded)) {
                $jsonLd[] = $decoded;
            }
        }

        foreach ($xpath->query('//a[@href]') ?: [] as $anchor) {
            /** @var \DOMElement $anchor */
            $href = trim($anchor->getAttribute('href'));
            if (stripos($href, 'tel:') === 0) {
                $phones[] = trim(substr($href, 4));
            } elseif (stripos($href, 'mailto:') === 0) {
                $email = trim(strtok(substr($href, 7), '?') ?: '');
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = strtolower($email);
                }
            }
        }

        // Strip script/style before extracting visible text
        foreach ($xpath->query('//script|//style|//noscript|//svg') ?: [] as $removeNode) {
            $removeNode->parentNode?->removeChild($removeNode);
        }

        $rawText = html_entity_decode((string) $dom->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleanText = trim(preg_replace('/\s+/', ' ', $rawText) ?? '');

        if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $cleanText, $emailMatches)) {
            foreach ($emailMatches[0] as $foundEmail) {
                if (filter_var($foundEmail, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = strtolower($foundEmail);
                }
            }
        }

        return [
            'url' => $url,
            'title' => $ogTitle ?: $title,
            'description' => $ogDescription ?: $description,
            'phones' => array_values(array_unique(array_filter($phones))),
            'emails' => array_values(array_unique(array_filter($emails))),
            'json_ld' => $jsonLd,
            'text_excerpt' => mb_substr($cleanText, 0, 8000),
        ];
    }
}
