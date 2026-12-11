<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PadecimientoController extends Controller
{
    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $busqueda = $filtros['q'] ?? '';
        $catalogo = DB::table('padecimiento');
        if ($busqueda !== '') {
            $catalogo->where(function ($query) use ($busqueda) {
                $query->where('codigo', mb_strtoupper($busqueda))
                    ->orWhereLike('nombre', '%'.$busqueda.'%');
            });
        }

        $padecimientos = $catalogo->orderBy('nombre')->orderBy('codigo')->simplePaginate(20)->appends($filtros);
        $auditoria->registrar($request, 'M07', 'CONSULTAR_PADECIMIENTOS', 'padecimiento', null,
            'Consulta del catálogo de padecimientos');

        return view('padecimientos.index', compact('padecimientos', 'busqueda'));
    }

    public function create()
    {
        return view('padecimientos.create');
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        if (is_string($request->input('codigo'))) {
            $request->merge(['codigo' => mb_strtoupper(trim($request->input('codigo')))]);
        }

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:20', Rule::unique('padecimiento')],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'codigo.required' => 'Escribe el código del padecimiento.',
            'codigo.unique' => 'Ya existe un padecimiento con este código.',
            'nombre.required' => 'Escribe el nombre del padecimiento.',
        ]);

        try {
            $id = DB::transaction(function () use ($request, $auditoria, $datos) {
                $actor = $request->user()->getKey();
                $registro = $datos + ['descripcion' => null, 'activo' => true];
                $id = DB::table('padecimiento')->insertGetId($registro + ['id_usuario_registro' => $actor], 'id_padecimiento');

                DB::table('historial_padecimiento')->insert([
                    'id_padecimiento' => $id,
                    'id_usuario' => $actor,
                    'accion' => 'REGISTRO',
                    'valor_nuevo' => json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]);
                $auditoria->registrar($request, 'M07', 'REGISTRAR_PADECIMIENTO', 'padecimiento', $id,
                    'Alta en el catálogo de padecimientos');

                return $id;
            });
        } catch (UniqueConstraintViolationException $error) {
            if (! DB::table('padecimiento')->where('codigo', $datos['codigo'])->exists()) {
                throw $error;
            }

            throw ValidationException::withMessages(['codigo' => 'Ya existe un padecimiento con este código.']);
        }

        return redirect()->route('padecimientos.show', $id)->with('estado', 'Padecimiento registrado.');
    }

    public function show(Request $request, int $padecimiento, AuditoriaClinica $auditoria)
    {
        $ficha = DB::table('padecimiento')->where('id_padecimiento', $padecimiento)->first();
        abort_if($ficha === null, 404);

        $auditoria->registrar($request, 'M07', 'CONSULTAR_PADECIMIENTO', 'padecimiento', $padecimiento,
            'Consulta de un padecimiento del catálogo');

        return view('padecimientos.show', compact('ficha'));
    }
}
