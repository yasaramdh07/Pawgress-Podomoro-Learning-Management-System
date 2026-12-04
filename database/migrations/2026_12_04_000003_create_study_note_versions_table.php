<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_note_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_note_id')->constrained('study_notes')->cascadeOnDelete();
            $table->text('content');
            $table->string('source', 24);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['study_note_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_note_versions');
    }
};
