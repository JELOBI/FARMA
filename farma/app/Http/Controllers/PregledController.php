<?php

namespace App\Http\Controllers;

use App\Models\Janjenje;
use App\Models\Ovca;
use App\Models\Stala;
use App\Models\StalaUnos;
use App\Models\Tor;
use App\Services\HranaKnjiga;
use App\Support\CsvIzvoz;
use App\Support\Sifarnik;
use App\Support\StadoPrikaz;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Pregled za farmera/vlasnika: nova janjad i uginuća u zadnja 24 sata,
 * 7 dana, 30 dana ili proizvoljnom periodu.
 *
 * Datum rođenja i uginuća je datum bez sata, pa "24 sata" znači jučer i danas.
 */
class PregledController extends Controller
{
    public const PERIODI = [
        '24h' => '24 sata',
        '7d'  => '7 dana',
        '30d' => '30 dana',
    ];

    /** "/" — radnik ide na ekran štale, farmer i admin na pregled. */
    public function pocetna(Request $request)
    {
        return redirect()->route($request->user()->isFarmer() ? 'pregled.index' : 'stala.index');
    }

    public function index(Request $request, HranaKnjiga $knjiga)
    {
        $p     = $this->period($request);
        $stala = $this->stala($request);
        $stale = Stala::orderBy('id_stala')->get();

        $janjad  = $this->janjadUPeriodu($p, $stala);
        $uginuca = $this->uginucaUPeriodu($p, $stala);
        $prije   = $this->prethodniPeriod($p);
        $legla   = $this->poLeglu($janjad, $p);

        return view('pregled.index', [
            'p'            => $p,
            'maloHrane'    => $knjiga->pregled()->where('malo', true),
            'stala'        => $stala,
            'stale'        => $stale,
            'veza'         => $request->only(['period', 'od', 'do', 'stala']),
            'rodjeno'      => $janjad->count(),
            'rodjenoPrije' => $this->janjadUPeriodu($prije, $stala)->count(),
            'muskih'       => $janjad->where('spol', Sifarnik::spolId('M'))->count(),
            'zenskih'      => $janjad->where('spol', Sifarnik::spolId('Z'))->count(),
            'mrtvo'        => $this->mrtvoRodjeno($p, $stala),
            'uginulo'      => $uginuca->count(),
            'uginuloPrije' => $this->uginucaUPeriodu($prije, $stala)->count(),
            'uginuloJanjadi' => $uginuca->filter(fn (Ovca $o) => $o->jeJanje())->count(),
            'uzroci'       => $uginuca->countBy(fn (Ovca $o) => $this->uzrokKljuc($o))->sortDesc(),
            'stado'        => StadoPrikaz::brojevi($stala),
            'legla'        => $legla->take(6),
            'leglaUk'      => $legla->count(),
            'uginuca'      => $uginuca->take(6),
            'poStalama'    => $this->poStalama($stale, $stala, $janjad, $uginuca),
        ]);
    }

    /** Lista živih životinja iza brojeva na kartici "Stado" i "Zdravlje". */
    public function stado(Request $request)
    {
        $stala  = $this->stala($request);
        $prikaz = is_string($request->query('prikaz')) && array_key_exists($request->query('prikaz'), StadoPrikaz::PRIKAZI) ? $request->query('prikaz') : 'sve';

        return view('pregled.stado', [
            'stala'   => $stala,
            'stale'   => Stala::orderBy('id_stala')->get(),
            'prikaz'  => $prikaz,
            'brojevi' => StadoPrikaz::brojevi($stala),
            'ovce'    => StadoPrikaz::upit($prikaz, $stala)
                ->with(['spolRel', 'stalaRel', 'torRel'])
                ->orderBy('cips')->paginate(50)->withQueryString(),
        ]);
    }

    public function janjad(Request $request)
    {
        $p      = $this->period($request);
        $stala  = $this->stala($request);
        $spol   = in_array($request->query('spol'), ['M', 'Z', 'bez'], true) ? $request->query('spol') : null;
        $stanje = in_array($request->query('stanje'), ['zive', 'izasle', 'ceka-broj'], true) ? $request->query('stanje') : null;
        $sva    = $this->uzPretragu($this->janjadUPeriodu($p, $stala), $request);

        // Broj na svakom dugmetu računa i drugi izabrani filter, pa odgovara listi koju otvara
        $uStanju  = fn (Collection $c, ?string $s) => match ($s) {
            'zive'      => $c->filter(fn (Ovca $o) => $o->jeUStadu()),
            'izasle'    => $c->filter(fn (Ovca $o) => !$o->jeUStadu()),
            'ceka-broj' => $c->filter(fn (Ovca $o) => $o->jeUStadu() && $o->imaPrivremeniBroj()),
            default     => $c,
        };
        $poSpolu  = fn (Collection $c) => $c->groupBy(fn (Ovca $o) => match (true) {
            $o->spol && $o->spol === Sifarnik::spolId('M') => 'M',
            $o->spol && $o->spol === Sifarnik::spolId('Z') => 'Z',
            default => 'bez',
        });
        $zaStanje = $uStanju($sva, $stanje);
        $grupe    = $poSpolu($zaStanje);
        $zaSpol   = $spol ? $poSpolu($sva)->get($spol, collect()) : $sva;
        $janjad   = ($spol ? $grupe->get($spol, collect()) : $zaStanje)->values();

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('janjad', ['Datum rođenja', 'Broj (CIPS)', 'Markica', 'Težina pri rođenju (kg)', 'Spol', 'Majka', 'Otac', 'Štala', 'Tor', 'Stanje', 'Unio', 'Uneseno'],
                $janjad->map(fn (Ovca $o) => [
                    $o->datum_rodjenja, $o->cips, $o->interni_broj,
                    $o->tezina_po_rodjenju !== null ? str_replace('.', ',', (string) (float) $o->tezina_po_rodjenju) : '', $o->spolRel->naziv ?? '', $o->broj_majke, $o->broj_oca,
                    $o->stalaRel->naziv ?? '', $o->torRel->naziv ?? '', $o->jeUStadu() ? 'U stadu' : $o->razlog_izlaska_naziv,
                    $o->unio->name ?? '', $o->created_at?->format('d.m.Y H:i'),
                ]));
        }

        return view('pregled.janjad', [
            'p'      => $p,
            'stala'  => $stala,
            'stale'  => Stala::orderBy('id_stala')->get(),
            'janjad' => $janjad,
            'spol'   => $spol,
            'stanje' => $stanje,
            'torovi' => Tor::with('stala')->redom()->get(),
            'suzeno' => $spol || $stanje || $request->filled('q') || $request->filled('tor'),
            'poStanju' => collect(['', 'zive', 'izasle', 'ceka-broj'])->mapWithKeys(fn ($k) => [$k => $uStanju($zaSpol, $k ?: null)->count()])->all(),
            'poSpolu'=> ['' => $zaStanje->count()] + collect(['M', 'Z', 'bez'])->mapWithKeys(fn ($k) => [$k => $grupe->get($k, collect())->count()])->all(),
            'mrtvo'  => $this->mrtvoRodjeno($p, $stala),
        ]);
    }

    public function uginuca(Request $request)
    {
        $p       = $this->period($request);
        $stala   = $this->stala($request);
        $vrsta   = in_array($request->query('vrsta'), ['janjad', 'odrasle'], true) ? $request->query('vrsta') : null;
        $uzrok   = $request->query('uzrok');
        $uzrok   = $uzrok === 'nije_upisano' || (is_string($uzrok) && isset(Ovca::UZROCI_UGINUCA[$uzrok])) ? $uzrok : null;

        // Broj na svakom dugmetu računa i drugi izabrani filter, pa odgovara listi koju otvara
        $sva      = $this->uzPretragu($this->uginucaUPeriodu($p, $stala), $request);
        $zaUzrok  = $uzrok ? $sva->filter(fn (Ovca $o) => $this->uzrokKljuc($o) === $uzrok) : $sva;
        $zaVrstu  = $vrsta ? $sva->filter(fn (Ovca $o) => $o->jeJanje() === ($vrsta === 'janjad')) : $sva;
        $uginuca  = $zaUzrok->intersect($zaVrstu)->values();

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('uginuca', ['Datum uginuća', 'Broj (CIPS)', 'Markica', 'Janje/odrasla', 'Starost', 'Spol', 'Majka', 'Štala', 'Tor', 'Uzrok', 'Težina (kg)', 'Napomena', 'Unio'],
                $uginuca->map(fn (Ovca $o) => [
                    $o->datum_izlaska, $o->cips, $o->interni_broj, $o->jeJanje() ? 'Janje' : 'Odrasla',
                    $o->starostTekst(), $o->spolRel->naziv ?? '', $o->broj_majke, $o->stalaRel->naziv ?? '', $o->torRel->naziv ?? '',
                    $o->uzrok_uginuca_naziv,
                    $o->tezina_uginuca !== null ? str_replace('.', ',', (string) (float) $o->tezina_uginuca) : '', $o->napomena_izlaska, $o->izlazakUnio->name ?? '',
                ]));
        }

        $uzroci = $zaVrstu->countBy(fn (Ovca $o) => $this->uzrokKljuc($o))->sortDesc();
        if ($uzrok && !$uzroci->has($uzrok)) {
            $uzroci->put($uzrok, 0);
        }
        $janjadi = $zaUzrok->filter(fn (Ovca $o) => $o->jeJanje())->count();

        return view('pregled.uginuca', [
            'p'       => $p,
            'stala'   => $stala,
            'stale'   => Stala::orderBy('id_stala')->get(),
            'vrsta'   => $vrsta,
            'uzrok'   => $uzrok,
            'torovi'  => Tor::with('stala')->redom()->get(),
            'uginuca' => $uginuca,
            'uzroci'  => $uzroci,
            'poVrsti' => ['' => $zaUzrok->count(), 'janjad' => $janjadi, 'odrasle' => $zaUzrok->count() - $janjadi],
        ]);
    }

    /** Pretraga (?q= markica, broj ili majka) i tor (?tor=) na listama Janjad i Uginuća. */
    private function uzPretragu(Collection $ovce, Request $request): Collection
    {
        $q   = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $tor = is_string($request->query('tor')) ? (int) $request->query('tor') : 0;

        return $ovce
            ->when($q !== '', fn ($c) => $c->filter(fn (Ovca $o) => collect([$o->interni_broj, $o->cips, $o->broj_majke])
                ->contains(fn ($v) => $v !== null && mb_stripos((string) $v, $q) !== false)))
            ->when($tor, fn ($c) => $c->filter(fn (Ovca $o) => (int) $o->tor === $tor))
            ->values();
    }

    // ── Podaci ────────────────────────────────────────────────────────────

    private function janjadUPeriodu(object $p, ?int $stala): Collection
    {
        return Ovca::with(['stalaRel', 'torRel', 'spolRel', 'unio'])
            ->where(function ($q) use ($p) {
                $q->whereBetween('datum_rodjenja', [$p->od->toDateString(), $p->do->toDateString()])
                  // Janje registrovano bez datuma rođenja (stara forma) → po datumu unosa
                  ->orWhere(function ($bez) use ($p) {
                      $bez->whereNull('datum_rodjenja')
                          ->whereBetween('created_at', [$p->od->copy()->startOfDay(), $p->do->copy()->endOfDay()])
                          ->where(fn ($j) => $j->where('klasifikacija', Sifarnik::klasifikacijaJanjeId())
                                               ->orWhere('cips', 'like', Ovca::PRIVREMENI_PREFIKS . '%'));
                  });
            })
            ->when($stala, fn ($q) => $q->where('stala', $stala))
            ->orderByRaw('COALESCE(datum_rodjenja, DATE(created_at)) DESC')
            ->orderByDesc('created_at')
            ->orderByDesc('cips')
            ->get();
    }

    private function uginucaUPeriodu(object $p, ?int $stala): Collection
    {
        return Ovca::with(['stalaRel', 'torRel', 'spolRel', 'izlazakUnio'])
            ->where('uginuce', 1)
            ->where(fn ($q) => $q->where('razlog_izlaska', 'uginuce')->orWhereNull('razlog_izlaska'))
            ->whereBetween('datum_izlaska', [$p->od->toDateString(), $p->do->toDateString()])
            ->when($stala, fn ($q) => $q->where('stala', $stala))
            ->orderByDesc('datum_izlaska')
            ->orderByDesc('izlazak_uneseno_at')
            ->get();
    }

    /** Mrtvorođena: iz janjenja (majka poznata) + unosi iz štale bez majke u bazi. */
    private function mrtvoRodjeno(object $p, ?int $stala): int
    {
        $raspon = [$p->od->toDateString(), $p->do->toDateString()];

        $izJanjenja = Janjenje::whereBetween('datum', $raspon)
            ->when($stala, fn ($q) => $q->whereHas('majka', fn ($m) => $m->where('stala', $stala)))
            ->sum('broj_mrtvih');

        $bezMajke = StalaUnos::aktivni()
            ->where('tip', 'janje')
            ->whereNull('janjenje_id')
            ->whereBetween('datum', $raspon)
            ->when($stala, fn ($q) => $q->where('stala', $stala))
            ->sum('broj_mrtvih');

        return (int) $izJanjenja + (int) $bezMajke;
    }

    private function uzrokKljuc(Ovca $o): string
    {
        return isset(Ovca::UZROCI_UGINUCA[$o->uzrok_uginuca]) ? $o->uzrok_uginuca : 'nije_upisano';
    }

    /** Jednako dug period neposredno prije zadanog. */
    private function prethodniPeriod(object $p): object
    {
        $dana = (int) round($p->od->diffInDays($p->do)) + 1;

        return (object) ['od' => $p->od->copy()->subDays($dana), 'do' => $p->od->copy()->subDay()];
    }

    /**
     * Janjad grupisana po leglu: ista majka i dan, a kad majka nije poznata,
     * janjad iz istog unosa iz štale.
     */
    private function poLeglu(Collection $janjad, object $p): Collection
    {
        $unosi = [];
        StalaUnos::aktivni()->where('tip', 'janje')
            ->whereBetween('datum', [$p->od->toDateString(), $p->do->toDateString()])
            ->get(['id', 'ovce'])
            ->each(function (StalaUnos $u) use (&$unosi) {
                foreach ($u->ovce ?? [] as $cips) {
                    $unosi[$cips] = $u->id;
                }
            });

        return $janjad->groupBy(function (Ovca $o) use ($unosi) {
            $dan = ($o->datum_rodjenja ?? $o->created_at)?->toDateString();

            return match (true) {
                (bool) $o->broj_majke    => 'majka|' . $o->broj_majke . '|' . $dan,
                isset($unosi[$o->cips])  => 'unos|' . $unosi[$o->cips],
                default                  => 'janje|' . $o->cips,
            };
        })->values();
    }

    /** Živih, rođeno i uginulo po štali; životinje bez štale su poseban red da se zbir slaže. */
    private function poStalama(Collection $stale, ?int $stala, Collection $janjad, Collection $uginuca): Collection
    {
        $zivih  = Ovca::uStadu()->selectRaw('stala, COUNT(*) AS broj')->groupBy('stala')->pluck('broj', 'stala');
        $poznate = $stale->pluck('id_stala')->all();

        $redovi = $stale->when($stala, fn ($c) => $c->where('id_stala', $stala))->map(fn (Stala $s) => (object) [
            'id'      => $s->id_stala,
            'naziv'   => $s->naziv,
            'zivih'   => (int) ($zivih[$s->id_stala] ?? 0),
            'rodjeno' => $janjad->where('stala', $s->id_stala)->count(),
            'uginulo' => $uginuca->where('stala', $s->id_stala)->count(),
        ]);

        if (!$stala) {
            $redovi->push((object) [
                'id'      => null,
                'naziv'   => 'Bez štale',
                'zivih'   => StadoPrikaz::upit('bez-stale', null)->count(),
                'rodjeno' => $janjad->whereNotIn('stala', $poznate)->count(),
                'uginulo' => $uginuca->whereNotIn('stala', $poznate)->count(),
            ]);
        }

        return $redovi->filter(fn ($r) => $r->zivih || $r->rodjeno || $r->uginulo)->values();
    }

    private function stala(Request $request): ?int
    {
        $s = (int) $request->query('stala');

        return $s > 0 ? $s : null;
    }

    /**
     * Period iz zahtjeva: ?period=24h|7d|30d ili ?od=…&do=… (zadano 7 dana).
     * Vraća objekat sa od, do (Carbon), kljuc i natpis.
     */
    private function period(Request $request): object
    {
        $kljuc = $request->query('period');

        if (!$kljuc && ($request->filled('od') || $request->filled('do'))) {
            try {
                $od = $request->filled('od') ? Carbon::parse($request->query('od'))->startOfDay() : today()->subDays(6);
                $do = $request->filled('do') ? Carbon::parse($request->query('do'))->startOfDay() : today();
            } catch (\Throwable) {
                $od = today()->subDays(6);
                $do = today();
            }
            if ($od->gt($do)) {
                [$od, $do] = [$do, $od];
            }

            return (object) [
                'kljuc'  => 'od-do',
                'od'     => $od,
                'do'     => $do,
                'natpis' => $od->format('d.m.Y') . ' – ' . $do->format('d.m.Y'),
            ];
        }

        $kljuc = array_key_exists($kljuc, self::PERIODI) ? $kljuc : '7d';
        $od = match ($kljuc) {
            '24h' => today()->subDay(),
            '30d' => today()->subDays(29),
            default => today()->subDays(6),
        };

        return (object) [
            'kljuc'  => $kljuc,
            'od'     => $od,
            'do'     => today(),
            'natpis' => $kljuc === '24h'
                ? 'Zadnja 24 sata (jučer i danas)'
                : 'Zadnjih ' . self::PERIODI[$kljuc] . ' · ' . $od->format('d.m.') . ' – ' . today()->format('d.m.Y') . '.',
        ];
    }
}
