<?php

namespace App\Console\Commands;

use App\Services\TelegramBotService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class GenerateDailyCsvCommand extends Command
{
    protected $signature   = 'farma:daily-csv
                                {--date= : Datum u formatu YYYY-MM-DD (default: danas); unosi od 20:00 dan ranije do 20:00 tog dana}
                                {--email= : Primaoci (jedan ili više emailova, odvojeni zarezom)}
                                {--no-email : Generišite CSV ali ne šaljite email}
                                {--telegram : Opcionalno pošalji i Telegramom}
                                {--no-send : Legacy opcija - ne šalji Telegramom}';
    protected $description = 'Generiše dnevni CSV i šalje ga emailom (Telegram opcionalno)';

    public function handle(): int
    {
        $datum = $this->option('date')
            ? Carbon::createFromFormat('Y-m-d', $this->option('date'))
            : today();

        if (!$datum) {
            $this->error('Neispravan format datuma. Koristite YYYY-MM-DD.');
            return self::FAILURE;
        }

        $datumStr = $datum->format('Y-m-d');
        $this->info("Generiše CSV za: {$datumStr}");

        $recipientString = (string) ($this->option('email') ?: config('farma.daily_csv_email', ''));
        $recipients = collect(explode(',', $recipientString))
            ->map(fn($m) => trim($m))
            ->filter()
            ->values();

        // Izvještaj obuhvata 24 sata do vremena slanja (zadano 20:00): unosi od sinoć
        // poslije slanja ulaze u sljedeći izvještaj, svaki unos u tačno jedan.
        $do = $datum->copy()->setTimeFromTimeString((string) config('farma.dnevni_izvjestaj_u', '20:00'));
        $od = $datum->copy()->subDay()->setTimeFromTimeString((string) config('farma.dnevni_izvjestaj_u', '20:00'));
        $period = $od->format('d.m.Y H:i') . ' – ' . $do->format('d.m.Y H:i');
        $this->info("Period: {$period}");

        $unosi = $this->unosi($od, $do);

        $ownerChatId = config('telegram.owner_chat_id');

        if ($unosi->isEmpty()) {
            $this->warn("Nema unosa za {$datumStr}.");

            if (!$this->option('no-email') && $recipients->isNotEmpty()) {
                try {
                    $subject = "FARMA dnevni izvještaj ({$datum->format('d.m.Y')})";
                    $body = "Nema unesenih podataka.\nPeriod: {$period}";

                    Mail::raw($body, function ($message) use ($recipients, $subject) {
                        $message->to($recipients->all())
                            ->subject($subject);
                    });

                    $this->info('Email obavještenje poslano.');
                } catch (\Throwable $e) {
                    $this->error('Slanje emaila nije uspjelo: ' . $e->getMessage());
                }
            } elseif (!$this->option('no-email')) {
                $this->warn('Email nije poslan: postavite DAILY_CSV_EMAIL ili koristite --email=...');
            }

            if ($ownerChatId && $this->option('telegram') && !$this->option('no-send')) {
                app(TelegramBotService::class)->sendMessage(
                    $ownerChatId,
                    "📊 <b>Dnevni izvještaj — {$datum->format('d.m.Y')}</b>\n\nℹ️ Nema unesenih podataka za danas."
                );
                $this->info('Telegram obavještenje poslano vlasniku.');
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
            'Mothers_ID', // na kraju, da ostale kolone zadrže svoje mjesto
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
                $u->mothers_id     ?? '',
            ]);
        }
        fclose($csvFile);

        $this->info("CSV snimljen: {$csvPath} ({$unosi->count()} unosa)");

        // ── Pošalji email ──────────────────────────────────────────────
        if (!$this->option('no-email') && $recipients->isNotEmpty()) {
            try {
                $summaryText = $unosi->groupBy('status_naziv')
                    ->map(fn($grupa) => $grupa->count())
                    ->sortKeys()
                    ->map(fn($cnt, $naziv) => "- {$naziv}: {$cnt}")
                    ->implode("\n");

                $subject = "FARMA dnevni CSV ({$datum->format('d.m.Y')})";
                $body = "Dnevni izvještaj za {$datum->format('d.m.Y')}\n" .
                    "Period: {$period}\n" .
                    "Ukupno unosa: {$unosi->count()}\n\n" .
                    ($summaryText ?: '- Bez statusa') . "\n\n" .
                    "CSV je u prilogu.";

                Mail::raw($body, function ($message) use ($recipients, $subject, $csvPath, $filename) {
                    $message->to($recipients->all())
                        ->subject($subject)
                        ->attach($csvPath, [
                            'as' => $filename,
                            'mime' => 'text/csv',
                        ]);
                });

                $this->info('CSV poslan emailom.');
            } catch (\Throwable $e) {
                $this->error('Slanje emaila nije uspjelo: ' . $e->getMessage());
            }
        } elseif (!$this->option('no-email')) {
            $this->warn('Email nije poslan: postavite DAILY_CSV_EMAIL ili koristite --email=...');
        }

        // ── Pošalji vlasniku ───────────────────────────────────────────
        if ($ownerChatId && $this->option('telegram') && !$this->option('no-send')) {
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

            $result = app(TelegramBotService::class)->sendDocument($ownerChatId, $csvPath, $caption);

            if ($result['ok'] ?? false) {
                $this->info('CSV poslan vlasniku putem Telegrama.');
            } else {
                $this->error('Slanje Telegramom nije uspjelo. CSV je dostupan lokalno.');
            }
        }

        return self::SUCCESS;
    }

    /** Unosi sa stranice Unos farme i iz Telegrama zajedno, redom kako su upisani. */
    private function unosi(Carbon $od, Carbon $do): Collection
    {
        $citaj = fn (string $tabela) => Schema::hasTable($tabela)
            ? DB::table($tabela)->where('created_at', '>=', $od)->where('created_at', '<', $do)->orderBy('id')->get()
            : collect();

        $web = $citaj('farm_entries')->map(function ($u) {
            $u->datum         = Carbon::parse($u->entry_date);
            $u->zadnjih_5_id  = $u->zadnjih_5_brojeva_id ?? null;
            $u->telegram_user = $u->entered_by ?? null;

            return $u;
        });

        $telegram = $citaj('telegram_unosi')->map(function ($u) {
            $u->datum = Carbon::parse($u->datum);

            return $u;
        });

        return $web->concat($telegram)->sortBy('created_at')->values();
    }
}
