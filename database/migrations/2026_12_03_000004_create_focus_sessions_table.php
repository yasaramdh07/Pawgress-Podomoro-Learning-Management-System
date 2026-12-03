<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('focus_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 120)->nullable();
            $table->unsignedSmallInteger('planned_focus_min');
            $table->unsignedSmallInteger('planned_break_min');
            $table->unsignedSmallInteger('long_break_min')->default(15);
            $table->unsignedTinyInteger('cycles_target')->default(4);
            $table->unsignedTinyInteger('cycles_done')->default(0);
            $table->string('status', 16)->default('active');
            $table->string('phase', 16)->default('focus');
            $table->timestamp('phase_started_at')->nullable();
            $table->timestamp('phase_ends_at')->nullable();
            $table->unsignedInteger('paused_remaining_sec')->nullable();
            $table->unsignedInteger('actual_focus_sec')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('xp_earned')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('focus_sessions');
    }
};
