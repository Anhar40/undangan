<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            // Only a hash is stored so the widget never keeps a raw visitor IP.
            $table->string('ip_hash', 64)->index();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedInteger('message_count')->default(0);
            $table->unsignedInteger('tokens_used')->default(0);
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16);
            $table->text('content');
            $table->foreignId('ai_provider_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model', 120)->nullable();
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index(['chat_session_id', 'id']);
        });

        Schema::create('chat_faqs', function (Blueprint $table): void {
            $table->id();
            $table->text('question');
            $table->text('answer');
            // Extra trigger words, comma separated, for the instant answer cache.
            $table->text('keywords')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
        Schema::dropIfExists('chat_faqs');
    }
};
