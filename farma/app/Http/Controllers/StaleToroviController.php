<?php

namespace App\Http\Controllers;

use App\Models\Ovca;
use App\Models\Premjestanje;
use App\Models\Stala;
use App\Models\Tor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin: štale i torovi u njima (dodavanje, preimenovanje, brisanje).
 * Brisanje je dozvoljeno samo kad u štali/toru nema ovaca ni historije premještanja.
 */
class StaleToroviController extends Controller
{
    public function index()
    {
        $uStadu = fn ($q) => $q->uStadu();

        $stale = Stala::withCount(['ovce as u_stadu' => $uStadu, 'ovce as sve_ovce'])
            ->with(['torovi' => fn ($q) => $q->withCount(['ovce as u_stadu' => $uStadu, 'ovce as sve_ovce'])->redom()])
            ->orderBy('id_stala')
            ->get();

        // Ovce u štali bez tora (ili sa torom iz druge štale) — da admin vidi šta treba srediti
        $bezTora = Ovca::uStadu()
            ->whereNotNull('stala')
            ->where(function ($q) {
                $q->whereNull('tor')
                  ->orWhereNotExists(fn ($s) => $s->selectRaw('1')->from('tor')
                      ->whereColumn('tor.id_tor', 'ovca_new.tor')
                      ->whereColumn('tor.id_stala', 'ovca_new.stala'));
            })
            ->selectRaw('stala, COUNT(*) as broj')
            ->groupBy('stala')
            ->pluck('broj', 'stala');

        return view('admin.stale', compact('stale', 'bezTora'));
    }

    // ── Štale ─────────────────────────────────────────────────────────────

    public function kreirajStalu(Request $request)
    {
        $podaci = $request->validate([
            'naziv' => ['required', 'string', 'max:255', 'unique:stala,naziv'],
            'opis'  => ['nullable', 'string', 'max:255'],
        ], ['naziv.unique' => 'Štala sa tim nazivom već postoji.']);

        $stala = Stala::create($podaci);

        return redirect()->to(route('admin.stale') . '#stala-' . $stala->id_stala)
            ->with('success', 'Štala "' . $stala->naziv . '" je dodana. Dodajte joj torove.');
    }

    public function azurirajStalu(Request $request, int $id)
    {
        $stala  = Stala::findOrFail($id);
        $podaci = $request->validate([
            'naziv' => ['required', 'string', 'max:255', Rule::unique('stala', 'naziv')->ignore($stala->id_stala, 'id_stala')],
            'opis'  => ['nullable', 'string', 'max:255'],
        ], ['naziv.unique' => 'Štala sa tim nazivom već postoji.']);

        $stala->update($podaci);

        return redirect()->route('admin.stale')->with('success', 'Štala "' . $stala->naziv . '" je sačuvana.');
    }

    public function obrisiStalu(int $id)
    {
        $stala = Stala::withCount(['torovi', 'ovce'])->findOrFail($id);

        if ($stala->torovi_count) {
            return back()->with('error', 'Štala "' . $stala->naziv . '" ima torove — prvo obrišite torove.');
        }
        if ($stala->ovce_count || Premjestanje::where('stara_stala', $id)->orWhere('nova_stala', $id)->exists()) {
            return back()->with('error', 'Štala "' . $stala->naziv . '" ima ovce ili historiju premještanja — ne može se obrisati. Možete je preimenovati.');
        }

        $stala->delete();

        return redirect()->route('admin.stale')->with('warning', 'Štala "' . $stala->naziv . '" je obrisana.');
    }

    // ── Torovi ────────────────────────────────────────────────────────────

    public function kreirajTor(Request $request, int $idStala)
    {
        $stala  = Stala::findOrFail($idStala);
        $podaci = $this->validirajTor($request, $stala->id_stala);

        $tor = $stala->torovi()->create($podaci);

        return redirect()->to(route('admin.stale') . '#stala-' . $stala->id_stala)
            ->with('success', $tor->naziv . ' je dodan u ' . $stala->naziv . '.');
    }

    public function azurirajTor(Request $request, int $id)
    {
        $tor    = Tor::with('stala')->findOrFail($id);
        $podaci = $this->validirajTor($request, $tor->id_stala, $tor->id_tor);

        $tor->update($podaci);

        return redirect()->to(route('admin.stale') . '#stala-' . $tor->id_stala)
            ->with('success', $tor->naziv . ' (' . ($tor->stala->naziv ?? '') . ') je sačuvan.');
    }

    public function obrisiTor(int $id)
    {
        $tor = Tor::with('stala')->withCount('ovce')->findOrFail($id);

        if ($tor->ovce_count || Premjestanje::where('stari_tor', $id)->orWhere('novi_tor', $id)->exists()) {
            return back()->with('error', $tor->naziv . ' ima ovce ili historiju premještanja — ne može se obrisati. Možete ga preimenovati.');
        }

        $tor->delete();

        return redirect()->to(route('admin.stale') . '#stala-' . $tor->id_stala)
            ->with('warning', $tor->naziv . ' (' . ($tor->stala->naziv ?? '') . ') je obrisan.');
    }

    private function validirajTor(Request $request, int $idStala, ?int $ignorisi = null): array
    {
        return $request->validate([
            'naziv' => ['required', 'string', 'max:255',
                Rule::unique('tor', 'naziv')->where('id_stala', $idStala)->ignore($ignorisi, 'id_tor')],
            'opis'  => ['nullable', 'string', 'max:255'],
        ], ['naziv.unique' => 'U ovoj štali već postoji tor sa tim nazivom.']);
    }
}
