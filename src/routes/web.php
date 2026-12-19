<?php

use App\Http\Controllers\AirFryerCalculatorController;
use App\Http\Controllers\BakingCalculatorController;
use App\Http\Controllers\CarbonFootprintController;
use App\Http\Controllers\CookingGuideController;
use App\Http\Controllers\ElectricityCalculatorController;
use App\Http\Controllers\FileConverterController;
use App\Http\Controllers\FuelCostCalculatorController;
use App\Http\Controllers\HolidayCalendarController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IngredientSubstitutionController;
use App\Http\Controllers\McpController;
use App\Http\Controllers\NutritionCalculatorController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PantryInventoryController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeCostCalculatorController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SocialAdminController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\WeeklyMealPlannerController;
use App\Http\Controllers\WorkingDaysController;
use App\Support\Categories;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::redirect('/index-4', '/', 301);
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/ads.txt', [SeoController::class, 'ads']);
Route::get('/llms.txt', [SeoController::class, 'llms']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/.well-known/mcp/server-card.json', [McpController::class, 'card'])->name('mcp.card');
Route::post('/mcp', [McpController::class, 'handle'])->middleware('throttle:60,1')->name('mcp.handle');
Route::get('/mcp', fn () => response('Use POST (MCP Streamable HTTP).', 405, ['Allow' => 'POST']));

Route::get('/{slug}', [PageController::class, 'show'])
    ->whereIn('slug', array_keys(PageController::PAGES))
    ->name('pages.show');

Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
Route::post('/recipes/import', [RecipeController::class, 'import'])->name('recipes.import');
Route::get('/recipes/feed', [RecipeController::class, 'feed'])->middleware('throttle:30,1')->name('recipes.feed');
Route::get('/tools/cooking-timer', [ToolController::class, 'cookingTimer'])->name('tools.cooking-timer');
Route::get('/tools/air-fryer-calculator', [AirFryerCalculatorController::class, 'index'])->name('tools.air-fryer-calculator');
Route::get('/tools/baking-calculator', [BakingCalculatorController::class, 'index'])->name('tools.baking-calculator');
Route::get('/tools/electricity/electricity-cost-calculator', [ElectricityCalculatorController::class, 'index'])->name('tools.electricity.calculator');
Route::get('/tools/electricity/{slug}', [ElectricityCalculatorController::class, 'appliance'])
    ->whereIn('slug', ['air-conditioner', 'refrigerator', 'electric-water-heater'])
    ->name('tools.electricity.appliance');
Route::get('/tools/fuel-cost-calculator', [FuelCostCalculatorController::class, 'index'])->name('tools.fuel.calculator');
Route::get('/tools/fuel/{slug}', [FuelCostCalculatorController::class, 'guide'])
    ->whereIn('slug', ['road-trip-cost-calculator', 'fuel-consumption-calculator'])
    ->name('tools.fuel.guide');
Route::get('/tools/recipe-cost-calculator', [RecipeCostCalculatorController::class, 'index'])->name('tools.recipe-cost-calculator');
Route::get('/tools/working-days-calculator', [WorkingDaysController::class, 'index'])->name('tools.working-days-calculator');
Route::get('/tools/carbon-footprint-calculator', [CarbonFootprintController::class, 'show'])
    ->defaults('module', 'overview')->name('tools.carbon-footprint-calculator');
Route::get('/tools/car-carbon-calculator', [CarbonFootprintController::class, 'show'])
    ->defaults('module', 'car')->name('tools.car-carbon-calculator');
Route::get('/tools/flight-carbon-calculator', [CarbonFootprintController::class, 'show'])
    ->defaults('module', 'flight')->name('tools.flight-carbon-calculator');
Route::get('/tools/electricity-carbon-calculator', [CarbonFootprintController::class, 'show'])
    ->defaults('module', 'electricity')->name('tools.electricity-carbon-calculator');
Route::get('/tools/household-carbon-calculator', [CarbonFootprintController::class, 'show'])
    ->defaults('module', 'household')->name('tools.household-carbon-calculator');
Route::get('/tools/personal-carbon-footprint', [CarbonFootprintController::class, 'show'])
    ->defaults('module', 'personal')->name('tools.personal-carbon-footprint');
Route::get('/api/carbon/countries', [CarbonFootprintController::class, 'countries'])
    ->middleware('throttle:60,1')->name('carbon.countries');
Route::get('/api/carbon/factors', [CarbonFootprintController::class, 'factors'])
    ->middleware('throttle:60,1')->name('carbon.factors');
foreach (['car', 'flight', 'electricity', 'household', 'personal'] as $carbonModule) {
    Route::post('/api/carbon/'.$carbonModule, [CarbonFootprintController::class, 'calculate'])
        ->defaults('module', $carbonModule)->middleware('throttle:30,1')->name('carbon.calculate.'.$carbonModule);
}
Route::get('/holidays/{country}/{year}', [HolidayCalendarController::class, 'show'])
    ->where(['country' => '[a-z-]+', 'year' => '[0-9]{4}'])->middleware('throttle:60,1')->name('holidays.show');
Route::get('/api/countries', [WorkingDaysController::class, 'countries'])->middleware('throttle:60,1')->name('working-days.countries');
Route::get('/api/countries/{country}/regions', [WorkingDaysController::class, 'regions'])
    ->where(['country' => '[A-Za-z]{2}'])->middleware('throttle:60,1')->name('working-days.regions');
Route::get('/api/holidays/{country}/{year}', [WorkingDaysController::class, 'holidays'])
    ->where(['country' => '[A-Za-z]{2}', 'year' => '[0-9]{4}'])->middleware('throttle:60,1')->name('working-days.holidays');
Route::post('/api/working-days/calculate', [WorkingDaysController::class, 'calculate'])
    ->middleware('throttle:60,1')->name('working-days.calculate');
Route::post('/api/working-days/add', [WorkingDaysController::class, 'add'])
    ->middleware('throttle:60,1')->name('working-days.add');
Route::post('/api/working-days/subtract', [WorkingDaysController::class, 'subtract'])
    ->middleware('throttle:60,1')->name('working-days.subtract');
Route::post('/tools/air-fryer-calculator/calculate', [AirFryerCalculatorController::class, 'calculate'])
    ->middleware('throttle:60,1')->name('tools.air-fryer-calculator.calculate');
Route::get('/tools/pantry-inventory', [PantryInventoryController::class, 'index'])->name('tools.pantry-inventory');
Route::post('/tools/pantry-inventory/recipes', [PantryInventoryController::class, 'recipes'])
    ->middleware('throttle:30,1')->name('tools.pantry-inventory.recipes');
Route::get('/tools/cooking-converter', [ToolController::class, 'converter'])->name('tools.converter');
Route::get('/tools/nutrition-calculator', [NutritionCalculatorController::class, 'index'])->name('tools.nutrition-calculator');
Route::get('/tools/nutrition-calculator/search', [NutritionCalculatorController::class, 'search'])->middleware('throttle:60,1')->name('tools.nutrition-calculator.search');
Route::post('/tools/nutrition-calculator/calculate', [NutritionCalculatorController::class, 'calculate'])->middleware('throttle:60,1')->name('tools.nutrition-calculator.calculate');
Route::get('/what-can-i-cook', [ToolController::class, 'whatCanICook'])->name('tools.what');

Route::get('/tools/ingredient-substitution', [IngredientSubstitutionController::class, 'index'])->name('tools.ingredient-substitution');
Route::post('/tools/ingredient-substitution/search', [IngredientSubstitutionController::class, 'search'])
    ->middleware('throttle:60,1')->name('tools.ingredient-substitution.search');
Route::get('/ingredient-substitutes/{slug}', [IngredientSubstitutionController::class, 'guide'])
    ->where('slug', '[a-z0-9-]+')->name('ingredient-guides.show');

Route::prefix('cooking-tips')->name('cooking-tips.')->group(function () {
    Route::get('/', [CookingGuideController::class, 'index'])->name('index');
    Route::get('/search', [CookingGuideController::class, 'search'])->middleware('throttle:60,1')->name('search');
    Route::get('/{category}', [CookingGuideController::class, 'category'])->name('category');
    Route::get('/{category}/{guide}', [CookingGuideController::class, 'show'])->name('show');
});

Route::prefix('weekly-meal-planner')->name('meal-planner.')->group(function () {
    Route::get('/', [WeeklyMealPlannerController::class, 'index'])->name('index');
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('/generate', [WeeklyMealPlannerController::class, 'generate'])->name('generate');
        Route::post('/replace-meal', [WeeklyMealPlannerController::class, 'replaceMeal'])->name('replace');
        Route::post('/shopping-list', [WeeklyMealPlannerController::class, 'shoppingList'])->name('shopping-list');
    });
});

Route::get('/tools/file-converter', [FileConverterController::class, 'index'])->name('tools.file-converter');
Route::get('/tools/{converter}', [FileConverterController::class, 'page'])
    ->whereIn('converter', app(\App\Services\FileConversion\FileConversionService::class)->pageSlugs())
    ->name('tools.file-converter.page');
Route::post('/tools/file-converter/{converter}/convert', [FileConverterController::class, 'convert'])
    ->whereIn('converter', array_keys(config('file-converter.conversions', [])))
    ->middleware('throttle:15,1')
    ->name('tools.file-converter.convert');

Route::prefix('social-admin')->name('social.')->group(function () {
    Route::get('/login', [SocialAdminController::class, 'loginForm'])->name('login');
    Route::post('/login', [SocialAdminController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware('auth')->group(function () {
        Route::get('/', [SocialAdminController::class, 'index'])->name('index');
        Route::post('/logout', [SocialAdminController::class, 'logout'])->name('logout');
        Route::patch('/advertising/{provider}', [SocialAdminController::class, 'updateAdvertisingProvider'])
            ->whereIn('provider', ['google_adsense', 'adsterra'])
            ->name('advertising.update');
        Route::post('/recipes/fetch', [SocialAdminController::class, 'fetchRecipes'])->middleware('throttle:30,1')->name('recipes.fetch');
        Route::post('/tools/{tool}/facebook', [SocialAdminController::class, 'publishTool'])
            ->where('tool', '[a-z-]+')->middleware('throttle:20,1')->name('tools.publish');
        Route::post('/recipes/{recipe}/facebook', [SocialAdminController::class, 'publishFacebook'])->whereNumber('recipe')->middleware('throttle:20,1')->name('facebook.publish');
        Route::post('/recipes/{recipe}/facebook/schedule', [SocialAdminController::class, 'scheduleFacebook'])->whereNumber('recipe')->middleware('throttle:20,1')->name('facebook.schedule');
        Route::post('/recipes/{recipe}/facebook/sync', [SocialAdminController::class, 'syncFacebook'])->whereNumber('recipe')->middleware('throttle:20,1')->name('facebook.sync');
        Route::post('/recipes/{recipe}/facebook/toggle', [SocialAdminController::class, 'toggleFacebook'])->whereNumber('recipe')->name('facebook.toggle');
    });
});

Route::get('/category/{slug}', [RecipeController::class, 'categoryPage'])->whereIn('slug', array_keys(Categories::ALL))->name('categories.show');
Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->whereNumber('recipe')->name('recipes.show');
