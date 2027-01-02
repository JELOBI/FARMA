<?php

namespace App\Services;

use App\Models\HranaMjesanje;
use App\Models\HranaPromjena;
use App\Models\Hranivo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Knjiženje hrane i računanje stanja. Sve promjene idu kroz ovu klasu. */
class HranaKnjiga
{
    /** Broj dana unazad iz kojih se računa prosječna potrošnja. */
    private const PROSJEK_DANA = 14;

    /**
     * Snima stavke u jednoj transakciji, i mješanje ako je zadano.
     *
     * @param array<int, array> $stavke polja za HranaPromjena
     */
    public function proknjizi(array $stavke, ?array $mjesanje = null): void
    {
        $this->uTransakciji(array_column($stavke, 'hranivo_id'), function () use ($stavke, $mjesanje) {
            $m = $mjesanje ? HranaMjesanje::create($mjesanje) : null;

            foreach ($stavke as $s) {
                // Početno stanje je jedno po hranivu: novi unos zamjenjuje stari
                if ($s['tip'] === 'pocetno') {
                    HranaPromjena::aktivne()->where('hranivo_id', $s['hranivo_id'])->where('tip', 'pocetno')
                        ->update(['ponisteno_at' => now(), 'ponistio_id' => $s['user_id'] ?? null]);
                }
                HranaPromjena::create($s + ['mjesanje_id' => $m?->id]);
            }
        });
    }

    public function ponistiPromjenu(HranaPromjena $p, int $userId): void
    {
        $this->uTransakciji([$p->hranivo_id], fn () => HranaPromjena::aktivne()->whereKey($p->id)
            ->update(['ponisteno_at' => now(), 'ponistio_id' => $userId]));
    }

    public function ponistiMjesanje(HranaMjesanje $m, int $userId): void
    {
        $this->uTransakciji($m->sastojci()->pluck('hranivo_id')->all(), function () use ($m, $userId) {
            HranaPromjena::aktivne()->where('mjesanje_id', $m->id)
                ->update(['ponisteno_at' => now(), 'ponistio_id' => $userId]);
            HranaMjesanje::aktivna()->whereKey($m->id)->update(['ponisteno_at' => now()]);
        });
    }

    /** Stanje u kg po hranivu: id => kg. */
    public function stanja(): Collection
    {
        return HranaPromjena::aktivne()->groupBy('hranivo_id')
            ->selectRaw('hranivo_id, SUM(kolicina_kg) as kg')
            ->pluck('kg', 'hranivo_id')->map(fn ($kg) => round((float) $kg, 2));
    }

    /** Hraniva s brojkama za ekran Hrana (aktivna, i neaktivna dok imaju zalihu). */
    public function pregled(): Collection
    {
        $poTipu = HranaPromjena::aktivne()->groupBy('hranivo_id', 'tip')
            ->selectRaw('hranivo_id, tip, SUM(kolicina_kg) as kg')->get()->groupBy('hranivo_id');

        // Redovna potrošnja: mixerica, hranjenje mimo nje i prostirka; kvar se ne računa
        $potrosnja = HranaPromjena::aktivne()
            ->where('datum', '>', today()->subDays(self::PROSJEK_DANA)->toDateString())
            ->where(fn ($q) => $q->where('tip', 'mjesanje')->orWhereIn('razlog', ['hranjenje', 'prostirka']))
            ->groupBy('hranivo_id')
            ->selectRaw('hranivo_id, -SUM(kolicina_kg) as kg, MIN(datum) as prvi, MAX(datum) as zadnji')
            ->get()->keyBy('hranivo_id');

        return Hranivo::orderBy('id')->get()->map(function (Hranivo $h) use ($poTipu, $potrosnja) {
            $t    = ($poTipu[$h->id] ?? collect())->pluck('kg', 'tip')->map(fn ($kg) => (float) $kg);
            $p    = $potrosnja[$h->id] ?? null;
            $dana = $p ? (int) round(abs(strtotime($p->zadnji) - strtotime($p->prvi)) / 86400) + 1 : 0;

            $h->stanje      = round($t->sum(), 2);
            $h->zaduzeno    = ($t['pocetno'] ?? 0) + ($t['nabavka'] ?? 0);
            $h->potroseno   = -($t['mjesanje'] ?? 0);
            $h->otpisano    = -($t['otpis'] ?? 0);
            $h->korekcija   = $t['popis'] ?? 0.0;
            $h->ima_unosa   = $t->isNotEmpty();
            $h->ima_pocetno = $t->has('pocetno');
            $h->dnevno      = $dana ? (float) $p->kg / $dana : 0.0;
            $h->dana        = $h->dnevno > 0 && $h->stanje > 0 ? (int) floor($h->stanje / $h->dnevno) : null;
            $h->malo        = $h->stanje < 0 || ($h->ima_unosa && $h->minimum_kg && $h->stanje < $h->minimum_kg);

            return $h;
        })->filter(fn ($h) => $h->aktivno || abs($h->stanje) >= 0.01)->values();
    }

    /** Zaključa hraniva, izvrši izmjenu, pa uskladi korekcije. */
    private function uTransakciji(array $hranivoIds, callable $izmjena): void
    {
        $ids = array_values(array_unique($hranivoIds));

        DB::transaction(function () use ($ids, $izmjena) {
            Hranivo::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $izmjena();
            foreach ($ids as $id) {
                $this->uskladiKorekcije($id);
            }
        });
    }

    /**
     * Korekcija kaže koliko je hrane stvarno bilo, pa se njena razlika mora
     * ponovo izračunati kad se naknadno upiše ili poništi raniji unos.
     */
    private function uskladiKorekcije(int $hranivoId): void
    {
        $stanje = 0.0;
        foreach (HranaPromjena::aktivne()->where('hranivo_id', $hranivoId)->redom()->get() as $p) {
            if ($p->tip === 'popis') {
                $razlika = round($p->stvarno_kg - $stanje, 2);
                if ($razlika !== $p->kolicina_kg) {
                    $p->update(['kolicina_kg' => $razlika]);
                }
            }
            $stanje = round($stanje + $p->kolicina_kg, 2);
        }
    }
}
