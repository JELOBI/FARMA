<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tor extends Model
{
    protected $table = 'tor';
    protected $primaryKey = 'id_tor';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['id_stala', 'naziv', 'opis'];

    public function stala()
    {
        return $this->belongsTo(Stala::class, 'id_stala', 'id_stala');
    }

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'tor', 'id_tor');
    }
}
