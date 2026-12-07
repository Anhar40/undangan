<?php

namespace App\Services\Chat;

use App\Contracts\ChatProvider;
use App\Data\ChatCompletionResult;
use App\Exceptions\Chat\ChatUnavailableException;
use App\Models\AiProvider;
use App\Services\Chat\Providers\OpenAiCompatibleProvider;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tries the configured providers in priority order. A provider that times out,
 * rate-limits or returns garbage never breaks the chat: the next one answers.
 */
class ChatProviderManager
{
    public function __construct(
        private readonly OpenAiCompatibleProvider $openAiCompatible,
    ) {}

    public function driverFor(AiProvider $provider): ChatProvider
    {
        return match ($provider->driver) {
            'openai_compatible' => $this->openAiCompatible,
            default => throw new ChatUnavailableException(
                'Driver provider "'.$provider->driver.'" belum didukung.',
            ),
        };
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function complete(array $messages, array $options = []): ChatCompletionResult
    {
        $providers = AiProvider::query()->active()->inFallbackOrder()->get();

        if ($providers->isEmpty()) {
            throw new ChatUnavailableException('Belum ada provider AI yang aktif.');
        }

        $failures = [];

        foreach ($providers as $provider) {
            try {
                return $this->driverFor($provider)->complete($provider, $messages, $options);
            } catch (Throwable $exception) {
                $failures[] = $provider->name.': '.$exception->getMessage();

                Log::warning('chat.provider_failed', [
                    'provider_id' => $provider->id,
                    'provider' => $provider->name,
                    'message' => mb_substr($exception->getMessage(), 0, 300),
                ]);
            }
        }

        throw new ChatUnavailableException('Semua provider AI gagal. '.implode(' | ', $failures));
    }

    /** One short call used by the admin "Test connection" button. */
    public function test(AiProvider $provider): ChatCompletionResult
    {
        return $this->driverFor($provider)->complete(
            $provider,
            [
                ['role' => 'system', 'content' => 'Balas hanya dengan kata: OK'],
                ['role' => 'user', 'content' => 'Tes koneksi.'],
            ],
            ['max_tokens' => 8, 'temperature' => 0],
        );
    }
}
