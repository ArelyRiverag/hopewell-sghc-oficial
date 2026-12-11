<?php

namespace App\Providers;

use App\Models\CuentaUsuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $administradorVerificado = fn (CuentaUsuario $cuenta): bool =>
            $cuenta->tipo_cuenta === 'INTERNA'
            && $cuenta->estado_cuenta === 'ACTIVA'
            && $cuenta->correo_verificado
            && DB::table('usuario_rol')
                ->join('rol', 'rol.id_rol', '=', 'usuario_rol.id_rol')
                ->where('usuario_rol.id_usuario', $cuenta->getKey())
                ->where('rol.nombre_rol', 'ADMINISTRADOR')
                ->where('rol.estado', 'ACTIVO')
                ->exists();

        Gate::define('gestionar-pacientes', $administradorVerificado);
        Gate::define('gestionar-padecimientos', $administradorVerificado);
        Gate::define('gestionar-medicos', $administradorVerificado);
        Gate::define('gestionar-especialidades', $administradorVerificado);
        Gate::define('gestionar-sedes', $administradorVerificado);
        Gate::define('gestionar-citas', $administradorVerificado);
        Gate::define('gestionar-reportes', $administradorVerificado);
        Gate::define('consultar-auditoria', $administradorVerificado);
    }
}
