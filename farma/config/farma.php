<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dnevni CSV izvještaj — primaoci
    |--------------------------------------------------------------------------
    | Jedan ili više emailova odvojenih zarezom. Čita se ovdje (a ne direktno
    | env() u komandi) jer nakon `php artisan config:cache` env() vraća null.
    */
    'daily_csv_email' => env('DAILY_CSV_EMAIL', ''),

    // Vrijeme slanja. Izvještaj obuhvata 24 sata do tog vremena.
    'dnevni_izvjestaj_u' => '20:00',

    /*
    |--------------------------------------------------------------------------
    | Trajanje gravidnosti ovce (dana)
    |--------------------------------------------------------------------------
    | Koristi se za izvještaj "Očekivana janjenja" (datum parenja + N dana).
    */
    'gestacija_dana' => (int) env('FARMA_GESTACIJA_DANA', 150),

    /*
    |--------------------------------------------------------------------------
    | Janjenje — tolerancija u danima
    |--------------------------------------------------------------------------
    | Janjad iste majke rođena unutar ovoliko dana smatraju se istim janjenjem
    | (blizanci/trojke), pa se broj janjenja majke ne povećava dvaput.
    */
    'janjenje_tolerancija_dana' => 3,

    /*
    |--------------------------------------------------------------------------
    | Starosne kategorije (mjeseci) za izvještaj "Stanje stada"
    |--------------------------------------------------------------------------
    */
    'kategorija_janje_do_mjeseci'    => 6,
    'kategorija_sileze_do_mjeseci'   => 12,

    /*
    |--------------------------------------------------------------------------
    | Režim skeniranja — koliko sati unazad se skeniranje može poništiti
    |--------------------------------------------------------------------------
    */
    'skeniranje_ponisti_sati' => 24,

    /*
    |--------------------------------------------------------------------------
    | Unos iz štale (novo janje, uginuće)
    |--------------------------------------------------------------------------
    | Koliko sati radnik može sam poništiti svoj unos, koliko dana unazad smije
    | upisati datum, i boje markica koje se nude (naziv => boja dugmeta).
    */
    'stala_ponisti_sati'  => 24,
    'stala_max_janjadi'   => 6,
    'stala_unazad_dana'   => 60,
    'boje_markica' => [
        'CRVENA'      => '#c62828',
        'ŽUTA'        => '#f2c230',
        'PLAVA'       => '#1e5fbf',
        'ZELENA'      => '#2f9a55',
        'BIJELA'      => '#ffffff',
        'NARANDŽASTA' => '#ef7d22',
    ],

    /*
    |--------------------------------------------------------------------------
    | Hrana — dan od kojeg se vodi evidencija
    |--------------------------------------------------------------------------
    | Početno stanje se knjiži na ovaj dan, a raniji datumi se ne mogu unijeti.
    */
    'hrana_pocetak' => '2027-01-01',

    /*
    |--------------------------------------------------------------------------
    | Čitanje broja sa markice pomoću AI (Claude)
    |--------------------------------------------------------------------------
    | Uključeno samo ako je ANTHROPIC_API_KEY postavljen u .env. Slika se šalje
    | Anthropicu na čitanje i ne čuva se na serveru. Dnevni limit štiti od
    | neočekivanog troška (svako čitanje košta djelić centa).
    */
    'ai_kljuc'           => env('ANTHROPIC_API_KEY'),
    'ai_model'           => env('FARMA_AI_MODEL', 'claude-haiku-5-5'),
    'ai_dnevni_limit'    => (int) env('FARMA_AI_DNEVNI_LIMIT', 500),
    'ai_timeout_sekundi' => 20,
];
