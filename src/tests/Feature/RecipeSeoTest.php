<?php

namespace Tests\Feature;

use App\Http\Middleware\CanonicalHostMiddleware;
use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecipeSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_robots_txt_file_points_to_the_canonical_sitemap(): void
    {
        $robotsPath = public_path('robots.txt');

        $this->assertFileExists($robotsPath);
        $this->assertStringContainsString('Sitemap: https://topictrail.me/sitemap.xml', file_get_contents($robotsPath));

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
    }

    public function test_www_and_http_requests_redirect_to_apex_in_one_301(): void
    {
        $wwwRequest = Request::create('http://www.topictrail.me/recipes/212?page=2', 'GET');
        $wwwResponse = (new CanonicalHostMiddleware)->handle(
            $wwwRequest,
            fn () => response('unexpected', 404),
        );
        $this->assertSame(301, $wwwResponse->getStatusCode());
        $this->assertSame('https://topictrail.me/recipes/212?page=2', $wwwResponse->headers->get('Location'));

        $apexRequest = Request::create('http://topictrail.me/recipes/212', 'GET');
        $apexResponse = (new CanonicalHostMiddleware)->handle(
            $apexRequest,
            fn () => response('unexpected', 404),
        );
        $this->assertSame(301, $apexResponse->getStatusCode());
        $this->assertSame('https://topictrail.me/recipes/212', $apexResponse->headers->get('Location'));
    }

    public function test_old_numeric_recipe_url_redirects_to_descriptive_url(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 837,
            'name' => 'Zucchini Noodle Chicken Alfredo',
        ]);
        $canonicalUrl = route('recipes.show', $recipe);

        $this->get('/recipes/'.$recipe->id)
            ->assertStatus(301)
            ->assertRedirect($canonicalUrl);

        $this->get($canonicalUrl)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$canonicalUrl.'"', false)
            ->assertSee('Zucchini Noodle Chicken Alfredo');
        $this->assertSame('/recipes/'.$recipe->id.'-'.$recipe->slug, parse_url($canonicalUrl, PHP_URL_PATH));
    }

    public function test_old_slugs_and_incorrect_id_slugs_redirect_once_preserving_query(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 845,
            'name' => 'Lemon Herb Chicken',
        ]);
        $canonicalUrl = route('recipes.show', $recipe);

        $this->get('/recipes/'.$recipe->slug.'?source=old')
            ->assertStatus(301)
            ->assertHeader('Location', $canonicalUrl.'?source=old');

        $this->get('/recipes/'.$recipe->id.'-incorrect-slug?source=old')
            ->assertStatus(301)
            ->assertHeader('Location', $canonicalUrl.'?source=old');

        $this->get($canonicalUrl)
            ->assertOk();
    }

    public function test_unknown_recipe_ids_return_404_with_or_without_a_slug(): void
    {
        $this->get('/recipes/999999999')
            ->assertNotFound();

        $this->get('/recipes/999999999-missing-recipe')
            ->assertNotFound();
    }

    public function test_recipe_structured_data_uses_database_seo_fields(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 838,
            'name' => 'Chicken Salad',
            'recipe_category' => 'Salad',
            'recipe_cuisine' => 'Mediterranean',
            'keywords' => 'chicken, salad, homemade',
            'image_path' => 'images/recipes/chicken-salad.jpg',
            'instructions' => [
                ['name' => 'Combine ingredients', 'display_text' => 'Mix the ingredients.'],
            ],
            'sections' => [
                ['components' => [['raw_text' => '1 cup chicken']]],
            ],
        ]);

        $response = $this->get(route('recipes.show', $recipe))->assertOk();
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $jsonLdScripts);
        $this->assertNotEmpty($jsonLdScripts[1]);
        foreach ($jsonLdScripts[1] as $jsonLd) {
            json_decode($jsonLd, true, 512, JSON_THROW_ON_ERROR);
        }

        $response->assertSee('"recipeCategory":"Salad"', false)
            ->assertSee('"recipeCuisine":"Mediterranean"', false)
            ->assertSee('"keywords":"chicken, salad, homemade"', false)
            ->assertSee('"name":"Combine ingredients"', false)
            ->assertSee('"text":"Mix the ingredients."', false)
            ->assertSee('"url":"'.route('recipes.show', $recipe).'#step-1"', false)
            ->assertSee('"image":"'.asset('images/recipes/chicken-salad.jpg').'"', false);
    }

    public function test_recipe_schema_omits_unavailable_seo_values_and_step_images(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 844,
            'name' => 'Simple Tomato Toast',
            'instructions' => [
                ['display_text' => 'Toast the bread.'],
            ],
        ]);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertDontSee('"recipeCategory"', false)
            ->assertDontSee('"recipeCuisine"', false)
            ->assertDontSee('"keywords"', false)
            ->assertDontSee('"name":"Step 1"', false)
            ->assertDontSee('"image":"'.asset('assets/images/teachers/t-1.jpg').'"', false);
    }

    public function test_recipe_similar_links_use_descriptive_urls(): void
    {
        $first = Recipe::create(['tasty_id' => 839, 'name' => 'Chicken Pasta']);
        $second = Recipe::create(['tasty_id' => 840, 'name' => 'Chicken Noodles']);

        $this->get(route('recipes.show', $first))
            ->assertOk()
            ->assertSee(route('recipes.show', $second), false)
            ->assertSee('You might also like');
    }

    public function test_non_indexable_recipe_has_noindex_and_sitemap_excludes_it(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 841,
            'name' => 'Restricted Recipe',
            'indexable' => false,
        ]);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(route('recipes.show', $recipe), false);
    }

    public function test_new_recipe_is_linked_from_recipe_list_and_added_to_sitemap(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 843,
            'name' => 'Roasted Tomato Pasta',
        ]);
        $recipeUrl = route('recipes.show', $recipe);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee($recipeUrl, false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.$recipeUrl.'</loc><lastmod>'.Carbon::parse($recipe->updated_at)->toAtomString().'</lastmod>', false);
    }

    public function test_tool_sitemap_entries_use_their_view_file_modification_time(): void
    {
        $viewPath = resource_path('views/tools/carbon-calculator.blade.php');
        $lastmod = Carbon::createFromTimestamp(filemtime($viewPath))->toAtomString();

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.route('tools.carbon-footprint-calculator').'</loc><lastmod>'.$lastmod.'</lastmod>', false);

        $document = new \DOMDocument;
        $this->assertTrue($document->loadXML($response->getContent()));
        $xpath = new \DOMXPath($document);
        $toolEntries = $xpath->query('//*[local-name()="url"][starts-with(*[local-name()="loc"], "'.url('/tools/').'")]');
        $this->assertGreaterThan(0, $toolEntries->length);

        foreach ($toolEntries as $entry) {
            $lastmodNode = $xpath->query('./*[local-name()="lastmod"]', $entry)->item(0);
            $this->assertNotNull($lastmodNode, $entry->textContent);
            $this->assertNotEmpty($lastmodNode->textContent, $entry->textContent);
        }
    }

    public function test_homepage_no_longer_uses_pers_abbreviation(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 842,
            'name' => 'Test Dinner',
            'num_servings' => 4,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('4 servings')
            ->assertDontSee('4 pers.');
    }
}
