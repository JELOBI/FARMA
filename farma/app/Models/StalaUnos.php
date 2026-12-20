<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jedan unos radnika iz štale: novo janje (jedno ili više iz istog janjenja)
 * ili uginuće. Čuva sve što je potrebno da se unos poništi.
 */
class StalaUnos extends Model
{
    protected $table = 'stala_unosi';

    protected $fillable = [
        'user_id', 'tip', 'datum', 'stala', 'majka_cips', 'majka_broj',
        'broj_zivih', 'broj_mrtvih', 'ovce', 'janjenje_id', 'podaci', 'opis', 'ponisteno_at',
    ];

    protected $casts = [
        'datum'        => 'date',
        'ovce'         => 'array',
        'podaci'       => 'array',
        'ponisteno_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAktivni($query)
    {
        return $query->whereNull('ponisteno_at');
    }

    /** Može li korisnik još poništiti ovaj unos (svoj, ili farmer bilo čiji, u roku). */
    public function mozePonistiti(?User $user): bool
    {
        if (!$user || $this->ponisteno_at) {
            return false;
        }

        $uRoku = $this->created_at
            && $this->created_at->gt(now()->subHours((int) config('farma.stala_ponisti_sati', 24)));

        return $uRoku && ((int) $this->user_id === (int) $user->id || $user->isFarmer());
    }
}
