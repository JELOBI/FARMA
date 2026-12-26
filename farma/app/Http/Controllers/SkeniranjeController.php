<?php

namespace App\Http\Controllers;

use App\Models\Lijek;
use App\Models\LijekPrimjena;
use App\Models\MjerenjeTeZine;
use App\Models\Ovca;
use App\Models\Parenje;
use App\Models\Premjestanje;
use App\Models\Skeniranje;
use App\Models\Stala;
use App\Models\Status;
use App\Models\Tor;
use App\Services\OvcaPretraga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Režim štale: izabere se akcija (popis, lijek, premještanje, težina, parenje),
 * pa se ovce skeniraju jedna za drugom RFID čitačem (ili ukucaju zadnje cifre).
 * Svako skeniranje odmah upisuje akciju i može se poništiti.
 */
class SkeniranjeController extends Controller
{
    /**
     * Akcije i minimalna uloga potrebna za njih (worker | farmer | admin).
     * Uloge prate postojeća prava u aplikaciji (npr. popis i premještanje = farmer).
     */
    public const AKCIJE = [
        'pregled'      => ['naziv' => 'Samo pregled',     'ikona' => 'bi-eye',              'uloga' => 'worker'],
        'popis'        => ['naziv' => 'Popis / inventura', 'ikona' => 'bi-clipboard-check',  'uloga' => 'farmer'],
        'lijek'        => ['naziv' => 'Davanje lijeka',   'ikona' => 'bi-capsule',          'uloga' => 'worker'],
        'premjestanje' => ['naziv' => 'Premještanje',     'ikona' => 'bi-arrow-left-right', 'uloga' => 'farmer'],
        'tezina'       => ['naziv' => 'Mjerenje težine',  'ikona' => 'bi-speedometer2',     'uloga' => 'farmer'],
        'parenje'      => ['naziv' => 'Parenje',          'ikona' => 'bi-gender-female',    'uloga' => 'farmer'],
    ];

    public function __construct(private OvcaPretraga $pretraga)
    {
    }

    public function index()
    {
        $akcije = collect(self::AKCIJE)->filter(fn ($a) => $this->smije($a['uloga']));

        return view('skeniranje.index', [
            'akcije'   => $akcije,
            'lijekovi' => Lijek::orderBy('naziv')->get(),
            'stale'    => Stala::orderBy('naziv')->get(),
            'torovi'   => Tor::with('stala')->redom()->get(),
        ]);
    }

    // Glavni endpoint: jedno skeniranje
    public function obradi(Request $request)
    {
        $akcija = $request->input('akcija');

        if (!isset(self::AKCIJE[$akcija])) {
            return $this->json('greska', 'Nepoznata akcija.', [], 422);
        }
        if (!$this->smije(self::AKCIJE[$akcija]['uloga'])) {
            return $this->json('greska', 'Nemate dozvolu za ovu akciju.', [], 403);
        }

        $p = $request->validate($this->pravila($akcija) + [
            'kod'     => 'nullable|string|max:255',
            'cips'    => 'nullable|string|max:255',
            'potvrdi' => 'nullable|boolean',
        ], [
            'id_lijek.required'      => 'Odaberite lijek.',
            'id_lijek.exists'        => 'Odabrani lijek ne postoji.',
            'stala.required'         => 'Odaberite štalu.',
            'stala.exists'           => 'Odabrana štala ne postoji.',
            'tor.exists'             => 'Odabrani tor ne pripada odabranoj štali.',
            'datum.required'         => 'Unesite datum.',
            'datum.date'             => 'Neispravan datum.',
            'datum.before_or_equal'  => 'Datum ne može biti u budućnosti.',
            'tezina.numeric'         => 'Težina mora biti broj.',
            'tezina.min'             => 'Težina mora biti između 0,1 i 300 kg.',
            'tezina.max'             => 'Težina mora biti između 0,1 i 300 kg.',
        ]);

        // ── Pronađi ovcu ────────────────────────────────────────────────────
        if (!empty($p['cips'])) {
            $ovca = Ovca::find($p['cips']);
            if (!$ovca) {
                return $this->json('nema', 'Ovca ' . $p['cips'] . ' ne postoji.');
            }
        } else {
            $rez = $this->pretraga->pronadji($p['kod'] ?? '');

            switch ($rez['tip']) {
                case 'nepoznat_rfid':
                    return $this->json('nepoznat_rfid', 'Markica nije povezana ni sa jednom ovcom.', ['rfid' => $rez['rfid']]);
                case 'vise':
                    return $this->json('vise', 'Pronađeno više ovaca — izaberite.', [
                        'ovce' => $rez['ovce']->take(15)->map(fn ($o) => OvcaPretraga::opis($o))->values(),
                    ]);
                case 'nema':
                    return $this->json('nema', 'Nije pronađena ovca za "' . $rez['unos'] . '".');
            }

            $ovca = $rez['ovca'];
        }

        $ovca->loadMissing(['spolRel', 'stalaRel', 'torRel', 'statusRel']);
        $upozorenja = $this->upozorenja($ovca);

        if ($akcija === 'pregled') {
            return $this->json('ok', 'Ovca ' . $ovca->cips, ['ovca' => OvcaPretraga::opis($ovca), 'upozorenja' => $upozorenja]);
        }

        if (!$ovca->jeUStadu()) {
            return $this->json('nije_u_stadu', 'Ovca ' . $ovca->cips . ' nije u stadu (' . $ovca->razlog_izlaska_naziv . ').', [
                'ovca' => OvcaPretraga::opis($ovca),
            ]);
        }

        if ($akcija === 'tezina' && !isset($p['tezina'])) {
            return $this->json('treba_tezinu', 'Unesite težinu za ' . $ovca->cips, [
                'ovca' => OvcaPretraga::opis($ovca), 'upozorenja' => $upozorenja,
            ]);
        }

        // ── Primijeni akciju ────────────────────────────────────────────────
        $metoda = 'akcija' . ucfirst($akcija);
        $rezultat = DB::transaction(fn () => $this->{$metoda}($ovca, $p, $request));

        // Rezultat bez upisa (npr. duplikat, već je tamo)
        if (!isset($rezultat['skeniranje'])) {
            return $this->json($rezultat['status'], $rezultat['poruka'], [
                'ovca' => OvcaPretraga::opis($ovca->fresh()), 'upozorenja' => $upozorenja,
            ] + ($rezultat['extra'] ?? []));
        }

        return $this->json('ok', $rezultat['poruka'], [
            'ovca'          => OvcaPretraga::opis($ovca->fresh()),
            'skeniranje_id' => $rezultat['skeniranje']->id,
            'upozorenja'    => array_merge($upozorenja, $rezultat['upozorenja'] ?? []),
        ] + ($rezultat['extra'] ?? []));
    }

    // Poništavanje jednog skeniranja
    public function ponisti($id)
    {
        $s = Skeniranje::findOrFail($id);
        $user = Auth::user();

        if ($s->user_id !== $user->id && !$user->isAdmin()) {
            return $this->json('greska', 'Možete poništiti samo svoja skeniranja.', [], 403);
        }
        if ($s->ponisteno_at) {
            return $this->json('greska', 'Već poništeno.', [], 422);
        }
        if ($s->created_at->lt(now()->subHours(config('farma.skeniranje_ponisti_sati', 24)))) {
            return $this->json('greska', 'Prošlo je previše vremena — izmijenite ručno na kartonu ovce.', [], 422);
        }

        DB::transaction(function () use ($s) {
            $prije = $s->podaci['prije'] ?? [];
            $ovca  = Ovca::find($s->id_ovca);

            switch ($s->akcija) {
                case 'popis':
                    $ovca?->update(['chekiraj' => $prije['chekiraj'] ?? 0]);
                    break;
                case 'lijek':
                    LijekPrimjena::whereKey($s->ref_id)->delete();
                    break;
                case 'tezina':
                    MjerenjeTeZine::whereKey($s->ref_id)->delete();
                    break;
                case 'premjestanje':
                    Premjestanje::whereKey($s->ref_id)->delete();
                    $ovca?->update(['stala' => $prije['stala'] ?? null, 'tor' => $prije['tor'] ?? null]);
                    break;
                case 'parenje':
                    Parenje::whereKey($s->ref_id)->delete();
                    if (array_key_exists('status', $prije)) {
                        $ovca?->update(['status' => $prije['status']]);
                    }
                    break;
            }

            $s->update(['ponisteno_at' => now()]);
        });

        return $this->json('ok', 'Poništeno: ' . $s->id_ovca);
    }

    // Popis: ovce u štali (i toru) koje još nisu skenirane
    public function preostale(Request $request)
    {
        $request->validate([
            'stala' => 'required|integer|exists:stala,id_stala',
            'tor'   => 'nullable|integer|exists:tor,id_tor',
        ]);

        $upit = Ovca::with(['torRel'])->uStadu()->where('stala', $request->stala);
        if ($request->filled('tor')) {
            $upit->where('tor', $request->tor);
        }

        $sve       = $upit->orderBy('cips')->get();
        $preostale = $sve->where('chekiraj', '!=', 1)->values();

        return response()->json([
            'ukupno'    => $sve->count(),
            'skenirano' => $sve->count() - $preostale->count(),
            'preostale' => $preostale->map(fn ($o) => [
                'cips'         => $o->cips,
                'interni_broj' => $o->interni_broj,
                'tor'          => $o->torRel->naziv ?? null,
                'chekiraj'     => (int) $o->chekiraj,
                'url'          => route('ovca.detalji', $o->cips),
            ]),
        ]);
    }

    // Popis: početak novog popisa za štalu (briše oznake samo u toj štali / toru).
    // Samo administrator, i samo uz izričitu saglasnost.
    public function popisReset(Request $request)
    {
        $request->validate([
            'stala'      => 'required|integer|exists:stala,id_stala',
            'tor'        => 'nullable|integer|exists:tor,id_tor',
            'saglasnost' => 'accepted',
        ], [
            'stala.required'      => 'Odaberite štalu.',
            'saglasnost.accepted' => 'Reset nije urađen: potrebno je potvrditi saglasnost.',
        ]);

        $upit = Ovca::uStadu()->where('stala', $request->stala);
        if ($request->filled('tor')) {
            $upit->where('tor', $request->tor);
        }
        $broj = $upit->where('chekiraj', '!=', 0)->update(['chekiraj' => 0]);

        return $this->json('ok', "Obrisane oznake popisa: {$broj}. Popis može početi.");
    }

    // ── Akcije ─────────────────────────────────────────────────────────────

    private function akcijaPopis(Ovca $ovca, array $p, Request $r): array
    {
        $extra = [];
        $upozorenja = [];

        if (!empty($p['stala']) && (int) $ovca->stala !== (int) $p['stala']) {
            $upozorenja[] = 'Ovca je u evidenciji u drugoj štali: ' . ($ovca->stalaRel->naziv ?? '—') . '.';
        } elseif (!empty($p['tor']) && (int) $ovca->tor !== (int) $p['tor']) {
            $upozorenja[] = 'Ovca je u evidenciji u drugom toru: ' . ($ovca->torRel->naziv ?? '—') . '.';
        }

        if (!empty($p['stala'])) {
            $upit = Ovca::uStadu()->where('stala', $p['stala']);
            if (!empty($p['tor'])) {
                $upit->where('tor', $p['tor']);
            }
        }

        if ((int) $ovca->chekiraj === 1) {
            if (isset($upit)) {
                $extra['progres'] = $this->progres($upit);
            }
            return ['status' => 'info', 'poruka' => $ovca->cips . ' je već prebrojana.', 'extra' => $extra];
        }

        $prije = ['chekiraj' => (int) $ovca->chekiraj];
        $ovca->update(['chekiraj' => 1]);

        if (isset($upit)) {
            $extra['progres'] = $this->progres($upit);
        }

        return [
            'skeniranje' => $this->zapisi('popis', $ovca, $r, $p, $prije),
            'poruka'     => $ovca->cips . ' — prebrojana.',
            'upozorenja' => $upozorenja,
            'extra'      => $extra,
        ];
    }

    private function akcijaLijek(Ovca $ovca, array $p, Request $r): array
    {
        $lijek = Lijek::find($p['id_lijek']);

        $vecDanas = LijekPrimjena::where('id_ovca', $ovca->cips)
            ->where('id_lijek', $lijek->id_lijek)
            ->whereDate('datum', $p['datum'])
            ->exists();

        if ($vecDanas && empty($p['potvrdi'])) {
            return [
                'status' => 'duplikat',
                'poruka' => $ovca->cips . ' je već dobila ' . $lijek->naziv . ' tog dana. Ponoviti?',
            ];
        }

        $primjena = LijekPrimjena::create([
            'id_lijek' => $lijek->id_lijek,
            'id_ovca'  => $ovca->cips,
            'datum'    => $p['datum'],
            'doza'     => $p['doza'] ?? null,
            'napomena' => $p['napomena'] ?? null,
        ]);

        $upozorenja = [];
        if ($lijek->karenca_meso_dana) {
            $upozorenja[] = 'Karenca (meso) do ' . $primjena->datum->copy()->addDays($lijek->karenca_meso_dana)->format('d.m.Y') . '.';
        }

        return [
            'skeniranje' => $this->zapisi('lijek', $ovca, $r, $p, [], 'lijekovi_primjena', $primjena->id_liek_primjena),
            'poruka'     => $ovca->cips . ' — ' . $lijek->naziv . ($primjena->doza ? ' (' . $primjena->doza . ')' : '') . '.',
            'upozorenja' => $upozorenja,
        ];
    }

    private function akcijaPremjestanje(Ovca $ovca, array $p, Request $r): array
    {
        $novaStala = $p['stala'] ?? null;
        $noviTor   = $p['tor'] ?? null;

        if ((int) $ovca->stala === (int) $novaStala && (int) $ovca->tor === (int) $noviTor) {
            return ['status' => 'info', 'poruka' => $ovca->cips . ' je već u odabranoj štali/toru.'];
        }

        $prije = ['stala' => $ovca->stala, 'tor' => $ovca->tor];

        $zapis = Premjestanje::create([
            'id_ovca'     => $ovca->cips,
            'datum'       => $p['datum'],
            'stara_stala' => $ovca->stala,
            'nova_stala'  => $novaStala,
            'stari_tor'   => $ovca->tor,
            'novi_tor'    => $noviTor,
            'napomena'    => $p['napomena'] ?? null,
        ]);

        $ovca->update(['stala' => $novaStala, 'tor' => $noviTor]);
        $ovca->load(['stalaRel', 'torRel']);

        return [
            'skeniranje' => $this->zapisi('premjestanje', $ovca, $r, $p, $prije, 'premjestanja', $zapis->id),
            'poruka'     => $ovca->cips . ' → ' . ($ovca->stalaRel->naziv ?? '—') . ($ovca->torRel ? ' / ' . $ovca->torRel->naziv : '') . '.',
        ];
    }

    private function akcijaTezina(Ovca $ovca, array $p, Request $r): array
    {
        $zapis = MjerenjeTeZine::create([
            'id_ovca'  => $ovca->cips,
            'datum'    => $p['datum'],
            'tezina'   => $p['tezina'],
            'napomena' => $p['napomena'] ?? null,
        ]);

        $poruka = $ovca->cips . ' — ' . rtrim(rtrim(number_format((float) $p['tezina'], 2, ',', ''), '0'), ',') . ' kg.';

        $prethodno = MjerenjeTeZine::where('id_ovca', $ovca->cips)
            ->where('id', '!=', $zapis->id)
            ->where('datum', '<', $p['datum'])
            ->orderByDesc('datum')
            ->first();
        if ($prethodno) {
            $dana = $prethodno->datum->diffInDays($zapis->datum);
            if ($dana > 0) {
                $gDan = round(($zapis->tezina - $prethodno->tezina) * 1000 / $dana);
                $poruka .= " Prirast: {$gDan} g/dan.";
            }
        }

        return [
            'skeniranje' => $this->zapisi('tezina', $ovca, $r, $p, [], 'mjerenja_tezine', $zapis->id),
            'poruka'     => $poruka,
        ];
    }

    private function akcijaParenje(Ovca $ovca, array $p, Request $r): array
    {
        $postoji = Parenje::where('id_ovca', $ovca->cips)->whereDate('datum_parenja', $p['datum'])->exists();
        if ($postoji) {
            return ['status' => 'info', 'poruka' => $ovca->cips . ' već ima parenje tog dana.'];
        }

        $prije  = ['status' => $ovca->status];
        $zapis  = Parenje::create([
            'id_ovca'       => $ovca->cips,
            'datum_parenja' => $p['datum'],
            'napomena'      => $p['napomena'] ?? null,
        ]);

        $statusParenje = Status::where('naziv', 'Parenje')->first();
        if ($statusParenje) {
            $ovca->update(['status' => $statusParenje->id_status]);
        }

        return [
            'skeniranje' => $this->zapisi('parenje', $ovca, $r, $p, $prije, 'parenja', $zapis->id),
            'poruka'     => $ovca->cips . ' — parenje evidentirano.',
        ];
    }

    // ── Pomoćne ────────────────────────────────────────────────────────────

    private function pravila(string $akcija): array
    {
        $datum = ['datum' => 'required|date|before_or_equal:today'];

        return match ($akcija) {
            'popis' => [
                'stala' => 'nullable|integer|exists:stala,id_stala',
                'tor'   => 'nullable|integer|exists:tor,id_tor',
            ],
            'lijek' => $datum + [
                'id_lijek' => 'required|integer|exists:lijekovi,id_lijek',
                'doza'     => 'nullable|string|max:255',
                'napomena' => 'nullable|string|max:255',
            ],
            'premjestanje' => $datum + [
                'stala'    => 'required|integer|exists:stala,id_stala',
                'tor'      => ['nullable', 'integer', Rule::exists('tor', 'id_tor')->where('id_stala', request('stala'))],
                'napomena' => 'nullable|string|max:255',
            ],
            'tezina' => $datum + [
                'tezina'   => 'nullable|numeric|min:0.1|max:300',
                'napomena' => 'nullable|string|max:255',
            ],
            'parenje' => $datum + [
                'napomena' => 'nullable|string|max:500',
            ],
            default => [],
        };
    }

    private function zapisi(string $akcija, Ovca $ovca, Request $r, array $p, array $prije = [], ?string $tabela = null, $refId = null): Skeniranje
    {
        unset($p['kod'], $p['cips'], $p['potvrdi']);

        return Skeniranje::create([
            'user_id'    => Auth::id(),
            'akcija'     => $akcija,
            'id_ovca'    => $ovca->cips,
            'kod'        => $r->input('kod'),
            'podaci'     => ['parametri' => $p, 'prije' => $prije],
            'ref_tabela' => $tabela,
            'ref_id'     => $refId,
        ]);
    }

    private function upozorenja(Ovca $ovca): array
    {
        if (!$ovca->jeUStadu()) {
            return [];
        }

        return $ovca->aktivneKarence()->map(fn ($k) =>
            'Karenca (' . $k->vrsta . ') do ' . $k->karenca_do->format('d.m.Y') . ' — ' . $k->lijek . '.'
        )->values()->all();
    }

    private function progres($upit): array
    {
        $ukupno    = (clone $upit)->count();
        $skenirano = (clone $upit)->where('chekiraj', 1)->count();

        return ['ukupno' => $ukupno, 'skenirano' => $skenirano];
    }

    private function smije(string $uloga): bool
    {
        $u = Auth::user();

        return match ($uloga) {
            'admin'  => $u->isAdmin(),
            'farmer' => $u->isFarmer(),
            default  => true,
        };
    }

    private function json(string $status, string $poruka, array $data = [], int $http = 200)
    {
        return response()->json(['status' => $status, 'poruka' => $poruka] + $data, $http);
    }
}
