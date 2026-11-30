<?php

namespace App\Contracts;

interface AiProviderInterface
{
    /**
     * Send chat messages to the AI provider and return the response text.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function chat(array $messages): string;
}
