<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use App\Services\IndexNowService;
use App\Services\TastyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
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
        $recipe = Recipe::where('tasty_id', 501)->firstOrFail();
        $this->assertNull($recipe->recipe_category);
        $this->assertNull($recipe->recipe_cuisine);
        $this->assertNull($recipe->keywords);
        $canonicalRecipeUrl = 'https://topictrail.me'.route('recipes.show', $recipe, false);

        $this->assertCount(3, Http::recorded());
        $indexNowRequest = Http::recorded(fn (Request $request) => str_starts_with(
            $request->url(),
            'https://www.bing.com/indexnow?'
        ))->first()[0];
        $query = [];
        parse_str((string) parse_url($indexNowRequest->url(), PHP_URL_QUERY), $query);
        $this->assertSame('GET', $indexNowRequest->method());
        $this->assertSame([
            'url' => $canonicalRecipeUrl,
            'key' => 'e66b441151fc428482d2eee82fbe2188',
            'keyLocation' => 'https://topictrail.me/e66b441151fc428482d2eee82fbe2188.txt',
        ], $query);
    }

    public function test_recipe_import_uses_only_tasty_source_metadata_tags(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => false,
        ]);
        Http::fake([
            '*/recipes/list*' => Http::response([
                'results' => [[
                    'id' => 502,
                    'name' => 'Tagged Recipe',
                    'instructions' => [['display_text' => 'Cook it.']],
                    'tags' => [
                        ['type' => 'category', 'name' => 'Side Dish'],
                        ['type' => 'cuisine', 'name' => 'Korean'],
                        ['type' => 'ingredient', 'name' => 'garlic'],
                    ],
                ]],
            ]),
        ]);

        $this->assertSame(1, app(TastyService::class)->import());
        $recipe = Recipe::where('tasty_id', 502)->firstOrFail();

        $this->assertSame('Side Dish', $recipe->recipe_category);
        $this->assertSame('Korean', $recipe->recipe_cuisine);
        $this->assertSame('Side Dish, Korean, garlic', $recipe->keywords);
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
            'https://topictrail.me/recipes/2',
            'https://example.com/other',
            'http://topictrail.me/insecure',
        ]);

        $this->assertTrue($submitted);
        Http::assertSent(function (Request $request) {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_PATH) === '/indexnow'
                && in_array($query['url'] ?? '', ['https://topictrail.me/recipes/1', 'https://topictrail.me/recipes/2'], true)
                && ! array_key_exists('urlList', $query);
        });
        $this->assertCount(2, Http::recorded());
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
            ->expectsOutput('1 sitemap URL(s) are ready for individual IndexNow submissions.')
            ->assertExitCode(0);

        $this->assertCount(1, Http::recorded());
    }

    public function test_admin_sitemap_action_is_private_and_noindex(): void
    {
        $this->post(route('social.indexnow.submit-sitemap'))
            ->assertRedirect(route('social.login'));

        $this->actingAs(User::factory()->create())
            ->get(route('social.index', ['section' => 'indexnow']))
            ->assertOk()
            ->assertSee('noindex,nofollow,noarchive')
            ->assertSee(route('social.indexnow.submit-sitemap'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_admin_can_submit_sitemap_to_indexnow_from_the_private_page(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => true,
        ]);
        Http::fake([
            'https://topictrail.me/sitemap.xml' => Http::response(
                '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://topictrail.me/recipes/1</loc></url><url><loc>https://topictrail.me/recipes/2</loc></url></urlset>',
                200
            ),
            'https://www.bing.com/indexnow*' => Http::response('', 200),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('social.indexnow.submit-sitemap'))
            ->assertRedirect(route('social.index', ['section' => 'indexnow']))
            ->assertSessionHas('status', '2 sitemap URL(s) submitted individually to IndexNow.')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $submittedUrls = Http::recorded(fn (Request $request) => str_starts_with(
            $request->url(),
            'https://www.bing.com/indexnow?'
        ))->map(function (array $recordedRequest) {
            $query = [];
            parse_str((string) parse_url($recordedRequest[0]->url(), PHP_URL_QUERY), $query);

            return $query['url'] ?? null;
        })->values()->all();

        $this->assertSame([
            'https://topictrail.me/recipes/1',
            'https://topictrail.me/recipes/2',
        ], $submittedUrls);

        $this->actingAs(User::factory()->create())
            ->post(route('social.indexnow.submit-sitemap'))
            ->assertSessionHas('status', '0 sitemap URL(s) submitted individually to IndexNow.');

        $this->assertCount(2, DB::table('indexnow_submissions')->get());
    }

    public function test_admin_can_submit_one_recipe_page_and_not_resubmit_it(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => true,
        ]);
        Http::fake([
            'https://www.bing.com/indexnow*' => Http::response('', 200),
        ]);

        $recipe = Recipe::create([
            'tasty_id' => 999983,
            'name' => 'Zucchini Noodle Chicken Alfredo',
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('social.indexnow.recipe', $recipe))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'This recipe page was submitted individually to IndexNow.',
            ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('social.indexnow.recipe', $recipe))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'This recipe page was already submitted to IndexNow.',
            ]);

        $this->actingAs(User::factory()->create())
            ->post(route('social.indexnow.recipe', $recipe))
            ->assertRedirect()
            ->assertSessionHas('status', 'This recipe page was already submitted to IndexNow.')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->actingAs(User::factory()->create())
            ->get(route('social.index', ['status' => 'pending']))
            ->assertOk()
            ->assertDontSee('Submit page to IndexNow');

        $this->assertCount(1, Http::recorded(
            fn (Request $request) => str_starts_with($request->url(), 'https://www.bing.com/indexnow?')
        ));
    }

    public function test_sitemap_submission_processes_at_most_100_new_urls_per_run(): void
    {
        config([
            'app.url' => 'https://topictrail.me',
            'services.indexnow.enabled' => true,
        ]);
        $entries = '';
        for ($number = 1; $number <= 105; $number++) {
            $entries .= '<url><loc>https://topictrail.me/recipes/recipe-'.$number.'</loc></url>';
        }
        Http::fake([
            'https://topictrail.me/sitemap.xml' => Http::response(
                '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$entries.'</urlset>',
                200
            ),
            'https://www.bing.com/indexnow*' => Http::response('', 200),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('social.indexnow.submit-sitemap'))
            ->assertSessionHas('status', '100 sitemap URL(s) submitted individually to IndexNow.');

        $this->assertSame(100, DB::table('indexnow_submissions')->count());
        $this->assertCount(100, Http::recorded(
            fn (Request $request) => str_starts_with($request->url(), 'https://www.bing.com/indexnow?')
        ));

        $this->actingAs(User::factory()->create())
            ->post(route('social.indexnow.submit-sitemap'))
            ->assertSessionHas('status', '5 sitemap URL(s) submitted individually to IndexNow.');

        $this->assertSame(105, DB::table('indexnow_submissions')->count());
        $this->assertCount(105, Http::recorded(
            fn (Request $request) => str_starts_with($request->url(), 'https://www.bing.com/indexnow?')
        ));
    }
}
