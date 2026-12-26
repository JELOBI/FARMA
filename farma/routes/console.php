<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dnevni CSV izvještaj — šalje se emailom svake večeri u 20:00
Schedule::command('farma:daily-csv --no-send')->dailyAt(config('farma.dnevni_izvjestaj_u', '20:00'));
