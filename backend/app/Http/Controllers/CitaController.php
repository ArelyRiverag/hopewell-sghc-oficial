<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $filtros = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']]);
        $fecha = $filtros['fecha'] ?? null;
        $agenda = $this->agenda();
        if ($fecha !== null) {
            $agenda->where('cita.fecha_cita', $fecha);
        }

        $citas = $agenda->orderByDesc('cita.fecha_cita')->orderBy('cita.hora_cita')->orderBy('cita.id_cita')
            ->simplePaginate(20)->appends($filtros);
        $auditoria->registrar($request, 'M11', 'CONSULTAR_CITAS', 'cita', null, 'Consulta de la agenda de citas');

        return view('citas.index', compact('citas', 'fecha'));
    }

    public function create()
    {
        $pacientes = DB::table('paciente')->where('estado', 'ACTIVO')
            ->orderBy('apellido_paterno')->orderBy('nombre')->orderBy('id_paciente')
            ->get(['id_paciente', 'nombre', 'apellido_paterno', 'apellido_materno']);

        $medicos = DB::table('medico')->join('hospital_sede', 'hospital_sede.id_sede', '=', 'medico.id_sede')
            ->where('medico.activo', true)->where('hospital_sede.estado', 'ACTIVO')
            ->orderBy('hospital_sede.nombre')->orderBy('medico.nombre_completo')->orderBy('medico.id_medico')
            ->get(['medico.id_medico', 'medico.nombre_completo', 'hospital_sede.nombre as sede']);

        $consultorios = DB::table('consultorio')->join('hospital_sede', 'hospital_sede.id_sede', '=', 'consultorio.id_sede')
            ->where('consultorio.estado', 'ACTIVO')->where('hospital_sede.estado', 'ACTIVO')
            ->orderBy('hospital_sede.nombre')->orderBy('consultorio.numero_consultorio')->orderBy('consultorio.id_consultorio')
            ->get(['consultorio.id_consultorio', 'consultorio.numero_consultorio', 'hospital_sede.nombre as sede']);

        return view('citas.create', compact('pacientes', 'medicos', 'consultorios'));
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'id_paciente' => ['required', 'integer', 'min:1'],
            'id_medico' => ['required', 'integer', 'min:1'],
            'id_consultorio' => ['required', 'integer', 'min:1'],
            'fecha_cita' => ['required', 'date_format:Y-m-d'],
            'hora_cita' => ['required', 'date_format:H:i'],
        ], [
            'fecha_cita.date_format' => 'Escribe una fecha válida para la cita.',
            'hora_cita.date_format' => 'Escribe una hora válida en formato de 24 horas.',
        ]);

        $id = DB::transaction(function () use ($request, $datos, $auditoria) {
            // Mantener el orden paciente, médico, consultorio en todas las operaciones de reserva.
            $paciente = DB::table('paciente')->where('id_paciente', $datos['id_paciente'])->lockForUpdate()->first(['estado']);
            $medico = DB::table('medico')->where('id_medico', $datos['id_medico'])->lockForUpdate()->first(['activo', 'id_sede']);
            $consultorio = DB::table('consultorio')->where('id_consultorio', $datos['id_consultorio'])
                ->lockForUpdate()->first(['estado', 'id_sede']);

            $errores = [];
            if ($paciente?->estado !== 'ACTIVO') {
                $errores['id_paciente'] = 'Selecciona un paciente activo.';
            }
            if (! $medico?->activo) {
                $errores['id_medico'] = 'Selecciona un médico activo.';
            }
            if ($consultorio?->estado !== 'ACTIVO') {
                $errores['id_consultorio'] = 'Selecciona un consultorio activo.';
            }
            if ($errores) {
                throw ValidationException::withMessages($errores);
            }

            $sede = DB::table('hospital_sede')->where('id_sede', $consultorio->id_sede)->sharedLock()->first(['estado']);
            if ($sede?->estado !== 'ACTIVO' || $medico->id_sede !== $consultorio->id_sede) {
                throw ValidationException::withMessages(['id_consultorio' => 'El consultorio debe estar en la misma sede activa del médico.']);
            }

            $reservas = DB::table('cita')->join('estado_cita', 'estado_cita.id_estado', '=', 'cita.id_estado')
                ->where('cita.fecha_cita', $datos['fecha_cita'])
                ->whereRaw("date_trunc('minute', cita.hora_cita::interval) = CAST(? AS interval)", [$datos['hora_cita'].':00'])
                ->where('estado_cita.descripcion', '<>', 'CANCELADA');

            foreach ([
                'id_paciente' => 'El paciente ya tiene una cita a esta hora.',
                'id_medico' => 'El médico ya tiene una cita a esta hora.',
                'id_consultorio' => 'El consultorio ya está reservado a esta hora.',
            ] as $recurso => $mensaje) {
                if ((clone $reservas)->where('cita.'.$recurso, $datos[$recurso])->exists()) {
                    $errores[$recurso] = $mensaje;
                }
            }
            if ($errores) {
                throw ValidationException::withMessages($errores);
            }

            $estado = DB::table('estado_cita')->where('descripcion', 'PROGRAMADA')->value('id_estado');
            abort_if($estado === null, 409, 'El catálogo de citas requiere el estado PROGRAMADA.');

            $id = DB::table('cita')->insertGetId($datos + [
                'id_estado' => $estado,
                'id_usuario' => $request->user()->getKey(),
            ], 'id_cita');
            $auditoria->registrar($request, 'M11', 'PROGRAMAR_CITA', 'cita', $id, 'Programación de cita');

            return $id;
        });

        return redirect()->route('citas.show', $id)->with('estado', 'Cita programada.');
    }

    public function show(Request $request, int $cita, AuditoriaClinica $auditoria)
    {
        $ficha = $this->agenda()->where('cita.id_cita', $cita)->first();
        abort_if($ficha === null, 404);

        $auditoria->registrar($request, 'M11', 'CONSULTAR_CITA', 'cita', $cita, 'Consulta de ficha de cita');

        return view('citas.show', compact('ficha'));
    }

    private function agenda(): Builder
    {
        return DB::table('cita')->join('paciente', 'paciente.id_paciente', '=', 'cita.id_paciente')
            ->join('medico', 'medico.id_medico', '=', 'cita.id_medico')
            ->join('consultorio', 'consultorio.id_consultorio', '=', 'cita.id_consultorio')
            ->join('hospital_sede', 'hospital_sede.id_sede', '=', 'consultorio.id_sede')
            ->join('estado_cita', 'estado_cita.id_estado', '=', 'cita.id_estado')
            ->select('cita.id_cita', 'cita.id_paciente', 'cita.id_medico', 'cita.id_consultorio', 'cita.fecha_cita', 'cita.hora_cita',
                'paciente.nombre', 'paciente.apellido_paterno', 'paciente.apellido_materno', 'medico.nombre_completo as medico',
                'consultorio.numero_consultorio', 'hospital_sede.id_sede', 'hospital_sede.nombre as sede', 'estado_cita.descripcion as estado');
    }
}
