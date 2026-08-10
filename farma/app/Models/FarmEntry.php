<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmEntry extends Model
{
    protected $fillable = [
        'entry_date',
        'staja',
        'status_id',
        'status_naziv',
        'status_kod',
        'id_as_a_calve',
        'gender',
        'zadnjih_5_brojeva_id',
        'reg_name',
        'fathers_id',
        'mothers_id',
        'napomena',
        'entered_by',
        'source',
        'telegram_chat_id',
        'telegram_message_id',
        'confirmation_status',
        'exported',
        'exported_at',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'exported' => 'boolean',
        'exported_at' => 'datetime',
    ];

    public function scopePending($query)
    {
        return $query->where('confirmation_status', 'pending');
    }

    public function scopeConfirmedForDate($query, $date)
    {
        return $query->where('confirmation_status', 'confirmed')
            ->whereDate('entry_date', $date);
    }

    public function scopeNotExported($query)
    {
        return $query->where('exported', false);
    }
}