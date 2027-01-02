<?php

namespace App\Http\Controllers;

use App\Models\HranaPromjena;
use App\Models\Hranivo;
use App\Models\Janjenje;
use App\Models\Klasifikacija;
use App\Models\Lijek;
use App\Models\LijekPrimjena;
use App\Models\MjerenjeTeZine;
use App\Models\Ovca;
use App\Models\Parenje;
use App\Models\Spol;
use App\Models\Stala;
use App\Models\Status;
use App\Support\CsvIzvoz;
use App\Support\Rfid;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Izvještaji: pregledni ekrani + izvoz u Excel (CSV) + štampa.
 */
class IzvjestajController extends Controller
{
    // ── Početna stranica izvještaja (ključni brojevi) ──────────────────────
    public function index()
    {
        $danas = today();

        $kpi = [
            'u_stadu'        => Ovca::uStadu()->count(),
            'bez_rfid'       => Ovca::uStadu()->whereNull('RFID')->count(),
            'ocekivana_30'   => $this->ocekivanaJanjenja(30)->where('dana_do', '>=', 0)->count(),
            'kasne'          => $this->ocekivanaJanjenja(30)->where('dana_do', '<', 0)->count(),
            'u_karenci'      => LijekPrimjena::karenceDanas()->pluck('ovca.cips')->unique()->count(),
            'janjenja_god'   => Janjenje::whereYear('datum', $danas->year)->count(),
            'janjadi_god'    => (int) Janjenje::whereYear('datum', $danas->year)->sum('broj_janjadi'),
            'izlasci_god'    => Ovca::where('uginuce', 1)->whereYear('datum_izlaska', $danas->year)->count(),
        ];

        return view('izvjestaji.index', compact('kpi'));
    }

    // ── 1. Stanje stada ────────────────────────────────────────────────────
    public function stanje(Request $request)
    {
        $ovce = Ovca::with(['stalaRel', 'torRel', 'spolRel', 'statusRel', 'klasifikacijaRel', 'vrstaRel'])
            ->uStadu()->get();

        $spolovi = Spol::orderBy('id_spol')->get();

        // A) Štala → Tor × Spol
        $poStaliToru = $ovce
            ->groupBy(fn ($o) => $o->stalaRel->naziv ?? 'Bez štale')
            ->sortKeys(SORT_NATURAL)
            ->map(fn (Collection $uStali) => $uStali
                ->groupBy(fn ($o) => $o->torRel->naziv ?? 'Bez tora')
                ->sortKeys(SORT_NATURAL)
                ->map(fn (Collection $uToru) => $this->poSpolu($uToru, $spolovi)));

        // B) Štala × Status
        $statusi   = Status::orderBy('naziv')->get();
        $poStatusu = $ovce
            ->groupBy(fn ($o) => $o->stalaRel->naziv ?? 'Bez štale')
            ->sortKeys(SORT_NATURAL)
            ->map(fn (Collection $g) => $g->countBy(fn ($o) => $o->statusRel->naziv ?? 'Bez statusa'));
        $naziviStatusa = $statusi->pluck('naziv')
            ->push('Bez statusa')
            ->filter(fn ($n) => $poStatusu->contains(fn ($red) => isset($red[$n])))
            ->values();

        // C) Starosne kategorije × Spol
        $kategorije = $ovce->groupBy(fn ($o) => $this->starosnaKategorija($o))
            ->map(fn ($g) => $this->poSpolu($g, $spolovi));
        $redKategorija = collect(['Janjad', 'Šilježad', 'Odrasle', 'Nepoznata starost'])
            ->filter(fn ($k) => $kategorije->has($k))
            ->mapWithKeys(fn ($k) => [$k => $kategorije[$k]]);

        // D) Klasifikacija × Spol
        $poKlasifikaciji = $ovce->groupBy(fn ($o) => $o->klasifikacijaRel->naziv ?? 'Bez klasifikacije')
            ->sortKeys(SORT_NATURAL)
            ->map(fn ($g) => $this->poSpolu($g, $spolovi));

        // E) Vrsta × Spol
        $poVrsti = $ovce->groupBy(fn ($o) => $o->vrstaRel->naziv ?? 'Bez vrste')
            ->sortKeys(SORT_NATURAL)
            ->map(fn ($g) => $this->poSpolu($g, $spolovi));

        if ($request->query('format') === 'csv') {
            $redovi = [];
            foreach ($poStaliToru as $stala => $torovi) {
                foreach ($torovi as $tor => $brojevi) {
                    $redovi[] = array_merge([$stala, $tor], array_values($brojevi));
                }
            }

            return CsvIzvoz::odgovor('stanje_stada',
                array_merge(['Štala', 'Tor'], $spolovi->pluck('naziv')->all(), ['Bez spola', 'Ukupno']),
                $redovi);
        }

        return view('izvjestaji.stanje', [
            'ukupno'          => $ovce->count(),
            'spolovi'         => $spolovi,
            'poStaliToru'     => $poStaliToru,
            'poStatusu'       => $poStatusu,
            'naziviStatusa'   => $naziviStatusa,
            'kategorije'      => $redKategorija,
            'poKlasifikaciji' => $poKlasifikaciji,
            'poVrsti'         => $poVrsti,
        ]);
    }

    // ── 2. Janjenja i mortalitet janjadi ───────────────────────────────────
    public function janjenja(Request $request)
    {
        [$od, $do] = $this->period($request);
        [$stala, $stale] = $this->stala($request);

        $janjenja = Janjenje::with('majka.stalaRel')
            ->when($stala, fn ($q) => $q->whereHas('majka', fn ($m) => $m->where('stala', $stala)))
            ->whereBetween('datum', [$od->toDateString(), $do->toDateString()])
            ->orderByDesc('datum')
            ->get();

        $janjad = Ovca::whereBetween('datum_rodjenja', [$od->toDateString(), $do->toDateString()])
            ->when($stala, fn ($q) => $q->where('stala', $stala))->get();

        $uginulaJanjad = $janjad->filter(fn ($o) => !$o->jeUStadu() && ($o->razlog_izlaska ?? 'uginuce') === 'uginuce');
        $uginulaDo30   = $uginulaJanjad->filter(fn ($o) => $o->datum_izlaska && $o->datum_rodjenja
            && $o->datum_rodjenja->diffInDays($o->datum_izlaska) <= 30);

        $ukupnoJanjadi = (int) $janjenja->sum('broj_janjadi');
        $mrtvorodjeno  = (int) $janjenja->sum('broj_mrtvih');

        $sazetak = [
            'janjenja'          => $janjenja->count(),
            'janjadi'           => $ukupnoJanjadi,
            'mrtvorodjeno'      => $mrtvorodjeno,
            'zivorodjeno'       => $ukupnoJanjadi - $mrtvorodjeno,
            'prosjek'           => $janjenja->count() ? round($ukupnoJanjadi / $janjenja->count(), 2) : 0,
            'visestruka'        => $janjenja->where('broj_janjadi', '>=', 2)->count(),
            'registrovano'      => $janjad->count(),
            'uginulo_janjadi'   => $uginulaJanjad->count(),
            'uginulo_do_30'     => $uginulaDo30->count(),
            'mortalitet'        => $janjad->count() ? round($uginulaJanjad->count() * 100 / $janjad->count(), 1) : 0,
            'mrtvorodjeno_pct'  => $ukupnoJanjadi ? round($mrtvorodjeno * 100 / $ukupnoJanjadi, 1) : 0,
        ];

        // Po mjesecima
        $mjeseci = collect();
        for ($m = $od->copy()->startOfMonth(); $m->lte($do); $m->addMonth()) {
            $kljuc = $m->format('Y-m');
            $jm    = $janjenja->filter(fn ($j) => $j->datum->format('Y-m') === $kljuc);
            $rm    = $janjad->filter(fn ($o) => $o->datum_rodjenja?->format('Y-m') === $kljuc);
            $mjeseci->push((object) [
                'mjesec'       => $m->copy(),
                'janjenja'     => $jm->count(),
                'janjadi'      => (int) $jm->sum('broj_janjadi'),
                'mrtvorodjeno' => (int) $jm->sum('broj_mrtvih'),
                'registrovano' => $rm->count(),
                'uginulo'      => $rm->filter(fn ($o) => $uginulaJanjad->contains('cips', $o->cips))->count(),
            ]);
        }

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('janjenja', ['Datum', 'Majka (CIPS)', 'Interni broj majke', 'Štala', 'Janjadi', 'Mrtvorođeno', 'Napomena'],
                $janjenja->map(fn ($j) => [
                    $j->datum, $j->id_majka, $j->majka->interni_broj ?? '', $j->majka->stalaRel->naziv ?? '',
                    $j->broj_janjadi, $j->broj_mrtvih, $j->napomena,
                ]));
        }

        return view('izvjestaji.janjenja', compact('od', 'do', 'stala', 'stale', 'janjenja', 'sazetak', 'mjeseci', 'uginulaJanjad'));
    }

    // ── 3. Očekivana janjenja ──────────────────────────────────────────────
    public function ocekivana(Request $request)
    {
        $dana  = (int) $request->query('dana', 60);
        $dana  = max(7, min($dana, 200));
        [$stala, $stale] = $this->stala($request);
        $lista = $this->ocekivanaJanjenja($dana)
            ->when($stala, fn ($c) => $c->filter(fn ($r) => $r->ovca->stala === $stala)->values());

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('ocekivana_janjenja',
                ['CIPS', 'Interni broj', 'Štala', 'Tor', 'Datum parenja', 'Gravidnost potvrđena', 'Očekivano janjenje', 'Dana do janjenja'],
                $lista->map(fn ($r) => [
                    $r->ovca->cips, $r->ovca->interni_broj, $r->ovca->stalaRel->naziv ?? '', $r->ovca->torRel->naziv ?? '',
                    $r->parenje->datum_parenja, $r->parenje->datum_potvrde ? $r->parenje->datum_potvrde->format('d.m.Y') : 'Ne',
                    $r->ocekivano, $r->dana_do,
                ]));
        }

        $poSedmicama = $lista->where('dana_do', '>=', 0)
            ->groupBy(fn ($r) => $r->ocekivano->copy()->startOfWeek()->format('Y-m-d'))
            ->map->count();

        return view('izvjestaji.ocekivana', [
            'dana'        => $dana,
            'stala'       => $stala,
            'stale'       => $stale,
            'lista'       => $lista,
            'poSedmicama' => $poSedmicama,
            'gestacija'   => (int) config('farma.gestacija_dana', 150),
        ]);
    }

    // ── 4. Tretmani i karenca ──────────────────────────────────────────────
    public function tretmani(Request $request)
    {
        [$od, $do] = $this->period($request, today()->subDays(89));
        [$stala, $stale] = $this->stala($request);

        $karence = LijekPrimjena::karenceDanas()
            ->when($stala, fn ($c) => $c->filter(fn ($k) => $k->ovca->stala === $stala)->values());

        $upit = LijekPrimjena::with(['lijek', 'ovca.stalaRel'])
            ->when($stala, fn ($q) => $q->whereHas('ovca', fn ($m) => $m->where('stala', $stala)))
            ->whereBetween('datum', [$od->toDateString(), $do->toDateString()]);
        if ($request->filled('lijek')) {
            $upit->where('id_lijek', $request->lijek);
        }
        $tretmani = $upit->orderByDesc('datum')->get();

        $poLijeku = $tretmani->groupBy(fn ($t) => $t->lijek->naziv ?? '—')
            ->map(fn ($g) => (object) [
                'tretmana' => $g->count(),
                'ovaca'    => $g->pluck('id_ovca')->unique()->count(),
                'zadnji'   => $g->max('datum'),
            ])->sortKeys(SORT_NATURAL);

        if ($request->query('format') === 'csv') {
            if ($request->query('dio') === 'karenca') {
                return CsvIzvoz::odgovor('karenca', ['CIPS', 'Interni broj', 'Štala', 'Lijek', 'Datum tretmana', 'Karenca', 'Traje do'],
                    $karence->map(fn ($k) => [
                        $k->ovca->cips, $k->ovca->interni_broj, $k->ovca->stalaRel->naziv ?? '',
                        $k->lijek, $k->datum, $k->vrsta === 'meso' ? 'Meso' : 'Mlijeko', $k->karenca_do,
                    ]));
            }

            return CsvIzvoz::odgovor('tretmani', ['Datum', 'CIPS', 'Interni broj', 'Štala', 'Lijek', 'Doza', 'Napomena'],
                $tretmani->map(fn ($t) => [
                    $t->datum, $t->id_ovca, $t->ovca->interni_broj ?? '', $t->ovca->stalaRel->naziv ?? '',
                    $t->lijek->naziv ?? '', $t->doza, $t->napomena,
                ]));
        }

        return view('izvjestaji.tretmani', [
            'od'       => $od,
            'do'       => $do,
            'stala'    => $stala,
            'stale'    => $stale,
            'karence'  => $karence,
            'tretmani' => $tretmani->take(500),
            'ukupnoTretmana' => $tretmani->count(),
            'poLijeku' => $poLijeku,
            'lijekovi' => Lijek::orderBy('naziv')->get(),
            'bezKarence' => Lijek::bezKarence()->count(),
        ]);
    }

    // ── 5. Izlasci iz stada ────────────────────────────────────────────────
    public function izlasci(Request $request)
    {
        [$od, $do] = $this->period($request);
        [$stala, $stale] = $this->stala($request);
        $razlog = $request->query('razlog');
        $razlog = is_string($razlog) && isset(Ovca::RAZLOZI_IZLASKA[$razlog]) ? $razlog : null;

        $izlasci = Ovca::with(['stalaRel', 'spolRel'])
            ->where('uginuce', 1)
            ->when($stala, fn ($q) => $q->where('stala', $stala))
            ->whereBetween('datum_izlaska', [$od->toDateString(), $do->toDateString()])
            ->orderByDesc('datum_izlaska')
            ->get();

        $bezDatuma = Ovca::where('uginuce', 1)->when($stala, fn ($q) => $q->where('stala', $stala))->whereNull('datum_izlaska')->count();

        $poRazlogu = collect(Ovca::RAZLOZI_IZLASKA)
            ->map(fn ($naziv, $kljuc) => $izlasci->filter(fn ($o) => ($o->razlog_izlaska ?? 'uginuce') === $kljuc)->count());

        $mjeseci = collect();
        for ($m = $od->copy()->startOfMonth(); $m->lte($do); $m->addMonth()) {
            $kljuc = $m->format('Y-m');
            $g     = $izlasci->filter(fn ($o) => $o->datum_izlaska->format('Y-m') === $kljuc);
            $mjeseci->push((object) [
                'mjesec' => $m->copy(),
                'broj'   => collect(Ovca::RAZLOZI_IZLASKA)->map(fn ($n, $k) => $g->filter(fn ($o) => ($o->razlog_izlaska ?? 'uginuce') === $k)->count()),
                'ukupno' => $g->count(),
            ]);
        }

        // Tabela po mjesecima pokazuje sve razloge, a lista i Excel samo izabrani
        if ($razlog) {
            $izlasci = $izlasci->filter(fn ($o) => ($o->razlog_izlaska ?? 'uginuce') === $razlog)->values();
        }

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('izlasci_iz_stada', ['Datum izlaska', 'Razlog', 'CIPS', 'RFID', 'Interni broj', 'Spol', 'Datum rođenja', 'Štala', 'Napomena'],
                $izlasci->map(fn ($o) => [
                    $o->datum_izlaska, $o->razlog_izlaska_naziv, $o->cips, $o->RFID, $o->interni_broj,
                    $o->spolRel->naziv ?? '', $o->datum_rodjenja, $o->stalaRel->naziv ?? '', $o->napomena_izlaska,
                ]));
        }

        return view('izvjestaji.izlasci', compact('od', 'do', 'stala', 'stale', 'razlog', 'izlasci', 'bezDatuma', 'poRazlogu', 'mjeseci'));
    }

    // ── 6. Registar ovaca (za veterinara / ministarstvo) ───────────────────
    public function registar(Request $request)
    {
        $upit = Ovca::with(['spolRel', 'vrstaRel', 'stalaRel', 'torRel', 'statusRel', 'klasifikacijaRel']);

        if (!$request->boolean('sve')) {
            $upit->uStadu();
        }
        if ($request->filled('stala')) {
            $upit->where('stala', $request->stala);
        }
        if ($request->filled('spol')) {
            $upit->where('spol', $request->spol);
        }

        $ovce = $upit->orderBy('cips')->get();

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('registar_ovaca',
                ['CIPS', 'RFID', 'Interni broj', 'Redni broj', 'Spol', 'Datum rođenja', 'Starost (mj.)', 'Vrsta',
                 'Majka', 'Otac', 'Štala', 'Tor', 'Status', 'Klasifikacija', 'U stadu', 'Izlazak'],
                $ovce->map(fn ($o) => [
                    $o->cips, $o->RFID, $o->interni_broj, $o->redni_broj, $o->spolRel->naziv ?? '',
                    $o->datum_rodjenja, $this->starostMjeseci($o), $o->vrstaRel->naziv ?? '',
                    $o->broj_majke, $o->broj_oca, $o->stalaRel->naziv ?? '', $o->torRel->naziv ?? '',
                    $o->statusRel->naziv ?? '', $o->klasifikacijaRel->naziv ?? '', $o->jeUStadu(),
                    $o->jeUStadu() ? '' : trim($o->razlog_izlaska_naziv . ' ' . ($o->datum_izlaska?->format('d.m.Y') ?? '')),
                ]));
        }

        return view('izvjestaji.registar', [
            'ovce'    => $ovce,
            'stale'   => Stala::orderBy('naziv')->get(),
            'spolovi' => Spol::all(),
        ]);
    }

    // ── 7. Prirast (mjerenja težine) ───────────────────────────────────────
    public function prirast(Request $request)
    {
        [$od, $do] = $this->period($request, today()->subDays(179));
        [$stala, $stale] = $this->stala($request);

        $mjerenja = MjerenjeTeZine::whereBetween('datum', [$od->toDateString(), $do->toDateString()])
            ->orderBy('datum')
            ->get()
            ->groupBy('id_ovca');

        $ovce = Ovca::with(['stalaRel', 'spolRel'])->whereIn('cips', $mjerenja->keys())
            ->when($stala, fn ($q) => $q->where('stala', $stala))->get()->keyBy('cips');
        $mjerenja = $mjerenja->filter(fn ($m, $cips) => $ovce->has($cips));

        $redovi = $mjerenja
            ->filter(fn ($g) => $g->count() >= 2)
            ->map(function ($g, $cips) use ($ovce) {
                $prvo  = $g->first();
                $zadnje = $g->last();
                $dana  = (int) $prvo->datum->diffInDays($zadnje->datum);
                return (object) [
                    'ovca'     => $ovce[$cips] ?? null,
                    'cips'     => $cips,
                    'mjerenja' => $g->count(),
                    'prvo'     => $prvo,
                    'zadnje'   => $zadnje,
                    'dana'     => $dana,
                    'prirast'  => round($zadnje->tezina - $prvo->tezina, 2),
                    'g_dan'    => $dana > 0 ? (int) round(($zadnje->tezina - $prvo->tezina) * 1000 / $dana) : null,
                ];
            })
            ->filter(fn ($r) => $r->ovca)
            ->sortByDesc(fn ($r) => $r->g_dan ?? PHP_INT_MIN)
            ->values();

        $poStali = $redovi->filter(fn ($r) => $r->g_dan !== null)
            ->groupBy(fn ($r) => $r->ovca->stalaRel->naziv ?? 'Bez štale')
            ->map(fn ($g) => (object) ['ovaca' => $g->count(), 'prosjek' => (int) round($g->avg('g_dan'))])
            ->sortKeys(SORT_NATURAL);

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('prirast', ['CIPS', 'Interni broj', 'Štala', 'Spol', 'Prvo mjerenje', 'Težina (kg)', 'Zadnje mjerenje', 'Težina (kg)', 'Dana', 'Prirast (kg)', 'g/dan'],
                $redovi->map(fn ($r) => [
                    $r->cips, $r->ovca->interni_broj, $r->ovca->stalaRel->naziv ?? '', $r->ovca->spolRel->naziv ?? '',
                    $r->prvo->datum, (float) $r->prvo->tezina, $r->zadnje->datum, (float) $r->zadnje->tezina,
                    $r->dana, (float) $r->prirast, $r->g_dan,
                ]));
        }

        $saJednimMjerenjem = $mjerenja->filter(fn ($g) => $g->count() === 1)->count();

        return view('izvjestaji.prirast', compact('od', 'do', 'stala', 'stale', 'redovi', 'poStali', 'saJednimMjerenjem'));
    }

    // ── 8. Potrošnja hrane ─────────────────────────────────────────────────
    public function hrana(Request $request)
    {
        $pocetak = Carbon::parse(config('farma.hrana_pocetak'));
        [$od, $do] = $this->period($request, today()->subDays(29)->max($pocetak));
        [$stala, $stale] = $this->stala($request);

        // Štala se bilježi samo uz mješanje, pa filter po štali pokazuje samo mješanja
        $promjene = HranaPromjena::with(['hranivo', 'mjesanje.stalaRel', 'user'])->aktivne()
            ->whereBetween('datum', [$od->toDateString(), $do->toDateString()])
            ->when($stala, fn ($q) => $q->whereHas('mjesanje', fn ($m) => $m->where('stala', $stala)))
            ->redom()->get();

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('hrana', ['Datum', 'Vrsta', 'Hranivo', 'Količina (kg)', 'Uneseno', 'Jedinica', 'Štala', 'Razlog', 'Dobavljač', 'Cijena (KM)', 'Napomena', 'Unio'],
                $promjene->map(fn ($p) => [
                    $p->datum, $p->tip_naziv, $p->hranivo->naziv, $p->kolicina_kg, $p->uneseno, $p->uneseno_jedinica,
                    $p->mjesanje?->stalaRel->naziv ?? '', HranaPromjena::RAZLOZI[$p->razlog] ?? '', $p->dobavljac, $p->cijena,
                    $p->napomena ?? $p->mjesanje?->napomena, $p->user->name ?? '',
                ]));
        }

        $prije = HranaPromjena::aktivne()->where('datum', '<', $od->toDateString())
            ->groupBy('hranivo_id')->selectRaw('hranivo_id, SUM(kolicina_kg) as kg')->pluck('kg', 'hranivo_id');

        $kartica = Hranivo::orderBy('id')->get()->map(function ($h) use ($promjene, $prije) {
            $t      = $promjene->where('hranivo_id', $h->id)->groupBy('tip')->map->sum('kolicina_kg');
            $pocetak = (float) ($prije[$h->id] ?? 0);

            return (object) [
                'hranivo' => $h, 'pocetak' => $pocetak, 'kraj' => $pocetak + $t->sum(),
                'ulaz'    => ($t['pocetno'] ?? 0) + ($t['nabavka'] ?? 0), 'mjesanje' => -($t['mjesanje'] ?? 0),
                'otpis'   => -($t['otpis'] ?? 0), 'korekcija' => $t['popis'] ?? 0,
                'cijena'  => $promjene->where('hranivo_id', $h->id)->sum('cijena'),
                'ima'     => $t->isNotEmpty() || abs($pocetak) >= 0.01,
            ];
        })->filter->ima;

        $mjesano = $promjene->where('tip', 'mjesanje');
        $zbir    = fn ($g) => (object) [
            'mjesanja' => $g->pluck('mjesanje_id')->unique()->count(),
            'po'       => $g->groupBy('hranivo_id')->map(fn ($r) => -$r->sum('kolicina_kg')),
            'ukupno'   => -$g->sum('kolicina_kg'),
        ];

        return view('izvjestaji.hrana', compact('od', 'do', 'stala', 'stale', 'kartica') + [
            'kolone'  => $mjesano->pluck('hranivo')->unique('id')->sortBy('id'),
            'dani'    => $mjesano->groupBy(fn ($p) => $p->datum->format('d.m.Y'))->map($zbir)->reverse(),
            'poStali' => $mjesano->groupBy(fn ($p) => $p->mjesanje->stalaRel->naziv ?? 'bez oznake štale')->map($zbir)->sortKeys(),
            'zbir'    => $zbir($mjesano),
        ]);
    }

    // ── Pomoćne ────────────────────────────────────────────────────────────

    /** Izabrana štala (?stala=) i lista štala za izbor. */
    private function stala(Request $request): array
    {
        $s = is_string($request->query('stala')) ? (int) $request->query('stala') : 0;

        return [$s > 0 ? $s : null, Stala::orderBy('id_stala')->get()];
    }

    /** Period iz ?od=&do= (podrazumijevano: od početka godine do danas). */
    private function period(Request $request, ?Carbon $podrazumijevaniOd = null): array
    {
        try {
            $od = $request->filled('od') ? Carbon::parse($request->od)->startOfDay() : ($podrazumijevaniOd ?? today()->startOfYear());
            $do = $request->filled('do') ? Carbon::parse($request->do)->startOfDay() : today();
        } catch (\Throwable) {
            $od = $podrazumijevaniOd ?? today()->startOfYear();
            $do = today();
        }

        if ($od->gt($do)) {
            [$od, $do] = [$do, $od];
        }

        return [$od->copy(), $do->copy()];
    }

    /**
     * Zadnje parenje svake ovce u stadu nakon kojeg još nije zabilježeno janjenje,
     * sa očekivanim datumom janjenja (datum parenja + gestacija).
     * Uključuje i one koje kasne do 30 dana (dana_do < 0).
     */
    private function ocekivanaJanjenja(int $narednihDana): Collection
    {
        $gestacija = (int) config('farma.gestacija_dana', 150);
        $danas     = today();
        $najranije = $danas->copy()->subDays($gestacija + 30)->toDateString();
        $najkasnije = $danas->copy()->addDays($narednihDana)->subDays($gestacija)->toDateString();

        $parenja = Parenje::with(['ovca.stalaRel', 'ovca.torRel'])
            ->whereBetween('datum_parenja', [$najranije, $najkasnije])
            ->whereHas('ovca', fn ($q) => $q->uStadu())
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('janjenja')
                  ->whereColumn('janjenja.id_majka', 'parenja.id_ovca')
                  ->whereColumn('janjenja.datum', '>', 'parenja.datum_parenja');
            })
            ->orderByDesc('datum_parenja')
            ->get()
            ->unique('id_ovca');

        return $parenja->map(function (Parenje $p) use ($gestacija, $danas) {
            $ocekivano = $p->datum_parenja->copy()->addDays($gestacija);
            return (object) [
                'ovca'      => $p->ovca,
                'parenje'   => $p,
                'ocekivano' => $ocekivano,
                'dana_do'   => (int) $danas->diffInDays($ocekivano, false),
            ];
        })->sortBy('ocekivano')->values();
    }

    private function poSpolu(Collection $ovce, Collection $spolovi): array
    {
        $red = [];
        foreach ($spolovi as $s) {
            $red[$s->naziv] = $ovce->where('spol', $s->id_spol)->count();
        }
        $red['Bez spola'] = $ovce->whereNull('spol')->count();
        $red['Ukupno']    = $ovce->count();

        return $red;
    }

    private function starostMjeseci(Ovca $o): ?int
    {
        return $o->datum_rodjenja ? (int) $o->datum_rodjenja->diffInMonths(today()) : null;
    }

    private function starosnaKategorija(Ovca $o): string
    {
        $mj = $this->starostMjeseci($o);
        if ($mj === null) {
            return 'Nepoznata starost';
        }
        if ($mj < (int) config('farma.kategorija_janje_do_mjeseci', 6)) {
            return 'Janjad';
        }
        if ($mj < (int) config('farma.kategorija_sileze_do_mjeseci', 12)) {
            return 'Šilježad';
        }

        return 'Odrasle';
    }
}
