<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->string('endpoint_hash', 64)->unique();
            $table->string('p256dh', 255);
            $table->string('auth', 255);
            $table->string('content_encoding', 32)->default('aes128gcm');
            $table->string('user_agent', 512)->nullable();
            $table->string('label', 120);
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('notification_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('alert')->default(true);
            $table->boolean('message')->default(true);
            $table->boolean('task_deadline')->default(true);
            $table->boolean('timer')->default(true);
            $table->boolean('agenda')->default(false);
            $table->boolean('deadline_evening')->default(true);
            $table->boolean('deadline_2h')->default(true);
            $table->boolean('deadline_morning')->default(false);
            $table->boolean('quiet_enabled')->default(true);
            $table->string('quiet_start', 5)->default('22:00');
            $table->string('quiet_end', 5)->default('06:00');
            $table->boolean('hide_preview')->default(false);
            $table->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('dedupe_key', 191);
            $table->foreignId('subscription_id')->nullable()->constrained('push_subscriptions')->nullOnDelete();
            $table->string('status', 32);
            $table->string('error_code', 64)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'type', 'dedupe_key']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('notification_settings');
        Schema::dropIfExists('push_subscriptions');
    }
};
