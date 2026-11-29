<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A recurring planned task ("Fajr at 05:00 every day"). Each day it
        // occurs on gets its own plan_tasks row, created the first time that
        // day is viewed, so every occurrence keeps its own status.
        Schema::create('plan_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->unsignedTinyInteger('hour'); // 0-23
            $table->string('frequency', 10); // weekly | monthly
            $table->unsignedTinyInteger('weekdays')->default(0); // bit 0 = Sunday ... bit 6 = Saturday
            $table->unsignedTinyInteger('interval_weeks')->default(1); // weekly only: 1 = every week, 2 = every other week
            $table->date('starts_on');
            $table->date('ends_on')->nullable(); // inclusive; null = no end
            $table->timestamps();

            $table->index(['user_id', 'starts_on']);
        });

        Schema::table('plan_tasks', function (Blueprint $table) {
            $table->foreignId('series_id')->nullable()->after('category_id')->constrained('plan_series')->cascadeOnDelete();
            // An occurrence removed by the user is soft-deleted so it is not created again.
            $table->softDeletes();
            $table->unique(['series_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('plan_tasks', function (Blueprint $table) {
            $table->dropUnique(['series_id', 'date']);
            $table->dropConstrainedForeignId('series_id');
            $table->dropSoftDeletes();
        });
        Schema::dropIfExists('plan_series');
    }
};
