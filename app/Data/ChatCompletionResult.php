<?php

namespace App\Data;

/**
 * One completion from an AI provider, already normalised so the caller never
 * touches a vendor-specific response shape.
 */
readonly class ChatCompletionResult
{
    public function __construct(
        public string $content,
        public int $tokensIn = 0,
        public int $tokensOut = 0,
        public ?string $model = null,
        public ?int $providerId = null,
    ) {}

    public function totalTokens(): int
    {
        return $this->tokensIn + $this->tokensOut;
    }
}
