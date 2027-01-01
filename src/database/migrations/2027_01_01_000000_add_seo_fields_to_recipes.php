<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('tasty_id');
            $table->string('recipe_category', 100)->nullable()->after('sections');
            $table->string('recipe_cuisine', 100)->nullable()->after('recipe_category');
            $table->text('keywords')->nullable()->after('recipe_cuisine');
            $table->string('source_name', 100)->default('Tasty')->after('keywords');
            $table->string('rights_status', 40)->default('third_party_source_review')->after('source_name');
            $table->boolean('indexable')->default(true)->after('rights_status');
        });

        foreach (DB::table('recipes')->select('id', 'name', 'slug')->orderBy('id')->cursor() as $recipe) {
            $base = Str::slug((string) $recipe->name);
            $base = $base !== '' ? $base : 'recipe';
            $slug = $base;
            $suffix = 1;

            while (DB::table('recipes')->where('slug', $slug)->where('id', '!=', $recipe->id)->exists()) {
                $slug = $base.'-'.$recipe->id.'-'.$suffix;
                $suffix++;
            }

            DB::table('recipes')->where('id', $recipe->id)->update([
                'slug' => $slug,
                'recipe_category' => $this->category((string) $recipe->name),
                'recipe_cuisine' => 'International',
                'keywords' => $this->keywords((string) $recipe->name),
                'source_name' => 'Tasty',
                'rights_status' => 'third_party_source_review',
                'indexable' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'recipe_category',
                'recipe_cuisine',
                'keywords',
                'source_name',
                'rights_status',
                'indexable',
            ]);
        });
    }

    private function category(string $name): string
    {
        $lower = strtolower($name);
        $map = [
            'Dessert' => ['cake', 'cookie', 'brownie', 'pie', 'pudding', 'muffin', 'ice cream', 'chocolate', 'cheesecake', 'cupcake', 'bread', 'tart'],
            'Breakfast' => ['pancake', 'waffle', 'omelet', 'omelette', 'breakfast', 'oatmeal', 'granola', 'french toast', 'egg'],
            'Salad' => ['salad', 'slaw'],
            'Soup' => ['soup', 'stew', 'chili', 'broth'],
            'Appetizer' => ['dip', 'appetizer', 'wings', 'bites', 'snack'],
            'Drink' => ['smoothie', 'cocktail', 'lemonade', 'drink', 'tea', 'coffee'],
            'Pasta' => ['pasta', 'spaghetti', 'lasagna', 'alfredo', 'penne', 'macaroni', 'noodle', 'rotini', 'ravioli', 'fettuccine'],
            'Chicken' => ['chicken'],
            'Beef' => ['beef', 'burger', 'steak', 'meatball'],
        ];

        foreach ($map as $category => $words) {
            foreach ($words as $word) {
                if (str_contains($lower, $word)) {
                    return $category;
                }
            }
        }

        return 'Main course';
    }

    private function keywords(string $name): string
    {
        return collect(preg_split('/[^a-z0-9]+/i', strtolower($name)))
            ->filter(fn ($word) => strlen($word) > 2)
            ->filter(fn ($word) => ! in_array($word, ['the', 'and', 'with', 'best', 'how', 'for'], true))
            ->push($this->category($name), 'easy recipe', 'homemade')
            ->map('strtolower')
            ->unique()
            ->implode(', ');
    }
};
