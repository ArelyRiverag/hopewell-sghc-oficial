<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DoctorController extends Controller
{
    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $busqueda = $filtros['q'] ?? '';
        $catalogo = DB::table('medico')->join('hospital_sede', 'hospital_sede.id_sede', '=', 'medico.id_sede');
        if ($busqueda !== '') {
            $catalogo->whereLike('medico.nombre_completo', '%'.$busqueda.'%');
        }

        $medicos = $catalogo->orderBy('medico.nombre_completo')->orderBy('medico.id_medico')->simplePaginate(20, [
            'medico.id_medico', 'medico.nombre_completo', 'medico.activo', 'hospital_sede.nombre as sede',
        ])->appends($filtros);
        $auditoria->registrar($request, 'M08', 'CONSULTAR_MEDICOS', 'medico', null, 'Consulta del directorio de médicos');

        return view('medicos.index', compact('medicos', 'busqueda'));
    }

    public function create()
    {
        $sedes = DB::table('hospital_sede')->where('estado', 'ACTIVO')->orderBy('nombre')->get(['id_sede', 'nombre']);
        $especialidades = $this->especialidadesActivas()->orderBy('nombre_especialidad')
            ->get(['id_especialidad', 'nombre_especialidad']);

        return view('medicos.create', compact('sedes', 'especialidades'));
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        foreach (['rfc', 'curp', 'cedula_profesional'] as $campo) {
            if (is_string($request->input($campo))) {
                $request->merge([$campo => mb_strtoupper(trim($request->input($campo)))]);
            }
        }

        $datos = $request->validate([
            'id_sede' => ['required', 'integer', 'min:1'],
            'nombre_completo' => ['required', 'string', 'max:150'],
            'rfc' => ['required', 'string', 'regex:/\A[A-ZÑ&]{4}[0-9]{6}[A-Z0-9]{3}\z/u'],
            'curp' => ['required', 'string', 'regex:/\A[A-Z0-9]{18}\z/', Rule::unique('medico')],
            'cedula_profesional' => ['required', 'string', 'max:20', Rule::unique('medico')],
            'telefono' => ['nullable', 'string', 'max:15'],
            'correo' => ['nullable', 'email', 'max:150'],
            'especialidades' => ['sometimes', 'array', 'list'],
            'especialidades.*' => ['required', 'integer', 'min:1', 'distinct'],
        ], [
            'rfc.regex' => 'Revisa el formato del RFC de 13 caracteres.',
            'curp.regex' => 'La CURP debe tener 18 letras o números.',
            'curp.unique' => 'Ya existe un médico con esta CURP.',
            'cedula_profesional.unique' => 'Ya existe un médico con esta cédula profesional.',
            'especialidades.*.distinct' => 'Selecciona cada especialidad una sola vez.',
        ]);

        $especialidades = $datos['especialidades'] ?? [];
        unset($datos['especialidades']);

        try {
            $id = DB::transaction(function () use ($request, $auditoria, $datos, $especialidades) {
                $sede = DB::table('hospital_sede')->where('id_sede', $datos['id_sede'])->sharedLock()->first(['estado']);
                if ($sede?->estado !== 'ACTIVO') {
                    throw ValidationException::withMessages(['id_sede' => 'Selecciona una sede activa.']);
                }

                if ($especialidades) {
                    $activas = $this->especialidadesActivas()->whereIn('id_especialidad', $especialidades)
                        ->orderBy('id_especialidad')->sharedLock()->pluck('id_especialidad');
                    if ($activas->count() !== count($especialidades)) {
                        throw ValidationException::withMessages(['especialidades' => 'Selecciona únicamente especialidades activas.']);
                    }
                }

                $id = DB::table('medico')->insertGetId($datos, 'id_medico');
                if ($especialidades) {
                    DB::table('medico_especialidad')->insert(array_map(
                        fn ($especialidad) => ['id_medico' => $id, 'id_especialidad' => $especialidad],
                        $especialidades,
                    ));
                }

                $auditoria->registrar($request, 'M08', 'REGISTRAR_MEDICO', 'medico', $id,
                    'Alta de médico con su sede y especialidades');

                return $id;
            });
        } catch (UniqueConstraintViolationException $error) {
            $duplicados = [];
            foreach (['curp' => 'Esta CURP ya está registrada.', 'cedula_profesional' => 'Esta cédula profesional ya está registrada.'] as $campo => $mensaje) {
                if (DB::table('medico')->where($campo, $datos[$campo])->exists()) {
                    $duplicados[$campo] = $mensaje;
                }
            }
            if (! $duplicados) {
                throw $error;
            }

            throw ValidationException::withMessages($duplicados);
        }

        return redirect()->route('medicos.show', $id)->with('estado', 'Médico registrado.');
    }

    public function show(Request $request, int $medico, AuditoriaClinica $auditoria)
    {
        $ficha = DB::table('medico')->join('hospital_sede', 'hospital_sede.id_sede', '=', 'medico.id_sede')
            ->where('medico.id_medico', $medico)->first(['medico.*', 'hospital_sede.nombre as sede']);
        abort_if($ficha === null, 404);

        $especialidades = DB::table('medico_especialidad')
            ->join('especialidad', 'especialidad.id_especialidad', '=', 'medico_especialidad.id_especialidad')
            ->where('medico_especialidad.id_medico', $medico)->orderBy('especialidad.nombre_especialidad')
            ->get(['especialidad.nombre_especialidad', 'especialidad.estado_especialidad', 'especialidad.marca_baja_logica']);
        $auditoria->registrar($request, 'M08', 'CONSULTAR_MEDICO', 'medico', $medico, 'Consulta de ficha de médico');

        return view('medicos.show', compact('ficha', 'especialidades'));
    }

    private function especialidadesActivas(): Builder
    {
        return DB::table('especialidad')->where('estado_especialidad', 'ACTIVA')->where('marca_baja_logica', false);
    }
}
