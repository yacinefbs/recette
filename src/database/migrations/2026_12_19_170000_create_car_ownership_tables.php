<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_ownership_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('car_ownership_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('car_ownership_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('car_ownership_users')->cascadeOnDelete();
            $table->string('make', 100);
            $table->string('model', 100);
            $table->unsignedSmallInteger('year');
            $table->string('trim', 100)->nullable();
            $table->string('engine_type', 100)->nullable();
            $table->string('fuel_type', 30);
            $table->string('transmission', 50)->nullable();
            $table->longText('vin')->nullable();
            $table->longText('license_plate')->nullable();
            $table->unsignedInteger('current_mileage')->default(0);
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 12, 2)->nullable();
            $table->unsignedInteger('purchase_mileage')->nullable();
            $table->string('condition', 30)->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'created_at']);
        });

        Schema::create('car_ownership_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('car_ownership_vehicles')->cascadeOnDelete();
            $table->string('category', 30);
            $table->decimal('amount', 12, 2);
            $table->date('occurred_on');
            $table->unsignedInteger('mileage')->nullable();
            $table->string('description', 255)->nullable();
            $table->string('service_provider', 160)->nullable();
            $table->string('source', 30)->default('manual');
            $table->timestamps();
            $table->index(['vehicle_id', 'occurred_on']);
            $table->index(['vehicle_id', 'category']);
        });

        Schema::create('car_ownership_maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('car_ownership_vehicles')->cascadeOnDelete();
            $table->string('task_name', 160);
            $table->date('last_service_date')->nullable();
            $table->unsignedInteger('last_service_mileage')->nullable();
            $table->unsignedInteger('interval_days')->nullable();
            $table->unsignedInteger('interval_miles')->nullable();
            $table->date('next_due_date')->nullable();
            $table->unsignedInteger('next_due_mileage')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'next_due_date'], 'idx_co_ms_vehicle_due_date');
            $table->index(['vehicle_id', 'next_due_mileage'], 'idx_co_ms_vehicle_due_mileage');
        });

        Schema::create('car_ownership_maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('car_ownership_vehicles')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('car_ownership_maintenance_schedules')->nullOnDelete();
            $table->string('task_name', 160);
            $table->date('service_date');
            $table->unsignedInteger('mileage')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'service_date'], 'idx_co_mr_vehicle_service');
        });

        Schema::create('car_ownership_fuel_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('car_ownership_vehicles')->cascadeOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained('car_ownership_expenses')->nullOnDelete();
            $table->string('fuel_type', 30);
            $table->date('filled_on');
            $table->unsignedInteger('mileage');
            $table->decimal('quantity', 10, 3);
            $table->string('quantity_unit', 10);
            $table->decimal('price_per_unit', 10, 4);
            $table->decimal('total_cost', 12, 2);
            $table->boolean('full_tank')->default(false);
            $table->string('station', 160)->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'filled_on']);
            $table->index(['vehicle_id', 'mileage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_ownership_fuel_records');
        Schema::dropIfExists('car_ownership_maintenance_records');
        Schema::dropIfExists('car_ownership_maintenance_schedules');
        Schema::dropIfExists('car_ownership_expenses');
        Schema::dropIfExists('car_ownership_vehicles');
        Schema::dropIfExists('car_ownership_password_reset_tokens');
        Schema::dropIfExists('car_ownership_users');
    }
};
