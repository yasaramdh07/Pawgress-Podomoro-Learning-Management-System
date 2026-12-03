<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('focus_minutes')->default(0);
            $table->unsignedInteger('sessions_completed')->default(0);
            $table->unsignedInteger('tasks_completed')->default(0);
            $table->unsignedInteger('xp')->default(0);
            $table->boolean('bonus_xp_awarded')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index(['date', 'focus_minutes']);
        });

        Schema::create('streaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->date('last_active_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('streaks');
        Schema::dropIfExists('daily_stats');
    }
};
