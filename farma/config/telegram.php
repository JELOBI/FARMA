<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Token
    |--------------------------------------------------------------------------
    | Dobiveni od @BotFather na Telegramu.
    | Primjer: 123456789:ABCdefGhIJKlmNoPQRsTUVwxyZ
    */
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Webhook Secret
    |--------------------------------------------------------------------------
    | Nasumičan string koji se postavlja pri registraciji webhoka (setWebhook).
    | Telegram šalje ovaj token u X-Telegram-Bot-Api-Secret-Token headeru.
    | Može sadržavati samo A-Z, a-z, 0-9, _ i - (1–256 znakova).
    */
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Owner Chat ID
    |--------------------------------------------------------------------------
    | Telegram chat_id vlasnika farme — na ovaj ID se šalje dnevni CSV.
    | Pokrenite @userinfobot u Telegramu da dobijete vlastiti ID.
    */
    'owner_chat_id' => env('TELEGRAM_OWNER_CHAT_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Dozvoljeni korisnici
    |--------------------------------------------------------------------------
    | Lista Telegram user_id-a koji smiju koristiti bota.
    | Prazna lista = neograničen pristup (ne preporučuje se za produkciju).
    | Primjer: [123456789, 987654321]
    */
    'dozvoljeni_korisnici' => array_filter(
        array_map('intval', explode(',', env('TELEGRAM_DOZVOLJENI_KORISNICI', '')))
    ),

    /*
    |--------------------------------------------------------------------------
    | Statusi i skraćenice
    |--------------------------------------------------------------------------
    | id       = ID statusa iz tabele u softveru
    | naziv    = Puni naziv za CSV i prikaz
    | krat     = Skraćenica za Telegram komande
    | treba_otac = Da li se unosi Fathers_ID za ovaj status
    | je_janje   = Da li se unosi interni broj + boja (novi unos janjeta)
    */
    'statusi' => [
        6  => ['naziv' => 'Janje',        'krat' => 'JANJE',   'treba_otac' => false, 'je_janje' => true],
        7  => ['naziv' => 'Naparene',     'krat' => 'NAP',     'treba_otac' => true,  'je_janje' => false],
        8  => ['naziv' => 'Plan parenja', 'krat' => 'PLAN',    'treba_otac' => true,  'je_janje' => false],
        9  => ['naziv' => 'Škart ovce',   'krat' => 'SKART',   'treba_otac' => false, 'je_janje' => false],
        10 => ['naziv' => '3mth-akike',   'krat' => 'AKIKE',   'treba_otac' => false, 'je_janje' => false],
        11 => ['naziv' => '3mth-meso',    'krat' => 'MESO',    'treba_otac' => false, 'je_janje' => false],
        12 => ['naziv' => '3mth-kurbani', 'krat' => 'KURBANI', 'treba_otac' => false, 'je_janje' => false],
        13 => ['naziv' => '3mth-rasplod', 'krat' => 'RASPLOD', 'treba_otac' => false, 'je_janje' => false],
    ],
];
