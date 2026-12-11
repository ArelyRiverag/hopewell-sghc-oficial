<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CrearAdministradorSghc extends Command
{
    protected $signature = 'sghc:crear-administrador';

    protected $description = 'Crea y audita el primer administrador del SGHC';

    public function handle(): int
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->error('El SGHC requiere PostgreSQL.');

            return self::FAILURE;
        }

        $correo = mb_strtolower(trim((string) $this->ask('Correo del administrador')));
        $contrasena = $this->secret('Contraseña del administrador (mínimo 15 caracteres)');
        $confirmacion = $this->secret('Repite la contraseña');

        $validador = Validator::make(
            ['correo' => $correo, 'contrasena' => $contrasena, 'contrasena_confirmation' => $confirmacion],
            ['correo' => 'required|email|max:255', 'contrasena' => 'required|string|min:15|confirmed'],
        );

        if ($validador->fails() || strlen((string) $contrasena) > 72 || str_contains((string) $contrasena, "\0")) {
            $this->error('Revisa el correo y la confirmación. La contraseña debe tener como mínimo 15 caracteres y como máximo 72 bytes.');

            return self::FAILURE;
        }

        $hash = Hash::make($contrasena);

        $creado = DB::transaction(function () use ($correo, $hash): bool {
            DB::statement('LOCK TABLE cuenta_usuario IN SHARE ROW EXCLUSIVE MODE');

            if (DB::table('cuenta_usuario')->exists()) {
                return false;
            }

            $modulo = DB::table('modulo')->insertOrIgnore([
                'codigo_modulo' => 'M01',
                'nombre_modulo' => 'Gestión de usuarios y accesos',
            ]);
            $modulo = DB::table('modulo')->where('codigo_modulo', 'M01')->value('id_modulo');

            $accion = DB::table('accion')->insertGetId([
                'nombre_accion' => 'ALTA_ADMINISTRADOR_INICIAL',
            ], 'id_accion');

            $usuario = DB::table('cuenta_usuario')->insertGetId([
                'correo_electronico' => $correo,
                'contrasena_hash' => $hash,
                'tipo_cuenta' => 'INTERNA',
            ], 'id_usuario');

            $rol = DB::table('rol')->insertGetId([
                'nombre_rol' => 'ADMINISTRADOR',
                'descripcion' => 'Administración inicial del SGHC',
            ], 'id_rol');

            DB::table('usuario_rol')->insert([
                'id_usuario' => $usuario,
                'id_rol' => $rol,
                'asignado_por' => $usuario,
            ]);

            DB::table('auditoria')->insert([
                'id_usuario' => $usuario,
                'id_modulo' => $modulo,
                'id_accion' => $accion,
                'id_rol' => $rol,
                'detalle_accion' => 'Inicialización del administrador desde la consola',
                'entidad_afectada' => 'cuenta_usuario',
                'id_registro_afectado' => $usuario,
            ]);

            return true;
        });

        if (! $creado) {
            $this->error('La inicialización requiere una base SGHC sin cuentas.');

            return self::FAILURE;
        }

        $this->info('Administrador registrado y auditado. Su cuenta queda pendiente de verificación.');

        return self::SUCCESS;
    }
}
