<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ovca extends Model
{
    protected $table = 'ovca_new';
    protected $primaryKey = 'cips';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'cips',
        'redni_broj',
        'interni_broj',
        'spol',
        'broj_oca',
        'broj_majke',
        'datum_rodjenja',
        'tezina_po_rodjenju',
        'vrsta',
        'grupa',
        'broj_janjenja',
        'datumi_janjenja',
        'zabiljeska',
        'status',
        'porijeklo',
        'klasifikacija',
        'stala',
        'tor',
        'RFID',
        'chekiraj',
        'uginuce',
        'updated_at',
    ];

    protected $casts = [
        'datum_rodjenja'  => 'date',
        'datumi_janjenja' => 'date',
        'chekiraj'        => 'integer',
        'updated_at'      => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->updated_at = now();
        });
    }

    public function spolRel()
    {
        return $this->belongsTo(Spol::class, 'spol', 'id_spol');
    }

    public function vrstaRel()
    {
        return $this->belongsTo(Vrsta::class, 'vrsta', 'id_vrsta');
    }

    public function grupaRel()
    {
        return $this->belongsTo(Grupa::class, 'grupa', 'id_grupa');
    }

    public function statusRel()
    {
        return $this->belongsTo(Status::class, 'status', 'id_status');
    }

    public function porijekloRel()
    {
        return $this->belongsTo(Porijeklo::class, 'porijeklo', 'id_porijeklo');
    }

    public function klasifikacijaRel()
    {
        return $this->belongsTo(Klasifikacija::class, 'klasifikacija', 'id_klasifikacija');
    }

    public function stalaRel()
    {
        return $this->belongsTo(Stala::class, 'stala', 'id_stala');
    }

    public function torRel()
    {
        return $this->belongsTo(Tor::class, 'tor', 'id_tor');
    }

    public function lijekovi()
    {
        return $this->hasMany(LijekPrimjena::class, 'id_ovca', 'cips');
    }

    public function mjerenjaTeZine()
    {
        return $this->hasMany(MjerenjeTeZine::class, 'id_ovca', 'cips');
    }

    public function janjenja()
    {
        return $this->hasMany(Janjenje::class, 'id_majka', 'cips');
    }

    public function premjestanja()
    {
        return $this->hasMany(Premjestanje::class, 'id_ovca', 'cips');
    }
}
