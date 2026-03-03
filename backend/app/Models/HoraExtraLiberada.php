<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoraExtraLiberada extends Model
{
    use HasFactory;
    protected $table = 'horas_extras_liberadas';

    protected $fillable = [
        'hora_extra_id',
        'usuario_id',
        'compensacion_id',
        'horas_liberadas',
        'es_parcial',
        'horas_utilizadas_originales', 
        'horas_disponibles_despues'
    ];

    protected $casts = [
        'es_parcial' => 'boolean',
        'horas_liberadas' => 'decimal:2',
        'horas_utilizadas_originales' => 'decimal:2',
        'horas_disponibles_despues' => 'decimal:2'
    ];

    public function horaExtra()
    {
        return $this->belongsTo(HoraExtra::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class);
    }

    public function compensacion()
    {
        return $this->belongsTo(Compensacion::class);
    }
}