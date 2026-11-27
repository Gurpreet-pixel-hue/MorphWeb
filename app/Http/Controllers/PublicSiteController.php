<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicSiteController extends Controller
{
    public function show(string $slug): Response
    {
        $project = Project::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with([
                'sections' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order'),
                'facts' => fn ($q) => $q->where('verification_status', 'verified'),
            ])
            ->first();

        if (!$project) {
            return response()->view('sites.not-found', ['slug' => $slug], 404);
        }

        $factsByKey = $project->facts->keyBy('fact_key');

        $jsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $project->brand_meta['business_name'] ?? $project->displayTitle(),
            'description' => $project->brand_meta['seo_description'] ?? ($factsByKey['description']->display_value ?? null),
            'telephone' => $factsByKey['phone']->display_value ?? null,
            'email' => $factsByKey['email']->display_value ?? null,
            'address' => $factsByKey['address']->display_value ?? null,
            'openingHours' => $factsByKey['hours']->display_value ?? null,
            'url' => route('sites.show', $project->slug),
        ]);

        return response()->view('sites.show', [
            'project' => $project,
            'sections' => $project->sections,
            'factsByKey' => $factsByKey,
            'jsonLd' => $jsonLd,
        ]);
    }

    public function storeInquiry(Request $request, string $slug): RedirectResponse
    {
        $project = Project::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:120'],
            'visitor_contact' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $project->inquiries()->create($validated);

        return redirect()
            ->to(route('sites.show', $slug) . '#contact')
            ->with('inquiry_sent', 'Your message has been sent to ' . $project->displayTitle() . '.');
    }
}
