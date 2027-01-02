<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];
    protected $hidden   = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /** Uloge: naziv i šta smiju (forma i opis na stranici Korisnici). */
    public const ULOGE = [
        'worker' => ['Radnik', 'Štala (unos janjadi i uginuća, pravi brojevi), pretraga i karton ovce, davanje lijeka, RFID markice, registracija janjeta.'],
        'farmer' => ['Farmer', 'Sve kao radnik, i Pregled, Janjad, Uginuća, Hrana i Izvještaji, izmjena podataka, premještanje, težine, parenja, janjenja, popis i izlazak iz stada.'],
        'admin'  => ['Administrator', 'Sve kao farmer, i lista Ovce s brzim izmjenama, reset popisa, parenja i vakcinacije, lijekovi, štale i torovi, korisnici.'],
    ];

    public function getUlogaNazivAttribute(): string
    {
        return self::ULOGE[$this->role][0] ?? (string) $this->role;
    }

    // Uloge: admin, farmer, worker
    public function isAdmin():  bool { return $this->role === 'admin'; }
    public function isFarmer(): bool { return in_array($this->role, ['admin', 'farmer']); }
    public function isWorker(): bool { return true; } // svi korisnici imaju radničke privilegije
}

