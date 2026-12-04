<?php

namespace App\Services\Syndication;

use App\Enums\SyndicationPlatform;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MessengerClient
{
    /**
     * @return array{ok:bool,excerpt:?string}
     */
    public function sendArticle(
        SyndicationPlatform $platform,
        string $botToken,
        string $chatId,
        string $text,
        ?string $photoUrl = null,
        ?string $photoPath = null,
    ): array {
        if ($photoPath && is_readable($photoPath)) {
            return $this->sendPhotoUpload($platform, $botToken, $chatId, $text, $photoPath);
        }

        if (filled($photoUrl)) {
            return $this->sendPhotoUrl($platform, $botToken, $chatId, $text, $photoUrl);
        }

        return $this->sendMessage($platform, $botToken, $chatId, $text);
    }

    /**
     * @return array{ok:bool,excerpt:?string}
     */
    public function sendMessage(
        SyndicationPlatform $platform,
        string $botToken,
        string $chatId,
        string $text,
    ): array {
        $url = $this->apiMethodUrl($platform, $botToken, 'sendMessage');

        $response = Http::timeout(15)
            ->asJson()
            ->post($url, [
                'chat_id' => $chatId,
                'text' => $text,
                'disable_web_page_preview' => false,
            ]);

        return $this->interpretResponse($response->json() ?? [], $response->body(), $response->successful());
    }

    /**
     * @return array{ok:bool,excerpt:?string}
     */
    protected function sendPhotoUrl(
        SyndicationPlatform $platform,
        string $botToken,
        string $chatId,
        string $caption,
        string $photoUrl,
    ): array {
        $url = $this->apiMethodUrl($platform, $botToken, 'sendPhoto');

        $response = Http::timeout(20)
            ->asJson()
            ->post($url, [
                'chat_id' => $chatId,
                'photo' => $photoUrl,
                'caption' => $caption,
            ]);

        return $this->interpretResponse($response->json() ?? [], $response->body(), $response->successful());
    }

    /**
     * @return array{ok:bool,excerpt:?string}
     */
    protected function sendPhotoUpload(
        SyndicationPlatform $platform,
        string $botToken,
        string $chatId,
        string $caption,
        string $photoPath,
    ): array {
        $url = $this->apiMethodUrl($platform, $botToken, 'sendPhoto');

        $response = $this->multipartClient()
            ->attach('photo', fopen($photoPath, 'r'), basename($photoPath))
            ->post($url, [
                'chat_id' => $chatId,
                'caption' => $caption,
            ]);

        return $this->interpretResponse($response->json() ?? [], $response->body(), $response->successful());
    }

    protected function multipartClient(): PendingRequest
    {
        return Http::timeout(30);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{ok:bool,excerpt:?string}
     */
    protected function interpretResponse(array $body, string $rawBody, bool $httpOk): array
    {
        $ok = $httpOk && ($body['ok'] ?? true) !== false;
        $excerpt = mb_substr($rawBody, 0, 500);

        if (! $ok) {
            throw new RuntimeException('Messenger API failed: '.$excerpt);
        }

        return ['ok' => true, 'excerpt' => $excerpt];
    }

    protected function apiMethodUrl(SyndicationPlatform $platform, string $botToken, string $method): string
    {
        return match ($platform) {
            SyndicationPlatform::Telegram => $platform->apiBaseUrl().$botToken.'/'.$method,
            SyndicationPlatform::Bale => $platform->apiBaseUrl().$botToken.'/'.$method,
            SyndicationPlatform::Eitaa => rtrim($platform->apiBaseUrl(), '/').'/'.urlencode($botToken).'/'.$method,
        };
    }
}