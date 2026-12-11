<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carbon_countries', function (Blueprint $table) {
            $table->id();
            $table->string('iso_code', 3)->unique();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->boolean('active')->default(false);
            $table->timestamps();
        });

        Schema::create('carbon_emission_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('provider', 100);
            $table->string('url', 500);
            $table->string('license', 255)->nullable();
            $table->text('methodology')->nullable();
            $table->timestamps();
        });

        Schema::create('carbon_emission_factors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->nullable()->constrained('carbon_countries')->nullOnDelete();
            $table->foreignId('source_id')->constrained('carbon_emission_sources')->cascadeOnDelete();
            $table->string('category', 100);
            $table->string('activity_type', 100);
            $table->string('fuel_type', 100)->nullable();
            $table->string('unit', 50);
            $table->decimal('factor_value', 15, 8);
            $table->string('factor_unit', 100);
            $table->decimal('co2_value', 15, 8)->nullable();
            $table->decimal('ch4_value', 15, 8)->nullable();
            $table->decimal('n2o_value', 15, 8)->nullable();
            $table->smallInteger('reference_year');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();
            $table->unique(
                ['country_id', 'source_id', 'category', 'activity_type', 'fuel_type', 'unit', 'reference_year'],
                'carbon_factor_natural_key'
            );
            $table->index(['category', 'activity_type', 'reference_year'], 'carbon_factor_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carbon_emission_factors');
        Schema::dropIfExists('carbon_emission_sources');
        Schema::dropIfExists('carbon_countries');
    }
};
