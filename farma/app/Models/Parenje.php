<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parenje extends Model
{
    protected $table = 'parenja';

    protected $fillable = [
        'id_ovca',
        'datum_parenja',
        'datum_potvrde',
        'napomena',
    ];

    protected $casts = [
        'datum_parenja' => 'date',
        'datum_potvrde' => 'date',
    ];

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }

    /**
     * Redni broj mjeseca gravidnosti računat od datum_parenja.
     * Npr. 0–29 dana = 1. mjesec, 30–59 = 2. mjesec itd.
     */
    public function getMjesecGravidnostiAttribute(): int
    {
        return (int) floor($this->datum_parenja->diffInDays(now()) / 30) + 1;
    }

    /**
     * Je li gravidnost potvrđena pregledom.
     */
    public function getIsGravidnaAttribute(): bool
    {
        return $this->datum_potvrde !== null;
    }
}
