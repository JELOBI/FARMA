<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MjerenjeTeZine extends Model
{
    protected $table = 'mjerenja_tezine';
    protected $fillable = ['id_ovca', 'datum', 'tezina', 'napomena'];
    protected $casts = ['datum' => 'date'];

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }
}
