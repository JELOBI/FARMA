<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Janjenje extends Model
{
    protected $table = 'janjenja';

    protected $fillable = ['id_majka', 'datum', 'broj_janjadi', 'broj_mrtvih', 'napomena'];

    protected $casts = ['datum' => 'date'];

    public function majka()
    {
        return $this->belongsTo(Ovca::class, 'id_majka', 'cips');
    }

    /**
     * [od, do] — period oko datuma unutar kojeg se janjad iste majke smatraju
     * istim janjenjem (blizanci/trojke).
     */
    public static function prozor($datum): array
    {
        $tol = (int) config('farma.janjenje_tolerancija_dana', 3);
        $d   = Carbon::parse($datum)->startOfDay();

        return [$d->copy()->subDays($tol)->toDateString(), $d->copy()->addDays($tol)->toDateString()];
    }

    /** Postojeće janjenje majke blizu zadanog datuma (ili null). */
    public static function zaMajkuOkoDatuma(string $majkaCips, $datum): ?self
    {
        return static::where('id_majka', $majkaCips)
            ->whereBetween('datum', self::prozor($datum))
            ->orderByDesc('datum')
            ->first();
    }

    /**
     * Unos iz štale: majka je ojanjila $zivih živih i $mrtvih mrtvih janjadi.
     * Ako majka već ima janjenje u tom periodu, janjad se dodaju njemu;
     * inače se kreira novo janjenje i majci povećava broj janjenja.
     *
     * Vraća [janjenje, podaci za poništavanje].
     */
    public static function dodajLeglo(Ovca $majka, $datum, int $zivih, int $mrtvih): array
    {
        $datum    = Carbon::parse($datum)->toDateString();
        $janjenje = self::zaMajkuOkoDatuma($majka->cips, $datum);
        $ukupno   = $zivih + $mrtvih;

        if ($janjenje) {
            $janjenje->broj_janjadi += $ukupno;
            $janjenje->broj_mrtvih  += $mrtvih;
            $janjenje->save();

            return [$janjenje, ['janjenje_novo' => false]];
        }

        $podaci = [
            'janjenje_novo'          => true,
            'majka_broj_janjenja'    => $majka->broj_janjenja,
            'majka_datumi_janjenja'  => $majka->datumi_janjenja?->toDateString(),
        ];

        $janjenje = self::create([
            'id_majka'     => $majka->cips,
            'datum'        => $datum,
            'broj_janjadi' => $ukupno,
            'broj_mrtvih'  => $mrtvih,
            'napomena'     => 'Unos iz štale',
        ]);

        $majka->broj_janjenja   = ($majka->broj_janjenja ?? 0) + 1;
        $majka->datumi_janjenja = $datum;
        $majka->save();

        return [$janjenje, $podaci];
    }

    /** Poništava dodajLeglo(): oduzima janjad, a janjenje kreirano tim unosom briše. */
    public static function ukloniLeglo(?int $janjenjeId, int $zivih, int $mrtvih, array $podaci): void
    {
        $janjenje = $janjenjeId ? self::find($janjenjeId) : null;
        if (!$janjenje) {
            return;
        }

        $janjenje->broj_janjadi = max(0, $janjenje->broj_janjadi - $zivih - $mrtvih);
        $janjenje->broj_mrtvih  = max(0, $janjenje->broj_mrtvih - $mrtvih);

        if (!empty($podaci['janjenje_novo']) && $janjenje->broj_janjadi === 0) {
            $majka = $janjenje->majka;
            $janjenje->delete();

            if ($majka) {
                $majka->broj_janjenja   = $podaci['majka_broj_janjenja'] ?? null;
                $majka->datumi_janjenja = $podaci['majka_datumi_janjenja'] ?? null;
                $majka->save();
            }

            return;
        }

        $janjenje->save();
    }

    /**
     * Pri registraciji janjeta: poveži ga sa janjenjem majke.
     * - ako majka već ima janjenje u tom periodu (blizanac) → samo uskladi broj janjadi
     * - inače kreiraj novo janjenje i povećaj majci broj janjenja (samo jednom)
     */
    public static function evidentirajJanje(Ovca $majka, $datumRodjenja): self
    {
        $datum    = Carbon::parse($datumRodjenja ?: today())->toDateString();
        $janjenje = self::zaMajkuOkoDatuma($majka->cips, $datum);

        if (!$janjenje) {
            $janjenje = self::create([
                'id_majka'     => $majka->cips,
                'datum'        => $datum,
                'broj_janjadi' => 1,
                'broj_mrtvih'  => 0,
                'napomena'     => 'Automatski — registracija janjeta',
            ]);

            $majka->broj_janjenja   = ($majka->broj_janjenja ?? 0) + 1;
            $majka->datumi_janjenja = $datum;
            $majka->save();

            return $janjenje;
        }

        $registrovano = Ovca::where('broj_majke', $majka->cips)
            ->whereBetween('datum_rodjenja', self::prozor($janjenje->datum))
            ->count();

        if ($registrovano > $janjenje->broj_janjadi) {
            $janjenje->broj_janjadi = $registrovano;
            $janjenje->save();
        }

        return $janjenje;
    }
}
