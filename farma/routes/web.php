<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OvcaController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FarmEntryFormController;
use App\Http\Controllers\TelegramWebhookController;

// ── Telegram Webhook (bez CSRF-a — autentikacija se vrši secret tokenom u headeru) ──
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])
    ->name('telegram.webhook');

// ── Autentikacija ──────────────────────────────────────────────────────────
Route::get('/login',  [AuthController::class, 'loginForma'])->name('login');
Route::post('/login', [AuthController::class, 'loginSnimi'])->name('login.snimi');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Web unos farme ────────────────────────────────────────────────────────
Route::get('/unos-farme', [FarmEntryFormController::class, 'create'])->name('farm.entry.form');
Route::post('/unos-farme', [FarmEntryFormController::class, 'store'])->name('farm.entry.store');

// ── AJAX (bez auth — potrebno za autocomplete na formama) ──────────────────
Route::get('/api/ovce/autocomplete',    [OvcaController::class, 'autocomplete'])->name('ovca.autocomplete');
Route::get('/api/ovce/privremeni-cips', [OvcaController::class, 'generirajPrivremeniCips'])->name('ovca.privremeni.cips');

// ── Zaštićene rute (worker+) ───────────────────────────────────────────────
Route::middleware(['role:worker'])->group(function () {

    // Početna - pretraga po CIPS-u
    Route::get('/', [OvcaController::class, 'index'])->name('home');
    Route::post('/pretrazi', [OvcaController::class, 'pretrazi'])->name('ovca.pretrazi');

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

    // Proglašavanje uginulom
    Route::post('/ovca/{cips}/uginula', [OvcaController::class, 'proglasisUginulom'])->name('ovca.uginula');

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
    Route::get('/',            [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/ovce',        [AdminController::class, 'ovce'])->name('ovce');
    Route::get('/parenja',     [AdminController::class, 'parenja'])->name('parenja');
    Route::post('/ovca/{cips}/inline-update', [AdminController::class, 'inlineUpdate'])->name('ovca.inline.update');
    Route::post('/ovce/bulk-update', [AdminController::class, 'bulkUpdate'])->name('ovce.bulk.update');
    Route::post('/ovce/bulk-parenje', [AdminController::class, 'bulkDodajParenje'])->name('ovce.bulk.parenje');
    Route::post('/ovce/bulk-potvrdi-naparenu', [AdminController::class, 'bulkPotvrdiNaparenu'])->name('ovce.bulk.potvrdi.naparenu');
    Route::get('/vakcinacije', [AdminController::class, 'vakcinacije'])->name('vakcinacije');
    Route::get('/popis',       [AdminController::class, 'popis'])->name('popis');
    Route::post('/popis/reset',[AdminController::class, 'resetPopis'])->name('popis.reset');
    Route::get('/korisnici',   [AdminController::class, 'korisnici'])->name('korisnici');
    Route::post('/korisnici',  [AdminController::class, 'kreirajKorisnika'])->name('korisnici.kreiraj');
    Route::put('/korisnici/{id}', [AdminController::class, 'azurirajKorisnika'])->name('korisnici.azuriraj');
});

