<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $projects = Project::query()
            ->withCount(['sources', 'facts', 'conflicts' => fn ($q) => $q->where('status', 'unresolved'), 'sections', 'inquiries'])
            ->latest()
            ->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'uuid' => $p->uuid,
                'slug' => $p->slug,
                'business_name' => $p->displayTitle(),
                'city' => $p->city,
                'status' => $p->status,
                'theme' => $p->theme,
                'sources_count' => $p->sources_count,
                'facts_count' => $p->facts_count,
                'unresolved_conflicts_count' => $p->conflicts_count,
                'sections_count' => $p->sections_count,
                'inquiries_count' => $p->inquiries_count,
                'published_at' => $p->published_at?->toIso8601String(),
                'updated_at' => $p->updated_at?->diffForHumans(),
                'public_url' => $p->status === 'published' && $p->slug ? route('sites.show', $p->slug) : null,
            ]);

        return Inertia::render('Home', [
            'projects' => $projects,
        ]);
    }
}
