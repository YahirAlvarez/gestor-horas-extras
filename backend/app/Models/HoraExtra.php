<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoraExtra extends Model
{
    use HasFactory;

    protected $table = 'horas_extras';

    protected $fillable = [
        'user_id',
        'fecha',
        'fecha_fin',
        'hora_inicio',
        'hora_fin',
        'total_horas',
        'horas_reales',
        'titulo_actividad',
        'descripcion_actividad',
        'evidencia_ruta',
        'estatus'
    ];

    protected $casts = [
        'fecha' => 'date',
        'total_horas' => 'decimal:2',
    ];

    // Relación con usuario
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relación con aprobaciones
    public function aprobaciones()
    {
        return $this->hasMany(Aprobacion::class, 'hora_extra_id');
    }

    // Scope para actividades del usuario
    public function scopeDelUsuario($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Scope para pendientes
    public function scopePendientes($query)
    {
        return $query->where('estatus', 'Pendiente');
    }

    // Scope para aprobadas por supervisor
    public function scopeAprobadasSupervisor($query)
    {
        return $query->where('estatus', 'Aprobado Supervisor');
    }

    // Scope para aprobadas finales
    public function scopeAprobadas($query)
    {
        return $query->where('estatus', 'Aprobado');
    }

    // Scope para rechazadas
    public function scopeRechazadas($query)
    {
        return $query->where('estatus', 'Rechazado');
    }

    // Método para obtener la URL de la evidencia
    public function getEvidenciaUrlAttribute()
    {
        if (!$this->evidencia_ruta) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::url($this->evidencia_ruta);
    }

    // Método para verificar si puede ser aprobada por supervisor
    public function puedeAprobarSupervisor($userId)
    {
        return $this->user_id != $userId && $this->estatus == 'Pendiente';
    }

    // Método para verificar si puede ser aprobada por director
    public function puedeAprobarDirector()
    {
        return $this->estatus == 'Aprobado Supervisor' || $this->estatus == 'Pendiente';
    }

    // Método para obtener el siguiente paso de aprobación
    public function getSiguienteAprobacionAttribute()
    {
        switch ($this->estatus) {
            case 'Pendiente':
                return 'Supervisor';
            case 'Aprobado Supervisor':
                return 'Director';
            case 'Aprobado':
                return 'Completado';
            case 'Rechazado':
                return 'Finalizado';
            default:
                return 'Pendiente';
        }
    }

    public function liberaciones()
    {
        return $this->hasMany(HoraExtraLiberada::class, 'hora_extra_id');
    }

    // Relación con compensaciones (si la necesitas)
    public function compensaciones()
    {
        return $this->belongsToMany(Compensacion::class, 'compensacion_hora_extra', 'hora_extra_id', 'compensacion_id')
            ->withPivot('horas_utilizadas')
            ->withTimestamps();
    }
}
