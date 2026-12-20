<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tor extends Model
{
    protected $table = 'tor';
    protected $primaryKey = 'id_tor';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['id_stala', 'naziv', 'opis'];

    /** Redom po štali, pa prirodno po nazivu: TOR 1, TOR 2 … TOR 10, TOR 11, TOR 12. */
    public function scopeRedom($query)
    {
        return $query->orderBy('tor.id_stala')
            ->orderByRaw('CHAR_LENGTH(tor.naziv)')
            ->orderBy('tor.naziv');
    }

    public function stala()
    {
        return $this->belongsTo(Stala::class, 'id_stala', 'id_stala');
    }

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'tor', 'id_tor');
    }
}
