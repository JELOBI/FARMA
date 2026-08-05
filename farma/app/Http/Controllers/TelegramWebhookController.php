<?php

namespace App\Http\Controllers;

use App\Models\TelegramSesija;
use App\Models\TelegramUnos;
use App\Services\TelegramBotService;
use App\Services\TelegramParserService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    // Dostupne boje markica za JANJE
    private const BOJE_MARKICA = ['ZELENA', 'CRVENA', 'ŽUTA', 'PLAVA', 'BIJELA', 'NARANDŽASTA', 'CRNA'];

    public function __construct(
        private readonly TelegramBotService    $bot,
        private readonly TelegramParserService $parser,
    ) {}

    // ──────────────────────────────────────────────────────────────────────
    // Ulazna tačka webhoka
    // ──────────────────────────────────────────────────────────────────────

    public function handle(Request $request): Response
    {
        // Validacija tajnog tokena koji Telegram šalje u headeru
        $webhookSecret = config('telegram.webhook_secret');
        if ($webhookSecret !== '') {
            $incoming = $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if (!hash_equals($webhookSecret, $incoming)) {
                return response('Unauthorized', 401);
            }
        }

        $update = $request->all();
        Log::channel('telegram')->debug('TG update', ['update_id' => $update['update_id'] ?? null]);

        try {
            if (isset($update['callback_query'])) {
                $this->handleCallback($update['callback_query']);
            } elseif (isset($update['message']['text'])) {
                $this->handleMessage($update['message']);
            }
        } catch (\Throwable $e) {
            Log::error('TelegramWebhook error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return response('OK', 200);
    }

    // ──────────────────────────────────────────────────────────────────────
    // Obrada tekstualne poruke
    // ──────────────────────────────────────────────────────────────────────

    private function handleMessage(array $message): void
    {
        $chatId   = $message['chat']['id'];
        $userId   = $message['from']['id'];
        $username = $message['from']['username']
            ?? $message['from']['first_name']
            ?? 'Nepoznat';
        $text = trim($message['text']);

        // Provjera dozvoljenih korisnika
        if (!$this->jeDozvoljeni($userId)) {
            $this->bot->sendMessage($chatId, '⛔ Nemate pristup ovom botu.');
            return;
        }

        $sesija = $this->getSesija($userId, $chatId);

        // ── Globalne komande ────────────────────────────────────────────
        $textUpper = strtoupper($text);

        if (str_starts_with($textUpper, '/START') || str_starts_with($textUpper, '/POMOC') || str_starts_with($textUpper, '/HELP')) {
            $this->handleStart($chatId, $username, $sesija);
            return;
        }

        if (str_starts_with($textUpper, '/OTKAZI')) {
            $this->resetSesija($sesija);
            $this->bot->sendMessage($chatId, '❌ Unos otkazan.');
            return;
        }

        if (str_starts_with($textUpper, '/STATUS')) {
            $this->sendStatusPregled($chatId);
            return;
        }

        // ── Ako je korisnik u toku vođenog unosa ───────────────────────
        if ($sesija->state !== 'idle') {
            $this->handleState($sesija, $chatId, $username, $text);
            return;
        }

        // ── Pokretanje vođenog unosa ────────────────────────────────────
        if (str_starts_with($textUpper, '/UNOS')) {
            $this->startUnos($chatId, $sesija);
            return;
        }

        // ── Pokušaj parsiranja shorthand komande ────────────────────────
        $parsed = $this->parser->parse($text);
        if ($parsed !== null) {
            $this->prikaziPotvrdu($chatId, $sesija, $parsed, $username);
            return;
        }

        // ── Nepoznat unos ───────────────────────────────────────────────
        $this->bot->sendMessage($chatId,
            "❓ Ne razumijem tu komandu.\n\n" .
            "Koristite /unos za vođeni unos ili unesite direktno:\n\n" .
            "<b>Novo janje:</b>\n<code>S1 JANJE 8 ZELENA R 068</code>\n\n" .
            "<b>Naparene / Plan:</b>\n<code>S1 NAP 56313 068</code>\n\n" .
            "<b>Ostali statusi:</b>\n<code>S3 SKART 56093</code>\n\n" .
            "Pomoć: /pomoc"
        );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Obrada callback_query (pritisnuto dugme)
    // ──────────────────────────────────────────────────────────────────────

    private function handleCallback(array $cb): void
    {
        $chatId     = $cb['message']['chat']['id'];
        $userId     = $cb['from']['id'];
        $username   = $cb['from']['username'] ?? $cb['from']['first_name'] ?? 'Nepoznat';
        $callbackId = $cb['id'];
        $cbData     = $cb['data'] ?? '';
        $messageId  = $cb['message']['message_id'];

        $this->bot->answerCallbackQuery($callbackId);

        if (!$this->jeDozvoljeni($userId)) {
            return;
        }

        $sesija = $this->getSesija($userId, $chatId);
        $data   = $sesija->data ?? [];

        [$action, $value] = array_pad(explode(':', $cbData, 2), 2, '');

        switch ($action) {
            case 'staja':
                $data['staja']  = (int) $value;
                $sesija->data   = $data;
                $sesija->state  = 'unos_status';
                $sesija->save();
                $this->bot->removeInlineKeyboard($chatId, $messageId);
                $this->askStatus($chatId, (int) $value);
                break;

            case 'status':
                $statusId   = (int) $value;
                $statusInfo = config('telegram.statusi')[$statusId] ?? null;
                if (!$statusInfo) break;

                $data['status_id']    = $statusId;
                $data['status_naziv'] = $statusInfo['naziv'];
                $data['je_janje']     = $statusInfo['je_janje'];
                $data['treba_otac']   = $statusInfo['treba_otac'];
                $sesija->data = $data;
                $this->bot->removeInlineKeyboard($chatId, $messageId);

                if ($statusInfo['je_janje']) {
                    $sesija->state = 'unos_interni_broj';
                    $sesija->save();
                    $this->bot->sendMessage($chatId,
                        "✅ Staja <b>{$data['staja']}</b> · <b>{$statusInfo['naziv']}</b>\n\n" .
                        "🔢 Unesite <b>interni broj</b> janjeta (samo cifra, npr. <code>8</code>):"
                    );
                } else {
                    $sesija->state = 'unos_cips5';
                    $sesija->save();
                    $this->bot->sendMessage($chatId,
                        "✅ Staja <b>{$data['staja']}</b> · <b>{$statusInfo['naziv']}</b>\n\n" .
                        "🔢 Unesite <b>zadnjih 5 cifara</b> CIPS-a ovce (npr. <code>56313</code>):"
                    );
                }
                break;

            case 'boja':
                $data['boja']  = strtoupper($value);
                $sesija->data  = $data;
                $sesija->state = 'unos_pol';
                $sesija->save();
                $this->bot->removeInlineKeyboard($chatId, $messageId);
                $this->bot->sendMessage($chatId, '⚥ <b>Odaberi pol janjeta:</b>', [
                    'inline_keyboard' => [[
                        ['text' => '♀ R (žensko/rasplod)', 'callback_data' => 'pol:R'],
                        ['text' => '♂ E (muško/ovan)',     'callback_data' => 'pol:E'],
                    ]],
                ]);
                break;

            case 'pol':
                $data['gender'] = strtoupper($value);
                $sesija->data   = $data;
                $sesija->state  = 'unos_otac';
                $sesija->save();
                $this->bot->removeInlineKeyboard($chatId, $messageId);
                $this->bot->sendMessage($chatId,
                    '🐏 Unesite <b>ID oca</b> (interni broj ili CIPS, npr. <code>068</code> ili <code>BA42-01479310</code>).',
                    ['inline_keyboard' => [[['text' => '⏭ Preskoči', 'callback_data' => 'skip:otac']]]]
                );
                break;

            case 'skip':
                $this->bot->removeInlineKeyboard($chatId, $messageId);
                if ($value === 'otac') {
                    $data['fathers_id'] = null;
                    $sesija->data = $data;
                    $sesija->state = 'unos_napomena';
                    $sesija->save();
                    $this->askNapomena($chatId);
                } elseif ($value === 'napomena') {
                    $data['napomena'] = null;
                    $sesija->data = $data;
                    $this->prikaziPotvrdu($chatId, $sesija, $data, $username);
                }
                break;

            case 'confirm':
                $this->bot->removeInlineKeyboard($chatId, $messageId);
                if ($value === 'da') {
                    $this->snimajUnos($chatId, $sesija, $data, $username);
                } else {
                    $this->resetSesija($sesija);
                    $this->bot->sendMessage($chatId, '❌ Unos otkazan.');
                }
                break;
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // State machine za vođeni unos (tekstualni odgovori korisnika)
    // ──────────────────────────────────────────────────────────────────────

    private function handleState(TelegramSesija $sesija, int|string $chatId, string $username, string $text): void
    {
        $data = $sesija->data ?? [];

        switch ($sesija->state) {

            case 'unos_interni_broj':
                if (!ctype_digit(trim($text))) {
                    $this->bot->sendMessage($chatId, '⚠️ Unesite samo broj (npr. <code>8</code>):');
                    return;
                }
                $data['interni_broj'] = trim($text);
                $sesija->data  = $data;
                $sesija->state = 'unos_boja';
                $sesija->save();

                $buttons = array_map(
                    fn($b) => ['text' => $b, 'callback_data' => "boja:{$b}"],
                    self::BOJE_MARKICA
                );
                $this->bot->sendMessage($chatId, '🏷 <b>Odaberi boju markice:</b>', [
                    'inline_keyboard' => array_chunk($buttons, 3),
                ]);
                break;

            case 'unos_cips5':
                if (!$this->parser->isValidCips5(trim($text))) {
                    $this->bot->sendMessage($chatId, '⚠️ Unesite samo cifre (zadnjih 5 ID-a, npr. <code>56313</code>):');
                    return;
                }
                $data['zadnjih_5_id'] = trim($text);
                $sesija->data = $data;

                $statusInfo = config('telegram.statusi')[$data['status_id']] ?? [];
                if ($statusInfo['treba_otac'] ?? false) {
                    $sesija->state = 'unos_otac';
                    $sesija->save();
                    $this->bot->sendMessage($chatId,
                        '🐏 Unesite <b>ID oca</b> (npr. <code>068</code> ili <code>BA42-01479310</code>).',
                        ['inline_keyboard' => [[['text' => '⏭ Preskoči', 'callback_data' => 'skip:otac']]]]
                    );
                } else {
                    $sesija->state = 'unos_napomena';
                    $sesija->save();
                    $this->askNapomena($chatId);
                }
                break;

            case 'unos_otac':
                $data['fathers_id'] = trim($text);
                $sesija->data  = $data;
                $sesija->state = 'unos_napomena';
                $sesija->save();
                $this->askNapomena($chatId);
                break;

            case 'unos_napomena':
                $data['napomena'] = trim($text);
                $sesija->data = $data;
                $this->prikaziPotvrdu($chatId, $sesija, $data, $username);
                break;

            default:
                $this->bot->sendMessage($chatId,
                    '❓ Pritisnite dugme ili otkažite sa /otkazi'
                );
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Pomoćne metode za slanje poruka s dugmadima
    // ──────────────────────────────────────────────────────────────────────

    private function handleStart(int|string $chatId, string $username, TelegramSesija $sesija): void
    {
        $this->resetSesija($sesija);

        $statusi = collect(config('telegram.statusi'))
            ->map(fn($s) => "  <code>{$s['krat']}</code> → {$s['naziv']}")
            ->implode("\n");

        $this->bot->sendMessage($chatId,
            "🐑 <b>Farma Bot</b> — Dobrodošli, <b>{$username}</b>!\n\n" .
            "<b>Komande:</b>\n" .
            "/unos — Vođeni unos (korak po korak s dugmadima)\n" .
            "/status — Pregled unosa za danas\n" .
            "/otkazi — Otkazati aktivan unos\n\n" .
            "<b>Direktan unos (skraćenice):</b>\n" .
            "Novo janje:\n<code>S1 JANJE 8 ZELENA R 068</code>\n\n" .
            "Naparene:\n<code>S1 NAP 56313 068</code>\n\n" .
            "Plan parenja:\n<code>S2 PLAN 56420 BA42-01209865</code>\n\n" .
            "Škart / 3mth:\n<code>S3 SKART 56093 noge slabe</code>\n\n" .
            "<b>Dostupni statusi:</b>\n{$statusi}"
        );
    }

    private function startUnos(int|string $chatId, TelegramSesija $sesija): void
    {
        $this->resetSesija($sesija);
        $sesija->state = 'unos_staja';
        $sesija->save();

        // Generišemo dugmad za staje 1–6 (prilagoditi prema farmi)
        $buttons = [];
        for ($i = 1; $i <= 6; $i++) {
            $buttons[] = ['text' => "Staja {$i}", 'callback_data' => "staja:{$i}"];
        }

        $this->bot->sendMessage($chatId, '🏠 <b>Odaberi staju:</b>', [
            'inline_keyboard' => array_chunk($buttons, 3),
        ]);
    }

    private function askStatus(int|string $chatId, int $staja): void
    {
        $buttons = [];
        foreach (config('telegram.statusi') as $id => $info) {
            $buttons[] = ['text' => $info['krat'], 'callback_data' => "status:{$id}"];
        }

        $this->bot->sendMessage($chatId,
            "🏠 Staja <b>{$staja}</b>\n\n📋 <b>Odaberi status:</b>",
            ['inline_keyboard' => array_chunk($buttons, 4)]
        );
    }

    private function askNapomena(int|string $chatId): void
    {
        $this->bot->sendMessage($chatId,
            '📝 <b>Napomena</b> (opciono — upišite ili preskočite):',
            ['inline_keyboard' => [[['text' => '⏭ Preskoči', 'callback_data' => 'skip:napomena']]]]
        );
    }

    private function prikaziPotvrdu(
        int|string     $chatId,
        TelegramSesija $sesija,
        array          $data,
        string         $username
    ): void {
        $sesija->state = 'unos_potvrda';
        $sesija->data  = $data;
        $sesija->save();

        $lines = [
            "📋 <b>Pregled unosa — potvrdi:</b>",
            "━━━━━━━━━━━━━━━━━━",
            "🏠 Staja: <b>{$data['staja']}</b>",
            "📌 Status: <b>{$data['status_naziv']}</b>",
        ];

        // id_as_a_calve: može doći iz shorthand-a ili guided (interni_broj + boja)
        $idAsACalve = $data['id_as_a_calve']
            ?? (isset($data['interni_broj'], $data['boja']) ? "{$data['interni_broj']} {$data['boja']}" : null);

        if ($idAsACalve) {
            $lines[] = "🏷 ID (privremeni): <b>{$idAsACalve}</b>";
        }
        if (!empty($data['zadnjih_5_id'])) {
            $lines[] = "🔢 Zadnjih 5 ID: <b>{$data['zadnjih_5_id']}</b>";
        }
        if (!empty($data['gender'])) {
            $polLabel = $data['gender'] === 'R' ? '♀ R (žensko)' : '♂ E (muško)';
            $lines[]  = "⚥ Pol: <b>{$polLabel}</b>";
        }
        if (!empty($data['fathers_id'])) {
            $lines[] = "🐏 Otac: <b>{$data['fathers_id']}</b>";
        }
        if (!empty($data['napomena'])) {
            $lines[] = "📝 Napomena: <b>{$data['napomena']}</b>";
        }
        $lines[] = "👤 Unio: <b>{$username}</b>";

        $this->bot->sendMessage($chatId, implode("\n", $lines), [
            'inline_keyboard' => [[
                ['text' => '✅ Potvrdi', 'callback_data' => 'confirm:da'],
                ['text' => '❌ Otkaži',  'callback_data' => 'confirm:ne'],
            ]],
        ]);
    }

    private function snimajUnos(
        int|string     $chatId,
        TelegramSesija $sesija,
        array          $data,
        string         $username
    ): void {
        // Složi id_as_a_calve iz guided (interni_broj + boja) ili shorthand
        $idAsACalve = $data['id_as_a_calve']
            ?? (isset($data['interni_broj'], $data['boja']) ? "{$data['interni_broj']} {$data['boja']}" : null);

        TelegramUnos::create([
            'datum'            => today(),
            'staja'            => $data['staja'],
            'status_id'        => $data['status_id'],
            'status_naziv'     => $data['status_naziv'],
            'id_as_a_calve'    => $idAsACalve,
            'reg_name'         => null, // vlasnik popunjava naknadno u softveru
            'zadnjih_5_id'     => $data['zadnjih_5_id'] ?? null,
            'gender'           => $data['gender'] ?? null,
            'fathers_id'       => $data['fathers_id'] ?? null,
            'napomena'         => $data['napomena'] ?? null,
            'telegram_user'    => $username,
            'telegram_chat_id' => $chatId,
        ]);

        $this->resetSesija($sesija);

        $this->bot->sendMessage($chatId,
            "✅ <b>Snimljeno!</b> Hvala, <b>{$username}</b>.\n" .
            "Pregled danas: /status"
        );
    }

    private function sendStatusPregled(int|string $chatId): void
    {
        $count    = TelegramUnos::whereDate('datum', today())->count();
        $byStatus = TelegramUnos::whereDate('datum', today())
            ->selectRaw('status_naziv, COUNT(*) as cnt')
            ->groupBy('status_naziv')
            ->pluck('cnt', 'status_naziv');

        $datum = today()->format('d.m.Y');
        $lines = ["📊 <b>Unosi za {$datum}:</b>", "━━━━━━━━━━━━━━━━━━"];

        if ($count === 0) {
            $lines[] = "Nema unesenih podataka za danas.";
        } else {
            $lines[] = "Ukupno: <b>{$count}</b>";
            foreach ($byStatus as $naziv => $cnt) {
                $lines[] = "  • {$naziv}: <b>{$cnt}</b>";
            }
        }

        $this->bot->sendMessage($chatId, implode("\n", $lines));
    }

    // ──────────────────────────────────────────────────────────────────────
    // Pomoćne metode
    // ──────────────────────────────────────────────────────────────────────

    private function getSesija(int $userId, int|string $chatId): TelegramSesija
    {
        $sesija = TelegramSesija::firstOrNew(['telegram_user_id' => $userId]);
        if (!$sesija->exists) {
            $sesija->chat_id = $chatId;
            $sesija->state   = 'idle';
            $sesija->data    = [];
            $sesija->save();
        } else {
            // Ažuriraj chat_id ako se promijenio (korisnik prešao u DM)
            if ($sesija->chat_id !== $chatId) {
                $sesija->chat_id = $chatId;
                $sesija->save();
            }
        }
        return $sesija;
    }

    private function resetSesija(TelegramSesija $sesija): void
    {
        $sesija->state = 'idle';
        $sesija->data  = [];
        $sesija->save();
    }

    private function jeDozvoljeni(int $userId): bool
    {
        $lista = config('telegram.dozvoljeni_korisnici', []);
        return empty($lista) || in_array($userId, $lista, true);
    }
}
