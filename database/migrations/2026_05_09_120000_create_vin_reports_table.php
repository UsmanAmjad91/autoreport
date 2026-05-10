<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vin_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('vin', 17)->index();

            // Quick-glance summary fields (decoded from response)
            $table->string('make')->nullable();
            $table->string('model')->nullable();
            $table->string('model_year')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('body_class')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('plant_country')->nullable();
            $table->string('engine')->nullable();
            $table->string('fuel_type')->nullable();
            $table->string('transmission')->nullable();

            // Recall summary
            $table->unsignedInteger('recalls_count')->default(0);

            // Provider used: nhtsa | vinaudit | clearvin | autocheck | carfax
            $table->string('provider')->default('nhtsa');

            // Full raw payloads for archival / re-rendering the report later
            $table->json('decoded_data')->nullable();
            $table->json('recalls_data')->nullable();
            $table->json('extra_data')->nullable(); // for paid-provider extras

            // Status flags
            $table->boolean('is_valid_vin')->default(true);
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'vin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vin_reports');
    }
};
