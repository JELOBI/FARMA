<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

/** Uputstva za korisnike: prikazuje UPUTSTVO-*.md fajlove iz korijena repozitorija. */
class UputstvoController extends Controller
{
    public function stala()
    {
        return $this->prikazi('UPUTSTVO-STALA-JANJAD.md', 'Štala', route('stala.index'));
    }

    public function hrana()
    {
        return $this->prikazi('UPUTSTVO-HRANA.md', 'Hrana', route('hrana.index'), route('hrana.uputstvo.pdf'));
    }

    public function hranaPdf()
    {
        return response()->download($this->fajl('UPUTSTVO-HRANA.pdf'), 'Uputstvo-Hrana.pdf');
    }

    private function prikazi(string $ime, string $modul, string $nazad, ?string $pdf = null)
    {
        $tekst = Str::markdown(file_get_contents($this->fajl($ime)), ['html_input' => 'escape']);

        return view('uputstvo', compact('tekst', 'modul', 'nazad', 'pdf'));
    }

    private function fajl(string $ime): string
    {
        $putanja = base_path('../' . $ime);
        abort_unless(is_file($putanja), 404);

        return $putanja;
    }
}
