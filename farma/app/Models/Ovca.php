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
        'uzrok_uginuca',
        'tezina_uginuca',
        'izlazak_unio_id',
        'izlazak_uneseno_at',
        'unio_id',
        'updated_at',
    ];

    /** Uzroci uginuća koje radnik bira jednim dodirom (vrijednost u bazi => naziv). */
    public const UZROCI_UGINUCA = [
        'proliv'      => 'Proliv',
        'upala_pluca' => 'Upala pluća',
        'zgnjeceno'   => 'Zgnječeno',
        'slabo'       => 'Slabo / nije sisalo',
        'nepoznato'   => 'Nepoznato',
        'drugo'       => 'Drugo',
    ];

    /** Privremeni broj janjeta dok ne dobije pravi CIPS (JANJE-20261220-001). */
    public const PRIVREMENI_PREFIKS = 'JANJE-';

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
        'created_at'      => 'datetime',
        'izlazak_uneseno_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        // Vrijeme unosa upisuje aplikacija (Sarajevo), ne MySQL server koji je u drugoj zoni
        static::creating(function ($model) {
            $model->created_at ??= now();
        });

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

    public function unio()
    {
        return $this->belongsTo(User::class, 'unio_id');
    }

    public function izlazakUnio()
    {
        return $this->belongsTo(User::class, 'izlazak_unio_id');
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

    /** Bez tora, ili s torom koji ne pripada njihovoj štali. */
    public function scopeBezTora($query)
    {
        return $query->where(fn ($q) => $q->whereNull('ovca_new.tor')
            ->orWhereNotExists(fn ($s) => $s->selectRaw('1')->from('tor')
                ->whereColumn('tor.id_tor', 'ovca_new.tor')
                ->whereColumn('tor.id_stala', 'ovca_new.stala')));
    }

    public function jeUStadu(): bool
    {
        return !$this->uginuce;
    }

    /** Janjad (isto pravilo kao jeJanje(), za životinje u stadu); $da = false → sve ostale. */
    public function scopeJanjad($query, bool $da = true)
    {
        $granica = today()->subMonths((int) config('farma.kategorija_janje_do_mjeseci', 6))->toDateString();
        $prefiks = self::PRIVREMENI_PREFIKS . '%';

        return $da
            ? $query->where(fn ($q) => $q->where('ovca_new.cips', 'like', $prefiks)
                ->orWhere('ovca_new.datum_rodjenja', '>', $granica))
            : $query->where('ovca_new.cips', 'not like', $prefiks)
                ->where(fn ($q) => $q->whereNull('ovca_new.datum_rodjenja')
                    ->orWhere('ovca_new.datum_rodjenja', '<=', $granica));
    }

    /** Janjad koja još čekaju pravi CIPS (imaju privremeni broj JANJE-…). */
    public function scopeSaPrivremenimBrojem($query)
    {
        return $query->where('ovca_new.cips', 'like', self::PRIVREMENI_PREFIKS . '%');
    }

    public function imaPrivremeniBroj(): bool
    {
        return str_starts_with((string) $this->cips, self::PRIVREMENI_PREFIKS);
    }

    public function getUzrokUginucaNazivAttribute(): ?string
    {
        return self::UZROCI_UGINUCA[$this->uzrok_uginuca] ?? null;
    }

    /** Janje = privremeni broj ili mlađe od N mjeseci (na dan izlaska, ako je izašla). */
    public function jeJanje(): bool
    {
        if ($this->imaPrivremeniBroj()) {
            return true;
        }
        if (!$this->datum_rodjenja) {
            return false;
        }

        return $this->datum_rodjenja->diffInMonths($this->datum_izlaska ?? today())
            < (int) config('farma.kategorija_janje_do_mjeseci', 6);
    }

    /** Starost (na dan izlaska, ako je izašla): "3 dana", "8 mj.", "4 god.". */
    public function starostTekst(): string
    {
        if (!$this->datum_rodjenja) {
            return '';
        }

        $do   = $this->datum_izlaska ?? today();
        $dana = (int) $this->datum_rodjenja->diffInDays($do);

        if ($dana < 60) {
            return $dana . ' ' . ($dana === 1 ? 'dan' : 'dana');
        }
        if (($mj = (int) $this->datum_rodjenja->diffInMonths($do)) < 24) {
            return $mj . ' mj.';
        }

        return (int) $this->datum_rodjenja->diffInYears($do) . ' god.';
    }

    /** Štala i tor za prikaz: "Štala 1 · TOR 2". */
    public function getSmjestajAttribute(): ?string
    {
        $dijelovi = array_filter([$this->stalaRel->naziv ?? null, $this->torRel->naziv ?? null]);

        return $dijelovi ? implode(' · ', $dijelovi) : null;
    }

    /** Smještaj za prikaz; životinja bez štale je jasno označena i kad joj je upisan tor. */
    public function getSmjestajPrikazAttribute(): string
    {
        return $this->stalaRel ? $this->smjestaj : implode(' · ', array_filter(['bez štale', $this->torRel?->naziv]));
    }

    /** Težina po rođenju za prikaz: "4,5 kg". */
    public function getTezinaRodjenjaTekstAttribute(): ?string
    {
        return self::kgTekst($this->tezina_po_rodjenju);
    }

    /** Težina uginule životinje za prikaz: "4,5 kg". */
    public function getTezinaUginucaTekstAttribute(): ?string
    {
        return self::kgTekst($this->tezina_uginuca);
    }

    /** Kilogrami za prikaz: "4,5 kg" (ili null ako nije upisano). */
    public static function kgTekst($kg): ?string
    {
        if ($kg === null || $kg === '') {
            return null;
        }

        return str_replace('.', ',', rtrim(rtrim(number_format((float) $kg, 2, '.', ''), '0'), '.')) . ' kg';
    }

    /** Kratak naziv za radnika: "Janje 14 CRVENA" ili broj ovce. */
    public function getKratakNazivAttribute(): string
    {
        if ($this->imaPrivremeniBroj()) {
            return 'Janje ' . ($this->interni_broj ?: $this->cips);
        }

        return $this->cips . ($this->interni_broj ? ' (' . $this->interni_broj . ')' : '');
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
