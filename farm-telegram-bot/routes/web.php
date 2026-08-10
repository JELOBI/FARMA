<?php

use App\Http\Controllers\FarmEntryFormController;
use Illuminate\Support\Facades\Route;

// Dodaj ove dvije linije u postojeći routes/web.php
Route::get('/unos-farme', [FarmEntryFormController::class, 'create'])->name('farm.entry.form');
Route::post('/unos-farme', [FarmEntryFormController::class, 'store'])->name('farm.entry.store');
