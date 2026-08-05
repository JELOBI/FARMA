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

    public function lijek()
    {
        return $this->belongsTo(Lijek::class, 'id_lijek', 'id_lijek');
    }

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }
}
