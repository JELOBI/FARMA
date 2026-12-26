<?php

namespace App\Support;

use App\Models\LijekPrimjena;
use App\Models\Ovca;

/**
 * Prikazi živih životinja (ovce, ovnovi, janjad, bez štale, karenca…) sa istim
 * pravilima na Pregledu, listi "Stado" i administratorskoj listi ovaca.
 */
final class StadoPrikaz
{
    /** Prikazi liste stada (?prikaz=…). */
    public const PRIKAZI = [
        'sve'             => 'Sve',
        'ovce'            => 'Ovce',
        'ovnovi'          => 'Ovnovi',
        'janjad'          => 'Janjad',
        'bez-spola'       => 'Bez upisanog spola',
        'ceka-broj'       => 'Čeka pravi broj',
        'bez-stale'       => 'Bez štale',
        'karenca'         => 'U karenci',
        'karenca-meso'    => 'Karenca: meso',
        'karenca-mlijeko' => 'Karenca: mlijeko',
        'nema-na-popisu'  => 'Nije u štali (popis)',
    ];

    public static function brojevi(?int $stala): array
    {
        return collect(self::PRIKAZI)->map(fn ($naziv, $prikaz) => self::upit($prikaz, $stala)->count())->all();
    }

    public static function upit(string $prikaz, ?int $stala)
    {
        $upit = Ovca::uStadu()->when($stala, fn ($q) => $q->where('stala', $stala));

        return match ($prikaz) {
            'ovce'            => $upit->janjad(false)->where('spol', Sifarnik::spolId('Z')),
            'ovnovi'          => $upit->janjad(false)->where('spol', Sifarnik::spolId('M')),
            'janjad'          => $upit->janjad(),
            'bez-spola'       => $upit->janjad(false)->where(fn ($q) => $q->whereNull('spol')
                ->orWhereNotIn('spol', array_filter([Sifarnik::spolId('Z'), Sifarnik::spolId('M')]))),
            'ceka-broj'       => $upit->saPrivremenimBrojem(),
            'bez-stale'       => $upit->whereDoesntHave('stalaRel'),
            'karenca'         => $upit->whereIn('cips', self::uKarenci()),
            'karenca-meso'    => $upit->whereIn('cips', self::uKarenci('meso')),
            'karenca-mlijeko' => $upit->whereIn('cips', self::uKarenci('mlijeko')),
            'nema-na-popisu'  => $upit->where('chekiraj', 2),
            default           => $upit,
        };
    }

    /** CIPS-ovi životinja kojima danas traje karenca (meso, mlijeko ili bilo koja). */
    private static function uKarenci(?string $vrsta = null): array
    {
        return LijekPrimjena::karenceDanas()->when($vrsta, fn ($c) => $c->where('vrsta', $vrsta))
            ->pluck('ovca.cips')->unique()->values()->all();
    }
}
