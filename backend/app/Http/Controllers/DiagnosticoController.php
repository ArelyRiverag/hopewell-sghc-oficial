<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiagnosticoController extends Controller
{
    public function index(Request $request, int $paciente, int $consulta, AuditoriaClinica $auditoria)
    {
        $atencion = $this->atencion($paciente, $consulta);
        $diagnosticos = DB::table('diagnostico')
            ->leftJoin('padecimiento', 'padecimiento.id_padecimiento', '=', 'diagnostico.id_padecimiento')
            ->where('diagnostico.id_consulta', $consulta)
            ->where('diagnostico.id_expediente', $atencion->id_expediente)
            ->orderByDesc('diagnostico.id_diagnostico')
            ->simplePaginate(20, ['diagnostico.*', 'padecimiento.nombre as padecimiento']);

        $auditoria->registrar($request, 'M05', 'CONSULTAR_DIAGNOSTICOS', 'consulta_medica', $consulta,
            'Consulta de diagnósticos de una atención');

        return view('diagnosticos.index', compact('paciente', 'consulta', 'atencion', 'diagnosticos'));
    }

    public function create(int $paciente, int $consulta)
    {
        $atencion = $this->atencion($paciente, $consulta);
        abort_unless($atencion->habilitada, 409);

        $padecimientos = DB::table('padecimiento')->where('activo', true)
            ->orderBy('nombre')->orderBy('codigo')->get(['id_padecimiento', 'codigo', 'nombre']);

        return view('diagnosticos.create', compact('paciente', 'consulta', 'atencion', 'padecimientos'));
    }

    public function store(Request $request, int $paciente, int $consulta, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'descripcion_diagnostico' => ['required', 'string'],
            'observaciones' => ['nullable', 'string'],
            'id_padecimiento' => ['nullable', 'integer', 'min:1'],
        ], [
            'descripcion_diagnostico.required' => 'Escribe la descripción clínica del diagnóstico.',
        ]);

        DB::transaction(function () use ($datos, $request, $paciente, $consulta, $auditoria) {
            $atencion = $this->atencion($paciente, $consulta, bloquear: true);
            abort_unless($atencion->habilitada, 409);

            if (isset($datos['id_padecimiento'])) {
                $padecimiento = DB::table('padecimiento')->where('id_padecimiento', $datos['id_padecimiento'])
                    ->where('activo', true)->sharedLock()->first(['id_padecimiento']);
                if ($padecimiento === null) {
                    throw ValidationException::withMessages(['id_padecimiento' => 'Selecciona un padecimiento activo.']);
                }
            }

            $actor = $request->user()->getKey();
            $id = DB::table('diagnostico')->insertGetId($datos + [
                'id_consulta' => $consulta,
                'id_expediente' => $atencion->id_expediente,
                'id_medico' => $atencion->id_medico,
                'id_usuario_registro' => $actor,
            ], 'id_diagnostico');

            DB::table('historial_clinico')->insert([
                'id_expediente' => $atencion->id_expediente,
                'id_diagnostico' => $id,
                'tipo_evento' => 'DIAGNOSTICO',
                'fecha_evento' => now(),
                'id_usuario_registro' => $actor,
            ]);
            $auditoria->registrar($request, 'M05', 'REGISTRAR_DIAGNOSTICO', 'diagnostico', $id, 'Registro de diagnóstico');
        });

        return redirect()->route('pacientes.consultas.diagnosticos.index', [$paciente, $consulta])
            ->with('estado', 'Diagnóstico registrado.');
    }

    private function atencion(int $paciente, int $consulta, bool $bloquear = false): object
    {
        $query = DB::table('consulta_medica as consulta')
            ->join('expediente_clinico as expediente', 'expediente.id_expediente', '=', 'consulta.id_expediente')
            ->join('paciente', 'paciente.id_paciente', '=', 'expediente.id_paciente')
            ->join('hospital_sede as sede', 'sede.id_sede', '=', 'expediente.id_sede')
            ->join('medico', 'medico.id_medico', '=', 'consulta.id_medico')
            ->where('consulta.id_consulta', $consulta)
            ->where('consulta.id_paciente', $paciente)
            ->where('expediente.id_paciente', $paciente);

        if ($bloquear) {
            $query->sharedLock();
        }

        $atencion = $query->select('consulta.id_expediente', 'consulta.id_medico',
            'consulta.motivo_consulta', 'expediente.numero_expediente', 'medico.nombre_completo as medico')
            ->selectRaw("(expediente.estado = 'ACTIVO' AND paciente.estado = 'ACTIVO' AND sede.estado = 'ACTIVO' AND medico.activo) as habilitada")
            ->first();
        abort_if($atencion === null, 404);

        return $atencion;
    }
}
