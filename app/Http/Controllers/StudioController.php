<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\SectionRevision;
use App\Models\SiteSection;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudioController extends Controller
{
    public function show(Project $project): Response
    {
        $project->load([
            'sections.revisions',
            'facts' => fn ($q) => $q->where('verification_status', 'verified'),
            'sources',
            'inquiries',
        ]);

        return Inertia::render('Projects/Studio', [
            'project' => $project,
            'publicUrl' => $project->slug ? route('sites.show', $project->slug) : null,
        ]);
    }

    public function updateSection(Request $request, Project $project, SiteSection $section): RedirectResponse
    {
        abort_unless($section->project_id === $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'is_visible' => ['required', 'boolean'],
            'content_json' => ['required', 'array'],
        ]);

        DB::transaction(function () use ($section, $validated): void {
            $nextVersion = $section->version + 1;
            $section->update([
                'title' => $validated['title'],
                'is_visible' => $validated['is_visible'],
                'content_json' => $validated['content_json'],
                'version' => $nextVersion,
            ]);

            $section->revisions()->create([
                'version' => $nextVersion,
                'content_json' => $validated['content_json'],
                'instruction' => 'Manual edit in studio',
                'change_source' => 'manual_edit',
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Saved changes to '{$section->title}'.");
    }

    public function regenerateSection(
        Request $request,
        Project $project,
        SiteSection $section,
        WebsiteGeneratorService $generator,
    ): RedirectResponse {
        abort_unless($section->project_id === $project->id, 404);

        $validated = $request->validate([
            'instruction' => ['required', 'string', 'max:600'],
        ]);

        $generator->regenerateSection($section, $validated['instruction']);

        return back()->with('success', "Regenerated '{$section->title}' from your verified facts.");
    }

    public function regenerateAll(Project $project, WebsiteGeneratorService $generator): RedirectResponse
    {
        $generator->generateWebsite($project);

        return back()->with('success', 'Rebuilt all website sections from your Verified Fact Ledger.');
    }

    public function rollbackRevision(
        Project $project,
        SiteSection $section,
        SectionRevision $revision,
    ): RedirectResponse {
        abort_unless($section->project_id === $project->id && $revision->site_section_id === $section->id, 404);

        DB::transaction(function () use ($section, $revision): void {
            $nextVersion = $section->version + 1;
            $section->update([
                'content_json' => $revision->content_json,
                'version' => $nextVersion,
            ]);

            $section->revisions()->create([
                'version' => $nextVersion,
                'content_json' => $revision->content_json,
                'instruction' => "Rolled back to v{$revision->version}",
                'change_source' => 'rollback',
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Restored '{$section->title}' to revision v{$revision->version}.");
    }

    public function reorderSections(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer'],
            'order.*.sort_order' => ['required', 'integer', 'min:1'],
            'order.*.is_visible' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($project, $validated): void {
            foreach ($validated['order'] as $row) {
                $project->sections()
                    ->where('id', $row['id'])
                    ->update([
                        'sort_order' => $row['sort_order'],
                        'is_visible' => $row['is_visible'],
                    ]);
            }
        });

        return back()->with('success', 'Updated section layout.');
    }

    public function updateSettings(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:atelier-blush,botanical-linen,monograph-ink'],
            'slug' => [
                'nullable',
                'string',
                'max:80',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('projects', 'slug')->ignore($project->id),
            ],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:260'],
        ]);

        $meta = is_array($project->brand_meta) ? $project->brand_meta : [];
        if (array_key_exists('seo_title', $validated)) {
            $meta['seo_title'] = $validated['seo_title'];
        }
        if (array_key_exists('seo_description', $validated)) {
            $meta['seo_description'] = $validated['seo_description'];
        }

        $project->update([
            'theme' => $validated['theme'],
            'slug' => !empty($validated['slug']) ? Str::slug($validated['slug']) : $project->slug,
            'brand_meta' => $meta,
        ]);

        return back()->with('success', 'Updated site theme and metadata.');
    }

    public function publish(Request $request, Project $project, WebsiteGeneratorService $generator): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => [
                'nullable',
                'string',
                'max:80',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('projects', 'slug')->ignore($project->id),
            ],
        ]);

        $slug = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : ($project->slug ?: $generator->uniqueSlug($project->displayTitle(), $project->id));

        $project->update([
            'slug' => $slug,
            'status' => 'published',
            'published_at' => now(),
        ]);

        return back()->with('success', 'Website published at ' . route('sites.show', $slug));
    }

    public function unpublish(Project $project): RedirectResponse
    {
        $project->update([
            'status' => 'ready',
            'published_at' => null,
        ]);

        return back()->with('success', 'Website unpublished. Public URL is now offline.');
    }
}
