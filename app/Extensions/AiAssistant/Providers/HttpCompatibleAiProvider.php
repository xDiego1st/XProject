<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant\Providers;

use App\Extensions\AiAssistant\Contracts\AiProviderContract;
use App\Platform\Security\UrlSafetyValidator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpCompatibleAiProvider implements AiProviderContract
{
    public function key(): string
    {
        return 'http';
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{text: string, tokens: int}
     */
    public function complete(string $redactedPrompt, array $context = []): array
    {
        $endpoint = trim((string) (config('ai.endpoint_url') ?? ''));
        $apiKey = trim((string) (config('ai.api_key') ?? ''));

        if ($endpoint === '' || $apiKey === '' || ! UrlSafetyValidator::isSafeExternalUrl($endpoint)) {
            throw new RuntimeException('Endpoint AI eksternal belum dikonfigurasi atau ditolak oleh proteksi SSRF.');
        }

        $response = Http::timeout(max(3, min(30, (int) config('ai.timeout_seconds', 15))))
            ->withToken($apiKey)
            ->post($endpoint, [
                'model' => (string) config('ai.model', 'gpt-4o-mini'),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a strictly read-only operations & documentation copilot. Never output mutating SQL or credentials.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $redactedPrompt,
                    ],
                ],
                'temperature' => 0.2,
                'max_tokens' => 600,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Provider AI eksternal gagal merespons (HTTP '.$response->status().').');
        }

        $json = $response->json();
        $text = (string) ($json['choices'][0]['message']['content'] ?? '');
        $tokens = (int) ($json['usage']['total_tokens'] ?? max(32, (int) ceil(mb_strlen($redactedPrompt.$text) / 4)));

        return [
            'text' => $text !== '' ? $text : 'Respons kosong dari provider AI.',
            'tokens' => $tokens,
        ];
    }
}
