<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stala extends Model
{
    protected $table = 'stala';
    protected $primaryKey = 'id_stala';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];

    public function torovi()
    {
        return $this->hasMany(Tor::class, 'id_stala', 'id_stala');
    }

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'stala', 'id_stala');
    }
}
