<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditoriaClinica
{
    public function registrar(Request $request, string $modulo, string $accion, string $entidad, ?int $registro, string $detalle): void
    {
        DB::table('accion')->insertOrIgnore(['nombre_accion' => $accion]);

        DB::table('auditoria')->insert([
            'id_usuario' => $request->user()->getKey(),
            'id_modulo' => DB::table('modulo')->where('codigo_modulo', $modulo)->value('id_modulo'),
            'id_accion' => DB::table('accion')->where('nombre_accion', $accion)->value('id_accion'),
            'ip_origen' => $request->ip(),
            'detalle_accion' => $detalle,
            'entidad_afectada' => $entidad,
            'id_registro_afectado' => $registro,
        ]);
    }
}
