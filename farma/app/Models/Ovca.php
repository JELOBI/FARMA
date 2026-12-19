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
        'datum_izlaska',
        'razlog_izlaska',
        'napomena_izlaska',
        'updated_at',
    ];

    /** Razlozi izlaska iz stada (vrijednost u bazi => naziv za prikaz). */
    public const RAZLOZI_IZLASKA = [
        'uginuce' => 'Uginuće',
        'prodaja' => 'Prodaja',
        'klanje'  => 'Klanje',
        'ostalo'  => 'Ostalo',
    ];

    protected $casts = [
        'datum_rodjenja'  => 'date',
        'datumi_janjenja' => 'date',
        'chekiraj'        => 'integer',
        'updated_at'      => 'datetime',
        'datum_izlaska'   => 'date',
        'RFID'            => 'string',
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

    public function parenja()
    {
        return $this->hasMany(Parenje::class, 'id_ovca', 'cips');
    }

    // ── Stado ──────────────────────────────────────────────────────────────

    /** Ovce koje su još u stadu (nisu uginule, prodane, zaklane...). */
    public function scopeUStadu($query)
    {
        return $query->where(function ($q) {
            $q->where('ovca_new.uginuce', 0)->orWhereNull('ovca_new.uginuce');
        });
    }

    public function jeUStadu(): bool
    {
        return !$this->uginuce;
    }

    /** Naziv razloga izlaska za prikaz ("Uginuće", "Prodaja"...). */
    public function getRazlogIzlaskaNazivAttribute(): ?string
    {
        if ($this->jeUStadu()) {
            return null;
        }

        return self::RAZLOZI_IZLASKA[$this->razlog_izlaska] ?? 'Uginuće';
    }

    /** Tekst za badge u zaglavlju: UGINULA / PRODANA / ZAKLANA / IZAŠLA IZ STADA. */
    public function getOznakaIzlaskaAttribute(): ?string
    {
        if ($this->jeUStadu()) {
            return null;
        }

        return match ($this->razlog_izlaska) {
            'prodaja' => 'PRODANA',
            'klanje'  => 'ZAKLANA',
            'ostalo'  => 'IZAŠLA IZ STADA',
            default   => 'UGINULA',
        };
    }

    // ── RFID ───────────────────────────────────────────────────────────────

    public function scopePoRfid($query, ?string $rfid)
    {
        return $query->where('RFID', \App\Support\Rfid::normalizuj($rfid) ?? '__nema__');
    }

    public function getRfidFormatiranAttribute(): string
    {
        return \App\Support\Rfid::formatiraj($this->RFID);
    }

    // ── Karenca ────────────────────────────────────────────────────────────

    /**
     * Aktivne karence (meso/mlijeko) na dan $naDan.
     * Vraća kolekciju objekata: lijek, datum tretmana, vrsta, karenca_do.
     */
    public function aktivneKarence(?\Carbon\Carbon $naDan = null)
    {
        $naDan = ($naDan ?? today())->copy()->startOfDay();

        return LijekPrimjena::with('lijek')
            ->where('id_ovca', $this->cips)
            ->where('datum', '>=', $naDan->copy()->subDays(LijekPrimjena::MAX_KARENCA_DANA))
            ->get()
            ->flatMap(fn (LijekPrimjena $p) => $p->karence())
            ->filter(fn ($k) => $k->karenca_do->gte($naDan))
            ->sortByDesc('karenca_do')
            ->values();
    }
}
