<?php

namespace App\Console\Commands;

use App\Models\TelegramUnos;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class GenerateDailyCsvCommand extends Command
{
    protected $signature   = 'farma:daily-csv
                                {--date= : Datum u formatu YYYY-MM-DD (default: danas)}
                                {--no-send : Generišite CSV ali ne šaljite Telegramom}';
    protected $description = 'Generiše dnevni CSV sa Telegram unosima i šalje ga vlasniku';

    public function __construct(private readonly TelegramBotService $bot)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $datum = $this->option('date')
            ? \Carbon\Carbon::createFromFormat('Y-m-d', $this->option('date'))
            : today();

        if (!$datum) {
            $this->error('Neispravan format datuma. Koristite YYYY-MM-DD.');
            return self::FAILURE;
        }

        $datumStr = $datum->format('Y-m-d');
        $this->info("Generiše CSV za: {$datumStr}");

        $unosi = TelegramUnos::whereDate('datum', $datum)
            ->orderBy('id')
            ->get();

        $ownerChatId = config('telegram.owner_chat_id');

        if ($unosi->isEmpty()) {
            $this->warn("Nema unosa za {$datumStr}.");

            if ($ownerChatId && !$this->option('no-send')) {
                $this->bot->sendMessage($ownerChatId,
                    "📊 <b>Dnevni izvještaj — {$datum->format('d.m.Y')}</b>\n\n" .
                    "ℹ️ Nema unesenih podataka za danas."
                );
                $this->info('Obavještenje poslano vlasniku.');
            }
            return self::SUCCESS;
        }

        // ── Pripremi direktorij ────────────────────────────────────────
        $csvDir = storage_path('app/csv');
        if (!is_dir($csvDir)) {
            mkdir($csvDir, 0755, true);
        }

        $filename = "farma_{$datumStr}.csv";
        $csvPath  = "{$csvDir}/{$filename}";

        // ── Generiši CSV ───────────────────────────────────────────────
        $csvFile = fopen($csvPath, 'w');

        // BOM za ispravan prikaz UTF-8 u Excelu
        fwrite($csvFile, "\xEF\xBB\xBF");

        fputcsv($csvFile, [
            'Datum',
            'Staja',
            'Status_ID',
            'Status_Naziv',
            'ID_as_a_calve',
            'REG_name',
            'Zadnjih_5_brojeva_ID',
            'Gender',
            'Fathers_ID',
            'Napomena',
            'Unio',
        ]);

        foreach ($unosi as $u) {
            fputcsv($csvFile, [
                $u->datum->format('Y-m-d'),
                $u->staja,
                $u->status_id,
                $u->status_naziv,
                $u->id_as_a_calve  ?? '',
                $u->reg_name       ?? '',
                $u->zadnjih_5_id   ?? '',
                $u->gender         ?? '',
                $u->fathers_id     ?? '',
                $u->napomena       ?? '',
                $u->telegram_user  ?? '',
            ]);
        }
        fclose($csvFile);

        $this->info("CSV snimljen: {$csvPath} ({$unosi->count()} unosa)");

        // ── Pošalji vlasniku ───────────────────────────────────────────
        if ($ownerChatId && !$this->option('no-send')) {
            $summary = $unosi->groupBy('status_naziv')
                ->map(fn($grupa) => $grupa->count())
                ->sortKeys()
                ->map(fn($cnt, $naziv) => "  • {$naziv}: <b>{$cnt}</b>")
                ->implode("\n");

            $caption =
                "📊 <b>Dnevni izvještaj — {$datum->format('d.m.Y')}</b>\n" .
                "━━━━━━━━━━━━━━━━━━\n" .
                "Ukupno unosa: <b>{$unosi->count()}</b>\n\n" .
                $summary . "\n\n" .
                "⬇️ CSV je u prilogu — importujte u softver.";

            $result = $this->bot->sendDocument($ownerChatId, $csvPath, $caption);

            if ($result['ok'] ?? false) {
                $this->info('CSV poslan vlasniku putem Telegrama.');
            } else {
                $this->error('Slanje Telegramom nije uspjelo. CSV je dostupan lokalno.');
            }
        }

        return self::SUCCESS;
    }
}
