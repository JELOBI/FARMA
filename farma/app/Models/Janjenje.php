<?php

namespace App\Models;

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
}
