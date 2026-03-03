<?php

namespace App\Http\Controllers;

use App\Models\Compensacion;
use App\Models\HoraExtra;
use App\Models\HoraExtraLiberada;
use App\Models\AprobacionCompensacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompensacionController extends Controller
{
    //Obtener horas disponibles para compensación

    public function horasDisponibles()
    {
        try {
            $user = Auth::user();

            Log::info('Obteniendo horas disponibles para usuario:', ['user_id' => $user->id, 'rol' => $user->rol]);

            $horasAprobadas = HoraExtra::where('user_id', $user->id)
                ->where('estatus', 'Aprobado')
                ->sum('total_horas');

            $horasCompensadas = Compensacion::where('user_id', $user->id)
                ->whereIn('estatus', ['aprobado', 'utilizado'])
                ->sum('horas_solicitadas');

            $horasDisponibles = max(0, $horasAprobadas - $horasCompensadas);

            $horasExtrasDisponibles = HoraExtra::where('user_id', $user->id)
                ->where('estatus', 'Aprobado')
                ->whereDoesntHave('compensaciones')
                ->get(['id', 'fecha', 'hora_inicio', 'hora_fin', 'total_horas', 'titulo_actividad', 'descripcion_actividad']);

            Log::info('Horas disponibles calculadas:', [
                'aprobadas' => $horasAprobadas,
                'compensadas' => $horasCompensadas,
                'disponibles' => $horasDisponibles,
                'horas_extras_count' => $horasExtrasDisponibles->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'horas_disponibles' => (float) $horasDisponibles,
                    'horas_aprobadas' => (float) $horasAprobadas,
                    'horas_compensadas' => (float) $horasCompensadas,
                    'horas_extras' => $horasExtrasDisponibles
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error en horasDisponibles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener horas disponibles',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Obtener compensaciones del usuario
    public function misCompensaciones(Request $request)
    {
        try {
            $user = Auth::user();

            $query = Compensacion::with(['usuario', 'aprobaciones.aprobador', 'horasExtras'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc');

            if ($request->has('estatus')) {
                $query->where('estatus', $request->estatus);
            }

            $compensaciones = $query->get();

            Log::info('Compensaciones del usuario:', ['user_id' => $user->id, 'count' => $compensaciones->count()]);

            return response()->json([
                'success' => true,
                'data' => $compensaciones
            ]);
        } catch (\Exception $e) {
            Log::error('Error en misCompensaciones: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar compensaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Solicitar una nueva compensación
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fecha_compensacion' => 'required|date',
            'horas_solicitadas' => 'required|numeric|min:0.5',
            'tipo' => 'required|string|in:horas_especificas,dia_completo'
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

            $horasDisponibles = HoraExtra::where('user_id', $user->id)
                ->where('estatus', 'Aprobado')
                ->whereDoesntHave('liberaciones', function ($query) {
                    $query->whereColumn('horas_liberadas', 'total_horas');
                })
                ->orderBy('fecha', 'asc')
                ->get();

            $horasNecesarias = $request->horas_solicitadas;
            $horasAAsignar = [];

            foreach ($horasDisponibles as $hora) {
                if ($horasNecesarias <= 0) break;

                $horasUsadas = $hora->liberaciones()->sum('horas_liberadas');
                $horasRestantes = $hora->total_horas - $horasUsadas;

                if ($horasRestantes > 0) {
                    $horasATomar = min($horasRestantes, $horasNecesarias);
                    $horasAAsignar[] = [
                        'hora_extra_id' => $hora->id,
                        'horas_utilizadas' => $horasATomar
                    ];
                    $horasNecesarias -= $horasATomar;
                }
            }

            if ($horasNecesarias > 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes suficientes horas disponibles para esta compensación.'
                ], 400);
            }

            $estatusInicial = 'pendiente';

            if ($user->rol === 'Director') {
                $estatusInicial = 'aprobado';
            } elseif ($user->rol === 'Supervisor') {
                $estatusInicial = 'pendiente_director';
            }

            $compensacion = Compensacion::create([
                'user_id' => $user->id,
                'fecha_solicitud' => now(),
                'fecha_compensacion' => $request->fecha_compensacion,
                'horas_solicitadas' => $request->horas_solicitadas,
                'tipo' => $request->tipo,
                'estatus' => $estatusInicial
            ]);

            foreach ($horasAAsignar as $asignacion) {
                $compensacion->horasExtras()->attach($asignacion['hora_extra_id'], [
                    'horas_utilizadas' => $asignacion['horas_utilizadas']
                ]);

                HoraExtraLiberada::create([
                    'hora_extra_id' => $asignacion['hora_extra_id'],
                    'usuario_id' => $user->id,
                    'compensacion_id' => $compensacion->id,
                    'horas_liberadas' => $asignacion['horas_utilizadas'],
                    'es_parcial' => false,
                    'horas_utilizadas_originales' => $asignacion['horas_utilizadas'],
                    'horas_disponibles_despues' => 0
                ]);
            }

            if ($user->rol === 'Director') {
                AprobacionCompensacion::create([
                    'compensacion_id' => $compensacion->id,
                    'aprobador_id' => $user->id,
                    'rol_aprobador' => 'Director',
                    'comentario' => 'Autoaprobado por ser Director',
                    'horas_solicitadas' => $request->horas_solicitadas,
                    'horas_aprobadas' => $request->horas_solicitadas,
                    'horas_no_aprobadas' => 0
                ]);

                $mensaje = 'Compensación aprobada automáticamente.';
            } elseif ($user->rol === 'Supervisor') {
                AprobacionCompensacion::create([
                    'compensacion_id' => $compensacion->id,
                    'aprobador_id' => $user->id,
                    'rol_aprobador' => 'Supervisor',
                    'comentario' => 'Registro automático - Pendiente de aprobación del Director',
                    'horas_solicitadas' => $request->horas_solicitadas
                ]);

                $mensaje = 'Solicitud de compensación enviada. Será revisada por el Director.';
            } else {
                AprobacionCompensacion::create([
                    'compensacion_id' => $compensacion->id,
                    'aprobador_id' => null,
                    'rol_aprobador' => 'Sistema',
                    'comentario' => 'Solicitud creada - Pendiente de aprobación del Supervisor',
                    'horas_solicitadas' => $request->horas_solicitadas
                ]);

                $mensaje = 'Solicitud de compensación enviada al Supervisor para revisión.';
            }

            DB::commit();

            Log::info('Compensación registrada:', [
                'user_id' => $user->id,
                'rol' => $user->rol,
                'compensacion_id' => $compensacion->id,
                'estatus_inicial' => $estatusInicial
            ]);

            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'data' => $compensacion->load(['usuario', 'horasExtras', 'aprobaciones'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error en store compensación: ' . $e->getMessage());
            Log::error($e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar la compensación: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Obtener compensaciones pendientes para supervisor

    public function pendientesSupervisor()
    {
        try {
            $user = Auth::user();

            if ($user->rol !== 'Supervisor') {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado'
                ], 403);
            }

            // Supervisor ve compensaciones pendientes de colaboradores 
            $pendientes = Compensacion::with(['usuario', 'horasExtras'])
                ->where('estatus', 'pendiente')
                ->where('user_id', '!=', $user->id)
                ->whereHas('usuario', function ($q) {
                    $q->where('rol', 'Colaborador'); // Solo colaboradores
                })
                ->orderBy('created_at', 'desc')
                ->get();

            Log::info('Compensaciones pendientes para supervisor:', [
                'supervisor_id' => $user->id,
                'count' => $pendientes->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => $pendientes
            ]);
        } catch (\Exception $e) {
            Log::error('Error en pendientesSupervisor: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar compensaciones pendientes'
            ], 500);
        }
    }

    // Obtener compensaciones pendientes para director

    public function pendientesDirector()
    {
        try {
            $user = Auth::user();

            if ($user->rol !== 'Director') {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado'
                ], 403);
            }

            $pendientes = Compensacion::with(['usuario', 'aprobaciones.aprobador', 'horasExtras'])
                ->where(function ($query) {
                    $query->where('estatus', 'aprobado_supervisor') // Aprobadas por supervisor
                        ->orWhere('estatus', 'pendiente_director') // Directamente de supervisores
                        ->orWhere(function ($q) {
                            // Colaboradores que necesitan aprobación final
                            $q->where('estatus', 'pendiente')
                                ->whereHas('usuario', function ($sq) {
                                    $sq->where('rol', 'Colaborador');
                                });
                        });
                })
                ->orderBy('created_at', 'desc')
                ->get();

            Log::info('Compensaciones pendientes para director:', [
                'director_id' => $user->id,
                'count' => $pendientes->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => $pendientes
            ]);
        } catch (\Exception $e) {
            Log::error('Error en pendientesDirector: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar compensaciones pendientes'
            ], 500);
        }
    }

    // Aprobar o rechazar compensación como supervisor

    public function aprobarRechazarSupervisor(Request $request, $id)
    {
        Log::info('Supervisor aprobando/rechazando compensación:', [
            'compensacion_id' => $id,
            'accion' => $request->accion,
            'supervisor_id' => Auth::id()
        ]);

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

        $compensacion = Compensacion::with(['usuario', 'aprobaciones.aprobador', 'horasExtras'])->find($id);

        if (!$compensacion) {
            return response()->json([
                'success' => false,
                'message' => 'Compensación no encontrada'
            ], 404);
        }

        $user = Auth::user();

        if ($user->rol !== 'Supervisor') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }

        // Validar que esté pendiente
        if ($compensacion->estatus !== 'pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Esta compensación ya ha sido procesada'
            ], 400);
        }

        // Validar que sea de un colaborador
        if ($compensacion->usuario->rol !== 'Colaborador') {
            return response()->json([
                'success' => false,
                'message' => 'Solo puedes aprobar compensaciones de colaboradores'
            ], 400);
        }

        // Validar que no sea propia
        if ($compensacion->user_id == $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes aprobar tu propia compensación'
            ], 400);
        }

        DB::beginTransaction();
        try {
            if ($request->accion === 'aprobar') {
                $compensacion->estatus = 'aprobado_supervisor';
                $mensaje = 'Compensación aprobada exitosamente. Será revisada por el director.';
            } else {
                $compensacion->estatus = 'rechazado';
                $mensaje = 'Compensación rechazada exitosamente.';
            }

            $compensacion->save();
            Log::info('Estatus actualizado:', ['nuevo_estatus' => $compensacion->estatus]);

            // Registrar aprobación
            $aprobacion = new AprobacionCompensacion();
            $aprobacion->compensacion_id = $compensacion->id;
            $aprobacion->aprobador_id = $user->id;
            $aprobacion->rol_aprobador = 'Supervisor';
            $aprobacion->comentario = $request->comentario;
            $aprobacion->save();
            Log::info('Aprobación registrada:', ['aprobacion_id' => $aprobacion->id]);

            DB::commit();
            Log::info('Compensación procesada por supervisor exitosamente');

            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'data' => $compensacion->load(['usuario', 'aprobaciones.aprobador', 'horasExtras'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al procesar compensación (supervisor): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la compensación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function marcarHorasComoUtilizadas($compensacion, $horasAprobadas)
    {
        try {
            $relaciones = DB::table('compensacion_hora_extra')
                ->where('compensacion_id', $compensacion->id)
                ->get();

            $horasPorAprobar = $horasAprobadas;

            foreach ($relaciones as $relacion) {
                if ($horasPorAprobar <= 0) break;

                $horaExtra = HoraExtra::find($relacion->hora_extra_id);
                if (!$horaExtra) continue;

                $horasUtilizadas = min($relacion->horas_utilizadas, $horasPorAprobar);

                $liberacion = HoraExtraLiberada::where('hora_extra_id', $relacion->hora_extra_id)
                    ->where('compensacion_id', $compensacion->id)
                    ->where('usuario_id', $compensacion->user_id)
                    ->first();

                if ($liberacion) {
                    $liberacion->horas_liberadas = $horasUtilizadas;
                    $liberacion->es_permanente = true;
                    $liberacion->save();
                }

                $horasPorAprobar -= $horasUtilizadas;
            }

            Log::info('Horas marcadas como utilizadas permanentemente', [
                'compensacion_id' => $compensacion->id,
                'horas_aprobadas' => $horasAprobadas
            ]);
        } catch (\Exception $e) {
            Log::error('Error en marcarHorasComoUtilizadas: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getHorasLiberadasUsuario()
    {
        try {
            $user = Auth::user();

            Log::info('Obteniendo horas liberadas para usuario:', ['user_id' => $user->id]);

            if (!Schema::hasTable('horas_extras_liberadas')) {
                return response()->json([
                    'success' => true,
                    'data' => []
                ]);
            }

            // Obtener horas liberadas con detalles
            $horasLiberadas = HoraExtraLiberada::where('usuario_id', $user->id)
                ->get()
                ->map(function ($item) {
                    return [
                        'hora_extra_id' => $item->hora_extra_id,
                        'horas_liberadas' => $item->horas_liberadas,
                        'es_parcial' => $item->es_parcial,
                        'horas_utilizadas_originales' => $item->horas_utilizadas_originales,
                        'horas_disponibles_despues' => $item->horas_disponibles_despues
                    ];
                });

            Log::info('Horas liberadas encontradas:', [
                'user_id' => $user->id,
                'count' => $horasLiberadas->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => $horasLiberadas
            ]);
        } catch (\Exception $e) {
            Log::error('Error obteniendo horas liberadas: ' . $e->getMessage());
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }
    }

    public function show($id)
    {
        try {
            $user = Auth::user();

            $compensacion = Compensacion::with([
                'usuario',
                'horasExtras',
                'aprobaciones.aprobador'
            ])->find($id);

            if (!$compensacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'Compensación no encontrada'
                ], 404);
            }

            if ($user->rol === 'Colaborador' && $compensacion->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para ver esta compensación'
                ], 403);
            }

            $data = [
                'id' => $compensacion->id,
                'fecha_compensacion' => $compensacion->fecha_compensacion,
                'horas_solicitadas' => $compensacion->horas_solicitadas,
                'horas_aprobadas' => $compensacion->horas_aprobadas,
                'tipo' => $compensacion->tipo,
                'motivo' => $compensacion->motivo,
                'estatus' => $compensacion->estatus,
                'created_at' => $compensacion->created_at,
                'updated_at' => $compensacion->updated_at,
                'usuario' => $compensacion->usuario ? [
                    'id' => $compensacion->usuario->id,
                    'nombre' => $compensacion->usuario->name ?? $compensacion->usuario->nombre ?? 'N/A',
                    'correo' => $compensacion->usuario->email ?? $compensacion->usuario->correo ?? 'N/A',
                ] : null,
                'horas_extras' => $compensacion->horasExtras->map(function ($horaExtra) {
                    return [
                        'id' => $horaExtra->id,
                        'fecha' => $horaExtra->fecha,
                        'hora_inicio' => $horaExtra->hora_inicio,
                        'hora_fin' => $horaExtra->hora_fin,
                        'total_horas' => $horaExtra->total_horas,
                        'titulo_actividad' => $horaExtra->titulo_actividad,
                        'descripcion_actividad' => $horaExtra->descripcion_actividad,
                        'estatus' => $horaExtra->estatus
                    ];
                })->toArray(),
                'aprobaciones' => $compensacion->aprobaciones->map(function ($aprobacion) {
                    return [
                        'id' => $aprobacion->id,
                        'aprobador_name' => $aprobacion->aprobador ? $aprobacion->aprobador->name : 'Sistema',
                        'rol_aprobador' => $aprobacion->rol_aprobador,
                        'comentario' => $aprobacion->comentario,
                        'estatus' => $aprobacion->estatus,
                        'accion' => $aprobacion->accion,
                        'created_at' => $aprobacion->created_at
                    ];
                })->toArray()
            ];

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Error al cargar la compensación'
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            $query = Compensacion::with(['usuario', 'aprobaciones.aprobador', 'horasExtras'])
                ->orderBy('created_at', 'desc');

            if ($request->has('estatus')) {
                $query->where('estatus', $request->estatus);
            }

            if ($user->rol === 'Supervisor') {
                $colaboradoresIds = User::where('rol', 'Colaborador')
                    ->pluck('id');

                $query->whereIn('user_id', $colaboradoresIds);
            } elseif ($user->rol === 'Colaborador') {
                $query->where('user_id', $user->id);
            }

            $compensaciones = $query->get();

            Log::info('Compensaciones obtenidas:', [
                'user_id' => $user->id,
                'rol' => $user->rol,
                'count' => $compensaciones->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => $compensaciones
            ]);
        } catch (\Exception $e) {
            Log::error('Error en index compensaciones: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar compensaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function marcarUtilizada($id)
    {
        try {
            $user = Auth::user();

            $compensacion = Compensacion::find($id);

            if (!$compensacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'Compensación no encontrada'
                ], 404);
            }

            if ($compensacion->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para realizar esta acción'
                ], 403);
            }

            if ($compensacion->estatus !== 'aprobado') {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo las compensaciones aprobadas pueden marcarse como utilizadas'
                ], 400);
            }

            if (now()->toDateString() < $compensacion->fecha_compensacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'La fecha de compensación aún no ha llegado'
                ], 400);
            }

            $compensacion->estatus = 'utilizado';
            $compensacion->save();

            Log::info('Compensación marcada como utilizada:', [
                'compensacion_id' => $compensacion->id,
                'user_id' => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Compensación marcada como utilizada',
                'data' => $compensacion->load(['usuario', 'aprobaciones.aprobador'])
            ]);
        } catch (\Exception $e) {
            Log::error('Error al marcar compensación como utilizada: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al marcar la compensación como utilizada'
            ], 500);
        }
    }

    private function calcularHorasDisponibles($userId)
    {
        $horasAprobadas = HoraExtra::where('user_id', $userId)
            ->where('estatus', 'Aprobado')
            ->sum('total_horas');

        $horasCompensadas = Compensacion::where('user_id', $userId)
            ->whereIn('estatus', ['aprobado', 'utilizado'])
            ->sum('horas_solicitadas');

        return max(0, $horasAprobadas - $horasCompensadas);
    }

    public static function horasDisponiblesParaCompensacion($userId)
    {
        $horasAprobadas = HoraExtra::where('user_id', $userId)
            ->where('estatus', 'Aprobado')
            ->sum('total_horas');

        $horasCompensadas = Compensacion::where('user_id', $userId)
            ->whereIn('estatus', ['aprobado', 'utilizado'])
            ->sum('horas_solicitadas');

        return max(0, $horasAprobadas - $horasCompensadas);
    }

    public function getHorasDisponiblesUsuario()
    {
        try {
            $user = Auth::user();

            Log::info('Calculando horas disponibles para usuario:', ['user_id' => $user->id]);

            $horasAprobadas = HoraExtra::where('user_id', $user->id)
                ->where('estatus', 'Aprobado')
                ->sum('total_horas');

            $horasUtilizadas = Compensacion::where('user_id', $user->id)
                ->whereIn('estatus', ['aprobado', 'utilizado'])
                ->sum('horas_aprobadas');

            if ($horasUtilizadas == 0) {
                $horasUtilizadas = Compensacion::where('user_id', $user->id)
                    ->whereIn('estatus', ['aprobado', 'utilizado'])
                    ->sum('horas_solicitadas');
            }

            $horasDisponibles = max(0, $horasAprobadas - $horasUtilizadas);

            Log::info('Resultado cálculo horas:', [
                'horas_aprobadas' => $horasAprobadas,
                'horas_utilizadas' => $horasUtilizadas,
                'horas_disponibles' => $horasDisponibles
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'horas_disponibles' => (float) $horasDisponibles,
                    'horas_aprobadas' => (float) $horasAprobadas,
                    'horas_utilizadas' => (float) $horasUtilizadas
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error calculando horas disponibles: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al calcular horas disponibles'
            ], 500);
        }
    }

    public function aprobarRechazarDirector(Request $request, $id)
    {
        Log::info('Director aprobando/rechazando compensación:', [
            'compensacion_id' => $id,
            'accion' => $request->accion,
            'horas_aprobadas' => $request->horas_aprobadas ?? null,
            'director_id' => Auth::id()
        ]);

        $validator = Validator::make($request->all(), [
            'accion' => 'required|in:aprobar,rechazar',
            'comentario' => 'nullable|string|max:500',
            'horas_aprobadas' => 'required_if:accion,aprobar|numeric|min:0.5'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $compensacion = Compensacion::with(['usuario', 'aprobaciones.aprobador', 'horasExtras'])->find($id);

        if (!$compensacion) {
            return response()->json([
                'success' => false,
                'message' => 'Compensación no encontrada'
            ], 404);
        }

        $user = Auth::user();

        if ($user->rol !== 'Director') {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado'
            ], 403);
        }

        $estatusValidos = ['aprobado_supervisor', 'pendiente_director'];
        if (!in_array($compensacion->estatus, $estatusValidos)) {
            return response()->json([
                'success' => false,
                'message' => 'Esta compensación no está disponible para aprobación del director. Estatus actual: ' . $compensacion->estatus
            ], 400);
        }

        DB::beginTransaction();
        try {
            if ($request->accion === 'aprobar') {
                $horasAprobadas = $request->horas_aprobadas ?? $compensacion->horas_solicitadas;

                if ($horasAprobadas > $compensacion->horas_solicitadas) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No puedes aprobar más horas de las solicitadas'
                    ], 400);
                }

                if ($horasAprobadas < 0.5) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Debes aprobar al menos 0.5 horas'
                    ], 400);
                }

                $compensacion->estatus = 'aprobado';
                $compensacion->horas_aprobadas = $horasAprobadas;

                $this->marcarHorasComoPermanentes($compensacion, $horasAprobadas);

                if ($horasAprobadas == $compensacion->horas_solicitadas) {
                    $mensaje = 'Compensación aprobada exitosamente por ' . $horasAprobadas . ' horas.';
                } else {
                    $mensaje = 'Compensación aprobada parcialmente: ' . $horasAprobadas . ' de ' . $compensacion->horas_solicitadas . ' horas.';
                    $mensaje .= ' ' . ($compensacion->horas_solicitadas - $horasAprobadas) . ' horas fueron liberadas para futuras compensaciones.';
                }

                if ($horasAprobadas < $compensacion->horas_solicitadas) {
                    $this->liberarHorasExtrasNoUtilizadas($compensacion, $horasAprobadas);
                }
            } else {
                $compensacion->estatus = 'rechazado';
                $compensacion->horas_aprobadas = 0;
                $mensaje = 'Compensación rechazada exitosamente. Se liberaron todas las horas para futuras compensaciones.';

                $this->liberarHorasExtrasNoUtilizadas($compensacion, 0);
            }

            $compensacion->save();

            // Registrar aprobación
            $aprobacion = new AprobacionCompensacion();
            $aprobacion->compensacion_id = $compensacion->id;
            $aprobacion->aprobador_id = $user->id;
            $aprobacion->rol_aprobador = 'Director';
            $aprobacion->comentario = $request->comentario ?: ($request->accion === 'aprobar' ? 'Aprobado por director' : 'Rechazado por director');
            $aprobacion->horas_solicitadas = $compensacion->horas_solicitadas;
            $aprobacion->horas_aprobadas = $request->accion === 'aprobar' ? $horasAprobadas : 0;
            $aprobacion->horas_no_aprobadas = $compensacion->horas_solicitadas - ($aprobacion->horas_aprobadas ?? 0);
            $aprobacion->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'data' => $compensacion->load(['usuario', 'aprobaciones.aprobador', 'horasExtras'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al procesar compensación (director): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la compensación: ' . $e->getMessage()
            ], 500);
        }
    }

    private function marcarHorasComoPermanentes($compensacion, $horasAprobadas)
    {
        try {
            $relaciones = DB::table('compensacion_hora_extra')
                ->where('compensacion_id', $compensacion->id)
                ->orderBy('created_at', 'asc')
                ->get();

            $horasRestantesPorAprobar = $horasAprobadas;

            foreach ($relaciones as $relacion) {
                if ($horasRestantesPorAprobar <= 0) break;

                $horasDeEstaRelacion = min($relacion->horas_utilizadas, $horasRestantesPorAprobar);

                $liberacionExistente = HoraExtraLiberada::where('hora_extra_id', $relacion->hora_extra_id)
                    ->where('compensacion_id', $compensacion->id)
                    ->where('usuario_id', $compensacion->user_id)
                    ->first();

                if ($liberacionExistente) {
                    $liberacionExistente->horas_liberadas = $horasDeEstaRelacion;
                    $liberacionExistente->es_parcial = ($horasDeEstaRelacion < $relacion->horas_utilizadas);
                    $liberacionExistente->save();

                    Log::info('Liberación actualizada como permanente:', [
                        'liberacion_id' => $liberacionExistente->id,
                        'horas' => $horasDeEstaRelacion
                    ]);
                }

                $horasRestantesPorAprobar -= $horasDeEstaRelacion;
            }

            Log::info('Horas marcadas como permanentes:', [
                'compensacion_id' => $compensacion->id,
                'horas_aprobadas' => $horasAprobadas
            ]);
        } catch (\Exception $e) {
            Log::error('Error en marcarHorasComoPermanentes: ' . $e->getMessage());
            throw $e;
        }
    }

    private function liberarHorasExtrasNoUtilizadas($compensacion, $horasAprobadas)
    {
        try {
            $horasNoAprobadas = $compensacion->horas_solicitadas - $horasAprobadas;

            if ($horasNoAprobadas <= 0) {
                return;
            }

            $relaciones = DB::table('compensacion_hora_extra')
                ->where('compensacion_id', $compensacion->id)
                ->orderBy('created_at', 'asc')
                ->get();

            $horasALiberar = $horasNoAprobadas;

            foreach ($relaciones as $relacion) {
                if ($horasALiberar <= 0) break;

                $horaExtraId = $relacion->hora_extra_id;
                $horasUtilizadasOriginales = $relacion->horas_utilizadas;

                $horasALiberarDeEsta = min($horasUtilizadasOriginales, $horasALiberar);

                $liberacionExistente = HoraExtraLiberada::where('hora_extra_id', $horaExtraId)
                    ->where('compensacion_id', $compensacion->id)
                    ->where('usuario_id', $compensacion->user_id)
                    ->first();

                if ($liberacionExistente) {
                    $liberacionExistente->horas_liberadas -= $horasALiberarDeEsta;
                    $liberacionExistente->save();
                }

                $nuevasHorasUtilizadas = $horasUtilizadasOriginales - $horasALiberarDeEsta;

                if ($nuevasHorasUtilizadas <= 0) {
                    DB::table('compensacion_hora_extra')
                        ->where('compensacion_id', $compensacion->id)
                        ->where('hora_extra_id', $horaExtraId)
                        ->delete();
                } else {
                    DB::table('compensacion_hora_extra')
                        ->where('compensacion_id', $compensacion->id)
                        ->where('hora_extra_id', $horaExtraId)
                        ->update(['horas_utilizadas' => $nuevasHorasUtilizadas]);
                }

                $horasALiberar -= $horasALiberarDeEsta;
            }

            Log::info('Horas liberadas:', [
                'compensacion_id' => $compensacion->id,
                'horas_liberadas' => $horasNoAprobadas
            ]);
        } catch (\Exception $e) {
            Log::error('Error en liberarHorasExtrasNoUtilizadas: ' . $e->getMessage());
            throw $e;
        }
    }
}
