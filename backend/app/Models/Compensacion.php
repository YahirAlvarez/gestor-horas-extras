<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compensacion extends Model
{
    use HasFactory;

    protected $table = 'compensaciones';

    protected $fillable = [
        'user_id',
        'fecha_solicitud',
        'fecha_compensacion',
        'horas_solicitadas',
        'tipo',
        'estatus'
    ];

    protected $casts = [
        'fecha_solicitud' => 'date',
        'fecha_compensacion' => 'date',
        'horas_solicitadas' => 'decimal:2'
    ];

    // Relación con el usuario que solicita
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relación con aprobaciones
    public function aprobaciones()
    {
        return $this->hasMany(AprobacionCompensacion::class, 'compensacion_id');
    }

    // Relación con las horas extras utilizadas
    public function horasExtras()
    {
        return $this->belongsToMany(HoraExtra::class, 'compensacion_hora_extra')
                    ->withPivot('horas_utilizadas')
                    ->withTimestamps();
    }

    // Obtener último aprobador
    public function ultimoAprobador()
    {
        return $this->aprobaciones()->latest()->first()?->aprobador;
    }

    // Scope para compensaciones pendientes (para supervisor)
    public function scopePendientesSupervisor($query)
    {
        return $query->where('estatus', 'pendiente')
                     ->whereHas('usuario', function($q) {
                         $q->where('rol', '!=', 'Director');
                     });
    }

    // Scope para compensaciones pendientes director
    public function scopePendientesDirector($query)
    {
        return $query->whereIn('estatus', ['aprobado_supervisor', 'pendiente_director']);
    }

    // Scope para compensaciones del usuario
    public function scopeDelUsuario($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Método para verificar si puede ser aprobada por supervisor
    public function puedeAprobarSupervisor($userId)
    {
        if ($this->usuario->id === $userId) return false;
        if ($this->usuario->rol === 'Director') return false;
        return $this->estatus == 'pendiente';
    }

    // Método para verificar si puede ser aprobada por director
    public function puedeAprobarDirector()
    {
        return in_array($this->estatus, ['aprobado_supervisor', 'pendiente_director', 'pendiente']);
    }

    // Método para calcular total de horas compensadas por usuario
    public static function totalHorasCompensadas($userId)
    {
        return self::where('user_id', $userId)
                   ->where('estatus', 'aprobado')
                   ->sum('horas_solicitadas');
    }

    // Método para obtener horas disponibles para compensación
    public static function horasDisponiblesParaCompensacion($userId)
    {
        // Horas extras aprobadas
        $horasAprobadas = HoraExtra::where('user_id', $userId)
            ->where('estatus', 'Aprobado')
            ->sum('total_horas');

        // Horas ya compensadas (aprobadas y utilizadas)
        $horasCompensadas = self::where('user_id', $userId)
            ->whereIn('estatus', ['aprobado', 'utilizado'])
            ->sum('horas_solicitadas');

        return max(0, $horasAprobadas - $horasCompensadas);
    }
}