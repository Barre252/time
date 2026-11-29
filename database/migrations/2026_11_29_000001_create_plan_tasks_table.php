<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Planned tasks for the daily planner. Separate from tracked entries:
        // a plan is what you intend to do in an hour, an entry is what you did.
        Schema::create('plan_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('hour'); // 0-23
            $table->string('title', 120);
            $table->string('status', 12)->default('todo');
            $table->timestamps();

            $table->index(['user_id', 'date', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_tasks');
    }
};
