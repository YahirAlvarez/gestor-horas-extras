<?php

namespace App\Http\Controllers;

use App\Models\HoraExtra;
use App\Models\Aprobacion;
use App\Models\Compensacion;
use App\Models\AprobacionCompensacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AprobacionController extends Controller
{
    // Obtener pendientes para supervisor
    public function pendientesSupervisor(Request $request)
    {
        $user = $request->user();

        $pendientes = HoraExtra::with('usuario')
            ->where('estatus', 'Pendiente')
            ->where('user_id', '!=', $user->id)
            ->orderBy('fecha', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pendientes
        ]);
    }

    // Obtener pendientes para director
    public function pendientesDirector(Request $request)
    {
        $pendientes = HoraExtra::with(['usuario', 'aprobaciones'])
            ->where('estatus', 'Pendiente Director')
            ->orderBy('fecha', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pendientes
        ]);
    }

    // Obtener compensaciones pendientes para supervisor
    public function getCompensacionesPendientesSupervisor(Request $request)
    {
        try {
            $user = $request->user();

            // Verificar que el usuario es supervisor
            if ($user->rol !== 'Supervisor') {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado'
                ], 403);
            }

            // Obtener colaboradores bajo supervisión
            $colaboradoresIds = User::where('rol', '!=', 'Supervisor')
                ->where('rol', '!=', 'Director')
                ->where('id', '!=', $user->id)
                ->pluck('id');

            // Obtener compensaciones pendientes de sus colaboradores
            $compensaciones = Compensacion::with(['usuario', 'aprobaciones'])
                ->whereIn('user_id', $colaboradoresIds)
                ->where('estatus', 'pendiente')
                ->orderBy('fecha_solicitud', 'desc')
                ->get()
                ->map(function ($compensacion) {
                    return [
                        'id' => $compensacion->id,
                        'type' => 'compensacion',
                        'titulo' => 'Solicitud de Compensación',
                        'descripcion' => 'Compensación por horas extras',
                        'fecha' => $compensacion->fecha_solicitud,
                        'fecha_solicitud' => $compensacion->fecha_solicitud,
                        'fecha_compensacion' => $compensacion->fecha_compensacion,
                        'horas_solicitadas' => $compensacion->horas_solicitadas,
                        'tipo' => $compensacion->tipo,
                        'motivo' => $compensacion->motivo,
                        'estatus' => $compensacion->estatus,
                        'colaborador' => $compensacion->user->name,
                        'colaborador_id' => $compensacion->user_id,
                        'created_at' => $compensacion->created_at,
                        'aprobaciones' => $compensacion->aprobaciones,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $compensaciones
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar compensaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Obtener compensaciones pendientes para director
    public function getCompensacionesPendientesDirector(Request $request)
    {
        try {
            $user = $request->user();

            // Verificar que el usuario es director
            if ($user->rol !== 'Director') {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado'
                ], 403);
            }

            // Obtener compensaciones que requieren aprobación del director
            $compensaciones = Compensacion::with(['usuario', 'aprobaciones'])
                ->whereIn('estatus', ['aprobado_supervisor', 'pendiente_director'])
                ->orderBy('fecha_solicitud', 'desc')
                ->get()
                ->map(function ($compensacion) {
                    return [
                        'id' => $compensacion->id,
                        'type' => 'compensacion',
                        'titulo' => 'Solicitud de Compensación',
                        'descripcion' => 'Compensación por horas extras',
                        'fecha' => $compensacion->fecha_solicitud,
                        'fecha_solicitud' => $compensacion->fecha_solicitud,
                        'fecha_compensacion' => $compensacion->fecha_compensacion,
                        'horas_solicitadas' => $compensacion->horas_solicitadas,
                        'tipo' => $compensacion->tipo,
                        'motivo' => $compensacion->motivo,
                        'estatus' => $compensacion->estatus,
                        'colaborador' => $compensacion->user->name,
                        'colaborador_id' => $compensacion->user_id,
                        'created_at' => $compensacion->created_at,
                        'aprobaciones' => $compensacion->aprobaciones,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $compensaciones
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar compensaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Obtener historial para supervisor (actividades + compensaciones)
    public function getHistorialSupervisor(Request $request)
    {
        try {
            $user = $request->user();

            if ($user->rol !== 'Supervisor') {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado. Tu rol es: ' . $user->rol
                ], 403);
            }

            // Obtener IDs de colaboradores (excluyendo directores)
            $colaboradoresIds = User::where('rol', '!=', 'Director')
                ->pluck('id');

            // Asegurar que incluimos al supervisor actual
            if (!$colaboradoresIds->contains($user->id)) {
                $colaboradoresIds->push($user->id);
            }

            // Obtener actividades de TODOS los usuarios (incluyendo supervisor)
            $actividades = HoraExtra::with(['usuario', 'aprobaciones'])
                ->whereIn('user_id', $colaboradoresIds)
                ->orderBy('fecha', 'desc')
                ->get()
                ->map(function ($actividad) use ($user) {
                    // Marcar si es actividad del supervisor actual
                    $esMiActividad = $actividad->user_id === $user->id;

                    return [
                        'id' => $actividad->id,
                        'type' => 'actividad',
                        'titulo' => $actividad->titulo_actividad,
                        'descripcion_actividad' => $actividad->descripcion_actividad,
                        'fecha' => $actividad->fecha,
                        'hora_inicio' => $actividad->hora_inicio,
                        'hora_fin' => $actividad->hora_fin,
                        'total_horas' => $actividad->total_horas,
                        'estado' => $actividad->estatus,
                        'estatus' => $actividad->estatus,
                        'colaborador' => $actividad->usuario ? $actividad->usuario->nombre : 'Usuario desconocido',
                        'colaborador_id' => $actividad->user_id,
                        'es_mi_actividad' => $esMiActividad, // ← Nuevo campo
                        'rol_usuario' => $actividad->usuario ? $actividad->usuario->rol : 'Sin rol',
                        'created_at' => $actividad->created_at,
                        'aprobaciones' => $actividad->aprobaciones ?? [],
                    ];
                });

            $compensaciones = Compensacion::with(['usuario', 'aprobaciones'])
                ->whereIn('user_id', $colaboradoresIds)
                ->orderBy('fecha_solicitud', 'desc')
                ->get()
                ->map(function ($compensacion) use ($user) {
                    $estatusOriginal = $compensacion->estatus ?? 'pendiente';
                    $estado = $this->mapEstatusCompensacion($estatusOriginal);
                    $esMiCompensacion = $compensacion->user_id === $user->id;

                    return [
                        'id' => $compensacion->id,
                        'type' => 'compensacion',
                        'titulo' => 'Solicitud de Compensación',
                        'descripcion_actividad' => $compensacion->motivo ?: 'Compensación por horas extras',
                        'fecha' => $compensacion->fecha_solicitud,
                        'fecha_solicitud' => $compensacion->fecha_solicitud,
                        'fecha_compensacion' => $compensacion->fecha_compensacion,
                        'hora_inicio' => 'N/A',
                        'hora_fin' => 'N/A',
                        'total_horas' => $compensacion->horas_solicitadas,
                        'estado' => $estado,
                        'estatus' => $estatusOriginal,
                        'estatus_original' => $estatusOriginal,
                        'colaborador' => $compensacion->usuario ? $compensacion->usuario->nombre : 'Usuario desconocido',
                        'colaborador_id' => $compensacion->user_id,
                        'es_mi_actividad' => $esMiCompensacion,
                        'rol_usuario' => $compensacion->usuario ? $compensacion->usuario->rol : 'Sin rol',
                        'created_at' => $compensacion->created_at,
                        'aprobaciones' => $compensacion->aprobaciones ?? [],
                        'tipo_compensacion' => $compensacion->tipo,
                        'motivo' => $compensacion->motivo,
                    ];
                });

            // Combinar actividades y compensaciones
            $historial = $actividades->merge($compensaciones)
                ->sortByDesc('fecha')
                ->values();

            // Aplicar filtros
            if ($request->has('estatus') && $request->estatus !== '') {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['estado'] === $request->estatus;
                })->values();
            }

            if ($request->has('tipo') && $request->tipo !== '' && $request->tipo !== null) {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['type'] === $request->tipo;
                })->values();
            }

            if ($request->has('fecha_inicio') && $request->fecha_inicio) {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['fecha'] >= $request->fecha_inicio;
                })->values();
            }

            if ($request->has('fecha_fin') && $request->fecha_fin) {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['fecha'] <= $request->fecha_fin;
                })->values();
            }

            return response()->json([
                'success' => true,
                'data' => $historial,
                'estadisticas' => [
                    'total' => $historial->count(),
                    'actividades' => $actividades->count(),
                    'compensaciones' => $compensaciones->count(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar historial: ' . $e->getMessage()
            ], 500);
        }
    }

    // Obtener historial completo para director
    public function getHistorialDirector(Request $request)
    {
        try {
            $user = $request->user();

            if ($user->rol !== 'Director') {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado'
                ], 403);
            }

            $actividadesQuery = HoraExtra::with(['usuario', 'aprobaciones'])
                ->orderBy('fecha', 'desc');

            $compensacionesQuery = Compensacion::with(['usuario', 'aprobaciones'])
                ->orderBy('fecha_solicitud', 'desc');

            if ($request->has('fecha_inicio') && $request->fecha_inicio) {
                $actividadesQuery->whereDate('fecha', '>=', $request->fecha_inicio);
                $compensacionesQuery->whereDate('fecha_solicitud', '>=', $request->fecha_inicio);
            }

            if ($request->has('fecha_fin') && $request->fecha_fin) {

                $actividadesQuery->whereDate('fecha', '<=', $request->fecha_fin);
                $compensacionesQuery->whereDate('fecha_solicitud', '<=', $request->fecha_fin);
            }

            $actividades = $actividadesQuery->get();
            $compensaciones = $compensacionesQuery->get();

            $actividadesMapeadas = $actividades->map(function ($actividad) {
                return [
                    'id' => $actividad->id,
                    'type' => 'actividad',
                    'titulo' => $actividad->titulo_actividad,
                    'descripcion_actividad' => $actividad->descripcion_actividad,
                    'fecha' => $actividad->fecha,
                    'hora_inicio' => $actividad->hora_inicio,
                    'hora_fin' => $actividad->hora_fin,
                    'total_horas' => $actividad->total_horas,
                    'estado' => $actividad->estatus,
                    'estatus' => $actividad->estatus,
                    'colaborador_nombre' => $actividad->usuario ? $actividad->usuario->nombre : 'Usuario desconocido',
                    'colaborador' => $actividad->usuario ? $actividad->usuario->nombre : 'Usuario desconocido',
                    'user_id' => $actividad->user_id,
                    'usuario_rol' => $actividad->usuario ? $actividad->usuario->rol : 'Colaborador',
                    'created_at' => $actividad->created_at,
                    'aprobaciones' => $actividad->aprobaciones,
                ];
            });

            $compensacionesMapeadas = $compensaciones->map(function ($compensacion) {
                return [
                    'id' => $compensacion->id,
                    'type' => 'compensacion',
                    'titulo' => 'Solicitud de Compensación: ' . ($compensacion->motivo ?: 'Compensación por horas extras'),
                    'descripcion_actividad' => $compensacion->motivo ?: 'Compensación por horas extras',
                    'fecha' => $compensacion->fecha_solicitud,
                    'fecha_solicitud' => $compensacion->fecha_solicitud,
                    'fecha_compensacion' => $compensacion->fecha_compensacion,
                    'hora_inicio' => 'N/A',
                    'hora_fin' => 'N/A',
                    'total_horas' => $compensacion->horas_solicitadas,
                    'estado' => $compensacion->estatus,
                    'estatus' => $compensacion->estatus,
                    'estatus_original' => $compensacion->estatus,
                    'colaborador_nombre' => $compensacion->usuario ? $compensacion->usuario->nombre : 'Usuario desconocido',
                    'colaborador' => $compensacion->usuario ? $compensacion->usuario->nombre : 'Usuario desconocido',
                    'user_id' => $compensacion->user_id,
                    'usuario_rol' => $compensacion->usuario ? $compensacion->usuario->rol : 'Colaborador',
                    'created_at' => $compensacion->created_at,
                    'aprobaciones' => $compensacion->aprobaciones,
                    'tipo_compensacion' => $compensacion->tipo,
                    'motivo' => $compensacion->motivo,
                ];
            });

            $historial = $actividadesMapeadas->merge($compensacionesMapeadas)
                ->sortByDesc('fecha')
                ->values();

            if ($request->has('estatus') && $request->estatus !== '') {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['estado'] === $request->estatus;
                })->values();
            }

            return response()->json([
                'success' => true,
                'data' => $historial,
                'estadisticas' => [
                    'total' => $historial->count(),
                    'actividades' => $actividades->count(),
                    'compensaciones' => $compensaciones->count(),
                ]
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar historial',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function aprobarRechazarSupervisor(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'accion' => 'required|in:aprobar,rechazar',
            'comentario' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $horaExtra = HoraExtra::with(['usuario', 'aprobaciones'])->find($id);

        if (!$horaExtra) {
            return response()->json([
                'success' => false,
                'message' => 'Hora extra no encontrada'
            ], 404);
        }

        $user = $request->user();
        $accion = $request->accion;

        if ($user->rol != 'Supervisor') {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción'
            ], 403);
        }

        if ($horaExtra->estatus != 'Pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Esta solicitud ya ha sido procesada'
            ], 400);
        }

        if ($horaExtra->user_id == $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes aprobar tu propia solicitud'
            ], 400);
        }

        if ($accion == 'aprobar') {
            $nuevoEstatus = 'Aprobado';
        } else {
            $nuevoEstatus = 'Rechazado';
        }

        $aprobacion = Aprobacion::create([
            'hora_extra_id' => $id,
            'aprobador_id' => $user->id,
            'rol_aprobador' => 'Supervisor',
            'comentario' => $request->comentario
        ]);

        $horaExtra->update(['estatus' => $nuevoEstatus]);

        $horaExtra->load(['usuario', 'aprobaciones.aprobador']);

        return response()->json([
            'success' => true,
            'message' => "Actividad {$accion}da exitosamente",
            'data' => $horaExtra
        ]);
    }

    public function aprobarRechazarCompensacionSupervisor(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'accion' => 'required|in:aprobar,rechazar',
            'comentario' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $compensacion = Compensacion::with(['user', 'aprobaciones'])->find($id);

        if (!$compensacion) {
            return response()->json([
                'success' => false,
                'message' => 'Compensación no encontrada'
            ], 404);
        }

        $user = $request->user();
        $accion = $request->accion;

        // Validar que sea supervisor
        if ($user->rol != 'Supervisor') {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción'
            ], 403);
        }

        // Validar que esté pendiente
        if ($compensacion->estatus != 'pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Esta compensación ya ha sido procesada'
            ], 400);
        }

        // Determinar nuevo estatus
        if ($accion == 'aprobar') {
            $nuevoEstatus = 'aprobado_supervisor';
        } else {
            $nuevoEstatus = 'rechazado';
        }

        $aprobacion = AprobacionCompensacion::create([
            'compensacion_id' => $id,
            'aprobador_id' => $user->id,
            'rol_aprobador' => 'Supervisor',
            'comentario' => $request->comentario
        ]);

        $compensacion->update(['estatus' => $nuevoEstatus]);

        $compensacion->load(['user', 'aprobaciones.aprobador']);

        return response()->json([
            'success' => true,
            'message' => "Compensación {$accion}da exitosamente",
            'data' => $compensacion
        ]);
    }

    // Aprobar o rechazar compensación como director
    public function aprobarRechazarCompensacionDirector(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'accion' => 'required|in:aprobar,rechazar',
            'comentario' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $compensacion = Compensacion::with(['user', 'aprobaciones'])->find($id);

        if (!$compensacion) {
            return response()->json([
                'success' => false,
                'message' => 'Compensación no encontrada'
            ], 404);
        }

        $user = $request->user();
        $accion = $request->accion;

        // Validar que sea director
        if ($user->rol != 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción'
            ], 403);
        }

        // Validar que esté en estado válido para director
        if (!in_array($compensacion->estatus, ['aprobado_supervisor', 'pendiente_director'])) {
            return response()->json([
                'success' => false,
                'message' => 'Esta compensación no está disponible para aprobación del director'
            ], 400);
        }

        // Determinar nuevo estatus
        if ($accion == 'aprobar') {
            $nuevoEstatus = 'aprobado';
        } else {
            $nuevoEstatus = 'rechazado';
        }

        // Registrar aprobación
        $aprobacion = AprobacionCompensacion::create([
            'compensacion_id' => $id,
            'aprobador_id' => $user->id,
            'rol_aprobador' => 'Director',
            'comentario' => $request->comentario
        ]);

        // Actualizar estatus
        $compensacion->update(['estatus' => $nuevoEstatus]);

        // Cargar la aprobación recién creada
        $compensacion->load(['user', 'aprobaciones.aprobador']);

        return response()->json([
            'success' => true,
            'message' => "Compensación {$accion}da exitosamente",
            'data' => $compensacion
        ]);
    }

    public function aprobarRechazar(Request $request, $id)
    {
        $user = $request->user();

        if ($user->rol == 'Supervisor') {
            return $this->aprobarRechazarSupervisor($request, $id);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción'
            ], 403);
        }
    }

    public function getHistorialColaborador(Request $request)
    {
        try {
            $user = $request->user();

            // Obtener actividades del usuario
            $actividades = HoraExtra::where('user_id', $user->id)
                ->orderBy('fecha', 'desc')
                ->get()
                ->map(function ($actividad) {
                    return [
                        'id' => $actividad->id,
                        'type' => 'actividad',
                        'titulo' => $actividad->titulo,
                        'descripcion_actividad' => $actividad->descripcion_actividad,
                        'fecha' => $actividad->fecha,
                        'hora_inicio' => $actividad->hora_inicio,
                        'hora_fin' => $actividad->hora_fin,
                        'total_horas' => $actividad->total_horas,
                        'estado' => $actividad->estado,
                        'estatus' => $actividad->estatus,
                        'created_at' => $actividad->created_at,
                    ];
                });

            // Obtener compensaciones del usuario
            $compensaciones = Compensacion::where('user_id', $user->id)
                ->orderBy('fecha_solicitud', 'desc')
                ->get()
                ->map(function ($compensacion) {
                    return [
                        'id' => $compensacion->id,
                        'type' => 'compensacion',
                        'titulo' => 'Solicitud de Compensación',
                        'descripcion_actividad' => $compensacion->motivo ?: 'Compensación por horas extras',
                        'fecha' => $compensacion->fecha_solicitud,
                        'fecha_solicitud' => $compensacion->fecha_solicitud,
                        'fecha_compensacion' => $compensacion->fecha_compensacion,
                        'hora_inicio' => 'N/A',
                        'hora_fin' => 'N/A',
                        'total_horas' => $compensacion->horas_solicitadas,
                        'estado' => $this->mapEstatusCompensacion($compensacion->estatus),
                        'estatus' => $compensacion->estatus,
                        'created_at' => $compensacion->created_at,
                        'tipo_compensacion' => $compensacion->tipo,
                        'motivo' => $compensacion->motivo,
                    ];
                });

            // Combinar actividades y compensaciones
            $historial = $actividades->merge($compensaciones)
                ->sortByDesc('fecha')
                ->values();

            // Aplicar filtros
            if ($request->has('estatus') && $request->estatus !== '') {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['estado'] === $request->estatus;
                })->values();
            }

            if ($request->has('fecha_inicio') && $request->fecha_inicio) {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['fecha'] >= $request->fecha_inicio;
                })->values();
            }

            if ($request->has('fecha_fin') && $request->fecha_fin) {
                $historial = $historial->filter(function ($item) use ($request) {
                    return $item['fecha'] <= $request->fecha_fin;
                })->values();
            }

            return response()->json([
                'success' => true,
                'data' => $historial,
                'estadisticas' => [
                    'total' => $historial->count(),
                    'actividades' => $actividades->count(),
                    'compensaciones' => $compensaciones->count(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar historial',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function aprobarRechazarCompensacion(Request $request, $id)
    {
        $user = $request->user();

        if ($user->rol == 'Supervisor') {
            return $this->aprobarRechazarCompensacionSupervisor($request, $id);
        } elseif ($user->rol == 'Director') {
            return $this->aprobarRechazarCompensacionDirector($request, $id);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción'
            ], 403);
        }
    }

    private function mapEstatusCompensacion($estatus)
    {
        $map = [
            'pendiente' => 'Pendiente',
            'aprobado' => 'Aprobado',
            'rechazado' => 'Rechazado',
            'utilizado' => 'Utilizado'
        ];

        return $map[$estatus] ?? 'Pendiente';
    }

    public function aprobarRechazarDirector(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'accion' => 'required|in:aprobar,rechazar',
            'comentario' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $horaExtra = HoraExtra::with(['usuario', 'aprobaciones.aprobador'])->find($id);

        if (!$horaExtra) {
            return response()->json([
                'success' => false,
                'message' => 'Actividad no encontrada'
            ], 404);
        }

        $user = $request->user();
        $accion = $request->accion;

        if ($user->rol !== 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción'
            ], 403);
        }

        if ($horaExtra->estatus !== 'Pendiente Director') {
            return response()->json([
                'success' => false,
                'message' => 'Esta actividad no está disponible para aprobación del director. Estatus actual: ' . $horaExtra->estatus
            ], 400);
        }

        $nuevoEstatus = $accion === 'aprobar' ? 'Aprobado' : 'Rechazado';

        $aprobacion = Aprobacion::create([
            'hora_extra_id' => $id,
            'aprobador_id' => $user->id,
            'rol_aprobador' => 'Director',
            'comentario' => $request->comentario
        ]);

        $horaExtra->estatus = $nuevoEstatus;
        $horaExtra->save();

        $horaExtra->load(['usuario', 'aprobaciones.aprobador']);

        return response()->json([
            'success' => true,
            'message' => "Actividad {$accion}da exitosamente",
            'data' => $horaExtra
        ]);
    }
}