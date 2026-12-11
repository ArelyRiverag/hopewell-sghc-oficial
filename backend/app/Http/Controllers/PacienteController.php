<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PacienteController extends Controller
{
    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $pacientes = DB::table('paciente')
            ->select('id_paciente', 'nombre', 'apellido_paterno', 'apellido_materno', 'estado')
            ->orderByDesc('id_paciente')
            ->simplePaginate(20);

        $auditoria->registrar($request, 'M02', 'CONSULTAR_PACIENTES', 'paciente', null, 'Consulta del listado de pacientes');

        return view('pacientes.index', compact('pacientes'));
    }

    public function create()
    {
        $sedes = DB::table('hospital_sede')->where('estado', 'ACTIVO')->orderBy('nombre')->get(['id_sede', 'nombre']);
        $opcionesSexo = ['MASCULINO' => 'Masculino', 'FEMENINO' => 'Femenino', 'NO_ESPECIFICADO' => 'No especificado'];

        return view('pacientes.create', compact('sedes', 'opcionesSexo'));
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        if (is_string($request->input('curp'))) {
            $request->merge(['curp' => strtoupper(trim($request->input('curp')))]);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:110'],
            'curp' => ['required', 'string', 'regex:/\A[A-Z0-9]{18}\z/', Rule::unique('paciente')],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sexo' => ['required', Rule::in(['MASCULINO', 'FEMENINO', 'NO_ESPECIFICADO'])],
            'telefono' => ['required', 'string', 'max:15'],
            'correo_electronico' => ['nullable', 'email', 'max:255'],
            'domicilio' => ['required', 'string', 'max:250'],
            'id_sede' => ['required', 'integer', 'min:1'],
        ], [
            'curp.regex' => 'La CURP debe tener 18 letras o números.',
            'curp.unique' => 'Ya existe un paciente con esta CURP.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ]);

        try {
            $id = DB::transaction(function () use ($datos, $request, $auditoria) {
                $sede = DB::table('hospital_sede')->where('id_sede', $datos['id_sede'])->sharedLock()->first(['estado']);
                if ($sede?->estado !== 'ACTIVO') {
                    throw ValidationException::withMessages(['id_sede' => 'Selecciona una sede activa.']);
                }

                $id = DB::table('paciente')->insertGetId($datos + [
                    'id_usuario_creacion' => $request->user()->getKey(),
                ], 'id_paciente');
                $auditoria->registrar($request, 'M02', 'REGISTRAR_PACIENTE', 'paciente', $id, 'Alta de paciente');

                return $id;
            });
        } catch (UniqueConstraintViolationException $error) {
            // El índice de CURP también protege altas concurrentes.
            if (! DB::table('paciente')->where('curp', $datos['curp'])->exists()) {
                throw $error;
            }

            throw ValidationException::withMessages(['curp' => 'Ya existe un paciente con esta CURP.']);
        }

        return redirect()->route('pacientes.show', $id)->with('estado', 'Paciente registrado.');
    }

    public function show(Request $request, int $paciente, AuditoriaClinica $auditoria)
    {
        $ficha = DB::table('paciente')
            ->join('hospital_sede', 'hospital_sede.id_sede', '=', 'paciente.id_sede')
            ->where('id_paciente', $paciente)
            ->first(['paciente.*', 'hospital_sede.nombre as sede', 'hospital_sede.estado as estado_sede']);
        abort_if($ficha === null, 404);

        $expediente = DB::table('expediente_clinico')->where('id_paciente', $paciente)
            ->first(['numero_expediente', 'fecha_apertura', 'estado']);
        $auditoria->registrar($request, 'M02', 'CONSULTAR_PACIENTE', 'paciente', $ficha->id_paciente, 'Consulta de ficha de paciente');

        return view('pacientes.show', compact('ficha', 'expediente'));
    }
}
