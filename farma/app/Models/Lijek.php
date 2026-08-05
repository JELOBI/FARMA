<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lijek extends Model
{
    protected $table = 'lijekovi';
    protected $primaryKey = 'id_lijek';
    public $timestamps = false;
    public $incrementing = true;

    protected $fillable = ['naziv', 'opis', 'interval_dana'];
}
