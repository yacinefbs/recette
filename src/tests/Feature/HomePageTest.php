<?php

namespace Tests\Feature;

use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_presents_a_tools_and_resources_portal(): void
    {
        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Free Online Tools, Calculators &amp; Useful Resources', false)
            ->assertSee('Useful tools for')
            ->assertSee('File Tools')
            ->assertSee('Calculators')
            ->assertSee('Cooking &amp; Recipes', false)
            ->assertSee('Car Ownership')
            ->assertSee('Resources')
            ->assertSee('Search tools, calculators, recipes and resources')
            ->assertSee('Car Ownership Assistant')
            ->assertSee(route('car-ownership.landing'))
            ->assertSee(route('tools.file-converter'))
            ->assertSee(route('tools.carbon-footprint-calculator'))
            ->assertSee('The carbon calculator uses UK factors.')
            ->assertSee('<meta property="og:image" content="'.asset('assets/images/social/home-og.jpg').'">', false)
            ->assertSee('"target":"'.url('/').'?q={search_term_string}"', false);

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
        $this->assertFileExists(public_path('assets/images/social/home-og.jpg'));
    }

    public function test_homepage_search_finds_tools_and_recipes(): void
    {
        $recipe = Recipe::create([
            'tasty_id' => 999996,
            'name' => 'Chicken Alfredo Pasta',
        ]);

        $this->get('/?q=electricity')
            ->assertOk()
            ->assertSee('Results for “electricity”')
            ->assertSee(route('tools.electricity.calculator'))
            ->assertDontSee('No matching tools or recipes found');

        $this->get('/?q=Alfredo')
            ->assertOk()
            ->assertSee('Chicken Alfredo Pasta')
            ->assertSee(route('recipes.show', $recipe));
    }
}
