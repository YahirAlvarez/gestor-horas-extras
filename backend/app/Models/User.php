<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nombre',
        'correo',
        'password',
        'rol'
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getEmailAttribute()
    {
        return $this->correo;
    }

    public function getAuthIdentifierName()
    {
        return 'correo';
    }

    public function horasExtras()
    {
        return $this->hasMany(HoraExtra::class, 'user_id');
    }

    public function aprobaciones()
    {
        return $this->hasMany(Aprobacion::class, 'aprobador_id');
    }
}