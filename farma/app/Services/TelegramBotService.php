<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    private string $baseUrl;

    public function __construct()
    {
        $token = config('telegram.bot_token');
        $this->baseUrl = "https://api.telegram.org/bot{$token}";
    }

    /**
     * Pošalji tekstualnu poruku.
     * $replyMarkup može biti inline_keyboard ili reply_keyboard array.
     */
    public function sendMessage(int|string $chatId, string $text, array $replyMarkup = []): array
    {
        $payload = [
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ];

        if (!empty($replyMarkup)) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        return $this->call('sendMessage', $payload);
    }

    /**
     * Pošalji fajl (npr. CSV) kao dokument.
     */
    public function sendDocument(int|string $chatId, string $filePath, string $caption = ''): array
    {
        try {
            $response = Http::timeout(30)
                ->attach('document', file_get_contents($filePath), basename($filePath))
                ->post("{$this->baseUrl}/sendDocument", [
                    'chat_id'    => $chatId,
                    'caption'    => $caption,
                    'parse_mode' => 'HTML',
                ]);

            return $response->json() ?? [];
        } catch (\Throwable $e) {
            Log::error('TelegramBotService::sendDocument error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Odgovori na callback_query (ukloni "loading" indikator na dugmetu).
     */
    public function answerCallbackQuery(string $callbackQueryId, string $text = ''): array
    {
        return $this->call('answerCallbackQuery', [
            'callback_query_id' => $callbackQueryId,
            'text'              => $text,
        ]);
    }

    /**
     * Ukloni inline tastaturу sa već poslane poruke.
     */
    public function removeInlineKeyboard(int|string $chatId, int $messageId): array
    {
        return $this->call('editMessageReplyMarkup', [
            'chat_id'      => $chatId,
            'message_id'   => $messageId,
            'reply_markup' => json_encode(['inline_keyboard' => []]),
        ]);
    }

    /**
     * Registruj webhook URL kod Telegrama.
     */
    public function setWebhook(string $url, string $secret): array
    {
        return $this->call('setWebhook', [
            'url'          => $url,
            'secret_token' => $secret,
            'allowed_updates' => json_encode(['message', 'callback_query']),
        ]);
    }

    /**
     * Obriši webhook (korisno za razvoj / lokalno testiranje).
     */
    public function deleteWebhook(): array
    {
        return $this->call('deleteWebhook', []);
    }

    private function call(string $method, array $params): array
    {
        try {
            $response = Http::timeout(10)
                ->post("{$this->baseUrl}/{$method}", $params);

            $body = $response->json() ?? [];

            if (!($body['ok'] ?? false)) {
                Log::warning("Telegram API {$method} failed", $body);
            }

            return $body;
        } catch (\Throwable $e) {
            Log::error("TelegramBotService::{$method} error: " . $e->getMessage());
            return [];
        }
    }
}
