<?php

namespace App\Http\Controllers;

use App\Models\Janjenje;
use App\Models\Ovca;
use App\Models\Stala;
use App\Models\StalaUnos;
use App\Support\CsvIzvoz;
use App\Support\Sifarnik;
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

    public function index(Request $request)
    {
        $p     = $this->period($request);
        $stala = $this->stala($request);

        $janjad   = $this->janjadUPeriodu($p, $stala);
        $uginuca  = $this->uginucaUPeriodu($p, $stala);
        [$uginulaJanjad, $uginuleOdrasle] = $uginuca->partition(fn (Ovca $o) => $o->jeJanje());

        $kpi = [
            'rodjeno_zivo'    => $janjad->count(),
            'mrtvo_rodjeno'   => $this->mrtvoRodjeno($p, $stala),
            'uginulo_janjadi' => $uginulaJanjad->count(),
            'uginulo_odraslih'=> $uginuleOdrasle->count(),
            'stado'           => Ovca::uStadu()->when($stala, fn ($q) => $q->where('stala', $stala))->count(),
            'ceka_broj'       => Ovca::uStadu()->saPrivremenimBrojem()->when($stala, fn ($q) => $q->where('stala', $stala))->count(),
        ];

        $stale = Stala::orderBy('id_stala')->get();
        $poStalama = $stale->map(fn (Stala $s) => (object) [
            'naziv'   => $s->naziv,
            'rodjeno' => $janjad->where('stala', $s->id_stala)->count(),
            'uginulo' => $uginuca->where('stala', $s->id_stala)->count(),
        ])->filter(fn ($r) => $r->rodjeno || $r->uginulo)->values();

        return view('pregled.index', [
            'p'          => $p,
            'stala'      => $stala,
            'stale'      => $stale,
            'kpi'        => $kpi,
            'janjad'     => $janjad->take(12),
            'janjadUk'   => $janjad->count(),
            'uginuca'    => $uginuca->take(10),
            'uginucaUk'  => $uginuca->count(),
            'poStalama'  => $poStalama,
        ]);
    }

    public function janjad(Request $request)
    {
        $p      = $this->period($request);
        $stala  = $this->stala($request);
        $janjad = $this->janjadUPeriodu($p, $stala);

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
            'mrtvo'  => $this->mrtvoRodjeno($p, $stala),
        ]);
    }

    public function uginuca(Request $request)
    {
        $p       = $this->period($request);
        $stala   = $this->stala($request);
        $vrsta   = in_array($request->query('vrsta'), ['janjad', 'odrasle'], true) ? $request->query('vrsta') : null;
        $uginuca = $this->uginucaUPeriodu($p, $stala)
            ->when($vrsta, fn ($c) => $c->filter(fn (Ovca $o) => $o->jeJanje() === ($vrsta === 'janjad')))
            ->values();

        if ($request->query('format') === 'csv') {
            return CsvIzvoz::odgovor('uginuca', ['Datum uginuća', 'Broj (CIPS)', 'Markica', 'Janje/odrasla', 'Starost', 'Spol', 'Majka', 'Štala', 'Tor', 'Uzrok', 'Težina (kg)', 'Napomena', 'Unio'],
                $uginuca->map(fn (Ovca $o) => [
                    $o->datum_izlaska, $o->cips, $o->interni_broj, $o->jeJanje() ? 'Janje' : 'Odrasla',
                    $o->starostTekst(), $o->spolRel->naziv ?? '', $o->broj_majke, $o->stalaRel->naziv ?? '', $o->torRel->naziv ?? '',
                    $o->uzrok_uginuca_naziv,
                    $o->tezina_uginuca !== null ? str_replace('.', ',', (string) (float) $o->tezina_uginuca) : '', $o->napomena_izlaska, $o->izlazakUnio->name ?? '',
                ]));
        }

        $uzroci = $uginuca->groupBy(fn (Ovca $o) => $o->uzrok_uginuca_naziv ?? 'Nije upisano')
            ->map->count()->sortDesc();

        return view('pregled.uginuca', [
            'p'       => $p,
            'stala'   => $stala,
            'stale'   => Stala::orderBy('id_stala')->get(),
            'vrsta'   => $vrsta,
            'uginuca' => $uginuca,
            'uzroci'  => $uzroci,
        ]);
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
