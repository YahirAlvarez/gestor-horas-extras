<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HoraExtraController;
use App\Http\Controllers\AprobacionController;
use App\Http\Controllers\CompensacionController;
use App\Http\Controllers\UserController;
use Illuminate\Auth\Events\Login;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    // Ruta para obtener el usuario actual
    Route::get('/user', [AuthController::class, 'user']);

    // Ruta para logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // RUTAS PARA HORAS EXTRAS
    Route::get('/horas-extras/estadisticas', [HoraExtraController::class, 'estadisticas']);
    Route::get('/historial-combinado', [HoraExtraController::class, 'historialColaborador']);
    Route::get('/horas-extras', [HoraExtraController::class, 'index']);
    Route::post('/horas-extras', [HoraExtraController::class, 'store']);
    Route::get('/mis-actividades', [HoraExtraController::class, 'misActividades']);

    // Rutas con parámetros
    Route::get('/horas-extras/{id}', [HoraExtraController::class, 'show']);
    Route::get('/horas-extras/{id}/evidencia', [HoraExtraController::class, 'mostrarEvidencia']);
    Route::get('/horas-extras/{id}/evidencia-descargar', [HoraExtraController::class, 'descargarEvidencia']);

    // RUTAS PARA APROBACIONES
    Route::get('/supervisor/pendientes', [AprobacionController::class, 'pendientesSupervisor']);
    Route::get('/director/pendientes', [AprobacionController::class, 'pendientesDirector']);
    Route::get('/pendientes-supervisor', [AprobacionController::class, 'pendientesSupervisor']);
    Route::get('/pendientes-director', [AprobacionController::class, 'pendientesDirector']);

    Route::post('/supervisor/aprobar/{id}', [AprobacionController::class, 'aprobarRechazarSupervisor']);
    Route::post('/director/aprobar/{id}', [AprobacionController::class, 'aprobarRechazarDirector']);
    Route::post('/horas-extras/{id}/aprobar-rechazar', [AprobacionController::class, 'aprobarRechazar']);

    // RUTAS PARA HISTORIAL
    Route::get('/historial/supervisor', [AprobacionController::class, 'getHistorialSupervisor']);
    Route::get('/historial/director', [AprobacionController::class, 'getHistorialDirector']);
    Route::get('/historial/colaborador', [AprobacionController::class, 'getHistorialColaborador']);

    // RUTAS PARA COMPENSACIONES
    Route::get('/horas-disponibles', [CompensacionController::class, 'horasDisponibles']);
    Route::get('/mis-compensaciones', [CompensacionController::class, 'misCompensaciones']);
    Route::get('/compensaciones', [CompensacionController::class, 'index']);
    Route::post('/compensaciones', [CompensacionController::class, 'store']);

    Route::get('/compensaciones/pendientes-supervisor', [CompensacionController::class, 'pendientesSupervisor']);
    Route::get('/compensaciones/pendientes-director', [CompensacionController::class, 'pendientesDirector']);
    Route::get('/compensaciones/{id}', [CompensacionController::class, 'show']);
    Route::post('/compensaciones/{id}/utilizar', [CompensacionController::class, 'marcarUtilizada']);
    Route::post('/compensaciones/{id}/aprobar-supervisor', [CompensacionController::class, 'aprobarRechazarSupervisor']);
    Route::post('/compensaciones/{id}/aprobar-director', [CompensacionController::class, 'aprobarRechazarDirector']);

    // RUTAS PARA USUARIOSA
    Route::get('/usuarios', [UserController::class, 'index']);
    Route::get('/usuarios/colaboradores', [UserController::class, 'colaboradores']);

    // Horas liberadas
    Route::get('/horas-liberadas', [CompensacionController::class, 'getHorasLiberadasUsuario']);
    Route::get('/mis-horas-extras-estado', [HoraExtraController::class, 'getMisHorasExtrasEstado']);

    // Aprobar compensación con ajuste de horas (director)
    Route::post('/compensaciones/{id}/aprobar-director', [CompensacionController::class, 'aprobarRechazarDirector']);
    Route::get('/horas-disponibles', [CompensacionController::class, 'getHorasDisponiblesUsuario']);

});
