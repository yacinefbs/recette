<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_maintenance_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('car_ownership_users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('property_type', 40);
            $table->string('address', 255)->nullable();
            $table->string('zip_code', 20)->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->unsignedInteger('square_feet')->nullable();
            $table->unsignedTinyInteger('floors')->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->decimal('bathrooms', 4, 1)->nullable();
            $table->string('heating_type', 60)->nullable();
            $table->string('cooling_type', 60)->nullable();
            $table->string('roof_type', 60)->nullable();
            $table->boolean('garage_available')->default(false);
            $table->string('ownership_type', 20)->default('owner');
            $table->timestamps();
            $table->index(['owner_id', 'created_at'], 'idx_hm_property_owner_created');
        });

        Schema::create('home_maintenance_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('car_ownership_users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('home_maintenance_properties')->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('category', 40)->default('general');
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->date('next_due_date')->nullable();
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->string('priority', 20)->default('normal');
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'completed_at', 'due_date'], 'idx_hm_task_owner_completion_due');
            $table->index(['property_id', 'category'], 'idx_hm_task_property_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_maintenance_tasks');
        Schema::dropIfExists('home_maintenance_properties');
    }
};
