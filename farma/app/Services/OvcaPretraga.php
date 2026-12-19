<?php

namespace App\Services;

use App\Models\Ovca;
use App\Support\Rfid;
use Illuminate\Support\Collection;

/**
 * Jedno mjesto koje iz unosa (skeniran RFID, CIPS, zadnje cifre CIPS-a,
 * interni ili redni broj) pronalazi ovcu.
 *
 * Rezultat je niz sa ključem 'tip':
 *   'ovca'          → ['ovca' => Ovca]
 *   'vise'          → ['ovce' => Collection]   više kandidata, korisnik bira
 *   'nepoznat_rfid' → ['rfid' => '070...']     markica nije povezana ni sa jednom ovcom
 *   'nema'          → ništa nije pronađeno
 */
class OvcaPretraga
{
    public const MAX_KANDIDATA = 30;

    /** Serijski broj na markici (BA 4 2 01733669 → 01733669). */
    public const SERIJSKI_CIFARA = 8;

    public function pronadji(?string $unos): array
    {
        $q = trim((string) $unos);

        if ($q === '') {
            return ['tip' => 'nema', 'unos' => $q];
        }

        // 1. Tačan CIPS
        if ($ovca = Ovca::find($q)) {
            return ['tip' => 'ovca', 'ovca' => $ovca, 'unos' => $q];
        }

        // 2. RFID (dug broj samo od cifara)
        if (Rfid::izgledaKaoRfid($q)) {
            $rfid = Rfid::normalizuj($q);

            if ($ovca = Ovca::where('RFID', $rfid)->first()) {
                return ['tip' => 'ovca', 'ovca' => $ovca, 'unos' => $q];
            }

            // Možda je ipak CIPS samo od cifara
            if ($ovca = Ovca::find($rfid)) {
                return ['tip' => 'ovca', 'ovca' => $ovca, 'unos' => $q];
            }

            // Ručni čitač barkoda upisuje cijeli broj sa markice (npr. 4201733669) —
            // pravi RFID ima 15 cifara, pa kraće brojeve probaj i kao CIPS
            if (strlen($rfid) <= 12 && ($ovca = $this->jedinaPoSerijskom($rfid))) {
                return ['tip' => 'ovca', 'ovca' => $ovca, 'unos' => $q];
            }

            return ['tip' => 'nepoznat_rfid', 'rfid' => $rfid, 'unos' => $q];
        }

        // 3. CIPS ukucan sa razmacima / malim slovima ("ba 4 2 01733669")
        $kompaktno = strtoupper(preg_replace('/\s+/', '', $q));
        if ($kompaktno !== $q && ($ovca = Ovca::find($kompaktno))) {
            return ['tip' => 'ovca', 'ovca' => $ovca, 'unos' => $q];
        }

        // 4. Interni / redni broj, ili CIPS koji završava unesenim ciframa
        $kandidati = $this->kandidati($q);

        // Barkod/CIPS u drugom obliku (BA4201733669 ↔ BA42-01733669): serijski broj markice
        if ($kandidati->isEmpty() && strlen(preg_replace('/\D/', '', $q)) > self::SERIJSKI_CIFARA) {
            $kandidati = $this->kandidati(substr(preg_replace('/\D/', '', $q), -self::SERIJSKI_CIFARA));
        }

        if ($kandidati->isEmpty()) {
            return ['tip' => 'nema', 'unos' => $q];
        }

        $uStadu = $kandidati->filter->jeUStadu()->values();

        if ($uStadu->count() === 1) {
            return ['tip' => 'ovca', 'ovca' => $uStadu->first(), 'unos' => $q];
        }

        if ($uStadu->isEmpty() && $kandidati->count() === 1) {
            return ['tip' => 'ovca', 'ovca' => $kandidati->first(), 'unos' => $q];
        }

        return ['tip' => 'vise', 'ovce' => $kandidati, 'unos' => $q];
    }

    /**
     * Ovce čiji interni/redni broj tačno odgovara unosu, ili čiji CIPS
     * završava unosom. Ovce u stadu i tačna poklapanja idu prve.
     */
    public function kandidati(string $q): Collection
    {
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);

        return Ovca::with(['spolRel', 'stalaRel', 'torRel', 'statusRel'])
            ->where(function ($w) use ($q, $like) {
                $w->where('interni_broj', $q)
                  ->orWhere('redni_broj', $q)
                  ->orWhere('cips', 'like', '%' . $like);
            })
            ->limit(self::MAX_KANDIDATA)
            ->get()
            ->sortBy(fn (Ovca $o) => [
                $o->jeUStadu() ? 0 : 1,
                ($o->interni_broj === $q || $o->redni_broj === $q) ? 0 : 1,
                $o->cips,
            ])
            ->values();
    }

    /**
     * Jedina ovca čiji CIPS završava serijskim brojem (zadnjih 8 cifara) unosa —
     * prednost ima ovca u stadu.
     */
    private function jedinaPoSerijskom(string $cifre): ?Ovca
    {
        if (strlen($cifre) < self::SERIJSKI_CIFARA) {
            return null;
        }

        $sve    = $this->kandidati(substr($cifre, -self::SERIJSKI_CIFARA));
        $uStadu = $sve->filter->jeUStadu()->values();

        if ($uStadu->count() === 1) {
            return $uStadu->first();
        }

        return ($uStadu->isEmpty() && $sve->count() === 1) ? $sve->first() : null;
    }

    /** Kratak opis ovce za JSON odgovore (skener, uparivanje). */
    public static function opis(Ovca $o): array
    {
        $o->loadMissing(['spolRel', 'stalaRel', 'torRel', 'statusRel']);

        return [
            'cips'         => $o->cips,
            'interni_broj' => $o->interni_broj,
            'redni_broj'   => $o->redni_broj,
            'rfid'         => $o->RFID,
            'spol'         => $o->spolRel->naziv ?? null,
            'stala'        => $o->stalaRel->naziv ?? null,
            'id_stala'     => $o->stala,
            'tor'          => $o->torRel->naziv ?? null,
            'id_tor'       => $o->tor,
            'status'       => $o->statusRel->naziv ?? null,
            'u_stadu'      => $o->jeUStadu(),
            'izlazak'      => $o->razlog_izlaska_naziv,
            'chekiraj'     => (int) $o->chekiraj,
            'url'          => route('ovca.detalji', $o->cips),
        ];
    }
}
