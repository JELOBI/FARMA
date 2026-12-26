<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Parenje extends Model
{
    /** Stanja na listi parenja (?stanje=…). Svako parenje je u tačno jednom od njih. */
    public const STANJA = [
        'nepotvrdjena' => 'Nepotvrđena',
        'mj-1-2'       => '1–2. mjesec',
        'mj-3-4'       => '3–4. mjesec',
        'mj-5'         => '5. mjesec i dalje',
        'zavrsena'     => 'Završena',
    ];

    protected $table = 'parenja';

    protected $fillable = [
        'id_ovca',
        'datum_parenja',
        'datum_potvrde',
        'napomena',
    ];

    protected $casts = [
        'datum_parenja' => 'date',
        'datum_potvrde' => 'date',
    ];

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }

    /**
     * Redni broj mjeseca gravidnosti računat od datum_parenja.
     * Npr. 0–29 dana = 1. mjesec, 30–59 = 2. mjesec itd.
     */
    public function getMjesecGravidnostiAttribute(): int
    {
        return (int) floor($this->datum_parenja->diffInDays(now()) / 30) + 1;
    }

    /**
     * Je li gravidnost potvrđena pregledom.
     */
    public function getIsGravidnaAttribute(): bool
    {
        return $this->datum_potvrde !== null;
    }

    /**
     * Parenja koja još traju: ovca je u stadu, nakon parenja se nije ojanjila
     * i nije ponovo parena. Sva ostala su završena.
     */
    public function scopeUToku($query)
    {
        return $query->whereHas('ovca', fn ($q) => $q->uStadu())
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('janjenja')
                ->whereColumn('janjenja.id_majka', 'parenja.id_ovca')
                ->whereColumn('janjenja.datum', '>', 'parenja.datum_parenja'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('parenja as novije')
                ->whereColumn('novije.id_ovca', 'parenja.id_ovca')
                ->whereColumn('novije.datum_parenja', '>', 'parenja.datum_parenja'));
    }

    public function scopeUStanju($query, string $stanje)
    {
        if ($stanje === 'zavrsena') {
            return $query->whereNot(fn ($q) => $q->uToku());
        }

        $prije = fn (int $dana) => today()->subDays($dana)->toDateString();
        $query->uToku();

        return match ($stanje) {
            'nepotvrdjena' => $query->whereNull('datum_potvrde'),
            'mj-1-2'       => $query->whereNotNull('datum_potvrde')->whereDate('datum_parenja', '>', $prije(60)),
            'mj-3-4'       => $query->whereNotNull('datum_potvrde')->whereDate('datum_parenja', '<=', $prije(60))->whereDate('datum_parenja', '>', $prije(120)),
            'mj-5'         => $query->whereNotNull('datum_potvrde')->whereDate('datum_parenja', '<=', $prije(120)),
        };
    }

    /** Uz svako parenje učitava prvo janjenje i prvo novije parenje nakon njega. */
    public function scopeSaIshodom($query)
    {
        return $query->select('parenja.*')
            ->selectSub(fn ($q) => $q->selectRaw('MIN(janjenja.datum)')->from('janjenja')
                ->whereColumn('janjenja.id_majka', 'parenja.id_ovca')
                ->whereColumn('janjenja.datum', '>', 'parenja.datum_parenja'), 'janjenje_poslije')
            ->selectSub(fn ($q) => $q->selectRaw('MIN(novije.datum_parenja)')->from('parenja as novije')
                ->whereColumn('novije.id_ovca', 'parenja.id_ovca')
                ->whereColumn('novije.datum_parenja', '>', 'parenja.datum_parenja'), 'novije_parenje');
    }

    /** Zašto je parenje završeno, ili null ako još traje (traži saIshodom()). */
    public function getIshodAttribute(): ?string
    {
        $janjenje = $this->janjenje_poslije ? Carbon::parse($this->janjenje_poslije) : null;
        $novije   = $this->novije_parenje ? Carbon::parse($this->novije_parenje) : null;

        return match (true) {
            $novije && (!$janjenje || $novije->lte($janjenje)) => 'Ponovo parena ' . $novije->format('d.m.Y'),
            (bool) $janjenje                                   => 'Ojanjila ' . $janjenje->format('d.m.Y'),
            !$this->ovca                                       => 'Ovca nije u evidenciji',
            !$this->ovca->jeUStadu()                           => $this->ovca->razlog_izlaska_naziv ?: 'Izašla iz stada',
            default                                            => null,
        };
    }

    public function getOcekivanoAttribute(): Carbon
    {
        return $this->datum_parenja->copy()->addDays((int) config('farma.gestacija_dana', 150));
    }
}
