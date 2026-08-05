<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Klasifikacija extends Model
{
    protected $table = 'klasifikacija';
    protected $primaryKey = 'id_klasifikacija';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'klasifikacija', 'id_klasifikacija');
    }
}
