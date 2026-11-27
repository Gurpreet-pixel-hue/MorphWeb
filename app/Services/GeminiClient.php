<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.gemini.api_key', '')) !== '';
    }

    /**
     * Execute a request against the Gemini Interactions API (v1beta/interactions)
     * with automatic transient retry and model cascade fallback.
     *
     * @param  string|array<int, array<string, mixed>>  $input
     * @param  array<int, array<string, mixed>>  $tools
     * @param  array<string, mixed>|null  $jsonSchema
     * @return array{text: string, json: array<string, mixed>|null, citations: array<int, array{title: string, url: string}>, model: string, raw: array<string, mixed>}
     */
    public function createInteraction(
        string|array $input,
        ?string $systemInstruction = null,
        array $tools = [],
        ?array $jsonSchema = null,
        ?string $preferredModel = null,
    ): array {
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        if ($apiKey === '') {
            throw new GeminiException('GEMINI_API_KEY is not configured in .env.', 401, 'missing_api_key');
        }

        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $revision = (string) config('services.gemini.api_revision', '2026-05-20');

        $models = array_values(array_unique(array_filter([
            $preferredModel ?: config('services.gemini.model', 'gemini-3.1-flash-lite'),
            'gemini-3.1-flash-lite',
            'gemini-4-hydrogen',
            'gemini-3.5-flash-lite',
        ])));

        $lastException = null;

        foreach ($models as $model) {
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $payload = [
                    'model' => $model,
                    'input' => $input,
                ];

                if ($systemInstruction !== null && trim($systemInstruction) !== '') {
                    $payload['system_instruction'] = $systemInstruction;
                }

                if ($tools !== []) {
                    $payload['tools'] = $tools;
                }

                if ($jsonSchema !== null) {
                    $payload['response_format'] = [
                        'type' => 'text',
                        'mime_type' => 'application/json',
                        'schema' => $jsonSchema,
                    ];
                }

                try {
                    $response = Http::timeout(60)
                        ->withHeaders([
                            'x-goog-api-key' => $apiKey,
                            'Content-Type' => 'application/json',
                            'Api-Revision' => $revision,
                        ])
                        ->post("{$baseUrl}/interactions", $payload);
                } catch (\Throwable $e) {
                    $lastException = new GeminiException('Network error contacting Gemini API: ' . $e->getMessage(), 503, 'network_error');
                    if ($attempt === 0) {
                        usleep(400000);
                        continue;
                    }
                    break;
                }

                $status = $response->status();
                $body = $response->json() ?? [];

                if ($response->successful()) {
                    return $this->parseResponse($body, $model);
                }

                $errorMessage = $body['error']['message'] ?? ('Gemini API error (HTTP ' . $status . ')');
                $errorCode = $body['error']['code'] ?? null;
                $lastException = new GeminiException($errorMessage, $status, is_string($errorCode) ? $errorCode : null);

                Log::warning('Gemini API request failed', [
                    'model' => $model,
                    'status' => $status,
                    'error_code' => $errorCode,
                    'attempt' => $attempt + 1,
                ]);

                if ($status === 503 && $attempt === 0) {
                    usleep(500000);
                    continue;
                }

                // On 429 or repeated 503, try next fallback model if available.
                if (in_array($status, [429, 503], true)) {
                    break;
                }

                throw $lastException;
            }
        }

        throw $lastException ?? new GeminiException('Gemini API request failed across all configured models.', 503, 'unavailable');
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{text: string, json: array<string, mixed>|null, citations: array<int, array{title: string, url: string}>, model: string, raw: array<string, mixed>}
     */
    protected function parseResponse(array $body, string $model): array
    {
        $textParts = [];
        $citations = [];

        // Interactions REST API returns steps[] (or outputs[] in some previews)
        $steps = $body['steps'] ?? [];
        if (is_array($steps)) {
            foreach ($steps as $step) {
                if (!is_array($step)) {
                    continue;
                }
                $type = $step['type'] ?? '';
                if ($type === 'model_output') {
                    foreach (($step['content'] ?? []) as $part) {
                        if (!is_array($part)) {
                            continue;
                        }
                        if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                            $textParts[] = (string) $part['text'];
                        }
                        foreach (($part['annotations'] ?? []) as $ann) {
                            if (is_array($ann) && !empty($ann['url'])) {
                                $citations[] = [
                                    'title' => (string) ($ann['title'] ?? $ann['url']),
                                    'url' => (string) $ann['url'],
                                ];
                            }
                        }
                    }
                } elseif ($type === 'google_search_result') {
                    foreach (($step['result'] ?? []) as $item) {
                        if (is_array($item) && !empty($item['url'])) {
                            $citations[] = [
                                'title' => (string) ($item['title'] ?? $item['url']),
                                'url' => (string) $item['url'],
                            ];
                        }
                    }
                }
            }
        }

        if ($textParts === [] && isset($body['outputs']) && is_array($body['outputs'])) {
            foreach ($body['outputs'] as $out) {
                if (is_array($out) && ($out['type'] ?? '') === 'text' && isset($out['text'])) {
                    $textParts[] = (string) $out['text'];
                }
            }
        }

        $text = trim(implode("\n", $textParts));
        $decodedJson = $this->decodeJsonSafely($text);

        // Deduplicate citations by URL
        $uniqueCitations = [];
        foreach ($citations as $citation) {
            $uniqueCitations[$citation['url']] = $citation;
        }

        return [
            'text' => $text,
            'json' => $decodedJson,
            'citations' => array_values($uniqueCitations),
            'model' => $model,
            'raw' => $body,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeJsonSafely(string $text): ?array
    {
        if ($text === '') {
            return null;
        }

        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text)) ?? trim($text);
        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $clean, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
