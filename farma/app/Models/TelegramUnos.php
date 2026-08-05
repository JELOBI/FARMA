<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramUnos extends Model
{
    protected $table = 'telegram_unosi';

    protected $fillable = [
        'datum',
        'staja',
        'status_id',
        'status_naziv',
        'id_as_a_calve',
        'reg_name',
        'zadnjih_5_id',
        'gender',
        'fathers_id',
        'napomena',
        'telegram_user',
        'telegram_chat_id',
    ];

    protected $casts = [
        'datum' => 'date',
    ];
}
