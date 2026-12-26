<?php

namespace App\Http\Controllers;

use App\Models\Ovca;
use App\Services\OvcaPretraga;
use App\Support\Rfid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Povezivanje elektronskih (RFID) markica sa ovcama.
 *
 * Broj na RFID markici NIJE isti kao CIPS na vizuelnoj markici, pa se svaka
 * markica mora jednom povezati sa ovcom: skenira se RFID, ukuca se par zadnjih
 * cifara CIPS-a (ili interni broj) i potvrdi.
 */
class RfidController extends Controller
{
    // Stranica za nepoznatu markicu (dolazi se skeniranjem)
    public function poveziForma(Request $request)
    {
        $rfid = Rfid::normalizuj($request->query('rfid'));

        if ($rfid && ($ovca = Ovca::where('RFID', $rfid)->first())) {
            return redirect()->route('ovca.detalji', $ovca->cips);
        }

        return view('rfid.povezi', [
            'rfid'  => $rfid,
            'cips'  => $request->query('cips'),
        ]);
    }

    // Režim masovnog uparivanja (skeniraj → zadnje cifre → sačuvaj → sljedeća)
    public function uparivanje()
    {
        $ukupnoUStadu = Ovca::uStadu()->count();
        $bez          = Ovca::uStadu()->whereNull('RFID')->with(['stalaRel', 'torRel'])->orderBy('stala')->orderBy('cips')->get();
        $saRfid       = $ukupnoUStadu - $bez->count();

        return view('rfid.uparivanje', compact('ukupnoUStadu', 'saRfid', 'bez'));
    }

    // Snimanje veze RFID ↔ ovca (forma ili JSON)
    public function povezi(Request $request)
    {
        $request->validate([
            'rfid'     => 'required|string|max:64',
            'cips'     => 'required|string|max:255',
            'zamijeni' => 'nullable|boolean',
        ]);

        $ovca = Ovca::find(trim($request->cips));
        if (!$ovca) {
            return $this->odgovor($request, false, 'nema_ovce', 'Ovca sa CIPS-om ' . $request->cips . ' ne postoji.');
        }

        [$ok, $kod, $poruka] = $this->poveziOvcu($ovca, $request->rfid, $request->boolean('zamijeni'));

        return $this->odgovor($request, $ok, $kod, $poruka, $ovca);
    }

    // Uklanjanje RFID-a sa ovce (npr. izgubljena markica)
    public function ukloni($cips)
    {
        $ovca = Ovca::findOrFail($cips);
        $ovca->update(['RFID' => null]);

        return redirect()->route('ovca.detalji', $cips)
            ->with('success', 'RFID markica je uklonjena sa ovce.');
    }

    // JSON: kandidati za uparivanje (zadnje cifre CIPS-a, interni broj, CIPS)
    public function kandidati(Request $request, OvcaPretraga $pretraga)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $ovce = ($tacna = Ovca::find($q)) ? collect([$tacna]) : $pretraga->kandidati($q);

        return response()->json(
            $ovce->take(15)->map(fn (Ovca $o) => OvcaPretraga::opis($o))->values()
        );
    }

    /**
     * @return array{0: bool, 1: string, 2: string} [uspjeh, kod, poruka]
     */
    public function poveziOvcu(Ovca $ovca, ?string $sirovRfid, bool $zamijeni = false): array
    {
        $rfid = Rfid::normalizuj($sirovRfid);

        if (!$rfid || strlen($rfid) < Rfid::MIN_DUZINA || strlen($rfid) > Rfid::MAX_DUZINA) {
            return [false, 'neispravan', 'Neispravan RFID broj (očekuje se 10–16 cifara).'];
        }

        if ($ovca->RFID === $rfid) {
            return [true, 'vec_povezano', 'Markica je već povezana sa ovom ovcom.'];
        }

        $drugaOvca = Ovca::where('RFID', $rfid)->where('cips', '!=', $ovca->cips)->first();
        if ($drugaOvca && $drugaOvca->jeUStadu()) {
            return [false, 'zauzet', "Markica je već povezana sa ovcom {$drugaOvca->cips}."];
        }

        if ($ovca->RFID && !$zamijeni) {
            return [false, 'ima_drugi', "Ovca {$ovca->cips} već ima drugu markicu ("
                . Rfid::formatiraj($ovca->RFID) . '). Potvrdite zamjenu.'];
        }

        DB::transaction(function () use ($ovca, $rfid, $drugaOvca) {
            // Markica sa ovce koja više nije u stadu se može ponovo koristiti
            if ($drugaOvca) {
                $drugaOvca->update(['RFID' => null]);
            }
            $ovca->update(['RFID' => $rfid]);
        });

        $poruka = "Markica " . Rfid::formatiraj($rfid) . " povezana sa ovcom {$ovca->cips}.";
        if ($drugaOvca) {
            $poruka .= " (Uklonjena sa ovce {$drugaOvca->cips} koja nije u stadu.)";
        }

        return [true, 'povezano', $poruka];
    }

    private function odgovor(Request $request, bool $ok, string $kod, string $poruka, ?Ovca $ovca = null)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok'     => $ok,
                'kod'    => $kod,
                'poruka' => $poruka,
                'ovca'   => $ovca ? OvcaPretraga::opis($ovca->fresh()) : null,
            ], $ok ? 200 : 422);
        }

        if (!$ok) {
            return back()->withInput()->with('error', $poruka)->with('rfid_kod', $kod);
        }

        return redirect()->route('ovca.detalji', $ovca->cips)->with('success', $poruka);
    }
}
