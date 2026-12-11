<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    private const ZONA = 'America/Mexico_City';

    private const TIPOS = [
        'PACIENTE' => 'Resumen clínico por paciente',
        'MEDICO' => 'Actividad por médico',
        'SEDE' => 'Actividad por sede',
        'PERIODO' => 'Actividad por período',
    ];

    public function index(Request $request, AuditoriaClinica $auditoria)
    {
        $reportes = DB::table('reporte_generado')->where('id_usuario', $request->user()->getKey())
            ->orderByDesc('fecha_generacion')->orderByDesc('id_reporte')->simplePaginate(20);
        $auditoria->registrar($request, 'M12', 'CONSULTAR_REPORTES', 'reporte_generado', null, 'Consulta del historial de reportes');

        return view('reportes.index', ['reportes' => $reportes, 'tipos' => self::TIPOS, 'zona' => self::ZONA]);
    }

    public function create()
    {
        $pacientes = DB::table('paciente')->orderBy('apellido_paterno')->orderBy('nombre')->orderBy('id_paciente')
            ->get(['id_paciente', 'nombre', 'apellido_paterno', 'apellido_materno']);
        $medicos = DB::table('medico')->orderBy('nombre_completo')->orderBy('id_medico')->get(['id_medico', 'nombre_completo']);
        $sedes = DB::table('hospital_sede')->orderBy('nombre')->orderBy('codigo')->get(['id_sede', 'codigo', 'nombre']);

        return view('reportes.create', ['tipos' => self::TIPOS, 'pacientes' => $pacientes, 'medicos' => $medicos, 'sedes' => $sedes]);
    }

    public function store(Request $request, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'tipo_reporte' => ['required', Rule::in(array_keys(self::TIPOS))],
            'id_paciente' => ['required_if:tipo_reporte,PACIENTE', 'nullable', 'integer', 'min:1', Rule::exists('paciente', 'id_paciente')],
            'id_medico' => ['required_if:tipo_reporte,MEDICO', 'nullable', 'integer', 'min:1', Rule::exists('medico', 'id_medico')],
            'id_sede' => ['required_if:tipo_reporte,SEDE', 'nullable', 'integer', 'min:1', Rule::exists('hospital_sede', 'id_sede')],
            'fecha_inicio' => ['required_if:tipo_reporte,PERIODO', 'nullable', 'date_format:Y-m-d'],
            'fecha_fin' => ['required_if:tipo_reporte,PERIODO', 'nullable', 'date_format:Y-m-d',
                Rule::when($request->filled('fecha_inicio'), 'after_or_equal:fecha_inicio')],
        ], [
            'id_paciente.required_if' => 'Selecciona el paciente del reporte.',
            'id_medico.required_if' => 'Selecciona el médico del reporte.',
            'id_sede.required_if' => 'Selecciona la sede del reporte.',
            'fecha_inicio.required_if' => 'Indica la fecha inicial del período.',
            'fecha_fin.required_if' => 'Indica la fecha final del período.',
            'fecha_fin.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
        ]);

        $id = DB::transaction(function () use ($request, $auditoria, $datos) {
            $id = DB::table('reporte_generado')->insertGetId($datos + [
                'id_usuario' => $request->user()->getKey(),
                'formato' => 'HTML',
            ], 'id_reporte');
            $auditoria->registrar($request, 'M12', 'GENERAR_REPORTE', 'reporte_generado', $id, 'Generación de reporte clínico');

            return $id;
        });

        return redirect()->route('reportes.show', $id)->with('estado', 'Reporte generado.');
    }

    public function show(Request $request, int $reporte, AuditoriaClinica $auditoria)
    {
        $ficha = DB::table('reporte_generado')
            ->leftJoin('paciente', 'paciente.id_paciente', '=', 'reporte_generado.id_paciente')
            ->leftJoin('medico', 'medico.id_medico', '=', 'reporte_generado.id_medico')
            ->leftJoin('hospital_sede', 'hospital_sede.id_sede', '=', 'reporte_generado.id_sede')
            ->where('reporte_generado.id_reporte', $reporte)->where('reporte_generado.id_usuario', $request->user()->getKey())
            ->first(['reporte_generado.*', 'paciente.nombre as nombre_paciente', 'paciente.apellido_paterno',
                'paciente.apellido_materno', 'medico.nombre_completo as nombre_medico', 'hospital_sede.nombre as nombre_sede']);
        abort_if($ficha === null, 404);

        $atenciones = $this->atenciones($ficha);
        $resumen = (clone $atenciones)
            ->leftJoin('diagnostico', function ($join) {
                $join->on('diagnostico.id_consulta', '=', 'consulta.id_consulta')
                    ->on('diagnostico.id_expediente', '=', 'consulta.id_expediente');
            })
            ->leftJoin('tratamiento', function ($join) {
                $join->on('tratamiento.id_diagnostico', '=', 'diagnostico.id_diagnostico')
                    ->on('tratamiento.id_paciente', '=', 'consulta.id_paciente');
            })
            ->selectRaw('count(distinct consulta.id_consulta) as consultas, count(distinct consulta.id_paciente) as pacientes,
                count(distinct diagnostico.id_diagnostico) as diagnosticos, count(tratamiento.id_tratamiento) as tratamientos')
            ->first();

        $consultas = $atenciones->join('paciente', 'paciente.id_paciente', '=', 'consulta.id_paciente')
            ->join('medico', 'medico.id_medico', '=', 'consulta.id_medico')
            ->join('hospital_sede', 'hospital_sede.id_sede', '=', 'expediente.id_sede')
            ->orderByDesc('consulta.fecha_hora_consulta')->orderByDesc('consulta.id_consulta')
            ->simplePaginate(20, ['consulta.id_consulta', 'consulta.id_paciente', 'consulta.fecha_hora_consulta',
                'consulta.estado_consulta', 'paciente.nombre', 'paciente.apellido_paterno', 'paciente.apellido_materno',
                'medico.nombre_completo as medico', 'hospital_sede.nombre as sede']);
        $auditoria->registrar($request, 'M12', 'CONSULTAR_REPORTE', 'reporte_generado', $reporte, 'Consulta de reporte clínico');

        return view('reportes.show', compact('ficha', 'resumen', 'consultas') + [
            'titulo' => self::TIPOS[$ficha->tipo_reporte] ?? $ficha->tipo_reporte,
            'zona' => self::ZONA,
        ]);
    }

    private function atenciones(object $filtros): Builder
    {
        $query = DB::table('consulta_medica as consulta')
            ->join('expediente_clinico as expediente', function ($join) {
                $join->on('expediente.id_expediente', '=', 'consulta.id_expediente')
                    ->on('expediente.id_paciente', '=', 'consulta.id_paciente');
            });

        foreach (['id_paciente' => 'consulta.id_paciente', 'id_medico' => 'consulta.id_medico', 'id_sede' => 'expediente.id_sede'] as $filtro => $columna) {
            if ($filtros->$filtro !== null) {
                $query->where($columna, $filtros->$filtro);
            }
        }
        if ($filtros->fecha_inicio !== null) {
            $inicio = CarbonImmutable::createFromFormat('!Y-m-d', $filtros->fecha_inicio, self::ZONA);
            $query->where('consulta.fecha_hora_consulta', '>=', $inicio->toIso8601String());
        }
        if ($filtros->fecha_fin !== null) {
            $finExclusivo = CarbonImmutable::createFromFormat('!Y-m-d', $filtros->fecha_fin, self::ZONA)->addDay();
            $query->where('consulta.fecha_hora_consulta', '<', $finExclusivo->toIso8601String());
        }

        return $query;
    }
}
