<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dnevni CSV izvještaj — šalje se vlasniku svake večeri u 20:00
Schedule::command('farma:daily-csv')->dailyAt('20:00');
