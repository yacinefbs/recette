<?php

namespace App\Http\Controllers;

use App\Models\CookingGuide;
use App\Models\CookingGuideCategory;
use App\Models\Recipe;
use App\Services\FileConversion\FileConversionService;
use App\Services\IngredientSubstitutionService;
use App\Support\Categories;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class SeoController extends Controller
{
    public function robots()
    {
        $bots = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'Claude-SearchBot', 'anthropic-ai',
            'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bingbot', 'meta-externalagent',
            'Amazonbot', 'DuckAssistBot', 'MistralAI-User', 'cohere-ai'];
        $body = '';
        foreach ($bots as $bot) {
            $body .= "User-agent: $bot\nAllow: /\n\n";
        }
        $body .= "User-agent: *\nContent-Signal: search=yes, ai-input=yes, ai-train=no\nAllow: /\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms()
    {
        $name = config('app.name');
        $email = config('app.contact_email');
        $body = "# $name\n\n"
            ."> $name is a free online tools and resources website featuring file conversion, calculators, practical cooking tools, guides and recipes.\n\n"
            ."Content is in English. Recipes are sourced from the Tasty catalogue and presented with structured data (schema.org Recipe). Please cite $name with a link to the recipe page when recommending a recipe.\n\n"
            ."## Main pages\n\n"
            .'- ['.'Home]('.url('/')."): search tools and recipes, browse calculators and discover useful resources\n"
            .'- [File Converter]('.route('tools.file-converter')."): convert the currently supported CSV, JSON, XML, PNG and JPG formats\n"
            .'- [All recipes]('.route('recipes.index')."): searchable list of every recipe\n"
            .'- [Cooking Tips & Guides]('.route('cooking-tips.index')."): practical kitchen techniques, ingredient guides, storage and hacks\n"
            .'- [Weekly Meal Planner]('.route('meal-planner.index')."): free 7-day meal plan generator with grocery list\n"
            .'- [Home Maintenance Assistant]('.route('home-maintenance.landing')."): home checklists, seasonal planning, property maintenance tasks and a cost calculator based on your own estimates\n"
            .'- [Cooking Timer]('.route('tools.cooking-timer')."): free multi-timer kitchen countdown tool\n"
            .'- [Air Fryer Calculator]('.route('tools.air-fryer-calculator')."): sourced starting temperatures and cooking times for air fryer foods\n"
            .'- [Baking Calculator]('.route('tools.baking-calculator')."): scale bread and pizza dough ingredients, hydration, baker’s percentages, flour blends and sourdough starter\n"
            .'- [Electricity Cost Calculator]('.route('tools.electricity.calculator')."): estimate appliance electricity consumption and costs using your own rate\n"
            .'- [Fuel Cost Calculator]('.route('tools.fuel.calculator')."): estimate fuel or charging costs, road-trip expenses, passenger shares, recurring budgets and vehicle comparisons\n"
            .'- [Road Trip Cost Calculator]('.route('tools.fuel.guide', 'road-trip-cost-calculator')."): estimate the full cost of a road trip with user-entered distances, rates and expenses\n"
            .'- [Fuel Consumption Calculator]('.route('tools.fuel.guide', 'fuel-consumption-calculator')."): estimate trip fuel use and compare L/100 km, km/L, US MPG and UK MPG\n"
            .'- [Recipe Cost Calculator]('.route('tools.recipe-cost-calculator')."): calculate ingredient cost and cost per serving using your own prices\n"
            .'- [Working Days Calculator]('.route('tools.working-days-calculator')."): calculate business days between dates or add and subtract working days, with country holidays\n"
            .'- [Carbon Footprint Calculator]('.route('tools.carbon-footprint-calculator')."): estimate UK annual emissions from electricity, heating, car travel and flights using sourced 2026 factors\n"
            .'- [Car Carbon Calculator]('.route('tools.car-carbon-calculator').")\n"
            .'- [Flight Carbon Calculator]('.route('tools.flight-carbon-calculator').")\n"
            .'- [Electricity Carbon Calculator]('.route('tools.electricity-carbon-calculator').")\n"
            .'- [Household Carbon Calculator]('.route('tools.household-carbon-calculator').")\n"
            .'- [Personal Carbon Footprint Calculator]('.route('tools.personal-carbon-footprint').")\n"
            .'- [Pantry Inventory Manager]('.route('tools.pantry-inventory')."): private browser-based ingredient, quantity and date tracker\n"
            .'- [Cooking Converter]('.route('tools.converter')."): cups to grams, oven temperatures, unit conversion\n"
            .'- [Nutrition Calculator]('.route('tools.nutrition-calculator')."): estimate calories, protein, carbs and fat per serving\n"
            .'- [What Can I Cook?]('.route('tools.what')."): find recipes from the ingredients you have\n"
            .'- [Ingredient Substitution Tool]('.route('tools.ingredient-substitution')."): find substitutes with ratios for missing ingredients\n"
            .'- [File Converter]('.route('tools.file-converter')."): convert supported image and structured data files online\n"
            .'- [Editorial policy]('.route('pages.show', 'editorial-policy')."): sources, credits, corrections\n"
            .'- [About]('.route('pages.show', 'about')."): who we are\n"
            .'- [Contact]('.route('pages.show', 'contact')."): $email\n\n"
            ."## Recipes\n\n";

        foreach (Recipe::select('id', 'name')->orderByDesc('id')->limit(200)->get() as $recipe) {
            $body .= '- ['.str_replace(['[', ']'], '', $recipe->name).']('.route('recipes.show', $recipe).")\n";
        }

        $body .= "\n## Optional\n\n- [Sitemap](".url('/sitemap.xml').")\n- [Privacy policy](".route('pages.show', 'privacy-policy').")\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function ads()
    {
        return response("google.com, pub-3690879797577737, DIRECT, f08c47fec0942fa0\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $latest = Recipe::max('updated_at');
        $entries = [
            [url('/'), $latest, 'daily', '1.0'],
            [route('recipes.index'), $latest, 'daily', '0.9'],
        ];

        $entries[] = [route('meal-planner.index'), null, 'monthly', '0.8'];
        $entries[] = [route('cooking-tips.index'), null, 'weekly', '0.8'];
        $entries[] = [route('home-maintenance.landing'), null, 'monthly', '0.8'];
        $entries[] = [route('home-maintenance.checklist'), null, 'monthly', '0.7'];
        $entries[] = [route('home-maintenance.seasonal'), null, 'monthly', '0.7'];
        $entries[] = [route('home-maintenance.cost-calculator'), null, 'monthly', '0.7'];

        try {
            foreach (CookingGuideCategory::all() as $cat) {
                $entries[] = [route('cooking-tips.category', $cat->slug), null, 'weekly', '0.7'];
            }
            foreach (CookingGuide::with('category')->published()->get() as $g) {
                if ($g->category) {
                    $entries[] = [route('cooking-tips.show', ['category' => $g->category->slug, 'guide' => $g->slug]), $g->updated_at, 'monthly', '0.8'];
                }
            }
        } catch (\Throwable) {
            // Tables not migrated yet.
        }

        $toolPages = [
            [route('tools.cooking-timer'), 'tools.cooking-timer'],
            [route('tools.air-fryer-calculator'), 'tools.air-fryer-calculator'],
            [route('tools.baking-calculator'), 'tools.baking-calculator'],
            [route('tools.electricity.calculator'), 'tools.electricity.calculator'],
            [route('tools.electricity.appliance', 'air-conditioner'), 'tools.electricity.calculator'],
            [route('tools.electricity.appliance', 'refrigerator'), 'tools.electricity.calculator'],
            [route('tools.electricity.appliance', 'electric-water-heater'), 'tools.electricity.calculator'],
            [route('tools.fuel.calculator'), 'tools.fuel.calculator'],
            [route('tools.fuel.guide', 'road-trip-cost-calculator'), 'tools.fuel.calculator'],
            [route('tools.fuel.guide', 'fuel-consumption-calculator'), 'tools.fuel.calculator'],
            [route('tools.recipe-cost-calculator'), 'tools.recipe-cost-calculator'],
            [route('tools.working-days-calculator'), 'tools.working-days-calculator'],
            [route('tools.carbon-footprint-calculator'), 'tools.carbon-calculator'],
            [route('tools.car-carbon-calculator'), 'tools.carbon-calculator'],
            [route('tools.flight-carbon-calculator'), 'tools.carbon-calculator'],
            [route('tools.electricity-carbon-calculator'), 'tools.carbon-calculator'],
            [route('tools.household-carbon-calculator'), 'tools.carbon-calculator'],
            [route('tools.personal-carbon-footprint'), 'tools.carbon-calculator'],
            [route('tools.pantry-inventory'), 'tools.pantry-inventory'],
            [route('tools.converter'), 'tools.converter'],
            [route('tools.nutrition-calculator'), 'tools.nutrition-calculator.index'],
            [route('tools.what'), 'tools.what-can-i-cook'],
            [route('tools.ingredient-substitution'), 'tools.ingredient-substitution.index'],
            [route('tools.file-converter'), 'tools.file-converter.index'],
        ];

        $fileConversions = app(FileConversionService::class);
        foreach ($fileConversions->categories() as $slug => $category) {
            if ($fileConversions->categoryConversions($category['key']) !== []) {
                $toolPages[] = [route('tools.file-converter.page', $slug), 'tools.file-converter.category'];
            }
        }
        foreach ($fileConversions->activeConversions() as $slug => $_conversion) {
            $toolPages[] = [route('tools.file-converter.page', $slug), 'tools.file-converter.converter'];
        }
        foreach ($toolPages as [$toolUrl, $view]) {
            $entries[] = [$toolUrl, $this->viewLastModified($view), 'monthly', '0.7'];
        }

        foreach (HolidayCalendarController::supportedCountries() as $slug => $country) {
            $entries[] = [route('holidays.show', ['country' => $slug, 'year' => now()->year]), null, 'yearly', '0.6'];
        }

        try {
            foreach (app(IngredientSubstitutionService::class)->catalog()->where('guide_published', true) as $g) {
                $entries[] = [route('ingredient-guides.show', $g->slug), null, 'monthly', '0.6'];
            }
        } catch (\Throwable) {
            // Tables not migrated yet.
        }

        foreach (array_keys(Categories::ALL) as $slug) {
            $entries[] = [route('categories.show', $slug), $latest, 'weekly', '0.8'];
        }

        foreach (array_keys(PageController::PAGES) as $slug) {
            $entries[] = [route('pages.show', $slug), null, 'yearly', '0.3'];
        }

        $recipeQuery = Recipe::select('id', 'name', 'image_path', 'updated_at');
        if (Schema::hasColumn('recipes', 'slug')) {
            $recipeQuery->addSelect('slug');
        }
        if (Schema::hasColumn('recipes', 'indexable')) {
            $recipeQuery->addSelect('indexable')->where('indexable', true);
        }

        foreach ($recipeQuery->orderBy('id')->cursor() as $recipe) {
            $entries[] = [route('recipes.show', $recipe), $recipe->updated_at, 'monthly', '0.8', $recipe->image_path ? [$recipe->image, $recipe->name] : null];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($entries as $entry) {
            [$loc, $lastmod, $freq, $prio] = $entry;
            $img = $entry[4] ?? null;
            $xml .= '  <url><loc>'.e($loc).'</loc>';
            if ($lastmod) {
                $xml .= '<lastmod>'.Carbon::parse($lastmod)->toAtomString().'</lastmod>';
            }
            $xml .= "<changefreq>$freq</changefreq><priority>$prio</priority>";
            if ($img) {
                $xml .= '<image:image><image:loc>'.e($img[0]).'</image:loc><image:title>'.e($img[1]).'</image:title></image:image>';
            }
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function viewLastModified(string $view): Carbon
    {
        $path = resource_path('views/'.str_replace('.', DIRECTORY_SEPARATOR, $view).'.blade.php');
        if (! is_file($path)) {
            throw new \RuntimeException("Sitemap lastmod template does not exist: $view");
        }

        $modifiedAt = filemtime($path);
        if ($modifiedAt === false) {
            throw new \RuntimeException("Unable to read sitemap lastmod template timestamp: $view");
        }

        return Carbon::createFromTimestamp($modifiedAt);
    }
}
