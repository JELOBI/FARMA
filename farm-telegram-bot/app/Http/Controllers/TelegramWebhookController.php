<?php

namespace App\Http\Controllers;

use App\Models\FarmEntry;
use App\Services\FarmEntryParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __construct(private FarmEntryParser $parser)
    {
    }

    /**
     * Telegram šalje sve update-e (poruke i pritiske na dugmad) na ovaj endpoint.
     * Ruta: POST /api/telegram/webhook
     */
    public function handle(Request $request)
    {
        $update = $request->all();
        Log::channel('single')->info('Telegram update', $update);

        if (isset($update['callback_query'])) {
            return $this->handleCallback($update['callback_query']);
        }

        if (isset($update['message'])) {
            return $this->handleMessage($update['message']);
        }

        return response()->json(['ok' => true]);
    }

    private function handleMessage(array $message): \Illuminate\Http\JsonResponse
    {
        $chatId = $message['chat']['id'];
        $text = trim($message['text'] ?? '');
        $fromUser = $message['from']['username']
            ?? trim(($message['from']['first_name'] ?? '') . ' ' . ($message['from']['last_name'] ?? ''));

        // Provjera da je chat na dozvoljenoj listi (grupa farme)
        if (!$this->isChatAllowed($chatId)) {
            $this->sendMessage($chatId, 'Ovaj chat nije ovlašten za unos podataka. Kontaktiraj administratora.');
            return response()->json(['ok' => true]);
        }

        if ($text === '' || str_starts_with($text, '/start') || str_starts_with($text, '/help')) {
            $this->sendMessage($chatId, $this->helpText());
            return response()->json(['ok' => true]);
        }

        $result = $this->parser->parse($text);

        if (!$result['success']) {
            $this->sendMessage($chatId, "⚠️ Greška: {$result['error']}\n\nPošalji /help za format komandi.");
            return response()->json(['ok' => true]);
        }

        $data = $result['data'];
        $data['entry_date'] = now()->toDateString();
        $data['telegram_chat_id'] = $chatId;
        $data['telegram_message_id'] = $message['message_id'] ?? null;
        $data['entered_by'] = $fromUser;
        $data['source'] = 'telegram';
        $data['confirmation_status'] = 'pending';

        $entry = FarmEntry::create($data);

        $confirmText = "Provjeri unos:\n\n" . FarmEntryParser::describe($data) . "\n\nDa li je tačno?";

        $this->sendMessage($chatId, $confirmText, [
            'inline_keyboard' => [[
                ['text' => '✅ Potvrdi', 'callback_data' => "confirm:{$entry->id}"],
                ['text' => '❌ Otkaži', 'callback_data' => "cancel:{$entry->id}"],
            ]],
        ]);

        return response()->json(['ok' => true]);
    }

    private function handleCallback(array $callback): \Illuminate\Http\JsonResponse
    {
        $chatId = $callback['message']['chat']['id'];
        $messageId = $callback['message']['message_id'];
        [$action, $entryId] = array_pad(explode(':', $callback['data'] ?? ''), 2, null);

        $entry = FarmEntry::find($entryId);

        if (!$entry) {
            $this->answerCallback($callback['id'], 'Unos više ne postoji.');
            return response()->json(['ok' => true]);
        }

        if ($action === 'confirm') {
            $entry->update(['confirmation_status' => 'confirmed']);
            $this->editMessage($chatId, $messageId, "✅ Sačuvano:\n\n" . FarmEntryParser::describe($entry->toArray()));
        } elseif ($action === 'cancel') {
            $entry->update(['confirmation_status' => 'cancelled']);
            $this->editMessage($chatId, $messageId, "❌ Otkazano, unos nije sačuvan.");
        }

        $this->answerCallback($callback['id']);
        return response()->json(['ok' => true]);
    }

    private function isChatAllowed(int|string $chatId): bool
    {
        $allowed = config('telegram.allowed_chat_ids', []);
        if (empty($allowed)) {
            return true; // ako nije podešeno, ne ograničavaj (podesi u produkciji!)
        }
        return in_array((string) $chatId, array_map('strval', $allowed), true);
    }

    private function helpText(): string
    {
        return "📋 Format unosa:\n\n"
            . "Novo janje:\n"
            . "S<staja> JANJE <br_broj> <boja> <R/E> [otac]\n"
            . "npr: S1 JANJE 8 ZELENA R 068\n\n"
            . "Ostali statusi:\n"
            . "S<staja> <STATUS> <zadnjih_5_brojeva> [otac]\n"
            . "npr: S1 NAP 56313 068\n\n"
            . "Statusi: NAP, PLAN, SKART, AKIKE, MESO, KURBANI, RASPLOD\n"
            . "(otac je obavezan samo za JANJE, NAP i PLAN)";
    }

    private function sendMessage(int|string $chatId, string $text, ?array $replyMarkup = null): void
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
        ];
        if ($replyMarkup) {
            $payload['reply_markup'] = $replyMarkup;
        }

        Http::post($this->apiUrl('sendMessage'), $payload);
    }

    private function editMessage(int|string $chatId, int $messageId, string $text): void
    {
        Http::post($this->apiUrl('editMessageText'), [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
        ]);
    }

    private function answerCallback(string $callbackId, ?string $text = null): void
    {
        Http::post($this->apiUrl('answerCallbackQuery'), array_filter([
            'callback_query_id' => $callbackId,
            'text' => $text,
        ]));
    }

    private function apiUrl(string $method): string
    {
        $token = config('telegram.bot_token');
        return "https://api.telegram.org/bot{$token}/{$method}";
    }
}
