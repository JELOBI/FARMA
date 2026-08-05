<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $table = 'status';
    protected $primaryKey = 'id_status';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];

    public function ovce()
    {
        return $this->hasMany(Ovca::class, 'status', 'id_status');
    }
}
