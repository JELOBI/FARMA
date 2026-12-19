<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jedan zapis iz režima skeniranja (štala): koja akcija je urađena na kojoj
 * ovci, sa podacima potrebnim da se akcija poništi.
 */
class Skeniranje extends Model
{
    protected $table = 'skeniranja';

    protected $fillable = [
        'user_id', 'akcija', 'id_ovca', 'kod', 'podaci',
        'ref_tabela', 'ref_id', 'ponisteno_at',
    ];

    protected $casts = [
        'podaci'       => 'array',
        'ponisteno_at' => 'datetime',
    ];

    public function ovca()
    {
        return $this->belongsTo(Ovca::class, 'id_ovca', 'cips');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
