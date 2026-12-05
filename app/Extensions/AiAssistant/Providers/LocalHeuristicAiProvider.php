<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant\Providers;

use App\Extensions\AiAssistant\Contracts\AiProviderContract;

class LocalHeuristicAiProvider implements AiProviderContract
{
    public function key(): string
    {
        return 'local';
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{text: string, tokens: int}
     */
    public function complete(string $redactedPrompt, array $context = []): array
    {
        $tokens = max(16, (int) ceil(mb_strlen($redactedPrompt) / 4));
        $summary = (string) ($context['deterministic_summary'] ?? 'Analisis read-only lokal selesai dijalankan tanpa mengirim data keluar jaringan.');

        return [
            'text' => $summary,
            'tokens' => $tokens,
        ];
    }
}
