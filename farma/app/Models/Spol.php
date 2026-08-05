<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Spol extends Model
{
    protected $table = 'spol';
    protected $primaryKey = 'id_spol';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'spol', 'id_spol');
    }
}
