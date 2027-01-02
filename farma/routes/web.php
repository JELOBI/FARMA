<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OvcaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FarmEntryFormController;
use App\Http\Controllers\HranaController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\RfidController;
use App\Http\Controllers\SkeniranjeController;
use App\Http\Controllers\IzvjestajController;
use App\Http\Controllers\MarkicaController;
use App\Http\Controllers\StalaController;
use App\Http\Controllers\PregledController;
use App\Http\Controllers\StaleToroviController;
use App\Http\Controllers\UputstvoController;

// ── Telegram Webhook (bez CSRF-a — autentikacija se vrši secret tokenom u headeru) ──
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->name('telegram.webhook');

// ── Autentikacija ──────────────────────────────────────────────────────────
Route::get('/login',  [AuthController::class, 'loginForma'])->name('login');
Route::post('/login', [AuthController::class, 'loginSnimi'])
    ->middleware('throttle:10,1') // max 10 pokušaja u minuti po IP adresi
    ->name('login.snimi');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Zaštićene rute (worker+) ───────────────────────────────────────────────
Route::middleware(['role:worker'])->group(function () {

    // AJAX za autocomplete na formama (samo prijavljeni korisnici)
    Route::get('/api/ovce/autocomplete',    [OvcaController::class, 'autocomplete'])->name('ovca.autocomplete');
    Route::get('/api/ovce/privremeni-cips', [OvcaController::class, 'generirajPrivremeniCips'])->name('ovca.privremeni.cips');
    Route::get('/api/ovce/kandidati',       [RfidController::class, 'kandidati'])->name('ovca.kandidati');

    // Fotografija markice → AI čita broj (max 20 slika u minuti po korisniku)
    Route::post('/api/ovce/procitaj-markicu', [MarkicaController::class, 'procitaj'])
        ->middleware('throttle:20,1')
        ->name('ovca.markica.procitaj');

    // Skeniranje / brza pretraga (RFID, CIPS, zadnje cifre, interni broj)
    Route::get('/skeniraj', [OvcaController::class, 'skeniraj'])->name('ovca.skeniraj');

    // RFID markice: povezivanje sa ovcama
    Route::get('/rfid/povezi',     [RfidController::class, 'poveziForma'])->name('rfid.povezi.forma');
    Route::post('/rfid/povezi',    [RfidController::class, 'povezi'])->name('rfid.povezi');
    Route::get('/rfid/uparivanje', [RfidController::class, 'uparivanje'])->name('rfid.uparivanje');

    // Režim štale (skeniranje jedne ovce za drugom)
    Route::get('/skeniranje',               [SkeniranjeController::class, 'index'])->name('skeniranje.index');
    Route::post('/skeniranje/obradi',       [SkeniranjeController::class, 'obradi'])->name('skeniranje.obradi');
    Route::post('/skeniranje/{id}/ponisti', [SkeniranjeController::class, 'ponisti'])->whereNumber('id')->name('skeniranje.ponisti');

    // Početna: radnik → ekran štale, farmer/admin → pregled
    Route::get('/', [PregledController::class, 'pocetna'])->name('home');

    // Pretraga po CIPS-u / RFID / internom broju
    Route::get('/pretraga', [OvcaController::class, 'index'])->name('ovca.pretraga');

    // Ekran štale: novo janje, uginuće, moji unosi, pravi brojevi janjadi
    Route::prefix('stala')->name('stala.')->group(function () {
        Route::get('/',                 [StalaController::class, 'index'])->name('index');
        Route::get('/janje',            [StalaController::class, 'janjeForma'])->name('janje');
        Route::post('/janje',           [StalaController::class, 'janjeSnimi'])->name('janje.snimi');
        Route::get('/uginuce',          [StalaController::class, 'uginuceForma'])->name('uginuce');
        Route::post('/uginuce',         [StalaController::class, 'uginuceSnimi'])->name('uginuce.snimi');
        Route::post('/unos/{unos}/ponisti', [StalaController::class, 'ponisti'])->whereNumber('unos')->name('ponisti');
        Route::get('/pravi-brojevi',    [StalaController::class, 'praviBrojevi'])->name('pravi-brojevi');
        Route::post('/pravi-brojevi/{cips}', [StalaController::class, 'praviBrojSnimi'])->name('pravi-broj.snimi');
        Route::get('/uputstvo',         [UputstvoController::class, 'stala'])->name('uputstvo');
        Route::get('/api/janjad-majke', [StalaController::class, 'janjadMajke'])->name('api.janjad-majke');
    });
    Route::post('/pretrazi', [OvcaController::class, 'pretrazi'])->name('ovca.pretrazi');

    // Unos farme: unosi za dnevni izvještaj (CSV)
    Route::get('/unos-farme',  [FarmEntryFormController::class, 'create'])->name('farm.entry.form');
    Route::post('/unos-farme', [FarmEntryFormController::class, 'store'])->name('farm.entry.store');

    // Prikaz detalja ovce
    Route::get('/ovca/{cips}', [OvcaController::class, 'detalji'])->name('ovca.detalji');

    // PDF karton
    Route::get('/ovca/{cips}/karton', [OvcaController::class, 'kartonPdf'])->name('ovca.karton');

    // Davanje lijeka
    Route::post('/ovca/{cips}/lijek', [OvcaController::class, 'dajLijek'])->name('ovca.daj.lijek');

    // Registracija ovce / janjeta
    Route::get('/registruj/{cips}',  [OvcaController::class, 'registrujForma'])->name('ovca.registruj.forma');
    Route::post('/registruj',        [OvcaController::class, 'registrujSnimi'])->name('ovca.registruj.snimi');
    Route::get('/janje',             [OvcaController::class, 'janjeForma'])->name('ovca.janje.forma');
});

// ── Zaštićene rute (farmer+) ───────────────────────────────────────────────
Route::middleware(['role:farmer'])->group(function () {

    // Izmjena podataka o ovci
    Route::get('/ovca/{cips}/izmijeni',  [OvcaController::class, 'izmijeniForma'])->name('ovca.izmijeni.forma');
    Route::put('/ovca/{cips}/izmijeni',  [OvcaController::class, 'izmijeniSnimi'])->name('ovca.izmijeni.snimi');

    // Izlazak iz stada (uginuće, prodaja, klanje...) i poništavanje
    Route::post('/ovca/{cips}/izlazak',       [OvcaController::class, 'izlazakIzStada'])->name('ovca.izlazak');
    Route::post('/ovca/{cips}/vrati-u-stado', [OvcaController::class, 'vratiUStado'])->name('ovca.vrati');

    // Uklanjanje RFID markice sa ovce
    Route::post('/ovca/{cips}/rfid/ukloni', [RfidController::class, 'ukloni'])->name('ovca.rfid.ukloni');

    // Popis u režimu štale
    Route::get('/skeniranje/preostale',     [SkeniranjeController::class, 'preostale'])->name('skeniranje.preostale');
    Route::post('/skeniranje/popis-reset',  [SkeniranjeController::class, 'popisReset'])
        ->middleware('role:admin') // briše oznake popisa: samo administrator, uz saglasnost
        ->name('skeniranje.popis.reset');

    // Pregled: nova janjad i uginuća (24 sata / 7 dana / 30 dana / od–do)
    Route::get('/pregled',          [PregledController::class, 'index'])->name('pregled.index');
    Route::get('/pregled/janjad',   [PregledController::class, 'janjad'])->name('pregled.janjad');
    Route::get('/pregled/uginuca',  [PregledController::class, 'uginuca'])->name('pregled.uginuca');
    Route::get('/pregled/stado',    [PregledController::class, 'stado'])->name('pregled.stado');

    // Hrana: zaduženja, mješanja u mixerici, otpis, korekcija i šifarnik hraniva
    Route::prefix('hrana')->name('hrana.')->group(function () {
        Route::get('/',          [HranaController::class, 'index'])->name('index');
        Route::get('/mjesanje',  [HranaController::class, 'mjesanjeForma'])->name('mjesanje');
        Route::post('/mjesanje', [HranaController::class, 'mjesanjeSnimi'])->name('mjesanje.snimi');
        Route::post('/mjesanje/{mjesanje}/ponisti', [HranaController::class, 'mjesanjePonisti'])->whereNumber('mjesanje')->name('mjesanje.ponisti');
        Route::get('/unos/{tip}',    [HranaController::class, 'promjenaForma'])->whereIn('tip', ['nabavka', 'otpis'])->name('promjena');
        Route::post('/unos/{tip}',   [HranaController::class, 'promjenaSnimi'])->whereIn('tip', ['nabavka', 'otpis'])->name('promjena.snimi');
        Route::get('/stanje/{tip}',  [HranaController::class, 'stanjeForma'])->whereIn('tip', ['pocetno', 'popis'])->name('stanje');
        Route::post('/stanje/{tip}', [HranaController::class, 'stanjeSnimi'])->whereIn('tip', ['pocetno', 'popis'])->name('stanje.snimi');
        Route::post('/promjena/{promjena}/ponisti', [HranaController::class, 'promjenaPonisti'])->whereNumber('promjena')->name('promjena.ponisti');
        Route::get('/uputstvo',     [UputstvoController::class, 'hrana'])->name('uputstvo');
        Route::get('/uputstvo/pdf', [UputstvoController::class, 'hranaPdf'])->name('uputstvo.pdf');
        Route::get('/hraniva',              [HranaController::class, 'hraniva'])->name('hraniva');
        Route::post('/hraniva',             [HranaController::class, 'hranivoKreiraj'])->name('hraniva.kreiraj');
        Route::put('/hraniva/{hranivo}',    [HranaController::class, 'hranivoAzuriraj'])->whereNumber('hranivo')->name('hraniva.azuriraj');
        Route::delete('/hraniva/{hranivo}', [HranaController::class, 'hranivoObrisi'])->whereNumber('hranivo')->name('hraniva.obrisi');
    });

    // Izvještaji
    Route::prefix('izvjestaji')->name('izvjestaji.')->group(function () {
        Route::get('/',          [IzvjestajController::class, 'index'])->name('index');
        Route::get('/stanje',    [IzvjestajController::class, 'stanje'])->name('stanje');
        Route::get('/janjenja',  [IzvjestajController::class, 'janjenja'])->name('janjenja');
        Route::get('/ocekivana', [IzvjestajController::class, 'ocekivana'])->name('ocekivana');
        Route::get('/tretmani',  [IzvjestajController::class, 'tretmani'])->name('tretmani');
        Route::get('/izlasci',   [IzvjestajController::class, 'izlasci'])->name('izlasci');
        Route::get('/registar',  [IzvjestajController::class, 'registar'])->name('registar');
        Route::get('/prirast',   [IzvjestajController::class, 'prirast'])->name('prirast');
        Route::get('/hrana',     [IzvjestajController::class, 'hrana'])->name('hrana');
    });

    // Promjena CIPS-a
    Route::get('/ovca/{cips}/promijeni-cips',  [OvcaController::class, 'promijeniCipsForma'])->name('ovca.promijeni.cips.forma');
    Route::post('/ovca/{cips}/promijeni-cips', [OvcaController::class, 'promijeniCipsSnimi'])->name('ovca.promijeni.cips.snimi');

    // Težinska evidencija
    Route::post('/ovca/{cips}/tezina', [OvcaController::class, 'dodajTezinu'])->name('ovca.dodaj.tezinu');

    // Evidencija janjenja
    Route::post('/ovca/{cips}/janjenje', [OvcaController::class, 'dodajJanjenje'])->name('ovca.dodaj.janjenje');

    // Evidencija parenja i potvrda gravidnosti
    Route::post('/ovca/{cips}/parenje',                         [OvcaController::class, 'dodajParenje'])->name('ovca.dodaj.parenje');
    Route::post('/ovca/{cips}/parenje/{parenjeId}/potvrdi',     [OvcaController::class, 'potvrdiNaparenu'])->name('ovca.potvrdi.naparenu');

    // Premještanje
    Route::post('/ovca/{cips}/premjesti', [OvcaController::class, 'premjesti'])->name('ovca.premjesti');

    // Chekiraj (popis/inventura) — AJAX
    Route::post('/ovca/{cips}/chekiraj', [OvcaController::class, 'setChekiraj'])->name('ovca.chekiraj');
});

// ── Admin sekcija ──────────────────────────────────────────────────────────
Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard je zamijenjen Pregledom i izvještajem Stanje stada; stare adrese i dalje rade
    Route::get('/',            fn () => redirect()->route('pregled.index'));
    Route::get('/ovce',        [AdminController::class, 'ovce'])->name('ovce');
    Route::get('/parenja',     [AdminController::class, 'parenja'])->name('parenja');
    Route::post('/ovca/{cips}/inline-update', [AdminController::class, 'inlineUpdate'])->name('ovca.inline.update');
    Route::post('/ovce/bulk-update', [AdminController::class, 'bulkUpdate'])->name('ovce.bulk.update');
    Route::post('/ovce/bulk-parenje', [AdminController::class, 'bulkDodajParenje'])->name('ovce.bulk.parenje');
    Route::post('/ovce/bulk-potvrdi-naparenu', [AdminController::class, 'bulkPotvrdiNaparenu'])->name('ovce.bulk.potvrdi.naparenu');
    Route::get('/vakcinacije', [AdminController::class, 'vakcinacije'])->name('vakcinacije');
    // Popis je dio liste Ovce (prikazi "popis") i Režima štale
    Route::get('/popis',       fn () => redirect()->route('admin.ovce', array_filter(request()->only(['stala', 'tor']), 'is_string')));
    Route::get('/korisnici',   [AdminController::class, 'korisnici'])->name('korisnici');
    Route::post('/korisnici',  [AdminController::class, 'kreirajKorisnika'])->name('korisnici.kreiraj');
    Route::put('/korisnici/{id}', [AdminController::class, 'azurirajKorisnika'])->name('korisnici.azuriraj');
    Route::get('/stale',                 [StaleToroviController::class, 'index'])->name('stale');
    Route::post('/stale',                [StaleToroviController::class, 'kreirajStalu'])->name('stale.kreiraj');
    Route::put('/stale/{id}',            [StaleToroviController::class, 'azurirajStalu'])->whereNumber('id')->name('stale.azuriraj');
    Route::delete('/stale/{id}',         [StaleToroviController::class, 'obrisiStalu'])->whereNumber('id')->name('stale.obrisi');
    Route::post('/stale/{id}/torovi',    [StaleToroviController::class, 'kreirajTor'])->whereNumber('id')->name('torovi.kreiraj');
    Route::put('/torovi/{id}',           [StaleToroviController::class, 'azurirajTor'])->whereNumber('id')->name('torovi.azuriraj');
    Route::delete('/torovi/{id}',        [StaleToroviController::class, 'obrisiTor'])->whereNumber('id')->name('torovi.obrisi');
    Route::get('/lijekovi',       [AdminController::class, 'lijekovi'])->name('lijekovi');
    Route::post('/lijekovi',      [AdminController::class, 'kreirajLijek'])->name('lijekovi.kreiraj');
    Route::put('/lijekovi/{id}',  [AdminController::class, 'azurirajLijek'])->name('lijekovi.azuriraj');
});

