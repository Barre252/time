<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional finish time for planned tasks and repeating tasks:
        // the hour the task ends (1-24, exclusive). Null = just the start hour.
        foreach (['plan_tasks', 'plan_series'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedTinyInteger('end_hour')->nullable()->after('hour');
            });
        }
    }

    public function down(): void
    {
        foreach (['plan_tasks', 'plan_series'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('end_hour');
            });
        }
    }
};
