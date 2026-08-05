<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grupa extends Model
{
    protected $table = 'grupa';
    protected $primaryKey = 'id_grupa';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];
}
