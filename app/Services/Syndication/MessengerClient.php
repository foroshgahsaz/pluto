<?php

namespace App\Services\Syndication;

use App\Enums\SyndicationPlatform;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MessengerClient
{
    /**
     * @return array{ok:bool,excerpt:?string}
     */
    public function sendMessage(
        SyndicationPlatform $platform,
        string $botToken,
        string $chatId,
        string $text,
    ): array {
        $url = $this->sendMessageUrl($platform, $botToken);

        $response = Http::timeout(15)
            ->asJson()
            ->post($url, [
                'chat_id' => $chatId,
                'text' => $text,
                'disable_web_page_preview' => false,
            ]);

        $body = $response->json() ?? [];
        $ok = $response->successful() && ($body['ok'] ?? true) !== false;
        $excerpt = mb_substr($response->body(), 0, 500);

        if (! $ok) {
            throw new RuntimeException('Messenger API failed: '.$excerpt);
        }

        return ['ok' => true, 'excerpt' => $excerpt];
    }

    protected function sendMessageUrl(SyndicationPlatform $platform, string $botToken): string
    {
        return match ($platform) {
            SyndicationPlatform::Telegram => $platform->apiBaseUrl().$botToken.'/sendMessage',
            SyndicationPlatform::Bale => $platform->apiBaseUrl().$botToken.'/sendMessage',
            SyndicationPlatform::Eitaa => rtrim($platform->apiBaseUrl(), '/').'/'.urlencode($botToken).'/sendMessage',
        };
    }
}