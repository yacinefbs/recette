<?php

namespace App\Services;

use App\Models\Recipe;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class TastyService
{
    public const BATCH_SIZE = 40;

    public function __construct(private readonly IndexNowService $indexNow) {}

    /** Fetches a batch of recipes from the API and saves them to the database. Returns the number of recipes processed. */
    public function import(string $query = ''): int
    {
        // Without a search term, each import continues where the previous one stopped
        $params = ['from' => $query === '' ? Recipe::count() : 0, 'size' => self::BATCH_SIZE];
        if ($query !== '') {
            $params['q'] = $query;
        }

        $results = Http::baseUrl('https://'.config('services.tasty.host'))
            ->withHeaders([
                'x-rapidapi-key' => config('services.tasty.key'),
                'x-rapidapi-host' => config('services.tasty.host'),
            ])
            ->timeout(20)
            ->get('/recipes/list', $params)
            ->throw()
            ->json('results', []);

        $count = 0;
        $changedUrls = [];
        foreach ($results as $r) {
            if ($this->store($r, $changedUrls)) {
                $count++;
            }
        }

        $this->indexNow->submitUrls($changedUrls);

        return $count;
    }

    /** Re-fetches every recipe from the API to fill in newly stored fields. Returns the number updated. */
    public function refresh(): int
    {
        $total = 0;
        $changedUrls = [];
        for ($from = 0; $from < Recipe::count() + self::BATCH_SIZE; $from += self::BATCH_SIZE) {
            $results = Http::baseUrl('https://'.config('services.tasty.host'))
                ->withHeaders([
                    'x-rapidapi-key' => config('services.tasty.key'),
                    'x-rapidapi-host' => config('services.tasty.host'),
                ])
                ->timeout(20)
                ->get('/recipes/list', ['from' => $from, 'size' => self::BATCH_SIZE])
                ->throw()
                ->json('results', []);

            if (! $results) {
                break;
            }
            foreach ($results as $r) {
                $total += $this->store($r, $changedUrls, true) ? 1 : 0;
            }
        }

        $this->indexNow->submitUrls($changedUrls);

        return $total;
    }

    private function store(array $r, array &$changedUrls, bool $onlyExisting = false): bool
    {
        // Entries without instructions (e.g. compilations) are not recipes
        if (empty($r['id']) || empty($r['name']) || empty($r['instructions'])) {
            return false;
        }
        if ($onlyExisting && ! Recipe::where('tasty_id', $r['id'])->exists()) {
            return false;
        }

        $nutrition = collect($r['nutrition'] ?? [])->only(['calories', 'carbohydrates', 'fat', 'fiber', 'protein', 'sugar'])->all();

        $recipe = Recipe::firstOrNew(['tasty_id' => $r['id']]);
        $wasNew = ! $recipe->exists;
        $recipe->fill([
            'name' => $r['name'],
            'description' => $r['description'] ?? null,
            'thumbnail_url' => $r['thumbnail_url'] ?? null,
            'total_time_minutes' => $r['total_time_minutes'] ?? null,
            'prep_time_minutes' => $r['prep_time_minutes'] ?? null,
            'cook_time_minutes' => $r['cook_time_minutes'] ?? null,
            'num_servings' => $r['num_servings'] ?? null,
            'nutrition' => $nutrition ?: null,
            'sections' => $r['sections'] ?? [],
            'instructions' => $r['instructions'],
        ]);
        $recipe->save();
        if ($wasNew || $recipe->wasChanged()) {
            $changedUrls[] = rtrim((string) config('app.url'), '/').route('recipes.show', $recipe, false);
        }
        $this->downloadImage($recipe);

        return true;
    }

    /** Downloads the image into public/images/recipes and stores its path. */
    public function downloadImage(Recipe $recipe): void
    {
        if (! $recipe->thumbnail_url || ($recipe->image_path && is_file(public_path($recipe->image_path)))) {
            return;
        }

        try {
            $response = Http::timeout(20)->get($recipe->thumbnail_url);
        } catch (\Throwable) {
            return;
        }

        $ext = strtolower(pathinfo(parse_url($recipe->thumbnail_url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        if (! $response->successful() || ! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return;
        }

        File::ensureDirectoryExists(public_path('images/recipes'));
        $path = "images/recipes/{$recipe->tasty_id}.{$ext}";
        file_put_contents(public_path($path), $response->body());
        $recipe->update(['image_path' => $path]);
    }
}
