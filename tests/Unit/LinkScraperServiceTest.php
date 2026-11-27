<?php

namespace Tests\Unit;

use App\Models\BusinessSource;
use App\Models\Project;
use App\Services\LinkScraperService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LinkScraperServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_blocked_instagram_scraping_gracefully(): void
    {
        Http::fake([
            'https://www.instagram.com/*' => Http::response('<html><title>Login • Instagram</title><body>Log in to Instagram</body></html>', 403),
        ]);

        $project = Project::create(['business_name' => 'RoastHouse']);
        $source = $project->sources()->create([
            'type' => 'social_link',
            'platform' => 'instagram',
            'label' => 'Instagram Profile',
            'url' => 'https://www.instagram.com/roasthouse/',
            'scrape_status' => 'pending',
        ]);

        $scraper = new LinkScraperService();
        $result = $scraper->scrapeSource($source);

        $this->assertSame('blocked_by_platform', $result->scrape_status);
        $this->assertStringContainsString('blocked', strtolower((string) $result->scrape_note));
        $this->assertTrue($result->extracted_data['verified_link_only'] ?? false);
    }

    public function test_treats_facebook_http_400_as_blocked_platform_not_failure(): void
    {
        Http::fake([
            'https://www.facebook.com/*' => Http::response('', 400),
        ]);

        $project = Project::create(['business_name' => 'RoastHouse']);
        $source = $project->sources()->create([
            'type' => 'social_link',
            'platform' => 'facebook',
            'label' => 'Facebook Profile',
            'url' => 'https://www.facebook.com/roasthouse',
            'scrape_status' => 'pending',
        ]);

        $result = (new LinkScraperService())->scrapeSource($source);

        $this->assertSame('blocked_by_platform', $result->scrape_status);
        $this->assertTrue($result->extracted_data['verified_link_only'] ?? false);
    }

    public function test_treats_generic_instagram_shell_page_as_blocked(): void
    {
        Http::fake([
            'https://www.instagram.com/*' => Http::response('<html><head><title>Instagram</title></head><body><div id="root">Instagram</div></body></html>', 200),
        ]);

        $project = Project::create(['business_name' => 'RoastHouse']);
        $source = $project->sources()->create([
            'type' => 'social_link',
            'platform' => 'instagram',
            'label' => 'Instagram Profile',
            'url' => 'https://www.instagram.com/roasthouse/',
            'scrape_status' => 'pending',
        ]);

        $result = (new LinkScraperService())->scrapeSource($source);

        $this->assertSame('blocked_by_platform', $result->scrape_status);
    }

    public function test_extracts_html_metadata_and_json_ld_from_accessible_website(): void
    {
        $html = <<<'HTML'
<!doctype html>
<html>
<head>
    <title>Kala Ghoda Studio</title>
    <meta name="description" content="Independent design and print studio in Fort, Mumbai.">
    <script type="application/ld+json">
        {"@type":"LocalBusiness","telephone":"+91 22 4000 1122","email":"hello@kalaghodastudio.in","openingHours":"Mon-Sat 10:00-19:00"}
    </script>
</head>
<body>
    <a href="tel:+912240001122">Call us</a>
    <a href="mailto:hello@kalaghodastudio.in">Email us</a>
</body>
</html>
HTML;

        Http::fake([
            'https://kalaghodastudio.in*' => Http::response($html, 200),
        ]);

        $project = Project::create(['business_name' => 'Kala Ghoda Studio']);
        $source = $project->sources()->create([
            'type' => 'website_link',
            'platform' => 'website',
            'label' => 'Existing Website',
            'url' => 'https://kalaghodastudio.in',
            'scrape_status' => 'pending',
        ]);

        $scraper = new LinkScraperService();
        $result = $scraper->scrapeSource($source);

        $this->assertSame('fetched', $result->scrape_status);
        $this->assertSame('Kala Ghoda Studio', $result->extracted_data['title']);
        $this->assertContains('hello@kalaghodastudio.in', $result->extracted_data['emails']);
        $this->assertNotEmpty($result->extracted_data['json_ld']);
    }

    public function test_rejects_private_or_loopback_urls_for_ssrf_safety(): void
    {
        $scraper = new LinkScraperService();

        $this->assertFalse($scraper->isSafePublicUrl('http://127.0.0.1:8080/admin'));
        $this->assertFalse($scraper->isSafePublicUrl('http://localhost/secret'));
        $this->assertFalse($scraper->isSafePublicUrl('file:///etc/passwd'));
        $this->assertTrue($scraper->isSafePublicUrl('https://example.com'));
    }
}
