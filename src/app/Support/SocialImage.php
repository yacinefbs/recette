<?php

namespace App\Support;

class SocialImage
{
    private const MAP = [
        '' => 'home',
        'weekly-meal-planner' => 'weekly-meal-planner',
        'tools/cooking-timer' => 'cooking-timer',
        'tools/air-fryer-calculator' => 'air-fryer-calculator',
        'tools/baking-calculator' => 'baking-calculator',
        'tools/electricity/electricity-cost-calculator' => 'electricity-cost-calculator',
        'tools/electricity/air-conditioner' => 'electricity-cost-calculator',
        'tools/electricity/refrigerator' => 'electricity-cost-calculator',
        'tools/electricity/electric-water-heater' => 'electricity-cost-calculator',
        'tools/fuel-cost-calculator' => 'fuel-cost-calculator',
        'tools/fuel/road-trip-cost-calculator' => 'fuel-cost-calculator',
        'tools/fuel/fuel-consumption-calculator' => 'fuel-cost-calculator',
        'tools/recipe-cost-calculator' => 'recipe-cost-calculator',
        'tools/working-days-calculator' => 'working-days-calculator',
        'tools/carbon-footprint-calculator' => 'carbon-footprint',
        'tools/car-carbon-calculator' => 'car-carbon',
        'tools/flight-carbon-calculator' => 'flight-carbon',
        'tools/electricity-carbon-calculator' => 'electricity-carbon',
        'tools/household-carbon-calculator' => 'household-carbon',
        'tools/personal-carbon-footprint' => 'personal-carbon',
        'tools/pantry-inventory' => 'pantry-inventory',
        'tools/nutrition-calculator' => 'nutrition-calculator',
        'tools/cooking-converter' => 'cooking-converter',
        'tools/file-converter' => 'file-converter',
        'what-can-i-cook' => 'what-can-i-cook',
        'tools/ingredient-substitution' => 'ingredient-substitution',
        'editorial-policy' => 'editorial-policy',
        'car-ownership' => 'car-ownership-assistant',
    ];

    /** @return array{url:string,width:int,height:int,type:string}|null */
    public static function forUrl(?string $url): ?array
    {
        $path = trim((string) parse_url((string) $url, PHP_URL_PATH), '/');
        $slug = self::MAP[$path] ?? (str_starts_with($path, 'ingredient-substitutes/') ? 'ingredient-substitution' : null);
        if (! $slug) {
            return null;
        }

        $file = in_array($slug, [
            'carbon-footprint',
            'car-carbon',
            'flight-carbon',
            'electricity-carbon',
            'household-carbon',
            'personal-carbon',
        ], true)
            ? "images/og/og-{$slug}.jpg"
            : "assets/images/social/{$slug}-og.jpg";
        if (! is_file(public_path($file))) {
            return null;
        }

        return ['url' => asset($file), 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg'];
    }
}
