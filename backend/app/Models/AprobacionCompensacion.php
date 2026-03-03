<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AprobacionCompensacion extends Model
{
    use HasFactory;

    protected $table = 'aprobaciones_compensaciones';

    protected $fillable = [
        'compensacion_id',
        'aprobador_id',
        'rol_aprobador',
        'comentario'
    ];

    // Relación con la compensación
    public function compensacion()
    {
        return $this->belongsTo(Compensacion::class);
    }

    // Relación con el aprobador (usuario)
    public function aprobador()
    {
        return $this->belongsTo(User::class, 'aprobador_id');
    }
}