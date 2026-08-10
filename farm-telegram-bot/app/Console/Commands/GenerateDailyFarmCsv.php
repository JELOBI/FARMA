<?php

namespace App\Console\Commands;

use App\Models\FarmEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class GenerateDailyFarmCsv extends Command
{
    protected $signature = 'farm:generate-daily-csv {--date=} {--send-telegram}';
    protected $description = 'Generiše dnevni CSV od potvrđenih unosa sa Telegrama za import u farm softver';

    // Redoslijed i nazivi kolona - MORA odgovarati onome što se importuje u softver
    private const COLUMNS = [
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
    ];

    public function handle(): int
    {
        $date = $this->option('date') ?: now()->toDateString();

        $entries = FarmEntry::confirmedForDate($date)->orderBy('staja')->orderBy('status_id')->get();

        if ($entries->isEmpty()) {
            $this->info("Nema potvrđenih unosa za {$date}, CSV se ne generiše.");
            return self::SUCCESS;
        }

        $filename = "farm_export_{$date}.csv";
        $path = "farm-exports/{$filename}";

        $handle = fopen('php://temp', 'w+');
        // BOM radi ispravnog prikaza šumskih/dijakritičkih znakova u Excelu
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::COLUMNS);

        foreach ($entries as $entry) {
            fputcsv($handle, [
                $entry->entry_date->toDateString(),
                $entry->staja,
                $entry->status_id,
                $entry->status_naziv,
                $entry->id_as_a_calve,
                $entry->reg_name, // uvijek prazno u ovoj fazi
                $entry->zadnjih_5_brojeva_id,
                $entry->gender,
                $entry->fathers_id,
                $entry->napomena,
                $entry->entered_by,
            ]);
        }

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        Storage::disk('local')->put($path, $csvContent);
        $this->info("CSV sačuvan: storage/app/{$path} ({$entries->count()} redova)");

        // Označi unose kao izvezene
        FarmEntry::whereIn('id', $entries->pluck('id'))->update([
            'exported' => true,
            'exported_at' => now(),
        ]);

        if ($this->option('send-telegram')) {
            $this->sendToTelegram($csvContent, $filename, $entries->count(), $date);
        }

        return self::SUCCESS;
    }

    private function sendToTelegram(string $csvContent, string $filename, int $count, string $date): void
    {
        $chatId = config('telegram.owner_chat_id');
        $token = config('telegram.bot_token');

        if (!$chatId || !$token) {
            $this->warn('telegram.owner_chat_id ili bot_token nije podešen, preskačem slanje.');
            return;
        }

        Http::attach('document', $csvContent, $filename)
            ->post("https://api.telegram.org/bot{$token}/sendDocument", [
                'chat_id' => $chatId,
                'caption' => "Dnevni izvještaj farme za {$date} — {$count} zapisa. Spremno za import.",
            ]);

        $this->info('CSV poslan vlasniku na Telegram.');
    }
}
