<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

#[Fillable(['tasty_id', 'slug', 'name', 'description', 'thumbnail_url', 'image_path', 'total_time_minutes', 'prep_time_minutes', 'cook_time_minutes', 'num_servings', 'nutrition', 'sections', 'instructions', 'recipe_category', 'recipe_cuisine', 'keywords', 'source_name', 'rights_status', 'indexable', 'posted_facebook', 'facebook_posted_at', 'facebook_post_id'])]
class Recipe extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Recipe $recipe) {
            if (Schema::hasColumn('recipes', 'slug') && ! $recipe->slug) {
                $base = Str::slug((string) $recipe->name);
                $base = $base !== '' ? $base : 'recipe';
                $slug = $base;
                $suffix = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }
                $recipe->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return Schema::hasColumn('recipes', 'slug') ? 'slug' : 'id';
    }

    public function getRouteKey(): string
    {
        $id = $this->getKey();
        $slug = (string) $this->getAttribute('slug');

        if ($id === null || $slug === '' || ! Schema::hasColumn('recipes', 'slug')) {
            return (string) $id;
        }

        return $id.'-'.$slug;
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $value = (string) $value;
        if (Schema::hasColumn('recipes', 'slug')) {
            $recipe = static::query()->where('slug', $value)->first();
            if ($recipe) {
                return $recipe;
            }

            if (preg_match('/^(\d+)(?:-.+)?$/', $value, $matches) === 1) {
                return static::query()->findOrFail((int) $matches[1]);
            }
        }

        return ctype_digit($value)
            ? static::query()->findOrFail((int) $value)
            : static::query()->where('slug', $value)->firstOrFail();
    }

    public function getImageAttribute(): string
    {
        return $this->image_path ? asset($this->image_path) : asset('assets/images/teachers/t-1.jpg');
    }

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'instructions' => 'array',
            'nutrition' => 'array',
            'posted_facebook' => 'boolean',
            'facebook_posted_at' => 'datetime',
            'facebook_scheduled_at' => 'datetime',
            'indexable' => 'boolean',
        ];
    }
}
