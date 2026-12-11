<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultaController extends Controller
{
    private const SIGNOS = [
        'presion_sistolica' => ['Presión sistólica (mmHg)', 'integer', 'max:32767', '1'],
        'presion_diastolica' => ['Presión diastólica (mmHg)', 'integer', 'max:32767', '1'],
        'frecuencia_cardiaca' => ['Frecuencia cardíaca (latidos/min)', 'integer', 'max:32767', '1'],
        'frecuencia_respiratoria' => ['Frecuencia respiratoria (respiraciones/min)', 'integer', 'max:32767', '1'],
        'temperatura' => ['Temperatura (°C)', 'decimal:0,1', 'max:99.9', '0.1'],
        'saturacion_oxigeno' => ['Saturación de oxígeno (%)', 'integer', 'max:100', '1'],
        'peso' => ['Peso (kg)', 'decimal:0,1', 'max:9999.9', '0.1'],
        'talla' => ['Talla (cm)', 'decimal:0,1', 'max:9999.9', '0.1'],
    ];

    public function index(Request $request, int $paciente, AuditoriaClinica $auditoria)
    {
        $expediente = $this->expediente($paciente);
        $consultas = DB::table('consulta_medica')->where('id_expediente', $expediente->id_expediente)
            ->orderByDesc('fecha_hora_consulta')->orderByDesc('id_consulta')->simplePaginate(20);
        $auditoria->registrar($request, 'M04', 'CONSULTAR_CONSULTAS_MEDICAS', 'expediente_clinico',
            $expediente->id_expediente, 'Consulta del listado de atenciones');

        return view('consultas.index', compact('paciente', 'consultas', 'expediente'));
    }

    public function create(int $paciente)
    {
        $expediente = $this->expediente($paciente);
        abort_unless($expediente->estado === 'ACTIVO' && $expediente->estado_paciente === 'ACTIVO', 409);

        $medicos = DB::table('medico')->where('id_sede', $expediente->id_sede)->where('activo', true)
            ->orderBy('nombre_completo')->get(['id_medico', 'nombre_completo']);

        return view('consultas.create', ['paciente' => $paciente, 'medicos' => $medicos, 'signos' => self::SIGNOS]);
    }

    public function store(Request $request, int $paciente, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'id_medico' => ['required', 'integer', 'min:1'],
            'motivo_consulta' => ['required', 'string', 'max:1000'],
            'padecimiento_actual' => ['nullable', 'string', 'max:5000'],
            'antecedentes_relevantes' => ['nullable', 'string', 'max:5000'],
            'plan_indicaciones' => ['nullable', 'string', 'max:5000'],
            'fecha_seguimiento' => ['nullable', 'date_format:Y-m-d'],
            'costo_consulta' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
        ]);
        $reglas = [];
        foreach (self::SIGNOS as $campo => [, $tipo, $maximo]) {
            $reglas[$campo] = ['nullable', 'numeric', $tipo, $maximo, in_array($campo, ['peso', 'talla'], true) ? 'min:0.1' : 'min:0'];
        }
        $signos = array_filter($request->validate($reglas), fn ($valor) => $valor !== null);
        $fechaMedicion = $request->validate([
            'fecha_hora_medicion' => [$signos ? 'required' : 'nullable', 'date_format:Y-m-d\TH:i'],
        ])['fecha_hora_medicion'] ?? null;
        $medicion = $signos ? \Illuminate\Support\Carbon::createFromFormat('!Y-m-d\TH:i', $fechaMedicion, 'America/Mexico_City') : null;
        $imc = isset($signos['peso'], $signos['talla']) ? round($signos['peso'] / (($signos['talla'] / 100) ** 2), 2) : null;

        $id = DB::transaction(function () use ($request, $paciente, $auditoria, $datos, $signos, $medicion, $imc) {
            $expediente = $this->expediente($paciente, bloquear: true);
            $sede = DB::table('hospital_sede')->where('id_sede', $expediente->id_sede)->sharedLock()->first(['estado']);
            abort_unless($expediente->estado === 'ACTIVO' && $expediente->estado_paciente === 'ACTIVO' && $sede?->estado === 'ACTIVO', 409);

            $medico = DB::table('medico')->where('id_medico', $datos['id_medico'])
                ->where('id_sede', $expediente->id_sede)->where('activo', true)->sharedLock()->first(['id_medico']);
            if ($medico === null) {
                throw ValidationException::withMessages(['id_medico' => 'Selecciona un médico activo de la sede del expediente.']);
            }

            $referencias = ['id_paciente' => $paciente, 'id_expediente' => $expediente->id_expediente];
            $actor = $request->user()->getKey();
            $id = DB::table('consulta_medica')->insertGetId($datos + $referencias + [
                'id_usuario_registro' => $actor,
            ], 'id_consulta');

            if ($signos) {
                DB::table('signos_vitales')->insert($signos + $referencias + [
                    'id_consulta' => $id,
                    'id_profesional_registro' => $actor,
                    'fecha_hora_medicion' => $medicion->toIso8601String(),
                    'imc' => $imc !== null && $imc <= 999.99 ? $imc : null,
                ]);
            }

            DB::table('historial_clinico')->insert([
                'id_expediente' => $expediente->id_expediente,
                'id_consulta' => $id,
                'tipo_evento' => 'CONSULTA',
                'fecha_evento' => now(),
                'id_usuario_registro' => $actor,
            ]);
            $auditoria->registrar($request, 'M04', 'REGISTRAR_CONSULTA_MEDICA', 'consulta_medica', $id, 'Registro de consulta médica');

            return $id;
        });

        return redirect()->route('pacientes.consultas.show', [$paciente, $id])->with('estado', 'Consulta guardada como borrador.');
    }

    public function show(Request $request, int $paciente, int $consulta, AuditoriaClinica $auditoria)
    {
        $expediente = $this->expediente($paciente);
        $ficha = DB::table('consulta_medica')->join('medico', 'medico.id_medico', '=', 'consulta_medica.id_medico')
            ->where('id_consulta', $consulta)->where('id_expediente', $expediente->id_expediente)
            ->first(['consulta_medica.*', 'medico.nombre_completo as medico']);
        abort_if($ficha === null, 404);

        $mediciones = DB::table('signos_vitales')->where('id_consulta', $consulta)->orderBy('fecha_hora_medicion')->get();
        $auditoria->registrar($request, 'M04', 'CONSULTAR_CONSULTA_MEDICA', 'consulta_medica', $consulta, 'Consulta de atención clínica');

        return view('consultas.show', ['paciente' => $paciente, 'ficha' => $ficha, 'mediciones' => $mediciones, 'signos' => self::SIGNOS]);
    }

    private function expediente(int $paciente, bool $bloquear = false): object
    {
        $query = DB::table('expediente_clinico')->join('paciente', 'paciente.id_paciente', '=', 'expediente_clinico.id_paciente')
            ->where('expediente_clinico.id_paciente', $paciente);
        if ($bloquear) {
            $query->sharedLock();
        }

        $expediente = $query->first(['expediente_clinico.*', 'paciente.estado as estado_paciente']);
        abort_if($expediente === null, 404);

        return $expediente;
    }
}
