<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->dateTime('deadline')->nullable();
            $table->string('priority', 16)->default('medium');
            $table->string('status', 16)->default('todo');
            $table->boolean('is_private')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('xp_awarded_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'deadline']);
            $table->index(['is_private', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
