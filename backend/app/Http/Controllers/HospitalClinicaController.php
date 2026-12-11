<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HospitalClinicaController extends Controller
{
    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $busqueda = $filtros['q'] ?? '';
        $catalogo = DB::table('hospital_sede');
        if ($busqueda !== '') {
            $catalogo->where(function ($query) use ($busqueda) {
                $query->where('codigo', mb_strtoupper($busqueda))->orWhereLike('nombre', '%'.$busqueda.'%');
            });
        }

        $sedes = $catalogo->orderBy('nombre')->orderBy('codigo')->simplePaginate(20)->appends($filtros);
        $auditoria->registrar($request, 'M10', 'CONSULTAR_SEDES', 'hospital_sede', null, 'Consulta del directorio de sedes');

        return view('sedes.index', compact('sedes', 'busqueda'));
    }

    public function create()
    {
        return view('sedes.create');
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        if (is_string($request->input('codigo'))) {
            $request->merge(['codigo' => mb_strtoupper(trim($request->input('codigo')))]);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'codigo' => ['required', 'string', 'max:20', Rule::unique('hospital_sede')],
            'tipo' => ['required', 'string', 'max:30'],
            'calle' => ['required', 'string', 'max:120'],
            'numero_exterior' => ['nullable', 'string', 'max:20'],
            'numero_interior' => ['nullable', 'string', 'max:20'],
            'colonia' => ['required', 'string', 'max:100'],
            'municipio_alcaldia' => ['required', 'string', 'max:100'],
            'estado_region' => ['required', 'string', 'max:100'],
            'codigo_postal' => ['required', 'string', 'regex:/\A[0-9]{5}\z/'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo_contacto' => ['nullable', 'email', 'max:254'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'codigo.unique' => 'Ya existe una sede con este código.',
            'codigo_postal.regex' => 'Escribe un código postal de cinco dígitos.',
        ]);

        try {
            $id = DB::transaction(function () use ($request, $datos, $auditoria) {
                $id = DB::table('hospital_sede')->insertGetId(
                    $datos + ['creado_por' => $request->user()->getKey()], 'id_sede',
                );
                $auditoria->registrar($request, 'M10', 'REGISTRAR_SEDE', 'hospital_sede', $id, 'Alta de sede');

                return $id;
            });
        } catch (UniqueConstraintViolationException $error) {
            if (! DB::table('hospital_sede')->where('codigo', $datos['codigo'])->exists()) {
                throw $error;
            }

            throw ValidationException::withMessages(['codigo' => 'Ya existe una sede con este código.']);
        }

        return redirect()->route('sedes.show', $id)->with('estado', 'Sede registrada.');
    }

    public function show(Request $request, int $sede, AuditoriaClinica $auditoria)
    {
        $ficha = $this->sede($sede);
        $consultorios = DB::table('consultorio')->where('id_sede', $sede)->orderBy('numero_consultorio')->simplePaginate(20);
        $auditoria->registrar($request, 'M10', 'CONSULTAR_SEDE', 'hospital_sede', $sede, 'Consulta de sede y sus consultorios');

        return view('sedes.show', compact('ficha', 'consultorios'));
    }

    public function createConsultorio(int $sede)
    {
        $ficha = $this->sede($sede);
        abort_unless($ficha->estado === 'ACTIVO', 409, 'La sede está inactiva.');

        return view('sedes.consultorio-create', compact('ficha'));
    }

    public function storeConsultorio(Request $request, int $sede, AuditoriaClinica $auditoria)
    {
        if (is_string($request->input('numero_consultorio'))) {
            $request->merge(['numero_consultorio' => mb_strtoupper(trim($request->input('numero_consultorio')))]);
        }
        $datos = $request->validate([
            'numero_consultorio' => [
                'required', 'string', 'max:20',
                Rule::unique('consultorio')->where('id_sede', $sede),
            ],
            'piso' => ['nullable', 'string', 'max:20'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], ['numero_consultorio.unique' => 'Ya existe un consultorio con este número en la sede.']);

        try {
            $id = DB::transaction(function () use ($request, $sede, $datos, $auditoria) {
                $ficha = DB::table('hospital_sede')->where('id_sede', $sede)->sharedLock()->first(['estado']);
                abort_if($ficha === null, 404);
                abort_unless($ficha->estado === 'ACTIVO', 409, 'La sede está inactiva.');

                $id = DB::table('consultorio')->insertGetId($datos + [
                    'id_sede' => $sede,
                    'creado_por' => $request->user()->getKey(),
                ], 'id_consultorio');
                $auditoria->registrar($request, 'M10', 'REGISTRAR_CONSULTORIO', 'consultorio', $id, 'Alta de consultorio');

                return $id;
            });
        } catch (UniqueConstraintViolationException $error) {
            if (! DB::table('consultorio')->where('id_sede', $sede)->where('numero_consultorio', $datos['numero_consultorio'])->exists()) {
                throw $error;
            }

            throw ValidationException::withMessages(['numero_consultorio' => 'Ya existe un consultorio con este número en la sede.']);
        }

        return redirect()->route('sedes.consultorios.show', [$sede, $id])->with('estado', 'Consultorio registrado.');
    }

    public function showConsultorio(Request $request, int $sede, int $consultorio, AuditoriaClinica $auditoria)
    {
        $ficha = $this->sede($sede);
        $espacio = DB::table('consultorio')->where('id_sede', $sede)->where('id_consultorio', $consultorio)->first();
        abort_if($espacio === null, 404);

        $auditoria->registrar($request, 'M10', 'CONSULTAR_CONSULTORIO', 'consultorio', $consultorio, 'Consulta de ficha de consultorio');

        return view('sedes.consultorio-show', compact('ficha', 'espacio'));
    }

    private function sede(int $id): object
    {
        $sede = DB::table('hospital_sede')->where('id_sede', $id)->first();
        abort_if($sede === null, 404);

        return $sede;
    }
}
