<?php

namespace App\Services\Chat;

use App\Exceptions\Chat\ChatUnavailableException;
use App\Models\ChatFaq;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Support\ChatSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatService
{
    /** Only the tail of the conversation is sent, to keep the prompt cheap. */
    private const HISTORY_LIMIT = 6;

    public function __construct(
        private readonly ChatContextBuilder $contextBuilder,
        private readonly ChatGuard $guard,
        private readonly ChatProviderManager $providers,
    ) {}

    /**
     * Store the visitor message and return the assistant reply.
     */
    public function reply(ChatSession $session, string $rawMessage): ChatMessage
    {
        $message = $this->guard->sanitizeUserMessage($rawMessage);

        $session->messages()->create([
            'role' => ChatMessage::ROLE_USER,
            'content' => $message,
        ]);
        $session->increment('message_count');

        if ($this->budgetExhausted($session)) {
            return $this->storeAssistant($session, $this->limitMessage(), 0, 0, 0);
        }

        $faqAnswer = $this->matchFaq($message);

        if ($faqAnswer !== null) {
            // A canned answer costs no tokens and cannot drift from the site.
            return $this->storeAssistant($session, $faqAnswer, 0, 0, 0);
        }

        $context = $this->contextBuilder->build();
        $messages = $this->buildMessages($session, $context['text']);

        try {
            $started = microtime(true);
            $result = $this->providers->complete($messages);
            $latency = (int) round((microtime(true) - $started) * 1000);
        } catch (ChatUnavailableException $exception) {
            Log::error('chat.unavailable', ['message' => mb_substr($exception->getMessage(), 0, 500)]);

            return $this->storeAssistant($session, $this->limitMessage(), 0, 0, 0);
        } catch (Throwable $exception) {
            Log::error('chat.failed', ['message' => mb_substr($exception->getMessage(), 0, 500)]);

            return $this->storeAssistant($session, $this->limitMessage(), 0, 0, 0);
        }

        $answer = $this->guard->scrubAnswer(
            $result->content,
            $context['prices'],
            ChatSettings::fallback(),
        );

        return $this->storeAssistant(
            $session,
            $answer,
            $result->tokensIn,
            $result->tokensOut,
            $latency,
            $result->providerId,
            $result->model,
        );
    }

    private function budgetExhausted(ChatSession $session): bool
    {
        if ($session->message_count > ChatSettings::maxMessages()) {
            return true;
        }

        $budget = ChatSettings::dailyTokenBudget();

        return $budget > 0 && $session->tokens_used >= $budget;
    }

    /** Message shown when the bot cannot answer (budget, outage or outage of all providers). */
    public function limitMessage(): string
    {
        $whatsapp = ChatSettings::whatsappUrl();
        $fallback = ChatSettings::fallback();

        return $whatsapp !== null
            ? $fallback.' WhatsApp: '.$whatsapp
            : $fallback;
    }

    private function matchFaq(string $message): ?string
    {
        $normalized = $this->guard->normalizeQuestion($message);

        if ($normalized === '') {
            return null;
        }

        foreach (ChatFaq::query()->active()->get() as $faq) {
            $question = $this->guard->normalizeQuestion($faq->question);

            if ($question !== '' && $question === $normalized) {
                return (string) $faq->answer;
            }

            // Keywords only match when every listed word is present, so a
            // single broad word cannot hijack an unrelated question.
            $keywords = $faq->keywordList();

            if ($keywords !== [] && $this->containsAll($normalized, $keywords)) {
                return (string) $faq->answer;
            }
        }

        return null;
    }

    /** @param  array<int, string>  $keywords */
    private function containsAll(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (! str_contains($haystack, $keyword)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function buildMessages(ChatSession $session, string $context): array
    {
        $messages = [
            ['role' => 'system', 'content' => $this->guard->systemPrompt($context)],
        ];

        /** @var Collection<int, ChatMessage> $history */
        $history = $session->messages()
            ->whereIn('role', [ChatMessage::ROLE_USER, ChatMessage::ROLE_ASSISTANT])
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get()
            ->reverse()
            ->values();

        foreach ($history as $row) {
            $messages[] = [
                'role' => $row->role,
                'content' => mb_substr((string) $row->content, 0, ChatGuard::MAX_INPUT),
            ];
        }

        return $messages;
    }

    private function storeAssistant(
        ChatSession $session,
        string $content,
        int $tokensIn,
        int $tokensOut,
        int $latencyMs,
        ?int $providerId = null,
        ?string $model = null,
    ): ChatMessage {
        /** @var ChatMessage $message */
        $message = $session->messages()->create([
            'role' => ChatMessage::ROLE_ASSISTANT,
            'content' => $content,
            'ai_provider_id' => $providerId,
            'model' => $model,
            'tokens_in' => $tokensIn,
            'tokens_out' => $tokensOut,
            'latency_ms' => $latencyMs,
        ]);

        if ($tokensIn + $tokensOut > 0) {
            $session->increment('tokens_used', $tokensIn + $tokensOut);
        }

        return $message;
    }
}
