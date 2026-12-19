<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $site = config('app.name');
        $links = '<'.url('/llms.txt').'>; rel="alternate"; type="text/markdown", <'.url('/sitemap.xml').'>; rel="sitemap"';

        if ($this->wantsMarkdown($request)) {
            $markdown = app(SeoController::class)->llms()->getContent();

            return response($markdown, 200, [
                'Content-Type' => 'text/markdown; charset=UTF-8',
                'Vary' => 'Accept',
                'Link' => $links,
            ]);
        }

        $serviceGroups = $this->serviceGroups();
        $allTools = [];
        foreach ($serviceGroups as $group) {
            foreach ($group['tools'] as $tool) {
                $allTools[] = $tool + ['group' => $group['title']];
            }
        }

        $popularTools = array_values(array_filter($allTools, fn ($tool) => $tool['featured']));
        $rawSearchTerm = $request->query('q', '');
        $searchTerm = is_string($rawSearchTerm) ? mb_substr(trim($rawSearchTerm), 0, 100) : '';
        $toolResults = [];
        $recipeResults = collect();
        if ($searchTerm !== '') {
            $needle = mb_strtolower($searchTerm);
            $toolResults = array_values(array_filter($allTools, fn ($tool) => str_contains(
                mb_strtolower($tool['title'].' '.$tool['description'].' '.$tool['keywords'].' '.$tool['group']),
                $needle,
            )));
            $recipeResults = Recipe::query()
                ->where('name', 'like', '%'.$searchTerm.'%')
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }

        $recipes = Recipe::orderByDesc('id')->limit(8)->get();
        $seo = [
            'title' => "$site – Free Online Tools, Calculators & Useful Resources",
            'description' => 'Discover free online tools to convert supported files, calculate costs, plan meals, browse recipes and explore useful resources.',
            'canonical' => url('/'),
            'type' => 'website',
            'schema' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    '@id' => url('/').'#webpage',
                    'url' => url('/'),
                    'name' => "$site – Free Online Tools, Calculators & Useful Resources",
                    'isPartOf' => ['@id' => url('/').'#website'],
                    'inLanguage' => 'en',
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'itemListElement' => collect($popularTools)->values()->map(fn ($tool, $i) => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'url' => $tool['url'],
                            'name' => $tool['title'],
                        ])->all(),
                    ],
                ],
            ],
        ];

        return response()
            ->view('home', [
                'recipes' => $recipes,
                'recipeResults' => $recipeResults,
                'searchTerm' => $searchTerm,
                'serviceGroups' => $serviceGroups,
                'popularTools' => $popularTools,
                'calculatorTools' => $serviceGroups[1]['tools'],
                'cookingTools' => $serviceGroups[3]['tools'],
                'moreTools' => $serviceGroups[4]['tools'],
                'toolResults' => $toolResults,
                'seo' => $seo,
            ])
            ->header('Vary', 'Accept')
            ->header('Link', $links);
    }

    private function serviceGroups(): array
    {
        return [
            [
                'title' => 'File Tools',
                'description' => 'Convert the image and structured data formats currently supported.',
                'icon' => 'fa-file-alt',
                'url' => route('tools.file-converter'),
                'tools' => [
                    [
                        'title' => 'File Converter',
                        'description' => 'Convert supported CSV, JSON, XML, PNG and JPG files.',
                        'url' => route('tools.file-converter'),
                        'icon' => 'fa-file-alt',
                        'keywords' => 'file converter csv json xml png jpg',
                        'featured' => true,
                    ],
                ],
            ],
            [
                'title' => 'Calculators',
                'description' => 'Estimate energy, travel, working days, food costs and carbon.',
                'icon' => 'fa-calculator',
                'url' => '#calculators',
                'tools' => [
                    [
                        'title' => 'Electricity Cost Calculator',
                        'description' => 'Estimate appliance electricity use and costs with your own rate.',
                        'url' => route('tools.electricity.calculator'),
                        'icon' => 'fa-bolt',
                        'keywords' => 'electricity energy appliance bill power',
                        'featured' => true,
                    ],
                    [
                        'title' => 'Fuel Cost Calculator',
                        'description' => 'Estimate fuel, charging and road-trip costs.',
                        'url' => route('tools.fuel.calculator'),
                        'icon' => 'fa-gas-pump',
                        'keywords' => 'fuel petrol diesel car road trip travel cost',
                        'featured' => true,
                    ],
                    [
                        'title' => 'Working Days Calculator',
                        'description' => 'Count business days between dates or add and subtract working days.',
                        'url' => route('tools.working-days-calculator'),
                        'icon' => 'fa-calendar-alt',
                        'keywords' => 'working business days date holidays',
                        'featured' => true,
                    ],
                    [
                        'title' => 'Carbon Footprint Calculator',
                        'description' => 'Estimate UK emissions using published UK Government 2026 factors.',
                        'url' => route('tools.carbon-footprint-calculator'),
                        'icon' => 'fa-leaf',
                        'keywords' => 'carbon emissions footprint electricity heating car flights uk',
                        'featured' => true,
                    ],
                    [
                        'title' => 'Recipe Cost Calculator',
                        'description' => 'Estimate ingredient costs and the cost per serving.',
                        'url' => route('tools.recipe-cost-calculator'),
                        'icon' => 'fa-receipt',
                        'keywords' => 'recipe ingredient grocery price cost serving',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'title' => 'Car Ownership Assistant',
                'description' => 'Track vehicle expenses, fuel, maintenance and ownership costs in a private account.',
                'icon' => 'fa-car',
                'url' => route('car-ownership.landing'),
                'tools' => [
                    [
                        'title' => 'Car Ownership Assistant',
                        'description' => 'Track vehicle expenses, fuel, maintenance and ownership costs in a private account.',
                        'url' => route('car-ownership.landing'),
                        'icon' => 'fa-car',
                        'keywords' => 'car vehicle ownership expenses fuel maintenance mileage cost',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'title' => 'Cooking & Recipes',
                'description' => 'Find recipes, plan meals and use practical kitchen tools.',
                'icon' => 'fa-utensils',
                'url' => '#cooking-tools',
                'tools' => [
                    [
                        'title' => 'Weekly Meal Planner',
                        'description' => 'Plan meals for the week and build a grocery list.',
                        'url' => route('meal-planner.index'),
                        'icon' => 'fa-calendar-alt',
                        'keywords' => 'weekly meal planner meals grocery shopping list',
                        'featured' => true,
                    ],
                    [
                        'title' => 'Cooking Timer',
                        'description' => 'Run multiple kitchen timers with quick presets.',
                        'url' => route('tools.cooking-timer'),
                        'icon' => 'fa-clock',
                        'keywords' => 'cooking kitchen timer countdown',
                        'featured' => false,
                    ],
                    [
                        'title' => 'Air Fryer Calculator',
                        'description' => 'Find starting temperatures and cooking times for common foods.',
                        'url' => route('tools.air-fryer-calculator'),
                        'icon' => 'fa-fire',
                        'keywords' => 'air fryer cooking time temperature food',
                        'featured' => false,
                    ],
                    [
                        'title' => 'Baking Calculator',
                        'description' => 'Scale bread and pizza dough recipes.',
                        'url' => route('tools.baking-calculator'),
                        'icon' => 'fa-bread-slice',
                        'keywords' => 'baking bread pizza dough flour hydration',
                        'featured' => false,
                    ],
                    [
                        'title' => 'Cooking Converter',
                        'description' => 'Convert cooking measurements and temperatures.',
                        'url' => route('tools.converter'),
                        'icon' => 'fa-exchange-alt',
                        'keywords' => 'cooking conversion cups grams temperature oven',
                        'featured' => true,
                    ],
                    [
                        'title' => 'Nutrition Calculator',
                        'description' => 'Estimate nutrition for ingredients and serving sizes.',
                        'url' => route('tools.nutrition-calculator'),
                        'icon' => 'fa-chart-pie',
                        'keywords' => 'nutrition calories protein carbs fat ingredients',
                        'featured' => false,
                    ],
                    [
                        'title' => 'Pantry Inventory',
                        'description' => 'Track kitchen ingredients and discover recipe ideas.',
                        'url' => route('tools.pantry-inventory'),
                        'icon' => 'fa-box',
                        'keywords' => 'pantry inventory ingredients kitchen stock',
                        'featured' => false,
                    ],
                    [
                        'title' => 'What Can I Cook?',
                        'description' => 'Find recipe ideas using ingredients you already have.',
                        'url' => route('tools.what'),
                        'icon' => 'fa-lightbulb',
                        'keywords' => 'what cook ingredients recipe ideas',
                        'featured' => false,
                    ],
                    [
                        'title' => 'Ingredient Substitution Tool',
                        'description' => 'Find practical substitutes and ratios for missing ingredients.',
                        'url' => route('tools.ingredient-substitution'),
                        'icon' => 'fa-exchange-alt',
                        'keywords' => 'ingredient substitute replacement ratio cooking',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'title' => 'Resources',
                'description' => 'Explore practical guides and other useful resources.',
                'icon' => 'fa-compass',
                'url' => '#more-tools',
                'tools' => [
                    [
                        'title' => 'Cooking Tips & Guides',
                        'description' => 'Explore practical guides, ingredient advice and kitchen techniques.',
                        'url' => route('cooking-tips.index'),
                        'icon' => 'fa-book',
                        'keywords' => 'cooking tips guides ingredients storage techniques',
                        'featured' => false,
                    ],
                ],
            ],
        ];
    }

    private function wantsMarkdown(Request $request): bool
    {
        $accept = strtolower((string) $request->header('Accept', ''));
        $md = strpos($accept, 'text/markdown');
        $html = strpos($accept, 'text/html');

        return $md !== false && ($html === false || $md < $html);
    }
}
