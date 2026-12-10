<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('kind', 20)->default('message');
            $table->string('alert_type', 20)->nullable();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->timestamp('shown_at')->nullable();
            $table->string('reply_code', 20)->nullable();

            $table->index(['receiver_id', 'kind', 'shown_at'], 'messages_receiver_kind_shown_idx');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_receiver_kind_shown_idx');
            $table->dropConstrainedForeignId('task_id');
            $table->dropColumn(['kind', 'alert_type', 'shown_at', 'reply_code']);
        });
    }
};
