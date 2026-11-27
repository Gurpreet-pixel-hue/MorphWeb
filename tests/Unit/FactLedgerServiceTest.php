<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Services\FactLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactLedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_phone_conflict_when_two_sources_disagree_but_normalizes_formatting(): void
    {
        $ledger = new FactLedgerService();

        // Same 10-digit number formatted differently should normalize equally
        $this->assertSame(
            $ledger->normalizeForComparison('phone', '+91 98200-11223'),
            $ledger->normalizeForComparison('phone', '098200 11223')
        );

        // Two genuinely different phone numbers across sources trigger a FactConflict
        $project = Project::create([
            'business_name' => 'Cafe Bandra',
            'city' => 'Mumbai',
            'owner_notes' => 'Artisan cafe in Bandra West.',
        ]);

        $project->sources()->create([
            'type' => 'website_link',
            'platform' => 'website',
            'label' => 'Existing Website',
            'url' => 'https://cafebandra.example',
            'scrape_status' => 'fetched',
            'extracted_data' => [
                'phones' => ['+91 98200 11111'],
                'emails' => ['hi@cafebandra.example'],
            ],
        ]);

        $project->sources()->create([
            'type' => 'uploaded_file',
            'platform' => 'pdf',
            'label' => 'Menu PDF',
            'original_filename' => 'menu.pdf',
            'scrape_status' => 'fetched',
            'extracted_data' => [
                'phone' => '+91 98200 99999',
                'address' => '12 Pali Hill, Bandra West',
                'hours' => '8 AM - 10 PM',
                'services' => [['name' => 'Filter Coffee', 'price' => 'Rs. 180', 'description' => '']],
            ],
        ]);

        $ledger->rebuildLedger($project);

        $this->assertDatabaseHas('fact_conflicts', [
            'project_id' => $project->id,
            'fact_key' => 'phone',
            'status' => 'unresolved',
        ]);
        $this->assertSame('needs_verification', $project->fresh()->status);
    }

    public function test_creates_missing_fact_questions_under_golden_rule(): void
    {
        $project = Project::create([
            'business_name' => 'Minimal Bakery',
            'city' => 'Pune',
        ]);

        $ledger = new FactLedgerService();
        $ledger->rebuildLedger($project);

        $this->assertDatabaseHas('verification_questions', [
            'project_id' => $project->id,
            'fact_key' => 'phone',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('verification_questions', [
            'project_id' => $project->id,
            'fact_key' => 'hours',
            'status' => 'pending',
        ]);
        $this->assertSame('needs_verification', $project->fresh()->status);
    }
}
