<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class MorphWebWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_intake_edge_cases_studio_edit_regenerate_rollback_publish_and_inquiry(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://www.instagram.com/*' => Http::response('<html><title>Login • Instagram</title></html>', 403),
            'https://html.duckduckgo.com/*' => Http::response('', 200),
            'https://nominatim.openstreetmap.org/*' => Http::response([], 200),
        ]);

        $geminiMock = Mockery::mock(GeminiClient::class);
        $geminiMock->shouldReceive('isConfigured')->andReturn(true);

        // Sequence of Gemini interactions:
        // 1. FileExtractionService (CSV price list)
        // 2. BusinessResearchService::discoverCandidates (2 same-name candidates -> Edge Case 1)
        // 3. BusinessResearchService::runDeepResearch (after disambiguation, yields conflicting phone -> Edge Case 2)
        // 4. FileExtractionService::extractFromText (after blocked Instagram bio paste -> Edge Case 3)
        // 5. WebsiteGeneratorService::generateWebsite
        // 6. WebsiteGeneratorService::regenerateSection
        $geminiMock->shouldReceive('createInteraction')
            ->andReturn(
                [
                    'text' => '{}',
                    'json' => [
                        'business_name' => 'Aroma Studio',
                        'phone' => '+91 98200 11111',
                        'services' => [
                            ['name' => 'Soy Candle 200g', 'price' => 'Rs. 650', 'description' => 'Hand-poured soy wax'],
                        ],
                    ],
                    'citations' => [],
                    'model' => 'gemini-3.1-flash-lite',
                    'raw' => [],
                ],
                [
                    'text' => '{}',
                    'json' => [
                        'candidates' => [
                            [
                                'name' => 'Aroma Studio',
                                'address' => 'Koregaon Park, Pune',
                                'category' => 'Candle & Fragrance Workshop',
                                'phone_snippet' => '+91 98200 11111',
                                'summary' => 'Botanical candle studio in Koregaon Park.',
                                'source_url' => 'https://example.org/aroma-pune',
                                'confidence' => 0.72,
                            ],
                            [
                                'name' => 'Aroma Studio Salon',
                                'address' => 'Baner, Pune',
                                'category' => 'Hair Salon',
                                'phone_snippet' => '+91 98200 55555',
                                'summary' => 'Unisex hair salon in Baner.',
                                'source_url' => 'https://example.org/aroma-salon',
                                'confidence' => 0.65,
                            ],
                        ],
                    ],
                    'citations' => [],
                    'model' => 'gemini-3.1-flash-lite',
                    'raw' => [],
                ],
                [
                    'text' => '{}',
                    'json' => [
                        'business_name' => 'Aroma Studio',
                        'category' => 'Candle & Fragrance Workshop',
                        'description' => 'Small-batch botanical soy candles crafted in Koregaon Park, Pune.',
                        'phone' => '+91 98200 22222', // Disagrees with CSV phone!
                        'address' => 'Lane 6, Koregaon Park, Pune 411001',
                        'hours' => 'Tue-Sun 11:00 AM - 7:30 PM',
                    ],
                    'citations' => [['title' => 'Directory', 'url' => 'https://example.org/aroma-pune']],
                    'model' => 'gemini-3.1-flash-lite',
                    'raw' => [],
                ],
                [
                    'text' => '{}',
                    'json' => [
                        'email' => 'hello@aromastudio.in',
                    ],
                    'citations' => [],
                    'model' => 'gemini-3.1-flash-lite',
                    'raw' => [],
                ],
                [
                    'text' => '{}',
                    'json' => [
                        'brand_meta' => [
                            'business_name' => 'Aroma Studio',
                            'category' => 'Candle & Fragrance Workshop',
                            'tagline' => 'Small-batch botanical soy candles in Pune',
                            'seo_title' => 'Aroma Studio — Koregaon Park, Pune',
                            'seo_description' => 'Small-batch botanical soy candles crafted in Koregaon Park, Pune.',
                        ],
                        'sections' => [
                            [
                                'section_key' => 'hero',
                                'title' => 'Hero',
                                'cited_fact_ids' => [],
                                'content' => [
                                    'eyebrow' => 'Koregaon Park, Pune',
                                    'heading' => 'Aroma Studio',
                                    'subheading' => 'Small-batch botanical soy candles crafted in Koregaon Park, Pune.',
                                    'cta_label' => 'Send an Inquiry',
                                    'cta_href' => '#contact',
                                ],
                            ],
                            [
                                'section_key' => 'offerings',
                                'title' => 'Offerings',
                                'cited_fact_ids' => [],
                                'content' => [
                                    'heading' => 'Candles & Workshops',
                                    'items' => [
                                        ['name' => 'Soy Candle 200g', 'price' => 'Rs. 650', 'description' => 'Hand-poured soy wax'],
                                    ],
                                ],
                            ],
                            [
                                'section_key' => 'contact',
                                'title' => 'Contact',
                                'cited_fact_ids' => [],
                                'content' => [
                                    'heading' => 'Contact Aroma Studio',
                                    'phone' => '+91 98200 11111',
                                    'email' => 'hello@aromastudio.in',
                                ],
                            ],
                        ],
                    ],
                    'citations' => [],
                    'model' => 'gemini-3.1-flash-lite',
                    'raw' => [],
                ],
                [
                    'text' => '{}',
                    'json' => [
                        'title' => 'Hero',
                        'cited_fact_ids' => [],
                        'content' => [
                            'heading' => 'Aroma Studio — Pune',
                            'subheading' => 'Hand-poured soy candles from Lane 6, Koregaon Park.',
                        ],
                    ],
                    'citations' => [],
                    'model' => 'gemini-3.1-flash-lite',
                    'raw' => [],
                ]
            );

        $this->app->instance(GeminiClient::class, $geminiMock);

        $csvFile = UploadedFile::fake()->createWithContent('price-list.csv', "Item,Price\nSoy Candle 200g,Rs. 650\n");

        // 1. Submit intake form
        $response = $this->post('/projects', [
            'business_name' => 'Aroma Studio',
            'city' => 'Pune',
            'social_links' => ['https://www.instagram.com/aromastudiopune/'],
            'files' => [$csvFile],
            'file_roles' => ['price_list'],
        ]);

        $project = Project::firstOrFail();
        $response->assertRedirect(route('projects.verify', $project));
        $this->assertCount(2, $project->candidates);
        $this->assertSame('needs_verification', $project->status);

        // 2. Confirm disambiguation candidate #1
        $cand = $project->candidates()->where('name', 'Aroma Studio')->firstOrFail();
        $this->post(route('projects.disambiguate', $project), [
            'mode' => 'select',
            'candidate_id' => $cand->id,
        ])->assertRedirect();

        // Conflict should now exist on phone (+91 98200 11111 vs +91 98200 22222)
        $conflict = $project->conflicts()->where('fact_key', 'phone')->where('status', 'unresolved')->firstOrFail();

        // 3. Resolve blocked Instagram source via bio paste
        $igSource = $project->sources()->where('platform', 'instagram')->firstOrFail();
        $this->assertSame('blocked_by_platform', $igSource->scrape_status);

        $this->post(route('projects.sources.fallback', [$project, $igSource]), [
            'mode' => 'paste_bio',
            'bio_text' => 'Email us at hello@aromastudio.in',
        ])->assertRedirect();

        $this->assertSame('manual_fallback', $igSource->fresh()->scrape_status);

        // 4. Resolve all source conflicts (phone & address)
        foreach ($project->conflicts()->where('status', 'unresolved')->get() as $c) {
            $this->post(route('projects.conflicts.resolve', [$project, $c]), [
                'resolution_mode' => 'pick',
                'chosen_value' => $c->candidates_json[0]['display_value'],
            ])->assertRedirect();
        }

        $this->assertSame(0, $project->conflicts()->where('status', 'unresolved')->count());

        // 5. Generate website
        $this->post(route('projects.generate', $project), ['omit_pending' => true])
            ->assertRedirect(route('projects.studio', $project));

        $heroSection = $project->sections()->where('section_key', 'hero')->firstOrFail();
        $this->assertSame(1, $heroSection->version);

        // 6. Manual inline edit -> v2
        $this->patch(route('projects.sections.update', [$project, $heroSection]), [
            'title' => 'Hero',
            'is_visible' => true,
            'content_json' => array_merge($heroSection->content_json, ['heading' => 'Aroma Studio Koregaon']),
        ])->assertRedirect();

        $this->assertSame(2, $heroSection->fresh()->version);

        // 7. Regenerate section via AI -> v3
        $this->post(route('projects.sections.regenerate', [$project, $heroSection]), [
            'instruction' => 'Mention Lane 6 in subheading',
        ])->assertRedirect();

        $this->assertSame(3, $heroSection->fresh()->version);
        $this->assertSame('Aroma Studio — Pune', $heroSection->fresh()->content_json['heading']);

        // 8. Rollback to v1 -> creates v4
        $v1 = $heroSection->revisions()->where('version', 1)->firstOrFail();
        $this->post(route('projects.sections.rollback', [$project, $heroSection, $v1]))
            ->assertRedirect();
        $this->assertSame(4, $heroSection->fresh()->version);
        $this->assertSame('Aroma Studio', $heroSection->fresh()->content_json['heading']);

        // 9. Publish & test live public URL + Inquiry form
        $this->post(route('projects.publish', $project), [
            'slug' => 'aroma-studio-pune',
        ])->assertRedirect();

        $this->get('/sites/aroma-studio-pune')
            ->assertOk()
            ->assertSee('Aroma Studio')
            ->assertSee('Soy Candle 200g')
            ->assertSee('Rs. 650')
            ->assertSee('hello@aromastudio.in');

        $this->post('/sites/aroma-studio-pune/inquiries', [
            'visitor_name' => 'Riya Kulkarni',
            'visitor_contact' => 'riya@example.com',
            'message' => 'Do you host weekend candle workshops?',
        ])->assertRedirect();

        $this->assertDatabaseHas('site_inquiries', [
            'project_id' => $project->id,
            'visitor_name' => 'Riya Kulkarni',
        ]);
    }

    public function test_unpublished_or_missing_site_returns_404(): void
    {
        $this->get('/sites/does-not-exist')->assertStatus(404);
    }

    public function test_owner_notes_extract_structured_facts_and_generate_complete_multi_section_site(): void
    {
        Http::fake([
            'https://html.duckduckgo.com/*' => Http::response('', 200),
            'https://nominatim.openstreetmap.org/*' => Http::response([], 200),
        ]);

        $geminiMock = Mockery::mock(GeminiClient::class);
        $geminiMock->shouldReceive('isConfigured')->andReturn(false);
        $this->app->instance(GeminiClient::class, $geminiMock);

        $this->post('/projects', [
            'business_name' => 'Sandhu Studio',
            'city' => 'Parel',
            'owner_notes' => 'remote business open 24/7 number is 9128121219, service is a webstudio or design studio company',
        ])->assertRedirect();

        $project = Project::where('business_name', 'Sandhu Studio')->firstOrFail();

        $this->assertDatabaseHas('business_facts', [
            'project_id' => $project->id,
            'fact_key' => 'phone',
            'display_value' => '9128121219',
        ]);
        $this->assertDatabaseHas('business_facts', [
            'project_id' => $project->id,
            'fact_key' => 'hours',
            'display_value' => 'Open 24/7',
        ]);

        $this->post(route('projects.generate', $project), ['omit_pending' => true])
            ->assertRedirect(route('projects.studio', $project));

        $keys = $project->sections()->pluck('section_key')->all();
        $this->assertContains('hero', $keys);
        $this->assertContains('highlights', $keys);
        $this->assertContains('about', $keys);
        $this->assertContains('offerings', $keys);
        $this->assertContains('hours_location', $keys);
        $this->assertContains('faq', $keys);
        $this->assertContains('contact', $keys);

        $this->post(route('projects.publish', $project), ['slug' => 'sandhu-studio-test'])->assertRedirect();
        $this->get('/sites/sandhu-studio-test')
            ->assertOk()
            ->assertSee('Sandhu Studio')
            ->assertSee('Open 24/7')
            ->assertSee('9128121219')
            ->assertSee('Common Questions');
    }
}
