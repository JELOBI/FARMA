<?php

namespace App\Models;

use App\Support\Kolicina;
use Illuminate\Database\Eloquent\Model;

/** Jedna stavka knjige hrane. Stanje hraniva = zbir kolicina_kg aktivnih stavki. */
class HranaPromjena extends Model
{
    protected $table = 'hrana_promjene';

    public const TIPOVI = [
        'pocetno'  => 'Početno stanje',
        'nabavka'  => 'Zaduženje',
        'mjesanje' => 'Mješanje',
        'otpis'    => 'Otpis / izdavanje',
        'popis'    => 'Korekcija',
    ];

    public const RAZLOZI = [
        'kvar'      => 'Kvar, rasip',
        'hranjenje' => 'Hranjenje mimo mixerice',
        'prostirka' => 'Prostirka',
        'ostalo'    => 'Ostalo',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'datum'        => 'date',
        'kolicina_kg'  => 'float',
        'stvarno_kg'   => 'float',
        'uneseno'      => 'float',
        'cijena'       => 'float',
        'ponisteno_at' => 'datetime',
    ];

    public function hranivo()
    {
        return $this->belongsTo(Hranivo::class);
    }

    public function mjesanje()
    {
        return $this->belongsTo(HranaMjesanje::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAktivne($query)
    {
        return $query->whereNull('hrana_promjene.ponisteno_at');
    }

    /** Redoslijed knjiženja: po danu, početno stanje prvo, pa kako je unošeno. */
    public function scopeRedom($query)
    {
        return $query->orderBy('datum')->orderByRaw("tip <> 'pocetno'")->orderBy('id');
    }

    public function getTipNazivAttribute(): string
    {
        return self::TIPOVI[$this->tip] ?? $this->tip;
    }

    /** "2 × bala" kad nije uneseno u kg ili t; inače prazno. */
    public function getUnesenoTekstAttribute(): string
    {
        return in_array($this->uneseno_jedinica, ['kg', 't'], true)
            ? '' : Kolicina::broj($this->uneseno) . ' × ' . $this->uneseno_jedinica;
    }
}
