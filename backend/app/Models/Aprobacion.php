<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aprobacion extends Model
{
    use HasFactory;

    protected $table = 'aprobaciones';
    
    protected $fillable = [
        'hora_extra_id',
        'aprobador_id',
        'rol_aprobador',
        'comentario'
    ];

    protected $casts = [
        'fecha_aprobacion' => 'datetime',
    ];

    // Relación con hora extra
    public function horaExtra()
    {
        return $this->belongsTo(HoraExtra::class, 'hora_extra_id');
    }

    // Relación con aprobador
    public function aprobador()
    {
        return $this->belongsTo(User::class, 'aprobador_id');
    }
}