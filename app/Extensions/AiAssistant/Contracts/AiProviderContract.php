<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant\Contracts;

interface AiProviderContract
{
    public function key(): string;

    /**
     * Produce a strictly read-only text completion from an already PII-redacted prompt.
     *
     * @param  array<string, mixed>  $context
     * @return array{text: string, tokens: int}
     */
    public function complete(string $redactedPrompt, array $context = []): array;
}
