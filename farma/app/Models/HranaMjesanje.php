<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jedno punjenje mixerice; sastojci su promjene tipa "mjesanje". */
class HranaMjesanje extends Model
{
    protected $table = 'hrana_mjesanja';

    protected $fillable = ['kljuc', 'datum', 'stala', 'napomena', 'user_id', 'ponisteno_at'];

    protected $casts = ['datum' => 'date', 'ponisteno_at' => 'datetime'];

    public function sastojci()
    {
        return $this->hasMany(HranaPromjena::class, 'mjesanje_id')->orderBy('id');
    }

    public function stalaRel()
    {
        return $this->belongsTo(Stala::class, 'stala', 'id_stala');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAktivna($query)
    {
        return $query->whereNull('ponisteno_at');
    }
}
