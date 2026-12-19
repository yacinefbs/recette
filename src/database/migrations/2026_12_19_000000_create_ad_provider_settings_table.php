<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_provider_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 50)->unique();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        $timestamp = now();
        DB::table('ad_provider_settings')->insert([
            ['provider' => 'google_adsense', 'enabled' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            ['provider' => 'adsterra', 'enabled' => true, 'created_at' => $timestamp, 'updated_at' => $timestamp],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_provider_settings');
    }
};
