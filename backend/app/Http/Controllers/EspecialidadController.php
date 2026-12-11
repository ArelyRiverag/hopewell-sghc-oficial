<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EspecialidadController extends Controller
{
    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $busqueda = $filtros['q'] ?? '';
        $catalogo = DB::table('especialidad');
        if ($busqueda !== '') {
            $catalogo->whereRaw('nombre_especialidad COLLATE "und-x-icu" ILIKE ?', ['%'.$busqueda.'%']);
        }

        $especialidades = $catalogo->orderBy('nombre_especialidad')->orderBy('id_especialidad')->simplePaginate(20)->appends($filtros);
        $auditoria->registrar($request, 'M09', 'CONSULTAR_ESPECIALIDADES', 'especialidad', null, 'Consulta del catálogo de especialidades');

        return view('especialidades.index', compact('especialidades', 'busqueda'));
    }

    public function create()
    {
        return view('especialidades.create');
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'nombre_especialidad' => ['required', 'string', 'min:2', 'max:100'],
            'descripcion_tecnica' => ['required', 'string'],
        ], [
            'nombre_especialidad.required' => 'Escribe el nombre de la especialidad.',
            'nombre_especialidad.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre_especialidad.max' => 'El nombre puede tener hasta 100 caracteres.',
            'descripcion_tecnica.required' => 'Escribe la descripción técnica.',
        ]);

        $id = DB::transaction(function () use ($request, $auditoria, $datos) {
            // La comparación Unicode cubre nombres acentuados aun si el índice base usa la configuración regional C.
            DB::statement('LOCK TABLE especialidad IN SHARE ROW EXCLUSIVE MODE');
            $duplicada = DB::table('especialidad')->whereRaw(
                'lower(btrim(nombre_especialidad) COLLATE "und-x-icu") = lower(btrim(CAST(? AS text)) COLLATE "und-x-icu")',
                [$datos['nombre_especialidad']],
            )->exists();
            if ($duplicada) {
                throw ValidationException::withMessages(['nombre_especialidad' => 'Ya existe una especialidad con este nombre.']);
            }

            $id = DB::table('especialidad')->insertGetId($datos, 'id_especialidad');
            $auditoria->registrar($request, 'M09', 'REGISTRAR_ESPECIALIDAD', 'especialidad', $id, 'Alta de especialidad');

            return $id;
        });

        return redirect()->route('especialidades.show', $id)->with('estado', 'Especialidad registrada.');
    }

    public function show(Request $request, int $especialidad, AuditoriaClinica $auditoria)
    {
        $ficha = DB::table('especialidad')->where('id_especialidad', $especialidad)->first();
        abort_if($ficha === null, 404);

        $vinculos = DB::table('medico_especialidad')->where('id_especialidad', $especialidad)->count();
        $auditoria->registrar($request, 'M09', 'CONSULTAR_ESPECIALIDAD', 'especialidad', $especialidad, 'Consulta de ficha de especialidad');

        return view('especialidades.show', compact('ficha', 'vinculos'));
    }

    public function darDeBaja(Request $request, int $especialidad, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'version_registro' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'motivo_eliminacion' => ['nullable', 'string', 'max:250'],
        ], [
            'motivo_eliminacion.max' => 'El motivo puede tener hasta 250 caracteres.',
        ]);

        $retirada = DB::transaction(function () use ($request, $especialidad, $auditoria, $datos) {
            $ficha = DB::table('especialidad')->where('id_especialidad', $especialidad)->lockForUpdate()->first();
            abort_if($ficha === null, 404);
            if ($ficha->marca_baja_logica) {
                return false;
            }

            abort_if($ficha->version_registro !== (int) $datos['version_registro'], 409,
                'La especialidad cambió desde que abriste la ficha. Vuelve a consultarla antes de retirarla.');

            DB::table('especialidad')->where('id_especialidad', $especialidad)->update([
                'estado_especialidad' => 'INACTIVA',
                'marca_baja_logica' => true,
                'motivo_eliminacion' => $datos['motivo_eliminacion'] ?? null,
                'fecha_modificacion' => now(),
                'version_registro' => $ficha->version_registro + 1,
            ]);
            $auditoria->registrar($request, 'M09', 'DAR_BAJA_ESPECIALIDAD', 'especialidad', $especialidad, 'Baja lógica de especialidad');

            return true;
        });

        return redirect()->route('especialidades.show', $especialidad)->with('estado', $retirada
            ? 'Especialidad retirada del catálogo activo.'
            : 'La especialidad ya estaba retirada.');
    }
}
