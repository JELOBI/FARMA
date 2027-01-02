<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sastojak iz magacina hrane (sijeno, silaža, slama, koncentrat...). */
class Hranivo extends Model
{
    protected $table = 'hraniva';

    protected $fillable = ['naziv', 'jedinica', 'jedinica_kg', 'minimum_kg', 'aktivno'];

    protected $casts = [
        'jedinica_kg' => 'float',
        'minimum_kg'  => 'float',
        'aktivno'     => 'boolean',
    ];

    public function promjene()
    {
        return $this->hasMany(HranaPromjena::class);
    }

    public function scopeAktivna($query)
    {
        return $query->where('aktivno', true);
    }

    /** Jedinice u kojima se može unositi: ključ => [natpis, kilograma]. */
    public function jedinice(): array
    {
        $j = ['kg' => ['kg', 1.0], 't' => ['t', 1000.0]];
        if ($this->jedinica && $this->jedinica_kg > 0) {
            $j['jed'] = [$this->jedinica, $this->jedinica_kg];
        }

        return $j;
    }
}
