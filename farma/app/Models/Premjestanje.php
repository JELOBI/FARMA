<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Premjestanje extends Model
{
    protected $table = 'premjestanja';
    protected $fillable = [
        'id_ovca', 'datum',
        'stara_stala', 'nova_stala',
        'stari_tor', 'novi_tor',
        'napomena',
    ];
    protected $casts = ['datum' => 'date'];

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }

    public function staraStala()
    {
        return $this->belongsTo(Stala::class, 'stara_stala', 'id_stala');
    }

    public function novaStala()
    {
        return $this->belongsTo(Stala::class, 'nova_stala', 'id_stala');
    }

    public function stariTor()
    {
        return $this->belongsTo(Tor::class, 'stari_tor', 'id_tor');
    }

    public function noviTor()
    {
        return $this->belongsTo(Tor::class, 'novi_tor', 'id_tor');
    }
}
