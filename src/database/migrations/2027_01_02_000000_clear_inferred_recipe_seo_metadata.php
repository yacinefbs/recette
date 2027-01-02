<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_seo_metadata_backups', function (Blueprint $table) {
            $table->unsignedBigInteger('recipe_id')->primary();
            $table->string('recipe_category', 100)->nullable();
            $table->string('recipe_cuisine', 100)->nullable();
            $table->text('keywords')->nullable();
        });

        DB::table('recipes')
            ->select('id', 'recipe_category', 'recipe_cuisine', 'keywords')
            ->orderBy('id')
            ->chunkById(100, function ($recipes): void {
                $backups = [];
                foreach ($recipes as $recipe) {
                    $backups[] = [
                        'recipe_id' => $recipe->id,
                        'recipe_category' => $recipe->recipe_category,
                        'recipe_cuisine' => $recipe->recipe_cuisine,
                        'keywords' => $recipe->keywords,
                    ];
                }

                if ($backups !== []) {
                    DB::table('recipe_seo_metadata_backups')->insert($backups);
                }

                $inferredCuisineIds = $recipes
                    ->filter(fn ($recipe) => $recipe->recipe_cuisine === 'International')
                    ->pluck('id');

                if ($inferredCuisineIds->isNotEmpty()) {
                    DB::table('recipes')->whereIn('id', $inferredCuisineIds)->update(['recipe_cuisine' => null]);
                }
            });

        DB::table('recipes')->update([
            'recipe_category' => null,
            'keywords' => null,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('recipe_seo_metadata_backups')) {
            return;
        }

        DB::table('recipe_seo_metadata_backups')
            ->orderBy('recipe_id')
            ->chunkById(100, function ($backups): void {
                foreach ($backups as $backup) {
                    $recipe = DB::table('recipes')->where('id', $backup->recipe_id)->first();
                    if (! $recipe) {
                        continue;
                    }

                    $updates = [];
                    foreach (['recipe_category', 'recipe_cuisine', 'keywords'] as $field) {
                        if ($recipe->{$field} === null) {
                            $updates[$field] = $backup->{$field};
                        }
                    }

                    if ($updates !== []) {
                        DB::table('recipes')->where('id', $backup->recipe_id)->update($updates);
                    }
                }
            }, 'recipe_id');

        Schema::drop('recipe_seo_metadata_backups');
    }
};
