<?php

namespace App\Http\Controllers;

use App\Models\Janjenje;
use App\Models\LijekPrimjena;
use App\Models\MjerenjeTeZine;
use App\Models\Ovca;
use App\Models\Parenje;
use App\Models\Premjestanje;
use App\Models\Skeniranje;
use App\Models\Spol;
use App\Models\Stala;
use App\Models\StalaUnos;
use App\Models\Tor;
use App\Services\OvcaPretraga;
use App\Services\PromjenaCipsa;
use App\Support\Sifarnik;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Jednostavni ekrani za radnike u štali: novo janje, uginuće,
 * "Moji današnji unosi" sa poništavanjem i dodjela pravih brojeva janjadi.
 */
class StalaController extends Controller
{
    // ── Početni ekran radnika ─────────────────────────────────────────────

    public function index(Request $request)
    {
        $user = $request->user();

        // Svi unosi koji se još mogu poništiti, i oni od sinoć
        $unosi = StalaUnos::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHours(max(24, (int) config('farma.stala_ponisti_sati', 24))))
            ->latest()
            ->get();

        return view('stala.index', [
            'unosi'    => $unosi,
            'cekaBroj' => Ovca::uStadu()->saPrivremenimBrojem()->count(),
        ]);
    }

    // ── Novo janje ────────────────────────────────────────────────────────

    public function janjeForma(Request $request)
    {
        $majka = $request->old('majka_cips') ? Ovca::find($request->old('majka_cips')) : null;

        return view('stala.janje', [
            'stale'     => Stala::orderBy('id_stala')->get(),
            'torovi'    => Tor::redom()->get(),
            'boje'      => config('farma.boje_markica'),
            'majka'     => $majka ? OvcaPretraga::opis($majka) : null,
            'muski'     => Spol::find(Sifarnik::spolId('M'))?->naziv,
            'unazadDana'=> (int) config('farma.stala_unazad_dana', 60),
            'maxJanjadi'=> (int) config('farma.stala_max_janjadi', 6),
        ]);
    }

    public function janjeSnimi(Request $request)
    {
        $boje = array_keys(config('farma.boje_markica'));
        $max  = (int) config('farma.stala_max_janjadi', 6);
        $broj = max(1, min($max, (int) $request->input('broj', 1)));

        // Šalju se samo janjad do izabranog broja (skrivene kartice se ignorišu)
        // Težina se može upisati sa zarezom ("4,5")
        $request->merge(['janjad' => array_map(function ($j) {
            if (is_array($j) && isset($j['tezina'])) {
                $j['tezina'] = str_replace(',', '.', trim((string) $j['tezina']));
            }
            return $j;
        }, array_slice(array_values((array) $request->input('janjad', [])), 0, $broj))]);

        $v = $request->validate([
            'majka'          => ['required', Rule::in(['baza', 'nije_u_bazi', 'nepoznata'])],
            'majka_cips'     => ['required_if:majka,baza', 'nullable', 'string', 'exists:ovca_new,cips'],
            'majka_broj'     => ['required_if:majka,nije_u_bazi', 'nullable', 'string', 'max:50'],
            'otac'           => ['nullable', 'string', 'max:50'],
            'datum'          => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $this->najranijiDatum()],
            'stala'          => ['nullable', 'integer', 'exists:stala,id_stala'],
            'tor'            => ['nullable', 'integer', 'exists:tor,id_tor'],
            'broj'           => ['required', 'integer', 'min:1', 'max:' . $max],
            'janjad'         => ['required', 'array', 'size:' . $broj],
            'janjad.*.spol'  => ['required', Rule::in(['M', 'Z'])],
            'janjad.*.zivo'  => ['required', Rule::in(['1', '0'])],
            'janjad.*.boja'  => ['nullable', Rule::in($boje)],
            'janjad.*.broj'  => ['nullable', 'string', 'max:10', 'required_if:janjad.*.zivo,1'],
            'janjad.*.tezina'=> ['nullable', 'numeric', 'between:0.3,20'],
        ], [
            'janjad.*.tezina.numeric'   => 'Težina mora biti broj, npr. 4,5.',
            'janjad.*.tezina.between'   => 'Težina janjeta treba biti između 0,3 i 20 kg.',
            'majka_cips.required_if'    => 'Izaberi majku (skeniraj ili ukucaj broj) ili označi da nije u bazi / nepoznata.',
            'majka_cips.exists'         => 'Majka nije pronađena u bazi.',
            'majka_broj.required_if'    => 'Upiši broj majke.',
            'datum.required'            => 'Izaberi datum.',
            'datum.date'                => 'Datum nije ispravan.',
            'datum.before_or_equal'     => 'Datum ne može biti u budućnosti.',
            'datum.after_or_equal'      => 'Datum je predaleko u prošlosti — javi farmeru.',
            'janjad.size'               => 'Popuni podatke za svako janje.',
            'broj.max'                  => 'Najviše ' . $max . ' janjadi odjednom.',
            'stala.exists'              => 'Izaberi štalu.',
            'janjad.*.broj.max'         => 'Broj markice je predug.',
            'janjad.*.spol.required'    => 'Izaberi spol za svako janje.',
            'janjad.*.zivo.required'    => 'Označi je li janje živo ili mrtvo rođeno.',
            'janjad.*.broj.required_if' => 'Upiši broj sa markice za svako živo janje.',
        ]);

        $majka = $v['majka'] === 'baza' ? Ovca::find($v['majka_cips']) : null;
        if ($majka && $majka->spol && (int) $majka->spol === Sifarnik::spolId('M')) {
            throw ValidationException::withMessages(['majka_cips' => $majka->cips . ' je muško i ne može biti majka.']);
        }
        $stala = $v['stala'] ?? $majka?->stala;

        if (!$stala) {
            throw ValidationException::withMessages(['stala' => 'Izaberi štalu.']);
        }

        // Tor: izabrani (mora biti u toj štali), inače tor majke ako je u istoj štali
        $tor = $v['tor'] ?? ($majka && (int) $majka->stala === (int) $stala ? $majka->tor : null);
        if (!$tor) {
            throw ValidationException::withMessages(['tor' => 'Izaberi tor.']);
        }
        if ((int) Tor::where('id_tor', $tor)->value('id_stala') !== (int) $stala) {
            throw ValidationException::withMessages(['tor' => 'Izabrani tor nije u toj štali.']);
        }

        // Markice živih janjadi: upis "14 CRVENA", bez duplikata
        $janjad = collect($v['janjad'])->map(function ($j) {
            $j['zivo']   = $j['zivo'] === '1';
            $j['oznaka'] = $j['zivo'] ? trim(trim($j['broj'] ?? '') . ' ' . ($j['boja'] ?? '')) : null;
            return $j;
        });
        $this->provjeriMarkice($janjad->where('zivo', true)->pluck('oznaka')->all());

        $zivih  = $janjad->where('zivo', true)->count();
        $mrtvih = $janjad->count() - $zivih;
        $otac   = isset($v['otac']) ? trim($v['otac']) : null;

        $unos = DB::transaction(function () use ($v, $majka, $stala, $tor, $janjad, $zivih, $mrtvih, $otac, $request) {
            $kreirane = [];
            $brojevi  = $this->slobodniPrivremeniBrojevi($v['datum'], $zivih);

            foreach ($janjad->where('zivo', true)->values() as $i => $j) {
                Ovca::create([
                    'cips'           => $brojevi[$i],
                    'interni_broj'   => $j['oznaka'],
                    'spol'           => Sifarnik::spolId($j['spol']),
                    'broj_majke'     => $majka?->cips ?? ($v['majka'] === 'nije_u_bazi' ? trim($v['majka_broj']) : null),
                    'broj_oca'       => $otac ?: null,
                    'datum_rodjenja' => $v['datum'],
                    'klasifikacija'  => Sifarnik::klasifikacijaJanjeId(),
                    'status'         => Sifarnik::statusJanjeId(),
                    'vrsta'          => $majka?->vrsta,
                    'stala'          => $stala,
                    'tor'            => $tor,
                    'tezina_po_rodjenju' => isset($j['tezina']) && $j['tezina'] !== '' ? round((float) $j['tezina'], 2) : null,
                    'chekiraj'       => 1, // popis: radnik ga je upravo vidio u toj štali
                    'uginuce'        => 0,
                    'unio_id'        => $request->user()->id,
                ]);
                $kreirane[] = $brojevi[$i];
            }

            [$janjenje, $podaci] = $majka ? Janjenje::dodajLeglo($majka, $v['datum'], $zivih, $mrtvih) : [null, []];

            return StalaUnos::create([
                'user_id'     => $request->user()->id,
                'tip'         => 'janje',
                'datum'       => $v['datum'],
                'stala'       => $stala,
                'majka_cips'  => $majka?->cips,
                'majka_broj'  => $v['majka'] === 'nije_u_bazi' ? trim($v['majka_broj']) : null,
                'broj_zivih'  => $zivih,
                'broj_mrtvih' => $mrtvih,
                'ovce'        => $kreirane,
                'janjenje_id' => $janjenje?->id,
                'podaci'      => $podaci,
                'opis'        => $this->opisJanjadi($janjad, $majka, $v),
            ]);
        });

        return redirect()->route('stala.index')->with('success', 'Sačuvano: ' . $unos->opis);
    }

    // ── Uginuće ───────────────────────────────────────────────────────────

    public function uginuceForma(Request $request)
    {
        $ovca = $request->old('cips') ? Ovca::find($request->old('cips')) : null;

        return view('stala.uginuce', [
            'boje'      => config('farma.boje_markica'),
            'uzroci'    => Ovca::UZROCI_UGINUCA,
            'ovca'      => $ovca ? OvcaPretraga::opis($ovca) : null,
            'unazadDana'=> (int) config('farma.stala_unazad_dana', 60),
        ]);
    }

    public function uginuceSnimi(Request $request)
    {
        // Težina se može upisati sa zarezom ("4,5")
        if (is_string($request->input('tezina'))) {
            $request->merge(['tezina' => str_replace(',', '.', trim($request->input('tezina')))]);
        }

        $v = $request->validate([
            'cips'     => ['required', 'string', 'exists:ovca_new,cips'],
            'datum'    => ['required', 'date', 'before_or_equal:today', 'after_or_equal:' . $this->najranijiDatum()],
            'uzrok'    => ['nullable', Rule::in(array_keys(Ovca::UZROCI_UGINUCA))],
            'tezina'   => ['nullable', 'numeric', 'between:0.3,300'],
            'napomena' => ['nullable', 'string', 'max:255'],
        ], [
            'tezina.numeric'        => 'Težina mora biti broj, npr. 4,5.',
            'tezina.between'        => 'Težina treba biti između 0,3 i 300 kg.',
            'cips.required'         => 'Izaberi životinju (skeniraj ili ukucaj broj).',
            'cips.exists'           => 'Životinja nije pronađena u bazi.',
            'datum.required'            => 'Izaberi datum.',
            'datum.date'                => 'Datum nije ispravan.',
            'datum.before_or_equal' => 'Datum ne može biti u budućnosti.',
            'datum.after_or_equal'  => 'Datum je predaleko u prošlosti — javi farmeru.',
        ]);

        $ovca = Ovca::findOrFail($v['cips']);

        if (!$ovca->jeUStadu()) {
            throw ValidationException::withMessages(['cips' => 'Ova životinja je već evidentirana kao izašla iz stada (' . $ovca->razlog_izlaska_naziv . ').']);
        }
        if ($ovca->datum_rodjenja && Carbon::parse($v['datum'])->lt($ovca->datum_rodjenja)) {
            throw ValidationException::withMessages(['datum' => 'Datum uginuća je prije datuma rođenja (' . $ovca->datum_rodjenja->format('d.m.Y') . ').']);
        }

        $unos = DB::transaction(function () use ($ovca, $v, $request) {
            $ovca->update([
                'uginuce'            => 1,
                'razlog_izlaska'     => 'uginuce',
                'datum_izlaska'      => $v['datum'],
                'uzrok_uginuca'      => $v['uzrok'] ?? null,
                'tezina_uginuca'     => isset($v['tezina']) ? round((float) $v['tezina'], 2) : null,
                'napomena_izlaska'   => $v['napomena'] ?? null,
                'izlazak_unio_id'    => $request->user()->id,
                'izlazak_uneseno_at' => now(),
            ]);

            return StalaUnos::create([
                'user_id'    => $request->user()->id,
                'tip'        => 'uginuce',
                'datum'      => $v['datum'],
                'stala'      => $ovca->stala,
                'majka_cips' => $ovca->broj_majke,
                'ovce'       => [$ovca->cips],
                'opis'       => 'Uginuće · ' . $ovca->kratak_naziv
                    . ($ovca->uzrok_uginuca_naziv ? ' · ' . $ovca->uzrok_uginuca_naziv : '')
                    . ($ovca->tezina_uginuca_tekst ? ' · ' . $ovca->tezina_uginuca_tekst : ''),
            ]);
        });

        return redirect()->route('stala.index')->with('success', 'Sačuvano: ' . $unos->opis);
    }

    /** Janjad (do 6 mjeseci) čija je majka zadani broj — za janje bez markice. */
    public function janjadMajke(Request $request, OvcaPretraga $pretraga)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $majke = $pretraga->kandidati($q)->pluck('cips')->push($q)->unique()->values();

        $janjad = Ovca::uStadu()
            ->whereIn('broj_majke', $majke)
            ->where(function ($w) {
                $w->whereNull('datum_rodjenja')
                  ->orWhere('datum_rodjenja', '>=', today()->subMonths((int) config('farma.kategorija_janje_do_mjeseci', 6)));
            })
            ->orderByDesc('datum_rodjenja')
            ->limit(20)
            ->get();

        return response()->json($janjad->map(fn (Ovca $o) => OvcaPretraga::opis($o) + [
            'naziv'          => $o->kratak_naziv,
            'datum_rodjenja' => $o->datum_rodjenja?->format('d.m.Y'),
        ])->values());
    }

    // ── Poništavanje ──────────────────────────────────────────────────────

    public function ponisti(Request $request, StalaUnos $unos)
    {
        if (!$unos->mozePonistiti($request->user())) {
            return back()->with('error', 'Ovaj unos se više ne može poništiti — javi farmeru.');
        }

        $greska = $unos->tip === 'janje' ? $this->ponistiJanjad($unos) : $this->ponistiUginuce($unos);

        if ($greska) {
            return back()->with('error', $greska);
        }

        return back()->with('warning', 'Poništeno: ' . $unos->opis);
    }

    private function ponistiJanjad(StalaUnos $unos): ?string
    {
        $cipsovi = $unos->ovce ?? [];
        $ovce    = Ovca::whereIn('cips', $cipsovi)->get();

        if ($ovce->count() !== count($cipsovi)) {
            return 'Janje je u međuvremenu promijenjeno (npr. dobilo pravi broj) — poništavanje nije moguće, javi farmeru.';
        }

        $imaDrugihUnosa = LijekPrimjena::whereIn('id_ovca', $cipsovi)->exists()
            || MjerenjeTeZine::whereIn('id_ovca', $cipsovi)->exists()
            || Premjestanje::whereIn('id_ovca', $cipsovi)->exists()
            || Parenje::whereIn('id_ovca', $cipsovi)->exists()
            || Skeniranje::whereIn('id_ovca', $cipsovi)->whereNull('ponisteno_at')->exists();

        if ($imaDrugihUnosa) {
            return 'Janje već ima druge unose (lijek, težina, skeniranje…) — poništavanje nije moguće, javi farmeru.';
        }

        DB::transaction(function () use ($unos, $cipsovi) {
            Ovca::whereIn('cips', $cipsovi)->delete();
            Janjenje::ukloniLeglo($unos->janjenje_id, $unos->broj_zivih, $unos->broj_mrtvih, $unos->podaci ?? []);
            $unos->update(['ponisteno_at' => now()]);
        });

        return null;
    }

    private function ponistiUginuce(StalaUnos $unos): ?string
    {
        $ovca = Ovca::find(($unos->ovce ?? [])[0] ?? null);

        if (!$ovca || $ovca->jeUStadu()) {
            return 'Životinja je u međuvremenu promijenjena — poništavanje nije moguće, javi farmeru.';
        }

        DB::transaction(function () use ($ovca, $unos) {
            $ovca->update([
                'uginuce'            => 0,
                'razlog_izlaska'     => null,
                'datum_izlaska'      => null,
                'uzrok_uginuca'      => null,
                'tezina_uginuca'     => null,
                'napomena_izlaska'   => null,
                'izlazak_unio_id'    => null,
                'izlazak_uneseno_at' => null,
            ]);
            $unos->update(['ponisteno_at' => now()]);
        });

        return null;
    }

    // ── Pravi brojevi (janjad sa privremenim brojem) ──────────────────────

    public function praviBrojevi()
    {
        return view('stala.pravi-brojevi', [
            'janjad' => Ovca::with(['stalaRel', 'torRel', 'spolRel'])
                ->uStadu()
                ->saPrivremenimBrojem()
                ->orderBy('datum_rodjenja')
                ->orderBy('cips')
                ->limit(500)
                ->get(),
        ]);
    }

    public function praviBrojSnimi(Request $request, string $cips)
    {
        $ovca = Ovca::findOrFail($cips);

        if (!$ovca->imaPrivremeniBroj()) {
            return back()->with('error', 'Ova životinja već ima pravi broj.');
        }

        $request->merge(['novi_cips' => strtoupper(trim(preg_replace('/\s+/', ' ', (string) $request->input('novi_cips'))))]);

        $request->validate([
            'novi_cips' => ['required', 'string', 'min:4', 'max:255', 'unique:ovca_new,cips', 'not_regex:/^JANJE-/i'],
        ], [
            'novi_cips.required'  => 'Upiši ili skeniraj pravi broj.',
            'novi_cips.min'       => 'Broj je prekratak.',
            'novi_cips.unique'    => 'Taj broj već ima druga ovca.',
            'novi_cips.not_regex' => 'Upiši pravi broj sa markice, ne privremeni.',
        ]);

        PromjenaCipsa::promijeni($ovca->cips, $request->novi_cips);

        return redirect()->route('stala.pravi-brojevi')
            ->with('success', $ovca->kratak_naziv . ' sada ima broj ' . $request->novi_cips . '.');
    }

    // ── Pomoćno ───────────────────────────────────────────────────────────

    private function najranijiDatum(): string
    {
        return today()->subDays((int) config('farma.stala_unazad_dana', 60))->toDateString();
    }

    /** Ista markica ne smije biti dvaput u unosu, ni na drugom živom janjetu iz zadnjih godinu dana. */
    private function provjeriMarkice(array $oznake): void
    {
        $oznake = array_filter($oznake);

        $duplo = collect($oznake)->map(fn ($o) => mb_strtoupper($o))->duplicates()->first();
        if ($duplo) {
            throw ValidationException::withMessages(['janjad' => "Markica {$duplo} je upisana dvaput."]);
        }

        if (!$oznake) {
            return;
        }

        $postoji = Ovca::uStadu()
            ->whereIn('interni_broj', $oznake)
            ->where(fn ($w) => $w->whereNull('datum_rodjenja')->orWhere('datum_rodjenja', '>=', today()->subYear()))
            ->first();

        if ($postoji) {
            throw ValidationException::withMessages([
                'janjad' => "Markica {$postoji->interni_broj} već postoji ({$postoji->cips}). Provjeri broj i boju.",
            ]);
        }
    }

    /** Sljedeći slobodni privremeni brojevi za datum: JANJE-20261220-001, -002… */
    private function slobodniPrivremeniBrojevi(string $datum, int $koliko): array
    {
        $prefiks = Ovca::PRIVREMENI_PREFIKS . Carbon::parse($datum)->format('Ymd') . '-';

        // Zaključaj postojeće brojeve tog dana da dva radnika ne dobiju isti
        $zadnji = Ovca::where('cips', 'like', $prefiks . '%')
            ->lockForUpdate()
            ->pluck('cips')
            ->map(fn ($c) => (int) substr($c, strlen($prefiks)))
            ->max() ?? 0;

        return collect(range(1, $koliko))
            ->map(fn ($i) => $prefiks . str_pad($zadnji + $i, 3, '0', STR_PAD_LEFT))
            ->all();
    }

    private function opisJanjadi($janjad, ?Ovca $majka, array $v): string
    {
        $n      = $janjad->count();
        $zivi   = $janjad->where('zivo', true);
        $mrtvih = $n - $zivi->count();

        $dijelovi = [
            $n . ' ' . ($n === 1 ? 'janje' : ($n <= 4 ? 'janjeta' : 'janjadi')) . ' (' . $janjad->map(fn ($j) => $j['spol'] === 'M' ? 'M' : 'Ž')->implode(' + ') . ')',
        ];
        if ($mrtvih) {
            $dijelovi[] = $mrtvih . ' mrtvo rođeno';
        }
        $dijelovi[] = 'majka ' . match ($v['majka']) {
            'baza'        => $majka->cips,
            'nije_u_bazi' => trim($v['majka_broj']) . ' (nije u bazi)',
            default       => 'nepoznata',
        };
        if ($zivi->count()) {
            $dijelovi[] = $zivi->map(fn ($j) => $j['oznaka'] . (isset($j['tezina']) && $j['tezina'] !== ''
                ? ' (' . str_replace('.', ',', (string) (float) $j['tezina']) . ' kg)' : ''))->implode(', ');
        }

        return mb_substr(implode(' · ', $dijelovi), 0, 255);
    }
}
