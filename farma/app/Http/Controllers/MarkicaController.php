<?php

namespace App\Http\Controllers;

use App\Services\CitanjeMarkice;
use App\Services\OvcaPretraga;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Fotografija markice → AI pročita broj → provjera da li takva ovca postoji.
 * Slika se ne čuva na serveru.
 */
class MarkicaController extends Controller
{
    public function procitaj(Request $request, CitanjeMarkice $citac, OvcaPretraga $pretraga)
    {
        $request->validate([
            'slika' => 'required|file|mimes:jpg,jpeg,png,webp|max:6144',
        ], [
            'slika.required' => 'Slika nije poslana.',
            'slika.mimes'    => 'Slika mora biti JPG, PNG ili WEBP.',
            'slika.max'      => 'Slika je prevelika (najviše 6 MB).',
        ]);

        $fajl = $request->file('slika');

        try {
            $procitano = $citac->procitaj($fajl->get(), $fajl->getMimeType());
        } catch (RuntimeException $e) {
            return response()->json(['status' => 'greska', 'poruka' => $e->getMessage()], 503);
        }

        if (!$procitano['cips'] && !$procitano['interni']) {
            return response()->json([
                'status'    => 'nije_procitano',
                'poruka'    => 'Broj nije pročitan — približite kameru markici i pokušajte ponovo.',
                'procitano' => $procitano,
            ]);
        }

        // Pročitani broj prihvatamo samo ako odgovara ovci u bazi
        $ovca = null;
        $poInternom = false;
        if ($procitano['cips']) {
            $rez = $pretraga->pronadji($procitano['cips']);
            $ovca = $rez['tip'] === 'ovca' ? $rez['ovca'] : null;
        }
        if (!$ovca && $procitano['interni']) {
            $rez = $pretraga->pronadji($procitano['interni']);
            $ovca = $rez['tip'] === 'ovca' ? $rez['ovca'] : null;
            $poInternom = (bool) $ovca;
        }

        $upozorenje = null;
        if ($ovca && $procitano['interni'] && filled($ovca->interni_broj)
            && ltrim($ovca->interni_broj, '0') !== ltrim($procitano['interni'], '0')) {
            $upozorenje = "Interni broj na markici ({$procitano['interni']}) se ne slaže sa kartonom ({$ovca->interni_broj}).";
        } elseif ($poInternom && $procitano['cips']) {
            $upozorenje = "CIPS {$procitano['cips']} nije pronađen — ovca je nađena po internom broju.";
        }

        return response()->json([
            'status'     => 'ok',
            'procitano'  => $procitano,
            // Tekst za pretragu: tačan CIPS pronađene ovce, inače pročitani broj
            'upit'       => $ovca ? $ovca->cips : ($procitano['cips'] ?? $procitano['interni']),
            'ovca'       => $ovca ? OvcaPretraga::opis($ovca) : null,
            'upozorenje' => $upozorenje,
        ]);
    }
}
