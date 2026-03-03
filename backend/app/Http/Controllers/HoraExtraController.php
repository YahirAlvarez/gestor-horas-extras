<?php

namespace App\Http\Controllers;

use App\Models\HoraExtra;
use App\Models\Aprobacion;
use App\Models\Compensacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class HoraExtraController extends Controller
{
    // Obtener todas las actividades del usuario
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = HoraExtra::with(['usuario', 'aprobaciones.aprobador'])
            ->orderBy('created_at', 'desc');

        if ($user->rol === 'Colaborador') {
            $query->where('user_id', $user->id);
        } elseif ($user->rol === 'Supervisor') {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('estatus', 'Pendiente');
            });
        } elseif ($user->rol === 'Director') {
        }

        if ($request->has('estatus')) {
            $query->where('estatus', $request->estatus);
        }

        if ($request->has('fecha_desde') && $request->has('fecha_hasta')) {
            $query->whereBetween('fecha', [$request->fecha_desde, $request->fecha_hasta]);
        }

        $actividades = $query->get();

        return response()->json([
            'success' => true,
            'data' => $actividades
        ]);
    }

    // Registrar una nueva actividad
    // Registrar una nueva actividad
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha' => 'required|date_format:Y-m-d',
            'fecha_fin' => 'required|date_format:Y-m-d',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i',
            'titulo_actividad' => 'required|string|max:255',
            'descripcion_actividad' => 'required|string',
            'total_horas' => 'required|numeric|min:1',
            'horas_reales' => 'required|numeric|min:1',
            'estatus' => 'nullable|string',
            'evidencia' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $user = Auth::user();

            $estatus = 'Pendiente';
            if ($user->rol === 'Director') {
                $estatus = 'Aprobado';
            } elseif ($user->rol === 'Supervisor') {
                $estatus = 'Pendiente';
            }

            $horaExtra = new HoraExtra();
            $horaExtra->user_id = $user->id;
            $horaExtra->fecha = $request->fecha;
            $horaExtra->fecha_fin = $request->fecha_fin;
            $horaExtra->hora_inicio = $request->hora_inicio;
            $horaExtra->hora_fin = $request->hora_fin;
            $horaExtra->total_horas = floatval($request->total_horas);
            $horaExtra->horas_reales = floatval($request->horas_reales);
            $horaExtra->titulo_actividad = $request->titulo_actividad;
            $horaExtra->descripcion_actividad = $request->descripcion_actividad;
            $horaExtra->estatus = $estatus;

            $horaExtra->estatus = $request->estatus ?: ($user->rol === 'Director' ? 'Aprobado' : 'Pendiente');

            $horaExtra->save();

            if ($request->hasFile('evidencia')) {
                $path = $request->file('evidencia')->store('evidencias', 'public');
                $horaExtra->evidencia_ruta = $path;
                $horaExtra->save();
            }

            if ($user->rol === 'Director') {
                $aprobacion = new Aprobacion();
                $aprobacion->hora_extra_id = $horaExtra->id;
                $aprobacion->aprobador_id = $user->id;
                $aprobacion->rol_aprobador = 'Director';
                $aprobacion->comentario = 'Autoaprobado por ser Director';
                $aprobacion->save();
            }

            if ($user->rol === 'Supervisor') {
                $aprobacion = new Aprobacion();
                $aprobacion->hora_extra_id = $horaExtra->id;
                $aprobacion->aprobador_id = $user->id;
                $aprobacion->rol_aprobador = 'Supervisor';
                $aprobacion->comentario = 'Registro automático - Pendiente de aprobación del Director';
                $aprobacion->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Actividad registrada exitosamente',
                'data' => $horaExtra->load('usuario')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar la actividad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Obtener detalle de una actividad
    public function show($id)
    {
        $user = Auth::user();
        $horaExtra = HoraExtra::with(['usuario', 'aprobaciones.aprobador'])->find($id);

        if (!$horaExtra) {
            return response()->json([
                'success' => false,
                'message' => 'Actividad no encontrada'
            ], 404);
        }

        // Verificar permisos
        if ($user->rol === 'Colaborador' && $horaExtra->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para ver esta actividad'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $horaExtra
        ]);
    }

    // Mostrar evidencia de una actividad
    public function mostrarEvidencia($id)
    {
        $user = Auth::user();
        $horaExtra = HoraExtra::find($id);

        if (!$horaExtra) {
            abort(404, 'Actividad no encontrada');
        }

        // Verificar permisos
        $this->verificarPermisosEvidencia($user, $horaExtra);

        if (!$horaExtra->evidencia_ruta) {
            abort(404, 'No hay evidencia adjunta');
        }

        $path = storage_path('app/public/' . $horaExtra->evidencia_ruta);

        if (!file_exists($path)) {
            abort(404, 'Archivo no encontrado');
        }
        return response()->file($path);
    }

    public function descargarEvidencia($id)
    {
        $user = Auth::user();
        $horaExtra = HoraExtra::find($id);

        if (!$horaExtra) {
            abort(404, 'Actividad no encontrada');
        }

        // Verificar permisos
        $this->verificarPermisosEvidencia($user, $horaExtra);

        if (!$horaExtra->evidencia_ruta) {
            abort(404, 'No hay evidencia adjunta');
        }

        $path = storage_path('app/public/' . $horaExtra->evidencia_ruta);

        if (!file_exists($path)) {
            abort(404, 'Archivo no encontrado');
        }

        $nombreArchivo = basename($horaExtra->evidencia_ruta);
        return response()->download($path, $nombreArchivo);
    }

    // Obtener actividades pendientes para supervisor
    public function pendientesSupervisor()
    {
        $user = Auth::user();

        if ($user->rol !== 'Supervisor') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }
        $pendientes = HoraExtra::with('usuario')
            ->where('estatus', 'Pendiente')
            ->where('user_id', '!=', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pendientes
        ]);
    }

    // Aprobar/Rechazar actividad como supervisor
    public function aprobarRechazarSupervisor(Request $request, $id)
    {
        $user = Auth::user();

        if ($user->rol !== 'Supervisor') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }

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

        DB::beginTransaction();
        try {
            $horaExtra = HoraExtra::find($id);

            if (!$horaExtra) {
                return response()->json([
                    'success' => false,
                    'message' => 'Actividad no encontrada'
                ], 404);
            }

            // Verificar que esté pendiente
            if ($horaExtra->estatus !== 'Pendiente') {
                return response()->json([
                    'success' => false,
                    'message' => 'La actividad ya fue procesada'
                ], 400);
            }

            // Verificar que no sea propia
            if ($horaExtra->user_id === $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes aprobar tu propia actividad'
                ], 400);
            }

            // Determinar nuevo estatus
            if ($request->accion === 'aprobar') {
                $horaExtra->estatus = 'Aprobado Supervisor';
            } else {
                $horaExtra->estatus = 'Rechazado';
            }

            $horaExtra->save();

            // Registrar aprobación
            $aprobacion = new Aprobacion();
            $aprobacion->hora_extra_id = $horaExtra->id;
            $aprobacion->aprobador_id = $user->id;
            $aprobacion->rol_aprobador = 'Supervisor';
            $aprobacion->comentario = $request->comentario ?: ($request->accion === 'aprobar' ? 'Aprobado por supervisor' : 'Rechazado por supervisor');
            $aprobacion->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Actividad ' . ($request->accion === 'aprobar' ? 'aprobada' : 'rechazada') . ' exitosamente',
                'data' => $horaExtra->load(['usuario', 'aprobaciones.aprobador'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la actividad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //Obtener actividades pendientes para director
    public function pendientesDirector()
    {
        $user = Auth::user();

        if ($user->rol !== 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }
        $pendientes = HoraExtra::with('usuario')
            ->where(function ($query) {
                $query->where('estatus', 'Aprobado Supervisor')
                    ->orWhere('estatus', 'Pendiente Director');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $pendientes
        ]);
    }

    // Aprobar/Rechazar actividad como director
    public function aprobarRechazarDirector(Request $request, $id)
    {
        $user = Auth::user();

        if ($user->rol !== 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }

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

        DB::beginTransaction();
        try {
            $horaExtra = HoraExtra::find($id);

            if (!$horaExtra) {
                return response()->json([
                    'success' => false,
                    'message' => 'Actividad no encontrada'
                ], 404);
            }

            // Verificar que esté en estado válido para director
            if (!in_array($horaExtra->estatus, ['Aprobado Supervisor', 'Pendiente Director'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'La actividad no está disponible para aprobación del director'
                ], 400);
            }

            // Determinar nuevo estatus
            if ($request->accion === 'aprobar') {
                $horaExtra->estatus = 'Aprobado';
            } else {
                $horaExtra->estatus = 'Rechazado';
            }

            $horaExtra->save();

            // Registrar aprobación
            $aprobacion = new Aprobacion();
            $aprobacion->hora_extra_id = $horaExtra->id;
            $aprobacion->aprobador_id = $user->id;
            $aprobacion->rol_aprobador = 'Director';
            $aprobacion->comentario = $request->comentario ?: ($request->accion === 'aprobar' ? 'Aprobado por director' : 'Rechazado por director');
            $aprobacion->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Actividad ' . ($request->accion === 'aprobar' ? 'aprobada' : 'rechazada') . ' exitosamente',
                'data' => $horaExtra->load(['usuario', 'aprobaciones.aprobador'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la actividad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //Obtener estadísticas
    public function estadisticas()
    {
        $user = Auth::user();

        $query = HoraExtra::query();

        if ($user->rol === 'Colaborador') {
            $query->where('user_id', $user->id);
        }

        $totalActividades = $query->count();
        $aprobadas = $query->clone()->where('estatus', 'Aprobado')->count();
        $pendientes = $query->clone()->where('estatus', 'Pendiente')->count();
        $rechazadas = $query->clone()->where('estatus', 'Rechazado')->count();

        $totalHoras = $query->clone()->where('estatus', 'Aprobado')->sum('total_horas');

        return response()->json([
            'success' => true,
            'data' => [
                'total_actividades' => $totalActividades,
                'aprobadas' => $aprobadas,
                'pendientes' => $pendientes,
                'rechazadas' => $rechazadas,
                'total_horas' => $totalHoras
            ]
        ]);
    }

    private function verificarPermisosEvidencia($user, $horaExtra)
    {
        if ($horaExtra->user_id === $user->id) {
            return true;
        }
        if ($user->rol === 'Supervisor' && $horaExtra->estatus === 'Pendiente') {
            return true;
        }

        if ($user->rol === 'Director') {
            return true;
        }

        abort(403, 'No tienes permiso para ver esta evidencia');
    }

    public function historialColaborador(Request $request)
    {
        try {
            $user = Auth::user();

            // Obtener horas extras del colaborador
            $horasExtras = HoraExtra::with(['usuario'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($horaExtra) {
                    return [
                        'id' => $horaExtra->id,
                        'type' => 'actividad',
                        'fecha' => $horaExtra->fecha,
                        'hora_inicio' => $horaExtra->hora_inicio,
                        'hora_fin' => $horaExtra->hora_fin,
                        'total_horas' => $horaExtra->total_horas,
                        'titulo' => $horaExtra->titulo_actividad,
                        'descripcion_actividad' => $horaExtra->descripcion_actividad,
                        'estado' => $horaExtra->estatus,
                        'created_at' => $horaExtra->created_at,
                        'colaborador' => $horaExtra->usuario ? $horaExtra->usuario->name : 'N/A'
                    ];
                });

            // Obtener compensaciones del colaborador
            $compensaciones = Compensacion::with(['usuario'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($compensacion) {
                    return [
                        'id' => $compensacion->id,
                        'type' => 'compensacion',
                        'fecha' => $compensacion->created_at->format('Y-m-d'),
                        'fecha_compensacion' => $compensacion->fecha_compensacion,
                        'total_horas' => $compensacion->horas_solicitadas,
                        'titulo' => 'Solicitud de Compensación',
                        'motivo' => $compensacion->motivo,
                        'estado' => $this->getEstadoCompensacion($compensacion->estatus),
                        'created_at' => $compensacion->created_at,
                        'colaborador' => $compensacion->usuario ? $compensacion->usuario->name : 'N/A',
                        'tipo' => $compensacion->tipo
                    ];
                });

            // Combinar y ordenar por fecha de creación
            $historial = $horasExtras->merge($compensaciones)
                ->sortByDesc('created_at')
                ->values()
                ->all();

            return response()->json([
                'success' => true,
                'data' => $historial
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar el historial'
            ], 500);
        }
    }

    private function getEstadoCompensacion($estatus)
    {
        $estados = [
            'pendiente' => 'Pendiente',
            'aprobado_supervisor' => 'Aprobado Supervisor',
            'aprobado_director' => 'Aprobado',
            'rechazado' => 'Rechazado',
            'utilizado' => 'Utilizado'
        ];

        return $estados[$estatus] ?? $estatus;
    }

    public function getMisHorasExtrasEstado(Request $request)
    {
        try {
            $user = $request->user();

            $horasExtras = HoraExtra::with(['compensaciones', 'liberaciones'])
                ->where('user_id', $user->id)
                ->where('estatus', 'Aprobado')
                ->orderBy('fecha', 'asc')
                ->get();

            $resultado = [];

            foreach ($horasExtras as $horaExtra) {
                $horasUtilizadas = DB::table('compensacion_hora_extra')
                    ->join('compensaciones', 'compensaciones.id', '=', 'compensacion_hora_extra.compensacion_id')
                    ->where('compensacion_hora_extra.hora_extra_id', $horaExtra->id)
                    ->whereIn('compensaciones.estatus', ['aprobado', 'utilizado'])
                    ->sum('compensacion_hora_extra.horas_utilizadas');

                $horasDisponibles = $horaExtra->total_horas - $horasUtilizadas;

                $resultado[] = [
                    'id' => $horaExtra->id,
                    'fecha' => $horaExtra->fecha,
                    'titulo_actividad' => $horaExtra->titulo_actividad,
                    'descripcion_actividad' => $horaExtra->descripcion_actividad,
                    'hora_inicio' => $horaExtra->hora_inicio,
                    'hora_fin' => $horaExtra->hora_fin,
                    'total_horas' => (float) $horaExtra->total_horas,
                    'horas_utilizadas' => (float) $horasUtilizadas,
                    'horas_disponibles' => (float) max(0, $horasDisponibles),
                    'completamente_utilizada' => $horasDisponibles <= 0.01,
                    'parcialmente_utilizada' => $horasUtilizadas > 0 && $horasDisponibles > 0,
                    'estado' => $horasDisponibles <= 0.01 ? 'utilizado' : ($horasUtilizadas > 0 ? 'parcial' : 'disponible')
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $resultado
            ]);
        } catch (\Exception $e) {
            Log::error('Error en getMisHorasExtrasEstado: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estado de horas extras'
            ], 500);
        }
    }
}
