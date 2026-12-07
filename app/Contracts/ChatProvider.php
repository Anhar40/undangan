<?php

namespace App\Contracts;

use App\Data\ChatCompletionResult;
use App\Models\AiProvider;

interface ChatProvider
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function complete(AiProvider $provider, array $messages, array $options = []): ChatCompletionResult;
}
