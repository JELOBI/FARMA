<?php

namespace App\Http\Controllers;

use App\Models\Ovca;
use App\Models\Spol;
use App\Models\Stala;
use App\Models\Tor;
use App\Models\Klasifikacija;
use App\Models\Vrsta;
use App\Models\Status;
use App\Models\Grupa;
use App\Models\Porijeklo;
use App\Models\Lijek;
use App\Models\LijekPrimjena;
use App\Models\Parenje;
use App\Models\User;
use App\Support\StadoPrikaz;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    // Lista svih ovaca
    public function ovce(Request $request)
    {
        // Brzi prikaz (Janjad, Čeka pravi broj, Bez štale…) — samo žive životinje
        $prikaz = is_string($request->input('prikaz')) && array_key_exists($request->input('prikaz'), StadoPrikaz::PRIKAZI) ? $request->input('prikaz') : null;
        if (!$prikaz && $request->input('uginuce') === '0') {
            $prikaz = 'sve';
        }
        $samoIzasle = !$prikaz && $request->input('uginuce') === '1';

        // Filteri važe i za listu i za brojeve na dugmadima, pa se uvijek slažu
        $filteri = array_filter($request->only(['cips', 'spol', 'stala', 'tor', 'klasifikacija', 'status', 'vrsta']),
            fn ($v) => is_scalar($v) && $v !== '');
        $filtriraj = function ($upit) use ($filteri) {
            foreach ($filteri as $polje => $vrijednost) {
                if ($polje === 'tor' && $vrijednost === 'bez') {
                    $upit->bezTora();
                    continue;
                }
                $polje === 'cips'
                    ? $upit->where(fn ($q) => $q->where('cips', 'like', "%{$vrijednost}%")->orWhere('interni_broj', 'like', "%{$vrijednost}%"))
                    : $upit->where($polje, $vrijednost);
            }

            return $upit;
        };

        $ovce = $filtriraj($prikaz ? StadoPrikaz::upit($prikaz, null) : Ovca::query())
            ->when($samoIzasle, fn ($q) => $q->where('uginuce', 1))
            ->with(['spolRel', 'stalaRel', 'torRel', 'klasifikacijaRel', 'statusRel', 'vrstaRel'])
            ->orderBy('cips')->paginate(25)->withQueryString();

        $brojevi = StadoPrikaz::brojevi(null, $filtriraj);
        $izasle  = $filtriraj(Ovca::where('uginuce', 1))->count();

        $spolovi       = Spol::all();
        $stale         = Stala::orderBy('naziv')->get();
        $torovi        = Tor::with('stala')->redom()->get();
        $klasifikacije = Klasifikacija::orderBy('naziv')->get();
        $statusi       = Status::all();
        $vrste         = Vrsta::orderBy('naziv')->get();

        return view('admin.ovce', compact(
            'prikaz', 'samoIzasle', 'filteri', 'brojevi', 'izasle', 'ovce', 'spolovi', 'stale', 'torovi', 'klasifikacije', 'statusi', 'vrste'
        ));
    }

    // Inline grid update
    public function inlineUpdate(Request $request, $cips)
    {
        $ovca = Ovca::findOrFail($cips);

        $allowed = ['redni_broj', 'interni_broj', 'spol', 'vrsta', 'klasifikacija', 'stala', 'tor', 'status', 'chekiraj'];
        $field = $request->input('field');

        if (!in_array($field, $allowed)) {
            return response()->json(['error' => 'Nepoznato polje'], 422);
        }

        $rules = [
            'redni_broj'    => 'nullable|string|max:255',
            'interni_broj'  => 'nullable|string|max:255',
            'spol'          => 'nullable|integer|exists:spol,id_spol',
            'vrsta'         => 'nullable|integer|exists:vrsta,id_vrsta',
            'klasifikacija' => 'nullable|integer|exists:klasifikacija,id_klasifikacija',
            'stala'         => 'nullable|integer|exists:stala,id_stala',
            'tor'           => 'nullable|integer|exists:tor,id_tor',
            'status'        => 'nullable|integer|exists:status,id_status',
            'chekiraj'      => 'required|integer|in:0,1,2',
        ];

        $request->validate(['value' => $rules[$field]]);

        $ovca->$field = $request->input('value') !== '' ? $request->input('value') : null;
        $ovca->save();

        return response()->json(['success' => true]);
    }

    // Bulk update više ovaca odjednom
    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'cips'  => 'required|array|min:1',
            'cips.*' => 'required|string|exists:ovca_new,cips',
            'field' => 'required|string',
            'value' => 'nullable',
        ]);

        $allowed = ['klasifikacija', 'stala', 'tor', 'status', 'uginuce', 'chekiraj'];
        $field = $request->input('field');

        if (!in_array($field, $allowed)) {
            return response()->json(['error' => 'Nepoznato polje'], 422);
        }

        $rules = [
            'klasifikacija' => 'nullable|integer|exists:klasifikacija,id_klasifikacija',
            'stala'         => 'nullable|integer|exists:stala,id_stala',
            'tor'           => 'nullable|integer|exists:tor,id_tor',
            'status'        => 'nullable|integer|exists:status,id_status',
            'uginuce'       => 'nullable|integer|in:0,1',
            'chekiraj'      => 'required|integer|in:0,1,2',
        ];

        $request->validate(['value' => $rules[$field]]);

        $value = $request->input('value') !== '' ? $request->input('value') : null;

        $update = [$field => $value];
        // Kada se mijenja štala, resetuj tor
        if ($field === 'stala') {
            $update['tor'] = null;
        }

        // Masovno "uginuće": bilježi razlog i današnji datum (samo ako već nisu upisani);
        // vraćanje u stado briše podatke o izlasku.
        if ($field === 'uginuce') {
            $cipsovi = $request->input('cips');
            if ((int) $value === 1) {
                Ovca::whereIn('cips', $cipsovi)->whereNull('razlog_izlaska')->update(['razlog_izlaska' => 'uginuce']);
                Ovca::whereIn('cips', $cipsovi)->whereNull('datum_izlaska')->update(['datum_izlaska' => today()->toDateString()]);
            } else {
                $update += ['razlog_izlaska' => null, 'datum_izlaska' => null, 'napomena_izlaska' => null, 'tezina_uginuca' => null];
            }
        }

        Ovca::whereIn('cips', $request->input('cips'))->update($update);

        return response()->json(['success' => true, 'updated' => count($request->input('cips'))]);
    }

    // Bulk dodavanje parenja za više ovaca odjednom
    public function bulkDodajParenje(Request $request)
    {
        $request->validate([
            'cips'          => 'required|array|min:1',
            'cips.*'        => 'required|string|exists:ovca_new,cips',
            'datum_parenja' => 'required|date',
        ]);

        $datum = $request->datum_parenja;

        foreach ($request->cips as $cips) {
            Parenje::create([
                'id_ovca'       => $cips,
                'datum_parenja' => $datum,
            ]);
        }

        // Postavi status na "Parenje" svim odabranim ovcama ako status postoji
        $statusParenje = Status::where('naziv', 'Parenje')->first();
        if ($statusParenje) {
            Ovca::whereIn('cips', $request->cips)->update(['status' => $statusParenje->id_status]);
        }

        return response()->json([
            'success' => true,
            'created' => count($request->cips),
            'status_naziv' => $statusParenje->naziv ?? null,
            'status_id'    => $statusParenje->id_status ?? null,
        ]);
    }

    // Bulk potvrda gravidnosti za više ovaca odjednom
    public function bulkPotvrdiNaparenu(Request $request)
    {
        $request->validate([
            'cips'          => 'required|array|min:1',
            'cips.*'        => 'required|string|exists:ovca_new,cips',
            'datum_potvrde' => 'required|date',
        ]);

        $datum     = $request->datum_potvrde;
        $azurirano = 0;
        $preskoceno = 0;

        foreach ($request->cips as $cips) {
            // Pronađi najnovije nepotvrđeno parenje za ovu ovcu
            $parenje = Parenje::where('id_ovca', $cips)
                ->whereNull('datum_potvrde')
                ->where('datum_parenja', '<=', $datum)
                ->orderBy('datum_parenja', 'desc')
                ->first();

            if ($parenje) {
                $parenje->datum_potvrde = $datum;
                $parenje->save();
                $azurirano++;
            } else {
                $preskoceno++;
            }
        }

        // Postavi status na "Naparene" ovcama kojima je potvrđena gravidnost
        $statusNaparene = Status::where('naziv', 'Naparene')->first();
        if ($statusNaparene && $azurirano > 0) {
            // Samo ovce kojima smo uspješno ažurirali parenje
            $potvrdjeniCips = collect($request->cips)->filter(function ($cips) use ($datum) {
                return Parenje::where('id_ovca', $cips)
                    ->where('datum_potvrde', $datum)
                    ->exists();
            })->values()->all();

            if (!empty($potvrdjeniCips)) {
                Ovca::whereIn('cips', $potvrdjeniCips)->update(['status' => $statusNaparene->id_status]);
            }
        }

        return response()->json([
            'success'       => true,
            'azurirano'     => $azurirano,
            'preskoceno'    => $preskoceno,
            'status_naziv'  => $statusNaparene->naziv ?? null,
            'status_id'     => $statusNaparene->id_status ?? null,
        ]);
    }

    // Pregled parenja i gravidnosti
    public function parenja(Request $request)
    {
        $filteri = array_filter($request->only(['q', 'stala', 'datum_parenja_od', 'datum_parenja_do', 'datum_potvrde_od', 'datum_potvrde_do']),
            fn ($v, $k) => is_string($v) && $v !== '' && (!str_starts_with($k, 'datum') || preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)),
            ARRAY_FILTER_USE_BOTH);
        $stanje = $request->query('stanje');
        $stanje = is_string($stanje) && isset(Parenje::STANJA[$stanje]) ? $stanje : null;

        // Isti filteri za listu i za brojeve na dugmadima
        $upit = function (?string $stanje) use ($filteri) {
            $f = fn ($k) => $filteri[$k] ?? null;

            return Parenje::query()
                ->when($f('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('id_ovca', 'like', "%{$t}%")
                    ->orWhereHas('ovca', fn ($o) => $o->where('interni_broj', 'like', "%{$t}%"))))
                ->when($f('stala'), fn ($q, $s) => $q->whereHas('ovca', fn ($o) => $o->where('stala', (int) $s)))
                ->when($f('datum_parenja_od'), fn ($q, $d) => $q->whereDate('datum_parenja', '>=', $d))
                ->when($f('datum_parenja_do'), fn ($q, $d) => $q->whereDate('datum_parenja', '<=', $d))
                ->when($f('datum_potvrde_od'), fn ($q, $d) => $q->whereDate('datum_potvrde', '>=', $d))
                ->when($f('datum_potvrde_do'), fn ($q, $d) => $q->whereDate('datum_potvrde', '<=', $d))
                ->when($stanje, fn ($q) => $q->uStanju($stanje));
        };

        $parenja = $upit($stanje)->saIshodom()->with(['ovca.statusRel', 'ovca.stalaRel', 'ovca.torRel'])
            ->orderByDesc('datum_parenja')->orderByDesc('id')->paginate(50)->withQueryString();
        $ukupno  = $upit(null)->count();
        $brojevi = collect(Parenje::STANJA)->map(fn ($naziv, $kljuc) => $upit($kljuc)->count());
        $stale   = Stala::orderBy('id_stala')->get();

        return view('admin.parenja', compact('parenja', 'stale', 'filteri', 'stanje', 'ukupno', 'brojevi'));
    }

    // Vakcinacijski kalendar
    public function vakcinacije(Request $request)
    {
        $izbor    = fn (string $k) => is_string($request->query($k)) ? (int) $request->query($k) : 0;
        $lijekovi = Lijek::orderBy('naziv')->get();
        $stale    = Stala::orderBy('id_stala')->get();
        $lijek    = $lijekovi->firstWhere('id_lijek', $izbor('lijek'));
        $stala    = $izbor('stala') ?: null;
        // Ako interval nije unesen, koristi preporučeni interval lijeka (pa tek onda 30 dana)
        $dana     = min(3650, max(0, $izbor('dana'))) ?: ($lijek?->interval_dana ?: 30);
        $stanje   = in_array($request->query('stanje'), ['nikad', 'isteklo', 'uredna'], true) ? $request->query('stanje') : null;
        $sve      = collect();

        if ($lijek) {
            // Svaka živa ovca + datum njene zadnje primjene tog lijeka
            $zadnje = LijekPrimjena::where('id_lijek', $lijek->id_lijek)
                ->groupBy('id_ovca')
                ->selectRaw('id_ovca, MAX(datum) as zadnji_datum')
                ->toBase()->pluck('zadnji_datum', 'id_ovca');

            $sve = Ovca::uStadu()->with(['stalaRel', 'torRel'])
                ->when($stala, fn ($q) => $q->where('stala', $stala))
                ->orderBy('cips')->get()
                ->map(function ($ovca) use ($zadnje, $dana) {
                    $zadnji = isset($zadnje[$ovca->cips]) ? Carbon::parse($zadnje[$ovca->cips])->startOfDay() : null;
                    // Carbon 3: diffInDays je negativan za datum u prošlosti, pa računamo od tretmana do danas
                    $proslo = $zadnji ? (int) $zadnji->diffInDays(today()) : null;

                    return (object) [
                        'ovca'     => $ovca,
                        'zadnji'   => $zadnji,
                        'proslo'   => $proslo,
                        'sljedeci' => $zadnji?->copy()->addDays($dana),
                        'stanje'   => $proslo === null ? 'nikad' : ($proslo > $dana ? 'isteklo' : 'uredna'),
                    ];
                })
                // Prvo one koje nikad nisu tretirane, pa najduže bez tretmana
                ->sortByDesc(fn ($r) => $r->proslo ?? PHP_INT_MAX)
                ->values();
        }

        $brojevi   = $sve->countBy('stanje');
        $rezultati = $stanje ? $sve->where('stanje', $stanje)->values() : $sve;

        return view('admin.vakcinacije', [
            'lijekovi' => $lijekovi, 'lijek' => $lijek, 'dana' => $dana, 'stale' => $stale, 'stala' => $stala,
            'stanje' => $stanje, 'brojevi' => $brojevi, 'ukupno' => $sve->count(), 'rezultati' => $rezultati,
        ]);
    }

    // Šifarnik lijekova (interval ponavljanja i karenca)
    public function lijekovi(Request $request)
    {
        $samoBezKarence = $request->query('prikaz') === 'bez-karence';

        return view('admin.lijekovi', [
            'lijekovi'       => Lijek::withCount('primjene')->when($samoBezKarence, fn ($q) => $q->bezKarence())->orderBy('naziv')->get(),
            'samoBezKarence' => $samoBezKarence,
            'ukupno'         => Lijek::count(),
            'bezKarence'     => Lijek::bezKarence()->count(),
        ]);
    }

    public function kreirajLijek(Request $request)
    {
        $podaci = $this->validirajLijek($request);
        Lijek::create($podaci);
        return redirect()->route('admin.lijekovi')->with('success', 'Lijek "' . $podaci['naziv'] . '" je dodan.');
    }

    public function azurirajLijek(Request $request, $id)
    {
        $lijek  = Lijek::findOrFail($id);
        $podaci = $this->validirajLijek($request, $lijek->id_lijek);
        $lijek->update($podaci);
        return redirect()->route('admin.lijekovi')->with('success', 'Lijek "' . $lijek->naziv . '" je ažuriran.');
    }

    private function validirajLijek(Request $request, $ignorisiId = null): array
    {
        $podaci = $request->validate([
            'naziv'                => 'required|string|max:255|unique:lijekovi,naziv' . ($ignorisiId ? ',' . $ignorisiId . ',id_lijek' : ''),
            'opis'                 => 'nullable|string|max:255',
            'interval_dana'        => 'nullable|integer|min:1|max:3650',
            'karenca_meso_dana'    => 'nullable|integer|min:0|max:' . LijekPrimjena::MAX_KARENCA_DANA,
            'karenca_mlijeko_dana' => 'nullable|integer|min:0|max:' . LijekPrimjena::MAX_KARENCA_DANA,
        ], [
            'naziv.required' => 'Upiši naziv lijeka.',
            'naziv.unique'   => 'Lijek sa tim nazivom već postoji.',
            'interval_dana.*' => 'Interval mora biti cijeli broj od 1 do 3650 dana.',
            'karenca_meso_dana.*' => 'Karenca za meso mora biti cijeli broj od 0 do ' . LijekPrimjena::MAX_KARENCA_DANA . ' dana.',
            'karenca_mlijeko_dana.*' => 'Karenca za mlijeko mora biti cijeli broj od 0 do ' . LijekPrimjena::MAX_KARENCA_DANA . ' dana.',
        ]);
        $podaci['opis'] = $podaci['opis'] ?? ''; // kolona je NOT NULL
        return $podaci;
    }

    private const PORUKE_KORISNIK = [
        'name.required'     => 'Upiši ime i prezime.',
        'email.required'    => 'Upiši email.',
        'email.email'       => 'Email nije ispravan.',
        'email.unique'      => 'Korisnik s tim emailom već postoji.',
        'password.required' => 'Upiši lozinku.',
        'password.min'      => 'Lozinka mora imati najmanje 6 znakova.',
        'role.*'            => 'Izaberi ulogu.',
    ];

    // Lista korisnika
    public function korisnici()
    {
        $korisnici = User::orderBy('name')->get();
        return view('admin.korisnici', compact('korisnici'));
    }

    // Kreiranje novog korisnika
    public function kreirajKorisnika(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:admin,farmer,worker',
        ], self::PORUKE_KORISNIK);
        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);
        return redirect()->route('admin.korisnici')->with('success', 'Korisnik ' . $request->name . ' je dodan.');
    }

    // Ažuriranje korisnika (rola / lozinka)
    public function azurirajKorisnika(Request $request, $id)
    {
        $korisnik = User::findOrFail($id);
        // Svoju ulogu administrator ne može promijeniti, pa uvijek ostaje bar jedan administrator
        $svoj = $korisnik->is($request->user());
        $request->validate([
            'role'     => $svoj ? 'nullable' : 'required|in:admin,farmer,worker',
            'password' => 'nullable|string|min:6',
        ], self::PORUKE_KORISNIK);
        if (!$svoj) {
            $korisnik->role = $request->role;
        }
        if ($request->filled('password')) {
            $korisnik->password = Hash::make($request->password);
        }
        $korisnik->save();
        return redirect()->route('admin.korisnici')->with('success', 'Korisnik ' . $korisnik->name . ' je sačuvan.');
    }
}
