<?php

namespace App\Http\Controllers;

use App\Models\Ovca;
use App\Models\Spol;
use App\Models\Vrsta;
use App\Models\Grupa;
use App\Models\Status;
use App\Models\Porijeklo;
use App\Models\Klasifikacija;
use App\Models\Stala;
use App\Models\Tor;
use App\Models\Lijek;
use App\Models\LijekPrimjena;
use App\Models\MjerenjeTeZine;
use App\Models\Janjenje;
use App\Models\Parenje;
use App\Models\Premjestanje;
use App\Services\OvcaPretraga;
use App\Support\Rfid;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;

class OvcaController extends Controller
{
    // Prikazuje početnu stranicu sa formom za pretragu
    public function index()
    {
        return view('ovca.pretraga');
    }

    // Obrada pretrage: CIPS, RFID (skener), interni/redni broj ili zadnje cifre CIPS-a
    public function pretrazi(Request $request, OvcaPretraga $pretraga)
    {
        $request->validate([
            'cips' => 'required|string|max:255',
        ]);

        return $this->rezultatPretrage($pretraga->pronadji($request->input('cips')));
    }

    // GET varijanta (polje "Skeniraj" u navigaciji, skener bilo gdje na stranici)
    public function skeniraj(Request $request, OvcaPretraga $pretraga)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect()->route('home');
        }

        return $this->rezultatPretrage($pretraga->pronadji($q));
    }

    private function rezultatPretrage(array $rez)
    {
        switch ($rez['tip']) {
            case 'ovca':
                return redirect()->route('ovca.detalji', ['cips' => $rez['ovca']->cips]);

            case 'nepoznat_rfid':
                return redirect()->route('rfid.povezi.forma', ['rfid' => $rez['rfid']]);

            case 'vise':
                return view('ovca.rezultati', ['unos' => $rez['unos'], 'ovce' => $rez['ovce']]);

            default:
                // Kratak broj (npr. zadnjih 5 cifara) koji ne postoji → ne nudimo ga kao novi CIPS
                if (preg_match('/^\d{1,5}$/', $rez['unos'])) {
                    return view('ovca.rezultati', ['unos' => $rez['unos'], 'ovce' => collect()]);
                }

                return redirect()->route('ovca.registruj.forma', ['cips' => $rez['unos']]);
        }
    }

    // Prikaz detalja ovce
    public function detalji($cips)
    {
        $ovca = Ovca::with([
            'spolRel', 'vrstaRel', 'grupaRel', 'statusRel',
            'porijekloRel', 'klasifikacijaRel', 'stalaRel', 'torRel'
        ])->find($cips);

        // Jedan URL za barcode: ako ovca postoji, prikaži detalje;
        // ako ne postoji, otvori formu za registraciju s istim CIPS-om.
        if (!$ovca) {
            $data = $this->getSelectData();
            return view('ovca.registruj', array_merge(['cips' => $cips], $data));
        }

        $lijekovi_primjena = LijekPrimjena::with('lijek')
            ->where('id_ovca', $cips)
            ->orderBy('datum', 'desc')
            ->get();

        $lijekovi = Lijek::orderBy('naziv')->get();

        $mjerenja = MjerenjeTeZine::where('id_ovca', $cips)
            ->orderBy('datum')
            ->get();

        $janjenja = Janjenje::where('id_majka', $cips)
            ->orderBy('datum', 'desc')
            ->get();

        $premjestanja = Premjestanje::with(['staraStala', 'novaStala', 'stariTor', 'noviTor'])
            ->where('id_ovca', $cips)
            ->orderBy('datum', 'desc')
            ->get();

        $potomci = Ovca::with(['spolRel', 'stalaRel', 'torRel'])
            ->where('broj_oca', $cips)
            ->orWhere('broj_majke', $cips)
            ->orderBy('datum_rodjenja', 'desc')
            ->get();

        $parenja = collect();
        if (class_exists(Parenje::class) && Schema::hasTable('parenja')) {
            $parenja = Parenje::where('id_ovca', $cips)
                ->orderBy('datum_parenja', 'desc')
                ->get();
        }

        $stale  = Stala::orderBy('naziv')->get();
        $torovi = Tor::with('stala')->orderBy('naziv')->get();

        $karence = $ovca->jeUStadu() ? $ovca->aktivneKarence() : collect();

        return view('ovca.detalji', compact(
            'ovca', 'lijekovi_primjena', 'lijekovi',
            'mjerenja', 'janjenja', 'parenja', 'premjestanja',
            'potomci', 'stale', 'torovi', 'karence'
        ));
    }

    // Forma za registraciju nove ovce
    public function registrujForma($cips)
    {
        $data = $this->getSelectData();
        return view('ovca.registruj', array_merge(['cips' => $cips], $data));
    }

    // Snimanje nove ovce
    public function registrujSnimi(Request $request)
    {
        $request->merge(['RFID' => Rfid::normalizuj($request->input('RFID'))]);

        $request->validate([
            'cips'             => 'required|string|max:255|unique:ovca_new,cips',
            'redni_broj'       => 'nullable|string|max:255',
            'interni_broj'     => 'nullable|string|max:255',
            'spol'             => 'nullable|integer|exists:spol,id_spol',
            'broj_oca'         => 'nullable|string|max:255',
            'broj_majke'       => 'nullable|string|max:255',
            'datum_rodjenja'   => 'nullable|date',
            'tezina_po_rodjenju' => 'nullable|numeric',
            'vrsta'            => 'nullable|integer|exists:vrsta,id_vrsta',
            'grupa'            => 'nullable|integer|exists:grupa,id_grupa',
            'broj_janjenja'    => 'nullable|integer',
            'datumi_janjenja'  => 'nullable|date',
            'zabiljeska'       => 'nullable|string|max:255',
            'status'           => 'nullable|integer|exists:status,id_status',
            'porijeklo'        => 'nullable|integer|exists:porijeklo,id_porijeklo',
            'klasifikacija'    => 'nullable|integer|exists:klasifikacija,id_klasifikacija',
            'stala'            => 'nullable|integer|exists:stala,id_stala',
            'tor'              => 'nullable|integer|exists:tor,id_tor',
            'RFID'             => ['nullable', 'regex:/^\d{10,16}$/', 'unique:ovca_new,RFID'],
        ], [
            'RFID.regex'  => 'RFID mora imati 10–16 cifara.',
            'RFID.unique' => 'Ova RFID markica je već povezana sa drugom ovcom.',
        ]);

        Ovca::create($request->only([
            'cips', 'redni_broj', 'interni_broj', 'spol', 'broj_oca', 'broj_majke',
            'datum_rodjenja', 'tezina_po_rodjenju', 'vrsta', 'grupa', 'broj_janjenja',
            'datumi_janjenja', 'zabiljeska', 'status', 'porijeklo', 'klasifikacija',
            'stala', 'tor', 'RFID',
        ]));

        // Ako je unesena majka: poveži janje sa njenim janjenjem.
        // Blizanci (isti period) ne povećavaju broj janjenja dvaput.
        if ($request->filled('broj_majke')) {
            $majka = Ovca::find(trim($request->broj_majke));
            if ($majka) {
                Janjenje::evidentirajJanje($majka, $request->datum_rodjenja);
            }
        }

        return redirect()->route('ovca.detalji', ['cips' => $request->cips])
            ->with('success', 'Ovca uspješno registrovana.');
    }

    // Forma za izmjenu ovce
    public function izmijeniForma($cips)
    {
        $ovca = Ovca::findOrFail($cips);
        $data = $this->getSelectData();
        return view('ovca.izmijeni', array_merge(['ovca' => $ovca], $data));
    }

    // Snimanje izmjene ovce
    public function izmijeniSnimi(Request $request, $cips)
    {
        $ovca = Ovca::findOrFail($cips);

        $request->merge(['RFID' => Rfid::normalizuj($request->input('RFID'))]);

        $request->validate([
            'redni_broj'       => 'nullable|string|max:255',
            'interni_broj'     => 'nullable|string|max:255',
            'spol'             => 'nullable|integer|exists:spol,id_spol',
            'broj_oca'         => 'nullable|string|max:255',
            'broj_majke'       => 'nullable|string|max:255',
            'datum_rodjenja'   => 'nullable|date',
            'tezina_po_rodjenju' => 'nullable|numeric',
            'vrsta'            => 'nullable|integer|exists:vrsta,id_vrsta',
            'grupa'            => 'nullable|integer|exists:grupa,id_grupa',
            'broj_janjenja'    => 'nullable|integer',
            'datumi_janjenja'  => 'nullable|date',
            'zabiljeska'       => 'nullable|string|max:255',
            'status'           => 'nullable|integer|exists:status,id_status',
            'porijeklo'        => 'nullable|integer|exists:porijeklo,id_porijeklo',
            'klasifikacija'    => 'nullable|integer|exists:klasifikacija,id_klasifikacija',
            'stala'            => 'nullable|integer|exists:stala,id_stala',
            'tor'              => 'nullable|integer|exists:tor,id_tor',
            'RFID'             => ['nullable', 'regex:/^\d{10,16}$/',
                                   Rule::unique('ovca_new', 'RFID')->ignore($ovca->cips, 'cips')],
        ], [
            'RFID.regex'  => 'RFID mora imati 10–16 cifara.',
            'RFID.unique' => 'Ova RFID markica je već povezana sa drugom ovcom.',
        ]);

        $ovca->update($request->only([
            'redni_broj', 'interni_broj', 'spol', 'broj_oca', 'broj_majke',
            'datum_rodjenja', 'tezina_po_rodjenju', 'vrsta', 'grupa', 'broj_janjenja',
            'datumi_janjenja', 'zabiljeska', 'status', 'porijeklo', 'klasifikacija',
            'stala', 'tor', 'RFID',
        ]));

        return redirect()->route('ovca.detalji', ['cips' => $cips])
            ->with('success', 'Podaci o ovci su uspješno ažurirani.');
    }

    // Davanje lijeka ovci
    public function dajLijek(Request $request, $cips)
    {
        Ovca::findOrFail($cips);

        $request->validate([
            'id_lijek' => 'required|integer|exists:lijekovi,id_lijek',
            'datum'    => 'required|date',
            'doza'     => 'nullable|string|max:255',
            'napomena' => 'nullable|string|max:255',
        ]);

        LijekPrimjena::create([
            'id_lijek' => $request->id_lijek,
            'id_ovca'  => $cips,
            'datum'    => $request->datum,
            'doza'     => $request->doza,
            'napomena' => $request->napomena,
        ]);

        return redirect()->route('ovca.detalji', ['cips' => $cips])
            ->with('success', 'Lijek uspješno evidentiran.');
    }

    // Izlazak iz stada: uginuće, prodaja, klanje, ostalo (datum + razlog)
    public function izlazakIzStada(Request $request, $cips)
    {
        $ovca = Ovca::findOrFail($cips);

        $request->validate([
            'razlog_izlaska'   => ['required', Rule::in(array_keys(Ovca::RAZLOZI_IZLASKA))],
            'datum_izlaska'    => 'required|date|before_or_equal:today',
            'napomena_izlaska' => 'nullable|string|max:255',
        ]);

        $ovca->update([
            'uginuce'          => 1,
            'razlog_izlaska'   => $request->razlog_izlaska,
            'datum_izlaska'    => $request->datum_izlaska,
            'napomena_izlaska' => $request->napomena_izlaska,
        ]);

        return redirect()->route('ovca.detalji', ['cips' => $cips])
            ->with('warning', 'Ovca je evidentirana kao izašla iz stada (' . $ovca->razlog_izlaska_naziv . ').');
    }

    // Poništavanje izlaska (greškom označena ovca)
    public function vratiUStado($cips)
    {
        $ovca = Ovca::findOrFail($cips);

        $ovca->update([
            'uginuce'          => 0,
            'razlog_izlaska'   => null,
            'datum_izlaska'    => null,
            'napomena_izlaska' => null,
        ]);

        return redirect()->route('ovca.detalji', ['cips' => $cips])
            ->with('success', 'Ovca je vraćena u stado.');
    }

    // AJAX: postavljanje statusa chekiraj (0/1/2)
    public function setChekiraj(Request $request, $cips)
    {
        $request->validate(['status' => 'required|in:0,1,2']);
        $ovca = Ovca::findOrFail($cips);
        $ovca->update(['chekiraj' => $request->status]);
        return response()->json(['ok' => true, 'chekiraj' => (int) $request->status]);
    }

    // Forma za registraciju janjeta sa privremenim CIPS-om
    public function janjeForma()
    {
        $data = $this->getSelectData();
        return view('ovca.janje', $data);
    }

    // AJAX: pretraga ovaca za autocomplete (otac/majka)
    public function autocomplete(Request $request)
    {
        $q    = trim($request->input('q', ''));
        $spol = $request->input('spol'); // id_spol filter
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);

        $query = Ovca::where(function ($qb) use ($like) {
                $qb->where('cips', 'like', "%{$like}%")
                   ->orWhere('redni_broj', 'like', "%{$like}%")
                   ->orWhere('interni_broj', 'like', "%{$like}%");
            })
            ->where(function ($qb) {
                $qb->where('uginuce', 0)->orWhereNull('uginuce');
            })
            ->limit(10);

        if ($spol) {
            $query->where('spol', $spol);
        }

        $results = $query->get(['cips', 'redni_broj', 'interni_broj'])->map(fn($o) => [
            'cips'   => $o->cips,
            'label'  => $o->cips
                . ($o->interni_broj ? ' — int. ' . $o->interni_broj : '')
                . ($o->redni_broj ? ' — ' . $o->redni_broj : ''),
        ]);

        return response()->json($results);
    }

    // Generisanje privremenog CIPS-a za janjetnu
    public function generirajPrivremeniCips()
    {
        $prefix = 'JANJE-' . now()->format('Ymd') . '-';
        $broj   = 1;
        do {
            $cips = $prefix . str_pad($broj, 3, '0', STR_PAD_LEFT);
            $broj++;
        } while (Ovca::where('cips', $cips)->exists());

        return response()->json(['cips' => $cips]);
    }

    // Dodavanje mjerenja težine
    public function dodajTezinu(Request $request, $cips)
    {
        Ovca::findOrFail($cips);
        $request->validate([
            'datum'    => 'required|date',
            'tezina'   => 'required|numeric|min:0',
            'napomena' => 'nullable|string|max:255',
        ]);
        MjerenjeTeZine::create([
            'id_ovca'  => $cips,
            'datum'    => $request->datum,
            'tezina'   => $request->tezina,
            'napomena' => $request->napomena,
        ]);
        return redirect()->route('ovca.detalji', $cips)
            ->with('success', 'Mjerenje težine uspješno dodano.');
    }

    // Dodavanje evidencije janjenja
    public function dodajJanjenje(Request $request, $cips)
    {
        Ovca::findOrFail($cips);
        $request->validate([
            'datum'        => 'required|date',
            'broj_janjadi' => 'required|integer|min:1',
            'broj_mrtvih'  => 'nullable|integer|min:0',
            'napomena'     => 'nullable|string|max:255',
        ]);
        $podaci = [
            'datum'        => $request->datum,
            'broj_janjadi' => $request->broj_janjadi,
            'broj_mrtvih'  => $request->broj_mrtvih ?? 0,
            'napomena'     => $request->napomena,
        ];

        // Ako već postoji janjenje u tom periodu (npr. automatski kreirano pri
        // registraciji janjeta), dopuni ga umjesto da se broji dvaput.
        $postojece = Janjenje::zaMajkuOkoDatuma($cips, $request->datum);
        if ($postojece) {
            $postojece->update($podaci);

            return redirect()->route('ovca.detalji', $cips)
                ->with('success', 'Postojeće janjenje od ' . $postojece->datum->format('d.m.Y') . ' je ažurirano.');
        }

        Janjenje::create(['id_majka' => $cips] + $podaci);

        // Ažuriraj broj_janjenja i datum na ovci
        $ovca = Ovca::find($cips);
        $ovca->broj_janjenja  = ($ovca->broj_janjenja ?? 0) + 1;
        $ovca->datumi_janjenja = $request->datum;
        $ovca->save();

        return redirect()->route('ovca.detalji', $cips)
            ->with('success', 'Evidencija janjenja uspješno dodana.');
    }

    // Evidencija parenja
    public function dodajParenje(Request $request, $cips)
    {
        $ovca = Ovca::findOrFail($cips);
        $request->validate([
            'datum_parenja' => 'required|date',
            'napomena'      => 'nullable|string|max:500',
        ]);
        Parenje::create([
            'id_ovca'       => $cips,
            'datum_parenja' => $request->datum_parenja,
            'napomena'      => $request->napomena,
        ]);
        // Postavi status na "Parenje" ako postoji u tabeli status
        $statusParenje = Status::where('naziv', 'Parenje')->first();
        if ($statusParenje) {
            $ovca->status = $statusParenje->id_status;
            $ovca->save();
        }
        return redirect()->route('ovca.detalji', $cips)
            ->with('success', 'Parenje uspješno evidentirano.');
    }

    // Potvrda gravidnosti (naparena)
    public function potvrdiNaparenu(Request $request, $cips, $parenjeId)
    {
        $ovca    = Ovca::findOrFail($cips);
        $parenje = Parenje::where('id', $parenjeId)
            ->where('id_ovca', $cips)
            ->firstOrFail();
        $request->validate([
            'datum_potvrde' => 'required|date|after_or_equal:' . $parenje->datum_parenja->format('Y-m-d'),
            'napomena'      => 'nullable|string|max:500',
        ]);
        $parenje->datum_potvrde = $request->datum_potvrde;
        if ($request->filled('napomena')) {
            $parenje->napomena = $request->napomena;
        }
        $parenje->save();
        // Postavi status na "Naparene" ako postoji u tabeli status
        $statusNaparene = Status::where('naziv', 'Naparene')->first();
        if ($statusNaparene) {
            $ovca->status = $statusNaparene->id_status;
            $ovca->save();
        }
        return redirect()->route('ovca.detalji', $cips)
            ->with('success', 'Gravidnost uspješno potvrđena.');
    }

    // Premještanje ovce
    public function premjesti(Request $request, $cips)
    {
        $ovca = Ovca::findOrFail($cips);
        $request->validate([
            'datum'     => 'required|date',
            'nova_stala'=> 'nullable|integer|exists:stala,id_stala',
            'novi_tor'  => 'nullable|integer|exists:tor,id_tor',
            'napomena'  => 'nullable|string|max:255',
        ]);
        Premjestanje::create([
            'id_ovca'    => $cips,
            'datum'      => $request->datum,
            'stara_stala'=> $ovca->stala,
            'nova_stala' => $request->nova_stala,
            'stari_tor'  => $ovca->tor,
            'novi_tor'   => $request->novi_tor,
            'napomena'   => $request->napomena,
        ]);
        $ovca->update([
            'stala' => $request->nova_stala,
            'tor'   => $request->novi_tor,
        ]);
        return redirect()->route('ovca.detalji', $cips)
            ->with('success', 'Ovca uspješno premještena.');
    }

    // PDF karton ovce
    public function kartonPdf($cips)
    {
        $ovca = Ovca::with([
            'spolRel', 'vrstaRel', 'grupaRel', 'statusRel',
            'porijekloRel', 'klasifikacijaRel', 'stalaRel', 'torRel'
        ])->findOrFail($cips);

        $lijekovi_primjena = LijekPrimjena::with('lijek')
            ->where('id_ovca', $cips)->orderBy('datum', 'desc')->get();
        $mjerenja  = MjerenjeTeZine::where('id_ovca', $cips)->orderBy('datum')->get();
        $janjenja  = Janjenje::where('id_majka', $cips)->orderBy('datum', 'desc')->get();
        $premjestanja = Premjestanje::with(['staraStala', 'novaStala', 'stariTor', 'noviTor'])
            ->where('id_ovca', $cips)->orderBy('datum', 'desc')->get();

        $pdf = Pdf::loadView('ovca.karton_pdf', compact(
            'ovca', 'lijekovi_primjena', 'mjerenja', 'janjenja', 'premjestanja'
        ))->setPaper('a4', 'portrait');

        return $pdf->download("karton_{$cips}.pdf");
    }

    // Forma za promjenu CIPS-a
    public function promijeniCipsForma($cips)
    {
        $ovca = Ovca::findOrFail($cips);
        return view('ovca.promijeni_cips', compact('ovca'));
    }

    // Snimanje novog CIPS-a (kaskadni update)
    public function promijeniCipsSnimi(Request $request, $cips)
    {
        $ovca = Ovca::findOrFail($cips);

        $request->merge(['novi_cips' => trim((string) $request->input('novi_cips'))]);

        $request->validate([
            'novi_cips' => 'required|string|max:255|unique:ovca_new,cips',
        ]);

        $noviCips = $request->novi_cips;

        // Sve tabele koje CIPS koriste kao vezu na ovcu — moraju se promijeniti zajedno,
        // inače lijekovi, težine, janjenja, parenja i potomci "nestanu" sa kartona.
        $veze = [
            ['lijekovi_primjena', 'id_ovca'],
            ['mjerenja_tezine',   'id_ovca'],
            ['janjenja',          'id_majka'],
            ['premjestanja',      'id_ovca'],
            ['parenja',           'id_ovca'],
            ['skeniranja',        'id_ovca'],
            ['ovca_new',          'broj_majke'],
            ['ovca_new',          'broj_oca'],
        ];

        DB::transaction(function () use ($cips, $noviCips, $veze) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                foreach ($veze as [$tabela, $kolona]) {
                    if (Schema::hasTable($tabela)) {
                        DB::table($tabela)->where($kolona, $cips)->update([$kolona => $noviCips]);
                    }
                }
                DB::table('ovca_new')->where('cips', $cips)->update(['cips' => $noviCips]);
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        });

        return redirect()->route('ovca.detalji', ['cips' => $noviCips])
            ->with('success', "CIPS uspješno promijenjen iz {$cips} u {$noviCips}.");
    }

    // Helper: dohvaćanje podataka za select polja
    private function getSelectData(): array
    {
        return [
            'spolovi'        => Spol::all(),
            'vrste'          => Vrsta::orderBy('naziv')->get(),
            'grupe'          => Grupa::all(),
            'statusi'        => Status::all(),
            'porijekla'      => Porijeklo::orderBy('naziv')->get(),
            'klasifikacije'  => Klasifikacija::orderBy('naziv')->get(),
            'stale'          => Stala::orderBy('naziv')->get(),
            'torovi'         => Tor::with('stala')->orderBy('naziv')->get(),
        ];
    }
}
