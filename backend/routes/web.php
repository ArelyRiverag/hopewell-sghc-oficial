<?php

use App\Http\Controllers\AccesoSghcController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DiagnosticoController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\EspecialidadController;
use App\Http\Controllers\ExpedienteController;
use App\Http\Controllers\HospitalClinicaController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PadecimientoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\TratamientoRecetaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/acceso', fn () => view('acceso-sghc'))->middleware('guest')->name('login');
Route::get('/sghc', [AccesoSghcController::class, 'inicio'])->middleware('auth')->name('sghc.inicio');
Route::redirect('/dashboard', '/sghc');
Route::post('/acceso', [AccesoSghcController::class, 'entrar'])->middleware(['guest', 'throttle:5,1'])->name('sghc.entrar');

Route::middleware('auth')->group(function () {
    Route::post('/salir', [AccesoSghcController::class, 'salir'])->name('sghc.salir');
    Route::post('/verificacion/enviar', [AccesoSghcController::class, 'enviar'])
        ->middleware('throttle:3,10')->name('sghc.verificacion.enviar');
    Route::get('/verificacion/{token}', fn (string $token) => view('acceso-sghc', compact('token')))
        ->where('token', '[a-f0-9]{64}')->name('sghc.verificacion.formulario');
    Route::post('/verificacion/{token}', [AccesoSghcController::class, 'confirmar'])
        ->where('token', '[a-f0-9]{64}')->middleware('throttle:10,1')->name('sghc.verificacion.confirmar');
});

$identificador = function (string $valor): int {
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    abort_if($id === false, 404);

    return $id;
};
Route::bind('paciente', $identificador);
Route::bind('consulta', $identificador);
Route::bind('diagnostico', $identificador);
Route::bind('tratamiento', $identificador);
Route::bind('padecimiento', $identificador);
Route::bind('medico', $identificador);
Route::bind('especialidad', $identificador);
Route::bind('sede', $identificador);
Route::bind('consultorio', $identificador);
Route::bind('cita', $identificador);
Route::bind('reporte', $identificador);

Route::middleware(['auth', 'can:consultar-auditoria', 'cache.headers:private;no_store'])
    ->prefix('auditoria')->name('auditoria.')->group(function () {
        Route::get('/', [AuditoriaController::class, 'index'])->name('index');
        Route::post('/exportaciones', [AuditoriaController::class, 'exportar'])->name('exportar');
    });

Route::middleware(['auth', 'can:gestionar-reportes', 'cache.headers:private;no_store'])
    ->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('/nuevo', [ReporteController::class, 'create'])->name('create');
        Route::post('/', [ReporteController::class, 'store'])->name('store');
        Route::get('/{reporte}', [ReporteController::class, 'show'])->whereNumber('reporte')->name('show');
    });

Route::middleware(['auth', 'can:gestionar-citas', 'cache.headers:private;no_store'])
    ->prefix('citas')->name('citas.')->group(function () {
        Route::get('/', [CitaController::class, 'index'])->name('index');
        Route::get('/nueva', [CitaController::class, 'create'])->name('create');
        Route::post('/', [CitaController::class, 'store'])->name('store');
        Route::get('/{cita}', [CitaController::class, 'show'])->whereNumber('cita')->name('show');
    });

Route::middleware(['auth', 'can:gestionar-sedes', 'cache.headers:private;no_store'])
    ->prefix('sedes')->name('sedes.')->group(function () {
        Route::get('/', [HospitalClinicaController::class, 'index'])->name('index');
        Route::get('/nueva', [HospitalClinicaController::class, 'create'])->name('create');
        Route::post('/', [HospitalClinicaController::class, 'store'])->name('store');
        Route::get('/{sede}', [HospitalClinicaController::class, 'show'])->whereNumber('sede')->name('show');
        Route::prefix('/{sede}/consultorios')->where(['sede' => '[0-9]+'])->name('consultorios.')->group(function () {
            Route::get('/nuevo', [HospitalClinicaController::class, 'createConsultorio'])->name('create');
            Route::post('/', [HospitalClinicaController::class, 'storeConsultorio'])->name('store');
            Route::get('/{consultorio}', [HospitalClinicaController::class, 'showConsultorio'])->whereNumber('consultorio')->name('show');
        });
    });

Route::middleware(['auth', 'can:gestionar-especialidades', 'cache.headers:private;no_store'])
    ->prefix('especialidades')->name('especialidades.')->group(function () {
        Route::get('/', [EspecialidadController::class, 'index'])->name('index');
        Route::get('/nueva', [EspecialidadController::class, 'create'])->name('create');
        Route::post('/', [EspecialidadController::class, 'store'])->name('store');
        Route::get('/{especialidad}', [EspecialidadController::class, 'show'])->whereNumber('especialidad')->name('show');
        Route::post('/{especialidad}/baja', [EspecialidadController::class, 'darDeBaja'])->whereNumber('especialidad')->name('baja');
    });

Route::middleware(['auth', 'can:gestionar-medicos', 'cache.headers:private;no_store'])
    ->prefix('medicos')->name('medicos.')->group(function () {
        Route::get('/', [DoctorController::class, 'index'])->name('index');
        Route::get('/nuevo', [DoctorController::class, 'create'])->name('create');
        Route::post('/', [DoctorController::class, 'store'])->name('store');
        Route::get('/{medico}', [DoctorController::class, 'show'])->whereNumber('medico')->name('show');
    });

Route::middleware(['auth', 'can:gestionar-padecimientos', 'cache.headers:private;no_store'])
    ->prefix('padecimientos')->name('padecimientos.')->group(function () {
        Route::get('/', [PadecimientoController::class, 'index'])->name('index');
        Route::get('/nuevo', [PadecimientoController::class, 'create'])->name('create');
        Route::post('/', [PadecimientoController::class, 'store'])->name('store');
        Route::get('/{padecimiento}', [PadecimientoController::class, 'show'])->whereNumber('padecimiento')->name('show');
    });

Route::middleware(['auth', 'can:gestionar-pacientes', 'cache.headers:private;no_store'])
    ->prefix('pacientes')->name('pacientes.')->group(function () {
        Route::get('/', [PacienteController::class, 'index'])->name('index');
        Route::get('/nuevo', [PacienteController::class, 'create'])->name('create');
        Route::post('/', [PacienteController::class, 'store'])->name('store');
        Route::get('/{paciente}', [PacienteController::class, 'show'])->whereNumber('paciente')->name('show');
        Route::post('/{paciente}/expediente', [ExpedienteController::class, 'store'])->whereNumber('paciente')->name('expediente.store');
        Route::prefix('/{paciente}/consultas')->where(['paciente' => '[0-9]+'])->name('consultas.')->group(function () {
            Route::get('/', [ConsultaController::class, 'index'])->name('index');
            Route::get('/nueva', [ConsultaController::class, 'create'])->name('create');
            Route::post('/', [ConsultaController::class, 'store'])->name('store');
            Route::get('/{consulta}', [ConsultaController::class, 'show'])->whereNumber('consulta')->name('show');
            Route::prefix('/{consulta}/diagnosticos')->where(['consulta' => '[0-9]+'])->name('diagnosticos.')->group(function () {
                Route::get('/', [DiagnosticoController::class, 'index'])->name('index');
                Route::get('/nuevo', [DiagnosticoController::class, 'create'])->name('create');
                Route::post('/', [DiagnosticoController::class, 'store'])->name('store');
                Route::prefix('/{diagnostico}/tratamientos')->where(['diagnostico' => '[0-9]+'])->name('tratamientos.')->group(function () {
                    Route::get('/', [TratamientoRecetaController::class, 'index'])->name('index');
                    Route::get('/nuevo', [TratamientoRecetaController::class, 'create'])->name('create');
                    Route::post('/', [TratamientoRecetaController::class, 'store'])->name('store');
                    Route::get('/{tratamiento}', [TratamientoRecetaController::class, 'show'])->whereNumber('tratamiento')->name('show');
                    Route::get('/{tratamiento}/recetas/nueva', [TratamientoRecetaController::class, 'createReceta'])
                        ->whereNumber('tratamiento')->name('recetas.create');
                    Route::post('/{tratamiento}/recetas', [TratamientoRecetaController::class, 'storeReceta'])
                        ->whereNumber('tratamiento')->name('recetas.store');
                });
            });
        });
    });
