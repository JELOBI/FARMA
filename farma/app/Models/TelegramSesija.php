<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramSesija extends Model
{
    protected $table = 'telegram_sesije';

    protected $fillable = [
        'telegram_user_id',
        'chat_id',
        'state',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];
}
