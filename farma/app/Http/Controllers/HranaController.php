<?php

namespace App\Http\Controllers;

use App\Models\HranaMjesanje;
use App\Models\HranaPromjena;
use App\Models\Hranivo;
use App\Models\Stala;
use App\Services\HranaKnjiga;
use App\Support\Kolicina;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Magacin hrane: zaduženja, mješanja u mixerici, otpis i korekcija stanja.
 * Dostupno farmeru i administratoru.
 */
class HranaController extends Controller
{
    public function __construct(private HranaKnjiga $knjiga)
    {
    }

    public function index()
    {
        return view('hrana.index', [
            'hraniva'  => $this->knjiga->pregled(),
            'mjesanja' => HranaMjesanje::with(['sastojci.hranivo', 'stalaRel', 'user'])
                ->orderByDesc('datum')->orderByDesc('id')
                ->paginate(10, ['*'], 'mjesanja')->withQueryString(),
            'promjene' => HranaPromjena::with(['hranivo', 'user'])->where('tip', '<>', 'mjesanje')
                ->orderByDesc('datum')->orderByDesc('id')
                ->paginate(10, ['*'], 'promjene')->withQueryString(),
        ]);
    }

    // ── Mješanje ──────────────────────────────────────────────────────────

    public function mjesanjeForma()
    {
        $stale = Stala::orderBy('id_stala')->get();

        // Zadnje mješanje uopšte ('') i zadnje za svaku štalu: njime se popunjava forma
        $zadnja = collect(['' => HranaMjesanje::aktivna()->orderByDesc('datum')->orderByDesc('id')->first()]);
        foreach ($stale as $s) {
            $zadnja[$s->id_stala] = HranaMjesanje::aktivna()->where('stala', $s->id_stala)
                ->orderByDesc('datum')->orderByDesc('id')->first();
        }

        return view('hrana.mjesanje', [
            'hraniva' => Hranivo::aktivna()->orderBy('id')->get(),
            'stanja'  => $this->knjiga->stanja(),
            'stale'   => $stale,
            'zadnja'  => $zadnja->filter()->map(fn ($m) => $this->zaFormu($m)),
            'kljuc'   => (string) Str::uuid(),
        ]);
    }

    public function mjesanjeSnimi(Request $request)
    {
        $v = $request->validate($this->pravilaDatuma() + [
            'kljuc'    => ['required', 'uuid'],
            'stala'    => ['nullable', 'integer', Rule::exists('stala', 'id_stala')],
            'napomena' => ['nullable', 'string', 'max:255'],
        ], $this->poruke());

        $stavke = array_values(array_filter($this->stavke($request, 'mjesanje', $v['datum']), fn ($s) => $s['kolicina_kg'] > 0));
        if (!$stavke) {
            throw ValidationException::withMessages(['stavke' => 'Upiši količinu za bar jedan sastojak.']);
        }

        $ukupno = array_sum(array_column($stavke, 'kolicina_kg'));
        $stavke = array_map(fn ($s) => ['kolicina_kg' => -$s['kolicina_kg']] + $s, $stavke);

        try {
            $this->knjiga->proknjizi($stavke, [
                'kljuc'    => $v['kljuc'],
                'datum'    => $v['datum'],
                'stala'    => $v['stala'] ?? null,
                'napomena' => $v['napomena'] ?? null,
                'user_id'  => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('hrana.index')->with('warning', 'Ovo mješanje je već sačuvano, nije upisano drugi put.');
        }

        return $this->gotovo('Mješanje je sačuvano, ukupno ' . Kolicina::tekst($ukupno) . '.', $stavke);
    }

    public function mjesanjePonisti(Request $request, HranaMjesanje $mjesanje)
    {
        $this->knjiga->ponistiMjesanje($mjesanje, $request->user()->id);

        return back()->with('success', 'Mješanje je poništeno, hrana je vraćena na stanje.');
    }

    // ── Zaduženje i otpis (jedno hranivo) ─────────────────────────────────

    public function promjenaForma(string $tip)
    {
        return view('hrana.promjena', [
            'tip'        => $tip,
            'hraniva'    => Hranivo::aktivna()->orderBy('id')->get(),
            'stanja'     => $this->knjiga->stanja(),
            'dobavljaci' => HranaPromjena::whereNotNull('dobavljac')->distinct()->orderBy('dobavljac')->pluck('dobavljac'),
        ]);
    }

    public function promjenaSnimi(Request $request, string $tip)
    {
        $nabavka = $tip === 'nabavka';
        $v = $request->validate($this->pravilaDatuma() + [
            'hranivo_id' => ['required', Rule::exists('hraniva', 'id')->where('aktivno', 1)],
            'napomena'   => ['nullable', 'string', 'max:255'],
        ] + ($nabavka
            ? ['dobavljac' => ['nullable', 'string', 'max:150']]
            : ['razlog' => ['required', Rule::in(array_keys(HranaPromjena::RAZLOZI))]]), $this->poruke());

        $hranivo = Hranivo::findOrFail($v['hranivo_id']);
        $s = $this->kolicina($hranivo, $request->input('kolicina'), $request->input('jedinica'), 'kolicina');
        if (!$s || $s['kolicina_kg'] <= 0) {
            throw ValidationException::withMessages(['kolicina' => 'Upiši količinu veću od nule.']);
        }

        $cijena = null;
        if ($nabavka && $request->filled('cijena')) {
            $cijena = Kolicina::procitaj($request->input('cijena'));
            if ($cijena === null) {
                throw ValidationException::withMessages(['cijena' => 'Cijena nije ispravan broj. Upiši npr. 1500 ili 1500,50.']);
            }
        }

        $kg = $s['kolicina_kg'];
        $stavka = [
            'kolicina_kg' => $nabavka ? $kg : -$kg,
            'tip'         => $tip,
            'datum'       => $v['datum'],
            'razlog'      => $v['razlog'] ?? null,
            'dobavljac'   => $v['dobavljac'] ?? null,
            'cijena'      => $cijena,
            'napomena'    => $v['napomena'] ?? null,
            'user_id'     => $request->user()->id,
        ] + $s;
        $this->knjiga->proknjizi([$stavka]);

        return $this->gotovo(($nabavka ? 'Zaduženo: ' : 'Otpisano: ') . $hranivo->naziv . ' ' . Kolicina::tekst($kg) . '.', [$stavka]);
    }

    // ── Početno stanje i korekcija (sva hraniva odjednom) ─────────────────

    public function stanjeForma(string $tip)
    {
        return view('hrana.stanje', [
            'tip'     => $tip,
            'hraniva' => Hranivo::aktivna()->orderBy('id')->get(),
            'stanja'  => $this->knjiga->stanja(),
            'pocetna' => HranaPromjena::aktivne()->where('tip', 'pocetno')->get()->keyBy('hranivo_id'),
        ]);
    }

    public function stanjeSnimi(Request $request, string $tip)
    {
        $pocetno = $tip === 'pocetno';
        $v = $request->validate(($pocetno ? [] : $this->pravilaDatuma()) + [
            'napomena' => ['nullable', 'string', 'max:255'],
        ], $this->poruke());

        $stavke = $this->stavke($request, $tip, $pocetno ? config('farma.hrana_pocetak') : $v['datum']);
        if (!$stavke) {
            throw ValidationException::withMessages(['stavke' => 'Upiši stanje za bar jedno hranivo.']);
        }

        foreach ($stavke as &$s) {
            $s['napomena'] = $v['napomena'] ?? null;
            if (!$pocetno) {
                $s['stvarno_kg']  = $s['kolicina_kg'];
                $s['kolicina_kg'] = 0; // razliku izračuna knjiga
            }
        }
        unset($s);
        $this->knjiga->proknjizi($stavke);

        return $this->gotovo($pocetno ? 'Početno stanje je sačuvano.' : 'Stanje je usklađeno.', $stavke);
    }

    public function promjenaPonisti(Request $request, HranaPromjena $promjena)
    {
        abort_if($promjena->tip === 'mjesanje', 404); // sastojci se poništavaju s cijelim mješanjem
        $this->knjiga->ponistiPromjenu($promjena, $request->user()->id);

        return back()->with('success', 'Unos je poništen i stanje je ponovo izračunato.');
    }

    // ── Šifarnik hraniva ──────────────────────────────────────────────────

    public function hraniva()
    {
        return view('hrana.hraniva', ['hraniva' => Hranivo::withCount('promjene')->orderBy('id')->get()]);
    }

    public function hranivoKreiraj(Request $request)
    {
        $h = Hranivo::create($this->podaciHraniva($request));

        return redirect()->route('hrana.hraniva')->with('success', 'Hranivo "' . $h->naziv . '" je dodano.');
    }

    public function hranivoAzuriraj(Request $request, Hranivo $hranivo)
    {
        $hranivo->update($this->podaciHraniva($request, $hranivo));

        return redirect()->route('hrana.hraniva')->with('success', 'Hranivo "' . $hranivo->naziv . '" je sačuvano.');
    }

    public function hranivoObrisi(Hranivo $hranivo)
    {
        if ($hranivo->promjene()->exists()) {
            return back()->with('error', 'Hranivo ima unose pa se ne može obrisati. Umjesto toga ga isključi.');
        }
        $hranivo->delete();

        return back()->with('success', 'Hranivo "' . $hranivo->naziv . '" je obrisano.');
    }

    // ── Uputstvo (isti fajlovi koji se šalju klijentu, u korijenu repozitorija) ──

    public function uputstvo()
    {
        $fajl = base_path('../UPUTSTVO-HRANA.md');
        abort_unless(is_file($fajl), 404);

        return view('hrana.uputstvo', ['tekst' => Str::markdown(file_get_contents($fajl), ['html_input' => 'escape'])]);
    }

    public function uputstvoPdf()
    {
        $fajl = base_path('../UPUTSTVO-HRANA.pdf');
        abort_unless(is_file($fajl), 404);

        return response()->download($fajl, 'Uputstvo-Hrana.pdf');
    }

    // ── Pomoćne ───────────────────────────────────────────────────────────

    private function podaciHraniva(Request $request, ?Hranivo $hranivo = null): array
    {
        $v = $request->validate([
            'naziv'       => ['required', 'string', 'max:100', Rule::unique('hraniva', 'naziv')->ignore($hranivo)],
            'jedinica'    => ['nullable', 'string', 'max:30', 'required_with:jedinica_kg', Rule::notIn(['kg', 't'])],
            'jedinica_kg' => ['nullable', 'required_with:jedinica'],
            'minimum_kg'  => ['nullable'],
            'aktivno'     => ['required', 'boolean'],
        ], [
            'naziv.required'            => 'Upiši naziv.',
            'naziv.unique'              => 'Hranivo s tim nazivom već postoji.',
            'jedinica.required_with'    => 'Upiši i naziv jedinice, npr. bala.',
            'jedinica.not_in'           => 'Kilogrami i tone su već ponuđeni. Upiši npr. bala ili kašika.',
            'jedinica_kg.required_with' => 'Upiši koliko kilograma ima jedna jedinica.',
        ]);

        foreach (['jedinica_kg' => 'Težina jedinice', 'minimum_kg' => 'Minimum'] as $polje => $naziv) {
            if (($v[$polje] ?? null) === null) {
                $v[$polje] = null;
                continue;
            }
            $broj = Kolicina::procitaj($v[$polje]);
            if ($broj === null || ($polje === 'jedinica_kg' && ($broj < 0.01 || $broj > 100000))) {
                throw ValidationException::withMessages([$polje => $naziv . ' nije ispravan broj. Upiši npr. 300 ili 12,5.']);
            }
            $v[$polje] = $broj;
        }

        return $v;
    }

    /** Stavke iz polja stavke[hranivo_id][kolicina|jedinica]; prazna polja se preskaču. */
    private function stavke(Request $request, string $tip, string $datum): array
    {
        $unos   = (array) $request->input('stavke', []);
        $stavke = [];
        foreach (Hranivo::aktivna()->orderBy('id')->get() as $h) {
            $red = (array) ($unos[$h->id] ?? []);
            $s   = $this->kolicina($h, $red['kolicina'] ?? null, $red['jedinica'] ?? null, "stavke.{$h->id}.kolicina");
            if ($s) {
                $stavke[] = $s + ['tip' => $tip, 'datum' => $datum, 'user_id' => $request->user()->id];
            }
        }

        return $stavke;
    }

    /** Jedna količina preračunata u kg; null ako je polje prazno. */
    private function kolicina(Hranivo $h, mixed $unos, mixed $jedinica, string $polje): ?array
    {
        if ($unos === null || $unos === '') {
            return null;
        }

        $broj = Kolicina::procitaj($unos);
        if ($broj === null) {
            throw ValidationException::withMessages([$polje => $h->naziv . ': količina nije jasna. Upiši npr. 1500 ili 1,5 (bez tačke za hiljade).']);
        }

        $j = is_string($jedinica) ? ($h->jedinice()[$jedinica] ?? null) : null;
        if (!$j) {
            throw ValidationException::withMessages([$polje => $h->naziv . ': izaberi jedinicu mjere.']);
        }

        $kg = round($broj * $j[1], 2);
        if ($kg > 100_000_000) {
            throw ValidationException::withMessages([$polje => $h->naziv . ': količina je prevelika. Provjeri jedinicu mjere.']);
        }

        return [
            'hranivo_id'       => $h->id,
            'kolicina_kg'      => $kg,
            'uneseno'          => $broj,
            'uneseno_jedinica' => $j[0],
        ];
    }

    /** Sastojci mješanja kao vrijednosti forme: hranivo_id => [količina, jedinica]. */
    private function zaFormu(HranaMjesanje $m): array
    {
        $m->load('sastojci.hranivo');

        return [
            'datum'    => $m->datum->format('d.m.Y'),
            'sastojci' => $m->sastojci->mapWithKeys(function ($s) {
                // Jedinica je u međuvremenu možda promijenjena: tada ponudi kilograme
                $kljuc = collect($s->hranivo->jedinice())->search(
                    fn ($j) => $j[0] === $s->uneseno_jedinica && abs($j[1] * $s->uneseno + $s->kolicina_kg) < 0.01
                );

                return [$s->hranivo_id => $kljuc
                    ? [Kolicina::zaPolje($s->uneseno), $kljuc]
                    : [Kolicina::zaPolje(-$s->kolicina_kg), 'kg']];
            })->all(),
        ];
    }

    private function pravilaDatuma(): array
    {
        return ['datum' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . config('farma.hrana_pocetak'), 'before_or_equal:today']];
    }

    private function poruke(): array
    {
        $pocetak = date('d.m.Y.', strtotime(config('farma.hrana_pocetak')));

        return [
            'datum.required'        => 'Izaberi datum.',
            'datum.date_format'     => 'Datum nije ispravan.',
            'datum.after_or_equal'  => "Evidencija hrane počinje $pocetak Ranija hrana ulazi u početno stanje.",
            'datum.before_or_equal' => 'Datum ne može biti u budućnosti.',
            'hranivo_id.required'   => 'Izaberi hranivo.',
            'hranivo_id.exists'     => 'Izabrano hranivo više nije aktivno.',
            'razlog.required'       => 'Izaberi razlog.',
            'stala.exists'          => 'Izabrana štala ne postoji.',
            'napomena.max'          => 'Napomena može imati najviše 255 znakova.',
            'dobavljac.max'         => 'Dobavljač može imati najviše 150 znakova.',
        ];
    }

    /** Povratak na Hranu, uz upozorenje ako je neko od diranih hraniva u minusu. */
    private function gotovo(string $poruka, array $stavke)
    {
        $stanja  = $this->knjiga->stanja();
        $uMinusu = Hranivo::whereIn('id', array_column($stavke, 'hranivo_id'))->get()
            ->filter(fn ($h) => ($stanja[$h->id] ?? 0) < 0)->pluck('naziv');

        $odgovor = redirect()->route('hrana.index')->with('success', $poruka);

        return $uMinusu->isEmpty() ? $odgovor : $odgovor->with('warning',
            'Stanje je u minusu: ' . $uMinusu->implode(', ') . '. Vjerovatno nedostaje početno stanje ili zaduženje.');
    }
}
