<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\BusinessResearchService;
use App\Services\FactLedgerService;
use App\Services\FileExtractionService;
use App\Services\LinkScraperService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Projects/Create');
    }

    public function store(
        Request $request,
        LinkScraperService $scraper,
        FileExtractionService $fileExtractor,
        BusinessResearchService $research,
        FactLedgerService $ledger,
    ): RedirectResponse {
        $validated = $request->validate([
            'business_name' => ['nullable', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:120'],
            'google_business_url' => ['nullable', 'url', 'max:1000'],
            'website_url' => ['nullable', 'url', 'max:1000'],
            'social_links' => ['nullable', 'array', 'max:8'],
            'social_links.*' => ['nullable', 'url', 'max:1000'],
            'owner_notes' => ['nullable', 'string', 'max:4000'],
            'theme' => ['nullable', 'in:atelier-blush,botanical-linen,monograph-ink'],
            'files' => ['nullable', 'array', 'max:12'],
            'files.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,webp,csv,txt'],
            'file_roles' => ['nullable', 'array'],
            'file_roles.*' => ['nullable', 'in:logo,hero,gallery,price_list,document'],
        ]);

        $socialLinks = array_values(array_filter(array_map('trim', $validated['social_links'] ?? [])));
        $uploadedFiles = $request->file('files', []);

        $hasAnyInput = !empty(trim((string) ($validated['business_name'] ?? '')))
            || !empty(trim((string) ($validated['google_business_url'] ?? '')))
            || !empty(trim((string) ($validated['website_url'] ?? '')))
            || !empty(trim((string) ($validated['owner_notes'] ?? '')))
            || $socialLinks !== []
            || !empty($uploadedFiles);

        if (!$hasAnyInput) {
            return back()
                ->withErrors(['business_name' => 'Provide at least a business name, a link, notes, or an uploaded file to begin.'])
                ->withInput();
        }

        $project = Project::create([
            'uuid' => (string) Str::uuid(),
            'business_name' => trim((string) ($validated['business_name'] ?? '')) ?: null,
            'city' => trim((string) ($validated['city'] ?? '')) ?: null,
            'owner_notes' => trim((string) ($validated['owner_notes'] ?? '')) ?: null,
            'status' => 'researching',
            'theme' => $validated['theme'] ?? 'atelier-blush',
        ]);

        // 0. Parse owner_notes into structured facts so phone/hours/services inside notes are extracted
        if (!empty($project->owner_notes)) {
            $parsedNotes = $fileExtractor->extractFromText($project->owner_notes, 'Owner Notes');
            $project->sources()->create([
                'type' => 'owner_input',
                'platform' => 'notes',
                'label' => 'Owner Notes',
                'scrape_status' => 'fetched',
                'scrape_note' => 'Extracted structured facts from owner notes.',
                'raw_content' => $project->owner_notes,
                'extracted_data' => ['parsed_facts' => $parsedNotes],
            ]);
        }

        // 1. Google Business URL
        if (!empty($validated['google_business_url'])) {
            $src = $project->sources()->create([
                'type' => 'google_business',
                'platform' => 'google_maps',
                'label' => 'Google Business Listing',
                'url' => trim($validated['google_business_url']),
                'scrape_status' => 'pending',
            ]);
            $scraper->scrapeSource($src);
            $this->enrichScrapedSource($src, $fileExtractor);
        }

        // 2. Existing website URL
        if (!empty($validated['website_url'])) {
            $src = $project->sources()->create([
                'type' => 'website_link',
                'platform' => 'website',
                'label' => 'Existing Website',
                'url' => trim($validated['website_url']),
                'scrape_status' => 'pending',
            ]);
            $scraper->scrapeSource($src);
            $this->enrichScrapedSource($src, $fileExtractor);
        }

        // 3. Social Links
        foreach ($socialLinks as $url) {
            $platform = $scraper->detectPlatform($url, 'social_link');
            $src = $project->sources()->create([
                'type' => 'social_link',
                'platform' => $platform,
                'label' => ucfirst($platform) . ' Profile',
                'url' => $url,
                'scrape_status' => 'pending',
            ]);
            $scraper->scrapeSource($src);
            $this->enrichScrapedSource($src, $fileExtractor);
        }

        // 4. Uploaded Files (PDF, CSV, price lists, photos)
        $roles = $validated['file_roles'] ?? [];
        foreach ($uploadedFiles as $idx => $file) {
            $role = $roles[$idx] ?? 'document';
            $storedPath = $file->store("projects/{$project->uuid}", 'public');
            $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');

            $src = $project->sources()->create([
                'type' => 'uploaded_file',
                'platform' => $mime === 'application/pdf' ? 'pdf' : (str_starts_with($mime, 'image/') ? 'image' : 'csv'),
                'label' => ucfirst(str_replace('_', ' ', $role)) . ': ' . $file->getClientOriginalName(),
                'file_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $mime,
                'file_role' => $role,
                'scrape_status' => 'pending',
            ]);
            $fileExtractor->extractFromSource($src);
        }

        // 5. Web Discovery & Disambiguation (Edge Case 1)
        $discovery = $research->discoverCandidates($project);
        if (!$discovery['ambiguous']) {
            $research->runDeepResearch($project, $discovery['auto_selected']);
        }

        // 6. Consolidate Facts, Detect Disagreements (Edge Case 2), & Missing Fact Questions
        $ledger->rebuildLedger($project);

        return redirect()
            ->route('projects.verify', $project)
            ->with('success', 'Sources analyzed. Review verified facts and resolve any open checks before generating your site.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Storage::disk('public')->deleteDirectory("projects/{$project->uuid}");
        $project->delete();

        return redirect()
            ->route('home')
            ->with('success', 'Project removed.');
    }

    protected function enrichScrapedSource(\App\Models\BusinessSource $source, FileExtractionService $fileExtractor): void
    {
        if ($source->scrape_status !== 'fetched' || empty(trim((string) $source->raw_content))) {
            return;
        }

        $parsed = $fileExtractor->extractFromText((string) $source->raw_content, $source->label);
        if ($parsed !== []) {
            $data = is_array($source->extracted_data) ? $source->extracted_data : [];
            $data['parsed_facts'] = $parsed;
            $source->update(['extracted_data' => $data]);
        }
    }
}
