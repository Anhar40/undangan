<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            // Only openai_compatible is implemented; the column keeps room for
            // more adapters without another migration.
            $table->string('driver', 40)->default('openai_compatible');
            $table->string('base_url', 255)->nullable();
            $table->string('model', 120);
            // Encrypted by the model cast, so the ciphertext needs text.
            $table->text('api_key');
            $table->decimal('temperature', 3, 2)->default(0.30);
            $table->unsignedInteger('max_tokens')->default(400);
            $table->unsignedInteger('timeout')->default(15);
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 40)->nullable();
            $table->text('last_test_message')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};
