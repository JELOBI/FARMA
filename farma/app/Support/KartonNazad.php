<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Link "nazad" na kartonu ovce: vodi na listu s koje je karton otvoren, s istim filterima.
 * Lista se pamti u sesiji po ovci, pa ostaje i poslije snimanja lijeka, izmjene ili promjene broja.
 */
final class KartonNazad
{
    private const KLJUC = 'karton_nazad';
    private const NAJVISE = 50;

    private const LISTE = [
        'pregled.index'        => 'Pregled',
        'pregled.janjad'       => 'Janjad',
        'pregled.uginuca'      => 'Uginuća',
        'pregled.stado'        => 'Stado',
        'admin.ovce'           => 'Ovce',
        'admin.parenja'        => 'Parenja',
        'admin.vakcinacije'    => 'Vakcinacije',
        'izvjestaji.stanje'    => 'Stanje stada',
        'izvjestaji.janjenja'  => 'Janjenja',
        'izvjestaji.ocekivana' => 'Očekivana janjenja',
        'izvjestaji.tretmani'  => 'Tretmani i karenca',
        'izvjestaji.izlasci'   => 'Izlasci iz stada',
        'izvjestaji.registar'  => 'Registar ovaca',
        'izvjestaji.prirast'   => 'Prirast',
        'izvjestaji.index'     => 'Izvještaji',
        'stala.index'          => 'Štala',
        'skeniranje.index'     => 'Režim štale',
        'rfid.uparivanje'      => 'RFID markice',
        'ovca.pretraga'        => 'Pretraga',
        'ovca.skeniraj'        => 'Rezultati pretrage',
    ];

    /** @return array{url: string, naziv: string} */
    public static function za(Request $request, string $cips): array
    {
        $liste   = $request->session()->get(self::KLJUC, []);
        $dosao   = (string) $request->headers->get('referer');
        $ruta    = self::ruta($request, $dosao);
        $ime     = $ruta?->getName();
        $nazad   = null;

        if ($ime && isset(self::LISTE[$ime])) {
            $nazad = ['url' => $dosao, 'naziv' => self::LISTE[$ime]];
        } elseif ($ime === 'ovca.pretrazi') {
            // Rezultati pretrage poslane formom nemaju svoju adresu
            $nazad = ['url' => route('ovca.pretraga'), 'naziv' => 'Pretraga'];
        } elseif ($ruta) {
            // S kartona (ovog ili druge ovce) i njegovih formi: ostaje lista s koje se krenulo
            $nazad = $liste[$ruta->parameter('cips') ?? $cips] ?? $liste[$cips] ?? null;
        }

        unset($liste[$cips]);
        if ($nazad) {
            $liste[$cips] = $nazad;
        }
        $request->session()->put(self::KLJUC, array_slice($liste, -self::NAJVISE, null, true));

        return $nazad ?? self::zadano($request);
    }

    private static function zadano(Request $request): array
    {
        $user = $request->user();

        return match (true) {
            $user->isAdmin()  => ['url' => route('admin.ovce'), 'naziv' => 'Ovce'],
            $user->isFarmer() => ['url' => route('pregled.stado'), 'naziv' => 'Stado'],
            default           => ['url' => route('ovca.pretraga'), 'naziv' => 'Pretraga'],
        };
    }

    /** Ruta ove aplikacije na koju pokazuje adresa, ili null (druga stranica, nepoznata adresa). */
    private static function ruta(Request $request, string $adresa): ?\Illuminate\Routing\Route
    {
        $osnova = $request->root();
        if ($adresa !== $osnova && !str_starts_with($adresa, $osnova . '/') && !str_starts_with($adresa, $osnova . '?')) {
            return null;
        }

        $zahtjev = Request::create(substr($adresa, strlen($osnova)) ?: '/');
        foreach (Route::getRoutes()->getRoutes() as $ruta) {
            if ($ruta->getName() && $ruta->matches($zahtjev, false)) {
                return (clone $ruta)->bind($zahtjev);
            }
        }

        return null;
    }
}
