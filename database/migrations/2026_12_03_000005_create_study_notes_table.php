<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('focus_sessions')->nullOnDelete();
            $table->string('subject', 120);
            $table->string('material', 160);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->text('content');
            $table->boolean('is_private')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'subject']);
            $table->index(['is_private', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_notes');
    }
};
