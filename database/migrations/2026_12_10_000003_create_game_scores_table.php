<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('game', 40);
            $table->unsignedInteger('score');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'game', 'score'], 'game_scores_user_game_score_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_scores');
    }
};
