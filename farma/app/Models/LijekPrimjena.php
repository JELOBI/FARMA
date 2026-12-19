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
}
