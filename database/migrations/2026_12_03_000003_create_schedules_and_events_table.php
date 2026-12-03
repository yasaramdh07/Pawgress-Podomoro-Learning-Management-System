<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('type', 20)->default('study');
            $table->unsignedTinyInteger('day_of_week');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->boolean('is_private')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'day_of_week']);
            $table->index(['is_private', 'day_of_week']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->date('date');
            $table->string('start_time', 5)->nullable();
            $table->string('end_time', 5)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_private')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'date']);
            $table->index(['is_private', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
        Schema::dropIfExists('schedules');
    }
};
