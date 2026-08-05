<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vrsta extends Model
{
    protected $table = 'vrsta';
    protected $primaryKey = 'id_vrsta';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'vrsta', 'id_vrsta');
    }
}
