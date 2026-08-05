<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Porijeklo extends Model
{
    protected $table = 'porijeklo';
    protected $primaryKey = 'id_porijeklo';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis'];
}
