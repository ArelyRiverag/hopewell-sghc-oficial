<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class AuditoriaController extends Controller
{
    private const ZONA = 'America/Mexico_City';

    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $this->filtros($request);
        $eventos = $this->bitacora($filtros)->orderByDesc('id_auditoria')->cursorPaginate(25)
            ->appends(array_filter($filtros));
        $usuarios = DB::table('cuenta_usuario')->orderBy('correo_electronico')->get(['id_usuario', 'correo_electronico']);
        $modulos = DB::table('modulo')->orderBy('codigo_modulo')->get(['id_modulo', 'codigo_modulo', 'nombre_modulo']);
        $acciones = DB::table('accion')->orderBy('nombre_accion')->get(['id_accion', 'nombre_accion']);

        $auditoria->registrar($request, 'M13', 'CONSULTAR_BITACORA', 'auditoria', null, 'Consulta de bitácora de auditoría');

        return view('auditoria.index', compact('eventos', 'usuarios', 'modulos', 'acciones', 'filtros') + ['zona' => self::ZONA]);
    }

    public function exportar(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $this->filtros($request);
        $archivo = tmpfile();
        if ($archivo === false) {
            throw new RuntimeException('No se pudo preparar el archivo temporal de auditoría.');
        }

        try {
            if (fwrite($archivo, "\xEF\xBB\xBF") !== 3) {
                throw new RuntimeException('No se pudo iniciar el archivo de auditoría.');
            }
            $this->escribirFila($archivo, [
                'ID de auditoría', 'Fecha y hora (Ciudad de México)', 'ID de usuario', 'Usuario', 'Código de módulo',
                'Módulo', 'Acción', 'Rol', 'IP de origen', 'Detalle', 'Entidad', 'ID de registro',
            ]);

            $total = 0;
            foreach ($this->bitacora($filtros)->lazyByIdDesc(500, 'auditoria.id_auditoria', 'id_auditoria') as $evento) {
                $this->escribirFila($archivo, [
                    $evento->id_auditoria, CarbonImmutable::parse($evento->fecha_hora)->timezone(self::ZONA)->format('Y-m-d H:i:sP'),
                    $evento->id_usuario, $evento->usuario, $evento->codigo_modulo, $evento->modulo,
                    $evento->accion, $evento->rol, $evento->ip_origen, $evento->detalle_accion,
                    $evento->entidad_afectada, $evento->id_registro_afectado,
                ]);
                $total++;
            }

            if (! rewind($archivo)) {
                throw new RuntimeException('No se pudo leer el archivo de auditoría.');
            }

            $id = DB::transaction(function () use ($request, $auditoria, $filtros, $total) {
                $id = DB::table('exportacion')->insertGetId([
                    'id_usuario' => $request->user()->getKey(),
                    'formato' => 'CSV',
                ], 'id_exportacion');
                $criterios = json_encode(array_filter($filtros), JSON_THROW_ON_ERROR);
                $auditoria->registrar($request, 'M13', 'EXPORTAR_BITACORA', 'exportacion', $id,
                    "Exportación CSV de bitácora, $total eventos. Filtros: $criterios");

                return $id;
            });

            return response()->streamDownload(function () use ($archivo) {
                try {
                    fpassthru($archivo);
                } finally {
                    fclose($archivo);
                }
            }, "bitacora-sghc-$id.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable $error) {
            fclose($archivo);
            throw $error;
        }
    }

    private function filtros(Request $request): array
    {
        return $request->validate([
            'id_usuario' => ['nullable', 'integer', 'min:1', Rule::exists('cuenta_usuario', 'id_usuario')],
            'id_modulo' => ['nullable', 'integer', 'min:1', Rule::exists('modulo', 'id_modulo')],
            'id_accion' => ['nullable', 'integer', 'min:1', Rule::exists('accion', 'id_accion')],
            'fecha_inicio' => ['nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('fecha_inicio'), 'after_or_equal:fecha_inicio')],
        ], ['fecha_fin.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.']);
    }

    private function bitacora(array $filtros): Builder
    {
        $query = DB::table('auditoria')
            ->join('cuenta_usuario', 'cuenta_usuario.id_usuario', '=', 'auditoria.id_usuario')
            ->join('modulo', 'modulo.id_modulo', '=', 'auditoria.id_modulo')
            ->join('accion', 'accion.id_accion', '=', 'auditoria.id_accion')
            ->leftJoin('rol', 'rol.id_rol', '=', 'auditoria.id_rol')
            ->select('auditoria.id_auditoria', 'auditoria.id_usuario', 'auditoria.fecha_hora', 'auditoria.ip_origen',
                'auditoria.detalle_accion', 'auditoria.entidad_afectada', 'auditoria.id_registro_afectado',
                'cuenta_usuario.correo_electronico as usuario', 'modulo.codigo_modulo', 'modulo.nombre_modulo as modulo',
                'accion.nombre_accion as accion', 'rol.nombre_rol as rol');

        foreach (['id_usuario', 'id_modulo', 'id_accion'] as $campo) {
            if (isset($filtros[$campo])) {
                $query->where('auditoria.'.$campo, $filtros[$campo]);
            }
        }
        if (isset($filtros['fecha_inicio'])) {
            $inicio = CarbonImmutable::createFromFormat('!Y-m-d', $filtros['fecha_inicio'], self::ZONA);
            $query->where('auditoria.fecha_hora', '>=', $inicio->toIso8601String());
        }
        if (isset($filtros['fecha_fin'])) {
            $fin = CarbonImmutable::createFromFormat('!Y-m-d', $filtros['fecha_fin'], self::ZONA)->addDay();
            $query->where('auditoria.fecha_hora', '<', $fin->toIso8601String());
        }

        return $query;
    }

    /** @param resource $archivo */
    private function escribirFila($archivo, array $fila): void
    {
        // Evita que un valor de texto se interprete como una fórmula al abrir el CSV.
        $celdas = array_map(static function ($valor): string {
            $texto = (string) $valor;

            return preg_match('/\A(?:\s*[=+\-@]|[\t\r\n])/u', $texto) ? "'".$texto : $texto;
        }, $fila);

        if (fputcsv($archivo, $celdas, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('No se pudo escribir una fila del archivo de auditoría.');
        }
    }
}
