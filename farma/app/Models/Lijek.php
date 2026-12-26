<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lijek extends Model
{
    protected $table = 'lijekovi';
    protected $primaryKey = 'id_lijek';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis', 'interval_dana', 'karenca_meso_dana', 'karenca_mlijeko_dana'];

    protected $casts = [
        'interval_dana'        => 'integer',
        'karenca_meso_dana'    => 'integer',
        'karenca_mlijeko_dana' => 'integer',
    ];

    /** Lijekovi kojima nije unesena karenca za meso ili mlijeko (upozorenja tada ne rade). */
    public function scopeBezKarence($query)
    {
        return $query->where(fn ($q) => $q->whereNull('karenca_meso_dana')->orWhereNull('karenca_mlijeko_dana'));
    }

    public function primjene()
    {
        return $this->hasMany(LijekPrimjena::class, 'id_lijek', 'id_lijek');
    }
}
