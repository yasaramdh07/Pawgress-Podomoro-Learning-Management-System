<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->constrained('users');
            $table->string('title', 160);
            $table->string('category', 20)->default('other');
            $table->text('note')->nullable();
            $table->date('activity_date')->nullable();
            $table->date('deadline')->nullable();
            $table->unsignedBigInteger('manual_target_amount')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamp('achieved_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'deleted_at']);
        });

        Schema::create('savings_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goal_id')->constrained('savings_goals')->cascadeOnDelete();
            $table->string('name', 160);
            $table->unsignedBigInteger('estimated_amount')->nullable();
            $table->unsignedBigInteger('actual_amount')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('goal_id');
        });

        Schema::create('savings_item_shares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('savings_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedTinyInteger('percent');

            $table->unique(['item_id', 'user_id']);
        });

        Schema::create('savings_contributions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goal_id')->constrained('savings_goals')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->unsignedBigInteger('amount');
            $table->date('contributed_on');
            $table->text('note')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['goal_id', 'contributed_on']);
        });

        Schema::create('savings_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('goal_id')->constrained('savings_goals')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('action', 40);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('summary');
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['goal_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_activity_logs');
        Schema::dropIfExists('savings_contributions');
        Schema::dropIfExists('savings_item_shares');
        Schema::dropIfExists('savings_items');
        Schema::dropIfExists('savings_goals');
    }
};
