<?php

namespace Tests\Feature;

use App\Services\IndexNowService;
use App\Services\TastyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndexNowTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipe_import_submits_changed_recipe_urls_only(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => true,
        ]);
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/recipes/list')) {
                return Http::response([
                    'results' => [[
                        'id' => 501,
                        'name' => 'Test recipe',
                        'instructions' => [['display_text' => 'Cook it.']],
                    ]],
                ]);
            }

            return Http::response('', 200);
        });

        $tasty = app(TastyService::class);
        $this->assertSame(1, $tasty->import());
        $this->assertSame(1, $tasty->import());

        $this->assertCount(3, Http::recorded());
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.indexnow.org/indexnow';
        });
        $indexNowRequest = Http::recorded(
            fn (Request $request) => $request->url() === 'https://api.indexnow.org/indexnow'
        )->first()[0];
        $this->assertSame([
            'host' => 'topictrail.me',
            'key' => 'e66b441151fc428482d2eee82fbe2188',
            'keyLocation' => 'https://topictrail.me/e66b441151fc428482d2eee82fbe2188.txt',
            'urlList' => ['https://topictrail.me/recipes/1'],
        ], $indexNowRequest->data());
    }

    public function test_indexnow_ignores_urls_outside_the_canonical_host(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => true,
        ]);
        Http::fake();

        $submitted = app(IndexNowService::class)->submitUrls([
            'https://topictrail.me/recipes/1',
            'https://example.com/other',
            'http://topictrail.me/insecure',
        ]);

        $this->assertTrue($submitted);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.indexnow.org/indexnow'
                && $request->data()['urlList'] === ['https://topictrail.me/recipes/1'];
        });
        $this->assertCount(1, Http::recorded());
    }

    public function test_sitemap_dry_run_counts_page_urls_without_submitting_image_urls(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => false,
        ]);

        Http::fake([
            'https://topictrail.me/sitemap.xml' => Http::response(
                '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"><url><loc>https://topictrail.me/recipes/1</loc><image:image><image:loc>https://topictrail.me/images/recipe.jpg</image:loc></image:image></url></urlset>',
                200,
                ['Content-Type' => 'application/xml']
            ),
        ]);

        $this->artisan('indexnow:submit-sitemap', ['--dry-run' => true])
            ->expectsOutput('1 sitemap URL(s) are ready for IndexNow.')
            ->assertExitCode(0);

        $this->assertCount(1, Http::recorded());
    }
}
