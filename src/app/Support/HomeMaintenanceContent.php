<?php

namespace App\Support;

class HomeMaintenanceContent
{
    public const CATEGORIES = [
        'hvac' => 'HVAC',
        'plumbing' => 'Plumbing',
        'electrical' => 'Electrical & safety',
        'roof_exterior' => 'Roof & exterior',
        'kitchen_appliances' => 'Kitchen & appliances',
        'general' => 'General',
    ];

    public const COST_CATEGORIES = [
        'hvac' => 'HVAC',
        'plumbing' => 'Plumbing',
        'electrical' => 'Electrical',
        'roofing' => 'Roofing',
        'landscaping' => 'Landscaping',
        'appliances' => 'Appliances',
        'general_repairs' => 'General repairs',
        'other' => 'Other',
    ];

    public const CHECKLIST = [
        'hvac' => [
            'label' => 'HVAC',
            'icon' => 'fa-fan',
            'tasks' => [
                'Inspect the HVAC filter; replace it according to its label and equipment manual.',
                'Check supply and return vents for visible blockage.',
                'Test the thermostat and replace batteries if needed.',
                'Arrange professional servicing when recommended by the equipment manufacturer.',
            ],
        ],
        'plumbing' => [
            'label' => 'Plumbing',
            'icon' => 'fa-faucet',
            'tasks' => [
                'Check faucets and visible pipe joints for leaks.',
                'Look under sinks for moisture or water damage.',
                'Review the water heater manual for inspection and service guidance.',
                'Clean drains using methods suitable for the plumbing and product instructions.',
            ],
        ],
        'electrical' => [
            'label' => 'Electrical & safety',
            'icon' => 'fa-bolt',
            'tasks' => [
                'Test smoke and carbon monoxide alarms using their test buttons.',
                'Check the expiration date and condition of fire extinguishers.',
                'Look for visible damage to cords, outlets or switches; do not open electrical panels.',
                'Test GFCI outlets using the built-in test and reset buttons.',
            ],
        ],
        'roof_exterior' => [
            'label' => 'Roof & exterior',
            'icon' => 'fa-house',
            'tasks' => [
                'From the ground, look for visible roof damage or missing shingles.',
                'Clear gutters only when it is safe to do so, or arrange professional service.',
                'Check exterior walls for visible cracks, peeling paint or moisture.',
                'Inspect window and door seals for visible gaps or damage.',
            ],
        ],
        'kitchen_appliances' => [
            'label' => 'Kitchen & appliances',
            'icon' => 'fa-utensils',
            'tasks' => [
                'Clean refrigerator coils only as directed by the appliance manual.',
                'Check dishwasher filters and seals according to the manufacturer instructions.',
                'Clean the range hood filter using the recommended method.',
                'Inspect washing machine hoses for bulges, cracks or leaks.',
            ],
        ],
        'general' => [
            'label' => 'General',
            'icon' => 'fa-clipboard-check',
            'tasks' => [
                'Check exterior lighting and replace failed bulbs.',
                'Review emergency supplies and keep exits clear.',
                'Record repairs or inspections that should be tracked for this property.',
            ],
        ],
    ];

    public const SEASONAL_TASKS = [
        'spring' => [
            'Inspect the roof from the ground for visible winter damage.',
            'Clear gutters and downspouts if it is safe to do so.',
            'Check that exterior drainage moves water away from the home.',
            'Test the air-conditioning system before periods of heavy use.',
            'Inspect window screens and prepare outdoor areas.',
        ],
        'summer' => [
            'Check cooling equipment filters and vents using manufacturer guidance.',
            'Inspect irrigation for leaks and adjust watering to local restrictions.',
            'Check outdoor water connections for leaks.',
            'Inspect decks, fences and exterior steps for visible wear.',
        ],
        'fall' => [
            'Arrange heating-system service if recommended by its manufacturer.',
            'Clear gutters when conditions allow safe access.',
            'Inspect weather stripping around exterior doors and windows.',
            'Test smoke and carbon monoxide alarms.',
            'Protect outdoor plumbing where freezing temperatures are expected.',
        ],
        'winter' => [
            'Monitor indoor humidity and ventilation for condensation.',
            'Check doors and windows for noticeable drafts.',
            'Keep heating equipment clear and follow its safety instructions.',
            'Protect exposed pipes when local freezing conditions are expected.',
            'Watch for ice and snow hazards around entrances and walkways.',
        ],
    ];

    public const CLIMATE_REGIONS = [
        'mixed' => 'Variable or moderate seasons',
        'cold' => 'Freezing winters',
        'hot_dry' => 'Hot and dry',
        'hot_humid' => 'Hot and humid',
        'mild' => 'Mild or coastal',
    ];

    public static function seasonalAdditions(string $season, string $climate): array
    {
        $additions = [
            'cold' => [
                'fall' => ['Disconnect and protect outdoor hoses before freezing weather.'],
                'winter' => ['Know how to locate the main water shutoff before severe freezes.'],
            ],
            'hot_dry' => [
                'summer' => ['Check irrigation for leaks and follow local water-use restrictions.'],
                'fall' => ['Inspect caulking and exterior seals for heat and sun damage.'],
            ],
            'hot_humid' => [
                'summer' => ['Check for excess moisture in bathrooms, kitchens and enclosed areas.'],
                'fall' => ['Look for standing water and keep drainage paths clear.'],
            ],
            'mild' => [
                'spring' => ['Check exterior drainage after seasonal rain.'],
                'fall' => ['Inspect exterior seals before the wetter season.'],
            ],
        ];

        return $additions[$climate][$season] ?? [];
    }
}
