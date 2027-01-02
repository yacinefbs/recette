<?php

namespace App\Services;

use App\Models\Recipe;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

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
        foreach ($results as $r) {
            if ($this->store($r)) {
                $count++;
            }
        }

        return $count;
    }

    /** Re-fetches every recipe from the API to fill in newly stored fields. Returns the number updated. */
    public function refresh(): int
    {
        $total = 0;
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
                $total += $this->store($r, true) ? 1 : 0;
            }
        }

        return $total;
    }

    private function store(array $r, bool $onlyExisting = false): bool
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
        $category = $this->category($r);
        $cuisine = $this->cuisine($r);
        $keywords = $this->keywords($r);
        $slug = $this->uniqueSlug((string) $r['name'], $recipe->exists ? $recipe->id : null);
        $fields = [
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
        ];
        if (Schema::hasColumn('recipes', 'slug')) {
            $fields['slug'] = $recipe->slug ?: $slug;
        }
        if (Schema::hasColumn('recipes', 'recipe_category')) {
            $fields['recipe_category'] = $category;
        }
        if (Schema::hasColumn('recipes', 'recipe_cuisine')) {
            $fields['recipe_cuisine'] = $cuisine;
        }
        if (Schema::hasColumn('recipes', 'keywords')) {
            $fields['keywords'] = $keywords;
        }
        if (Schema::hasColumn('recipes', 'source_name')) {
            $fields['source_name'] = 'Tasty';
        }
        if (Schema::hasColumn('recipes', 'rights_status')) {
            $fields['rights_status'] = $recipe->rights_status ?: 'third_party_source_review';
        }
        if (Schema::hasColumn('recipes', 'indexable')) {
            $fields['indexable'] = $recipe->indexable ?? true;
        }
        $recipe->fill($fields);
        $recipe->save();
        if ($wasNew || $recipe->wasChanged()) {
            $url = rtrim((string) config('app.url'), '/').route('recipes.show', $recipe, false);
            $this->indexNow->submitUrls([$url]);
        }
        $this->downloadImage($recipe);

        return true;
    }

    private function category(array $recipe): ?string
    {
        $category = trim((string) ($recipe['recipe_category'] ?? ''));
        if ($category !== '') {
            return Str::limit($category, 100, '');
        }

        return $this->tagValue($recipe, 'category', 100);
    }

    private function cuisine(array $recipe): ?string
    {
        return $this->tagValue($recipe, 'cuisine', 80);
    }

    private function tagValue(array $recipe, string $type, int $limit): ?string
    {
        foreach ($recipe['tags'] ?? [] as $tag) {
            if (! is_array($tag) || strtolower((string) ($tag['type'] ?? '')) !== $type) {
                continue;
            }

            $name = trim((string) ($tag['name'] ?? ($tag['display_name'] ?? '')));
            if ($name !== '') {
                return Str::limit($name, $limit, '');
            }
        }

        return null;
    }

    private function keywords(array $recipe): ?string
    {
        $keywords = collect($recipe['tags'] ?? [])
            ->map(fn ($tag) => is_array($tag) ? trim((string) ($tag['name'] ?? ($tag['display_name'] ?? ''))) : '')
            ->filter()
            ->unique()
            ->implode(', ');

        return $keywords !== '' ? $keywords : null;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        if (! Schema::hasColumn('recipes', 'slug')) {
            return 'recipe';
        }

        $base = Str::slug($name);
        $slug = $base !== '' ? $base : 'recipe';

        if (! Recipe::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            return $slug;
        }

        $suffix = $ignoreId ?: (Recipe::max('id') + 1);

        return $slug.'-'.$suffix;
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
