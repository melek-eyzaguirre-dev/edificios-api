<?php

use App\Http\Controllers\AdministradoraController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CondominioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EncomiendaController;
use App\Http\Controllers\EspacioComunController;
use App\Http\Controllers\EstacionamientoController;
use App\Http\Controllers\EstacionamientoOcupacionController;
use App\Http\Controllers\FeedbackResidenteController;
use App\Http\Controllers\GastoComunController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\NovedadController;
use App\Http\Controllers\PersonalController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\ResidenteController;
use App\Http\Controllers\SolicitudAusenciaController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\UnidadController;
use App\Http\Controllers\VisitaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register-residente', [AuthController::class, 'registerResident']);
Route::get('/condominios/{condominio}/logo', [CondominioController::class, 'logo']);

Route::middleware('auth:sanctum')->group(function () {
    // Sesión y perfil propio (cualquier usuario autenticado)
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/mi-condominio', [CondominioController::class, 'miCondominio']);

    // 1. Operaciones exclusivas de Administración
    Route::middleware('rol:super_admin,admin_administradora,admin_condominio')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

        Route::apiResource('administradoras', AdministradoraController::class)->only(['index', 'store', 'show']);
        Route::apiResource('condominios', CondominioController::class)->only(['index', 'store', 'show']);
        Route::post('condominios/{condominio}/branding', [CondominioController::class, 'updateBranding']);
        Route::apiResource('unidades', UnidadController::class)->only(['store', 'show']);
        Route::apiResource('personal', PersonalController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('proveedores', ProveedorController::class)->only(['index', 'store', 'update']);

        Route::post('espacios-comunes', [EspacioComunController::class, 'store']);

        Route::get('inventario', [InventarioController::class, 'index']);
        Route::post('inventario', [InventarioController::class, 'store']);
        Route::post('inventario/{articuloInventario}/movimientos', [InventarioController::class, 'movement']);

        Route::get('gastos-comunes', [GastoComunController::class, 'index']);
        Route::get('gastos-comunes/{periodoGastoComun}/detalle', [GastoComunController::class, 'detail']);
        Route::post('gastos-comunes', [GastoComunController::class, 'store']);
        Route::post('gastos-comunes/{periodoGastoComun}/cargos', [GastoComunController::class, 'charges']);
        Route::post('gastos-comunes/{periodoGastoComun}/distribuir', [GastoComunController::class, 'distribute']);
        Route::post('gastos-comunes/cargos/{cargoGastoComun}/pagos', [GastoComunController::class, 'pay']);

        Route::patch('solicitudes-ausencia/{solicitudAusencia}', [SolicitudAusenciaController::class, 'update']);
    });

    // 2. Operaciones de Conserjería, Portería y Administración
    Route::middleware('rol:super_admin,admin_administradora,admin_condominio,conserje')->group(function () {
        Route::apiResource('turnos', TurnoController::class)->only(['index', 'store']);
        Route::apiResource('estacionamientos', EstacionamientoController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('ocupaciones-estacionamiento', EstacionamientoOcupacionController::class)->only(['index', 'store']);

        Route::get('unidades', [UnidadController::class, 'index']);
        Route::apiResource('categorias', CategoriaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('novedades', NovedadController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('encomiendas', EncomiendaController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('tareas', TareaController::class)->only(['store', 'destroy']);

        Route::apiResource('visitas', VisitaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('visitas/{visita}/reportar-no-autorizada', [VisitaController::class, 'reportarNoAutorizada']);
    });

    // 3. Operaciones de Personal Interno (asistencia y solicitud de ausencias)
    Route::middleware('rol:super_admin,admin_administradora,admin_condominio,conserje,personal,personal_aseo')->group(function () {
        Route::apiResource('asistencias', AsistenciaController::class)->only(['index', 'store']);
        Route::post('asistencias/{asistencia}/entrada', [AsistenciaController::class, 'marcarEntrada']);
        Route::post('asistencias/{asistencia}/salida', [AsistenciaController::class, 'marcarSalida']);

        Route::apiResource('solicitudes-ausencia', SolicitudAusenciaController::class)->only(['index', 'store']);
        Route::get('tareas', [TareaController::class, 'index']);
        Route::patch('tareas/{tarea}', [TareaController::class, 'update']);
    });

    // 4. Operaciones compartidas con Residentes (espacios, reservas y feedback)
    Route::middleware('rol:super_admin,admin_administradora,admin_condominio,conserje,residente')->group(function () {
        Route::get('espacios-comunes', [EspacioComunController::class, 'index']);
        Route::get('encomiendas', [EncomiendaController::class, 'index']);
        Route::apiResource('reservas', ReservaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::apiResource('feedback-residentes', FeedbackResidenteController::class)->only(['index', 'store']);
    });

    // 5. Portal específico del Residente
    Route::middleware('rol:residente')->group(function () {
        Route::get('residente/summary', [ResidenteController::class, 'summary']);
    });
});
