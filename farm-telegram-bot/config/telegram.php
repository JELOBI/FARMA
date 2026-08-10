<?php

return [
    // Token dobijen od @BotFather kad kreiraš bota
    'bot_token' => env('TELEGRAM_BOT_TOKEN'),

    // Chat ID grupe u kojoj radnici šalju unose (dodaj bota u grupu, pa dobij ID - vidi README)
    // Ako ostane prazno, bot prihvata poruke iz bilo kojeg chata (nije preporučeno u produkciji)
    'allowed_chat_ids' => array_filter(explode(',', env('TELEGRAM_ALLOWED_CHAT_IDS', ''))),

    // Chat ID vlasnika farme kome se šalje dnevni CSV (može biti privatni chat sa botom)
    'owner_chat_id' => env('TELEGRAM_OWNER_CHAT_ID'),
];
