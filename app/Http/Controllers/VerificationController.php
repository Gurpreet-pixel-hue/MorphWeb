<?php

namespace App\Http\Controllers;

use App\Models\BusinessFact;
use App\Models\BusinessSource;
use App\Models\DisambiguationCandidate;
use App\Models\FactConflict;
use App\Models\Project;
use App\Models\VerificationQuestion;
use App\Services\BusinessResearchService;
use App\Services\FactLedgerService;
use App\Services\FileExtractionService;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function show(Project $project, FactLedgerService $ledger): Response
    {
        $ledger->syncProjectStatus($project);

        $project->load([
            'sources' => fn ($q) => $q->orderBy('id'),
            'candidates' => fn ($q) => $q->orderByDesc('confidence'),
            'facts' => fn ($q) => $q->orderBy('fact_key')->orderByDesc('confidence'),
            'conflicts' => fn ($q) => $q->orderByRaw("CASE WHEN status = 'unresolved' THEN 0 ELSE 1 END"),
            'questions' => fn ($q) => $q->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END"),
        ]);

        return Inertia::render('Projects/Verify', [
            'project' => $project,
            'factLabels' => FactLedgerService::FACT_LABELS,
        ]);
    }

    public function disambiguate(
        Request $request,
        Project $project,
        BusinessResearchService $research,
        FactLedgerService $ledger,
    ): RedirectResponse {
        $validated = $request->validate([
            'mode' => ['required', 'in:select,none'],
            'candidate_id' => ['nullable', 'integer', 'exists:disambiguation_candidates,id'],
        ]);

        $project->candidates()->update(['is_selected' => false]);

        if ($validated['mode'] === 'select' && !empty($validated['candidate_id'])) {
            /** @var DisambiguationCandidate $candidate */
            $candidate = $project->candidates()->findOrFail($validated['candidate_id']);
            $candidate->update(['is_selected' => true]);

            if (empty($project->business_name)) {
                $project->update(['business_name' => $candidate->name]);
            }

            $research->runDeepResearch($project, $candidate);
            $ledger->rebuildLedger($project);

            return back()->with('success', "Confirmed '{$candidate->name}' and updated verified web facts.");
        }

        // User indicated none of the web matches are theirs
        $project->candidates()->delete();
        $project->sources()->where('type', 'web_search')->delete();
        $ledger->rebuildLedger($project);

        return back()->with('success', 'Cleared ambiguous web matches. Relying strictly on your uploaded files and verified links.');
    }

    public function sourceFallback(
        Request $request,
        Project $project,
        BusinessSource $source,
        FileExtractionService $fileExtractor,
        FactLedgerService $ledger,
    ): RedirectResponse {
        abort_unless($source->project_id === $project->id, 404);

        $validated = $request->validate([
            'mode' => ['required', 'in:paste_bio,upload_screenshot,keep_link_only'],
            'bio_text' => ['nullable', 'string', 'max:4000'],
            'screenshot' => ['nullable', 'image', 'max:10240'],
        ]);

        if ($validated['mode'] === 'keep_link_only') {
            $source->update([
                'scrape_status' => 'manual_fallback',
                'scrape_note' => 'Preserved verified profile URL as outbound link without scraping private page content.',
            ]);
            $ledger->syncProjectStatus($project);

            return back()->with('success', "{$source->label} kept as a verified profile link.");
        }

        if ($validated['mode'] === 'paste_bio') {
            $bio = trim((string) ($validated['bio_text'] ?? ''));
            if ($bio === '') {
                return back()->withErrors(['bio_text' => 'Paste the bio or contact details from your profile, or choose Keep as Link Only.']);
            }

            $manualFacts = $fileExtractor->extractFromText($bio, $source->label);
            $data = is_array($source->extracted_data) ? $source->extracted_data : [];
            $data['manual_facts'] = $manualFacts;

            $source->update([
                'raw_content' => $bio,
                'extracted_data' => $data,
                'scrape_status' => 'manual_fallback',
                'scrape_note' => 'Facts extracted from owner-pasted profile text.',
            ]);
            $ledger->rebuildLedger($project);

            return back()->with('success', "Extracted facts from your pasted {$source->label} details.");
        }

        // upload_screenshot
        if (!$request->hasFile('screenshot')) {
            return back()->withErrors(['screenshot' => 'Select a screenshot image to extract details.']);
        }

        $file = $request->file('screenshot');
        $path = $file->store("projects/{$project->uuid}", 'public');
        $screenshotSource = $project->sources()->create([
            'type' => 'uploaded_file',
            'platform' => 'image',
            'label' => $source->label . ' Screenshot',
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_role' => 'document',
            'scrape_status' => 'pending',
        ]);
        $fileExtractor->extractFromSource($screenshotSource);

        $source->update([
            'scrape_status' => 'manual_fallback',
            'scrape_note' => 'Replaced blocked scrape with uploaded profile screenshot.',
        ]);
        $ledger->rebuildLedger($project);

        return back()->with('success', 'Processed screenshot and refreshed your Verified Fact Ledger.');
    }

    public function resolveConflict(
        Request $request,
        Project $project,
        FactConflict $conflict,
        FactLedgerService $ledger,
    ): RedirectResponse {
        abort_unless($conflict->project_id === $project->id, 404);

        $validated = $request->validate([
            'resolution_mode' => ['required', 'in:pick,keep_both,custom'],
            'chosen_value' => ['nullable', 'string', 'max:2000'],
            'secondary_value' => ['nullable', 'string', 'max:2000'],
        ]);

        $chosen = trim((string) ($validated['chosen_value'] ?? ''));
        if ($chosen === '') {
            return back()->withErrors(['chosen_value' => 'Select or enter the correct value before resolving.']);
        }

        $project->facts()
            ->where('fact_key', $conflict->fact_key)
            ->delete();

        $project->facts()->create([
            'fact_key' => $conflict->fact_key,
            'label' => $conflict->label,
            'value_json' => ['value' => $chosen],
            'display_value' => $chosen,
            'source_id' => null,
            'source_label' => 'Owner Verified',
            'source_url' => null,
            'confidence' => 1.0,
            'verification_status' => 'verified',
        ]);

        if ($validated['resolution_mode'] === 'keep_both' && !empty(trim((string) ($validated['secondary_value'] ?? '')))) {
            $sec = trim((string) $validated['secondary_value']);
            $altKey = $conflict->fact_key === 'phone' ? 'whatsapp' : ($conflict->fact_key . '_secondary');
            $project->facts()->updateOrCreate(
                ['fact_key' => $altKey],
                [
                    'label' => 'Secondary ' . $conflict->label,
                    'value_json' => ['value' => $sec],
                    'display_value' => $sec,
                    'source_label' => 'Owner Verified',
                    'confidence' => 1.0,
                    'verification_status' => 'verified',
                ]
            );
        }

        $conflict->update([
            'status' => 'resolved',
            'resolved_value_json' => [
                'primary' => $chosen,
                'secondary' => $validated['secondary_value'] ?? null,
                'mode' => $validated['resolution_mode'],
            ],
            'resolution_note' => 'Resolved by business owner.',
        ]);

        $ledger->syncProjectStatus($project);

        return back()->with('success', "Resolved {$conflict->label} conflict.");
    }

    public function answerQuestion(
        Request $request,
        Project $project,
        VerificationQuestion $question,
        FactLedgerService $ledger,
    ): RedirectResponse {
        abort_unless($question->project_id === $project->id, 404);

        $validated = $request->validate([
            'action' => ['required', 'in:answer,omit'],
            'answer_text' => ['nullable', 'string', 'max:3000'],
        ]);

        if ($validated['action'] === 'omit') {
            $question->update([
                'status' => 'omitted',
                'answer_text' => null,
            ]);
            $project->facts()->where('fact_key', $question->fact_key)->delete();
            $ledger->syncProjectStatus($project);

            return back()->with('success', "Marked '{$question->fact_key}' as omitted — it will not be invented or displayed.");
        }

        $answer = trim((string) ($validated['answer_text'] ?? ''));
        if ($answer === '') {
            return back()->withErrors(['answer_text' => 'Enter a verified answer or choose Omit from website.']);
        }

        if ($question->fact_key === 'services') {
            $items = $this->parseServicesText($answer);
            $project->facts()->updateOrCreate(
                ['fact_key' => 'services'],
                [
                    'label' => FactLedgerService::FACT_LABELS['services'],
                    'value_json' => ['items' => $items],
                    'display_value' => $answer,
                    'source_label' => 'Owner Verified',
                    'confidence' => 1.0,
                    'verification_status' => 'verified',
                ]
            );
        } else {
            if ($question->fact_key === 'business_name') {
                $project->update(['business_name' => $answer]);
            }
            $project->facts()->updateOrCreate(
                ['fact_key' => $question->fact_key],
                [
                    'label' => FactLedgerService::FACT_LABELS[$question->fact_key] ?? ucfirst($question->fact_key),
                    'value_json' => ['value' => $answer],
                    'display_value' => $answer,
                    'source_label' => 'Owner Verified',
                    'confidence' => 1.0,
                    'verification_status' => 'verified',
                ]
            );
        }

        $question->update([
            'status' => 'answered',
            'answer_text' => $answer,
        ]);

        $ledger->syncProjectStatus($project);

        return back()->with('success', 'Saved verified detail.');
    }

    public function upsertFact(
        Request $request,
        Project $project,
        FactLedgerService $ledger,
    ): RedirectResponse {
        $validated = $request->validate([
            'fact_key' => ['required', 'string', 'max:64'],
            'display_value' => ['required', 'string', 'max:3000'],
        ]);

        $key = $validated['fact_key'];
        $value = trim($validated['display_value']);

        if ($key === 'services') {
            $valueJson = ['items' => $this->parseServicesText($value)];
        } else {
            $valueJson = ['value' => $value];
        }

        if ($key === 'business_name') {
            $project->update(['business_name' => $value]);
        }

        $project->facts()->updateOrCreate(
            ['fact_key' => $key],
            [
                'label' => FactLedgerService::FACT_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key)),
                'value_json' => $valueJson,
                'display_value' => $value,
                'source_label' => 'Owner Verified',
                'confidence' => 1.0,
                'verification_status' => 'verified',
            ]
        );

        $project->questions()->where('fact_key', $key)->update([
            'status' => 'answered',
            'answer_text' => $value,
        ]);

        $ledger->syncProjectStatus($project);

        return back()->with('success', 'Updated Verified Fact Ledger.');
    }

    public function deleteFact(Project $project, BusinessFact $fact, FactLedgerService $ledger): RedirectResponse
    {
        abort_unless($fact->project_id === $project->id, 404);
        $fact->delete();
        $ledger->syncProjectStatus($project);

        return back()->with('success', 'Fact removed from ledger.');
    }

    public function generate(
        Request $request,
        Project $project,
        WebsiteGeneratorService $generator,
    ): RedirectResponse {
        $hasDisambiguationBlocker = $project->candidates()->count() > 1
            && !$project->candidates()->where('is_selected', true)->exists();

        if ($hasDisambiguationBlocker) {
            return back()->with('error', 'Select which business listing is yours (or clear web matches) before generating.');
        }

        if ($project->conflicts()->where('status', 'unresolved')->exists()) {
            return back()->with('error', 'Resolve the disagreeing facts before generating your website.');
        }

        // If the user clicks Generate while pending questions remain and confirms omission, mark them omitted cleanly
        if ($request->boolean('omit_pending')) {
            $project->questions()->where('status', 'pending')->update(['status' => 'omitted']);
            $project->sources()->where('scrape_status', 'blocked_by_platform')->update([
                'scrape_status' => 'manual_fallback',
                'scrape_note' => 'Kept as verified outbound profile link.',
            ]);
        }

        $generator->generateWebsite($project);

        return redirect()
            ->route('projects.studio', $project)
            ->with('success', 'Website built strictly from your Verified Fact Ledger.');
    }

    /**
     * @return array<int, array{name: string, price: string, description: string}>
     */
    protected function parseServicesText(string $input): array
    {
        $entries = preg_split('/[\r\n;]+/', $input) ?: [];
        $items = [];
        foreach ($entries as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if (preg_match('/^(.+?)\s*(?:-|–|:|\|)\s*((?:Rs\.?|₹|\$|INR|USD)?\s*\d[\d,]*(?:\.\d+)?.*)$/iu', $entry, $m)) {
                $items[] = [
                    'name' => trim($m[1]),
                    'price' => trim($m[2]),
                    'description' => '',
                ];
            } else {
                $items[] = [
                    'name' => $entry,
                    'price' => '',
                    'description' => '',
                ];
            }
        }

        return $items;
    }
}
