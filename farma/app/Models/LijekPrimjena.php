<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LijekPrimjena extends Model
{
    protected $table = 'lijekovi_primjena';
    protected $primaryKey = 'id_liek_primjena';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = [
        'id_lijek',
        'id_ovca',
        'datum',
        'doza',
        'napomena',
    ];

    protected $casts = [
        'datum' => 'date',
    ];

    /** Gornja granica karence koju uzimamo u obzir pri pretrazi (dana). */
    public const MAX_KARENCA_DANA = 400;

    /**
     * Karence koje proizlaze iz ovog tretmana (meso i/ili mlijeko).
     * Karenca traje do (datum + N dana) uključivo.
     */
    public function karence()
    {
        $lijek = $this->lijek;
        if (!$lijek || !$this->datum) {
            return collect();
        }

        return collect([
            'meso'    => $lijek->karenca_meso_dana,
            'mlijeko' => $lijek->karenca_mlijeko_dana,
        ])->filter(fn ($dana) => (int) $dana > 0)
          ->map(fn ($dana, $vrsta) => (object) [
              'vrsta'      => $vrsta,
              'lijek'      => $lijek->naziv,
              'datum'      => $this->datum,
              'dana'       => (int) $dana,
              'karenca_do' => $this->datum->copy()->addDays((int) $dana),
          ])->values();
    }

    public function lijek()
    {
        return $this->belongsTo(Lijek::class, 'id_lijek', 'id_lijek');
    }

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }

    /** Sve karence (meso/mlijeko) koje danas traju, za ovce u stadu. */
    public static function karenceDanas(): \Illuminate\Support\Collection
    {
        $danas = today();
        $maxKarenca = (int) max(
            Lijek::max('karenca_meso_dana') ?? 0,
            Lijek::max('karenca_mlijeko_dana') ?? 0
        );

        if ($maxKarenca <= 0) {
            return collect();
        }

        return static::with(['lijek', 'ovca.stalaRel'])
            ->where('datum', '>=', $danas->copy()->subDays($maxKarenca)->toDateString())
            ->whereHas('ovca', fn ($q) => $q->uStadu())
            ->whereHas('lijek', fn ($q) => $q->where(fn ($w) => $w
                ->where('karenca_meso_dana', '>', 0)->orWhere('karenca_mlijeko_dana', '>', 0)))
            ->get()
            ->flatMap(fn (self $p) => $p->karence()->map(function ($k) use ($p) {
                $k->ovca = $p->ovca;
                return $k;
            }))
            ->filter(fn ($k) => $k->karenca_do->gte($danas))
            ->sortBy('karenca_do')
            ->values();
    }
}
