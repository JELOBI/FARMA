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
];
