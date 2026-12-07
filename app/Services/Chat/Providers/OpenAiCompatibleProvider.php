<?php

namespace App\Services\Chat\Providers;

use App\Contracts\ChatProvider;
use App\Data\ChatCompletionResult;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The OpenAI chat-completions wire format, which OpenRouter, Groq, DeepSeek,
 * Together, Fireworks, Mistral and most gateways also speak. Supporting a new
 * vendor is therefore a base_url + model pair in the admin panel, not code.
 */
class OpenAiCompatibleProvider implements ChatProvider
{
    public function complete(AiProvider $provider, array $messages, array $options = []): ChatCompletionResult
    {
        $payload = array_filter([
            'model' => $provider->model,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? $provider->temperature,
            'max_tokens' => $options['max_tokens'] ?? $provider->max_tokens,
            'stream' => false,
        ], static fn ($value): bool => $value !== null);

        $response = Http::withToken((string) $provider->api_key)
            ->acceptJson()
            ->asJson()
            ->timeout(max(5, (int) $provider->timeout))
            ->connectTimeout(5)
            ->post($provider->endpoint(), $payload);

        if ($response->failed()) {
            // The body can echo the key back in some gateways, so only the
            // status and a short, scrubbed excerpt are surfaced.
            $excerpt = mb_substr(strip_tags((string) $response->body()), 0, 200);

            throw new RuntimeException(
                'Provider menolak permintaan (HTTP '.$response->status().'): '.$excerpt,
            );
        }

        $content = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('Provider mengembalikan jawaban kosong.');
        }

        return new ChatCompletionResult(
            content: trim($content),
            tokensIn: (int) (data_get($response->json(), 'usage.prompt_tokens') ?? 0),
            tokensOut: (int) (data_get($response->json(), 'usage.completion_tokens') ?? 0),
            model: (string) (data_get($response->json(), 'model') ?? $provider->model),
            providerId: (int) $provider->id,
        );
    }
}
