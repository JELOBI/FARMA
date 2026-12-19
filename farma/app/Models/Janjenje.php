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
