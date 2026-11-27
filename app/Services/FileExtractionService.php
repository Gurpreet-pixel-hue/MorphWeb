<?php

namespace App\Services;

use App\Models\BusinessSource;
use Illuminate\Support\Facades\Storage;

class FileExtractionService
{
    public function __construct(protected GeminiClient $gemini)
    {
    }

    /**
     * Extracts factual business info & price-list items from an uploaded file (PDF, image, CSV, TXT).
     */
    public function extractFromSource(BusinessSource $source): BusinessSource
    {
        if (empty($source->file_path) || !Storage::disk('public')->exists($source->file_path)) {
            $source->scrape_status = 'failed';
            $source->scrape_note = 'Uploaded file was not found in storage.';
            $source->save();

            return $source;
        }

        $bytes = Storage::disk('public')->get($source->file_path);
        $mime = strtolower((string) ($source->mime_type ?: 'application/octet-stream'));
        $role = $source->file_role ?: 'document';

        // Plain text or CSV files can be read directly even before Gemini parsing
        if (in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'text/tab-separated-values'], true)
            || preg_match('/\.(csv|txt)$/i', (string) $source->original_filename)) {
            $source->raw_content = mb_substr($bytes, 0, 20000);
            if (!$this->gemini->isConfigured()) {
                $source->scrape_status = 'fetched';
                $source->scrape_note = 'Read plain-text/CSV file directly.';
                $source->extracted_data = $this->parseSimpleDelimitedText($bytes);
                $source->save();

                return $source;
            }
        }

        if (!$this->gemini->isConfigured()) {
            $source->scrape_status = 'fetched';
            $source->scrape_note = 'File stored for website media; Gemini API key not set so text extraction was skipped.';
            $source->extracted_data = ['file_role' => $role];
            $source->save();

            return $source;
        }

        try {
            if ($mime === 'application/pdf' || str_ends_with(strtolower((string) $source->original_filename), '.pdf')) {
                $extracted = $this->extractWithGemini(
                    [
                        [
                            'type' => 'document',
                            'data' => base64_encode($bytes),
                            'mime_type' => 'application/pdf',
                        ],
                        [
                            'type' => 'text',
                            'text' => $this->buildExtractionPrompt($source->original_filename ?? 'document.pdf', $role),
                        ],
                    ]
                );
            } elseif (str_starts_with($mime, 'image/')) {
                $extracted = $this->extractWithGemini(
                    [
                        [
                            'type' => 'image',
                            'data' => base64_encode($bytes),
                            'mime_type' => $mime,
                        ],
                        [
                            'type' => 'text',
                            'text' => $this->buildImagePrompt($source->original_filename ?? 'image', $role),
                        ],
                    ]
                );
            } else {
                $extracted = $this->extractWithGemini(
                    [
                        [
                            'type' => 'text',
                            'text' => $this->buildExtractionPrompt($source->original_filename ?? 'file.txt', $role) . "\n\nFile contents:\n" . mb_substr($bytes, 0, 15000),
                        ],
                    ]
                );
            }

            $source->extracted_data = $extracted;
            $source->scrape_status = 'fetched';
            $source->scrape_note = 'Extracted verified details via Gemini multimodal analysis.';
            $source->save();
        } catch (\Throwable $e) {
            $source->scrape_status = 'failed';
            $source->scrape_note = 'Could not extract file with Gemini: ' . $e->getMessage();
            $source->save();
        }

        return $source;
    }

    /**
     * Extracts structured facts from user-pasted text (for example a blocked Instagram bio).
     *
     * @return array<string, mixed>
     */
    public function extractFromText(string $text, string $contextLabel): array
    {
        if (!$this->gemini->isConfigured()) {
            return [
                'description' => trim($text),
                'facts' => [],
            ];
        }

        return $this->extractWithGemini([
            [
                'type' => 'text',
                'text' => "Source context: {$contextLabel}.\nExtract ONLY explicitly stated facts from the following owner-provided text. Never guess or invent missing fields.\n\nText:\n{$text}",
            ],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $input
     * @return array<string, mixed>
     */
    protected function extractWithGemini(array $input): array
    {
        $schema = [
            'type' => 'object',
            'properties' => [
                'business_name' => ['type' => 'string'],
                'category' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'phone' => ['type' => 'string'],
                'whatsapp' => ['type' => 'string'],
                'email' => ['type' => 'string'],
                'address' => ['type' => 'string'],
                'city' => ['type' => 'string'],
                'hours' => ['type' => 'string'],
                'photo_caption' => ['type' => 'string'],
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
            ],
        ];

        $result = $this->gemini->createInteraction(
            input: $input,
            systemInstruction: 'You are a strict factual extractor. Extract ONLY facts explicitly readable in the attached file or image. Leave fields as empty strings or empty arrays if not explicitly visible. Never invent prices, phone numbers, addresses, or business claims.',
            jsonSchema: $schema,
        );

        return $result['json'] ?? [];
    }

    protected function buildExtractionPrompt(string $filename, string $role): string
    {
        return "Analyze the uploaded file '{$filename}' (tagged as '{$role}'). Extract any explicitly stated business name, category, description, phone numbers, WhatsApp, email, address, city, opening hours, and every service/product item with its exact printed price. Leave unstated fields empty.";
    }

    protected function buildImagePrompt(string $filename, string $role): string
    {
        if (in_array($role, ['price_list', 'document'], true)) {
            return "Read all printed text, services, menu/rate-card items, prices, phone numbers, addresses, and hours visible in '{$filename}'. Also provide a concise factual photo_caption. Do not invent any unreadable prices or details.";
        }

        return "Inspect photo '{$filename}' (tagged as '{$role}'). Provide a short factual photo_caption describing only what is visibly shown (for alt text and gallery captioning). If any signage, phone number, address, or price list is clearly readable in the photo, extract those exact fields; otherwise leave them empty.";
    }

    /**
     * @return array<string, mixed>
     */
    protected function parseSimpleDelimitedText(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $services = [];
        foreach (array_slice($lines, 0, 60) as $idx => $line) {
            $cols = str_getcsv($line);
            if ($idx === 0 && isset($cols[0]) && preg_match('/^(item|service|product|name)$/i', trim($cols[0]))) {
                continue;
            }
            $name = trim((string) ($cols[0] ?? ''));
            if ($name === '') {
                continue;
            }
            $services[] = [
                'name' => $name,
                'price' => trim((string) ($cols[1] ?? '')),
                'description' => trim((string) ($cols[2] ?? '')),
            ];
        }

        return ['services' => $services];
    }
}
