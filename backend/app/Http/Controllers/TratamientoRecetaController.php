<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TratamientoRecetaController extends Controller
{
    public function index(Request $request, int $paciente, int $consulta, int $diagnostico, AuditoriaClinica $auditoria)
    {
        $contexto = $this->contexto($paciente, $consulta, $diagnostico);
        $tratamientos = $this->tratamientos($contexto, $diagnostico)
            ->orderByDesc('tratamiento.id_tratamiento')->simplePaginate(20);
        $ruta = [$paciente, $consulta, $diagnostico];
        $auditoria->registrar($request, 'M06', 'CONSULTAR_TRATAMIENTOS', 'diagnostico', $diagnostico, 'Consulta de tratamientos del diagnóstico');

        return view('tratamientos.index', compact('contexto', 'tratamientos', 'ruta'));
    }

    public function create(int $paciente, int $consulta, int $diagnostico)
    {
        $contexto = $this->contexto($paciente, $consulta, $diagnostico);
        abort_unless($contexto->habilitado, 409);

        $estados = DB::table('estado_tratamiento')->orderBy('descripcion')->get(['id_estado', 'descripcion']);
        $ruta = [$paciente, $consulta, $diagnostico];

        return view('tratamientos.create', compact('contexto', 'estados', 'ruta'));
    }

    public function store(Request $request, int $paciente, int $consulta, int $diagnostico, AuditoriaClinica $auditoria)
    {
        $datos = $request->validate([
            'id_estado' => ['required', 'integer', 'min:1'],
            'descripcion' => ['required', 'string'],
            'duracion' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'fecha_inicio' => ['nullable', 'date_format:Y-m-d'],
            'indicaciones' => ['nullable', 'string'],
            'observaciones' => ['nullable', 'string'],
        ]);
        if (! isset($datos['fecha_inicio'])) {
            unset($datos['fecha_inicio']);
        }

        $id = DB::transaction(function () use ($request, $paciente, $consulta, $diagnostico, $datos, $auditoria) {
            $contexto = $this->contexto($paciente, $consulta, $diagnostico, bloquear: true);
            abort_unless($contexto->habilitado, 409);

            $estado = DB::table('estado_tratamiento')->where('id_estado', $datos['id_estado'])->sharedLock()->first(['id_estado']);
            if ($estado === null) {
                throw ValidationException::withMessages(['id_estado' => 'Selecciona un estado del catálogo de tratamientos.']);
            }

            $id = DB::table('tratamiento')->insertGetId($datos + [
                'id_paciente' => $contexto->id_paciente,
                'id_medico' => $contexto->id_medico,
                'id_diagnostico' => $diagnostico,
            ], 'id_tratamiento');

            DB::table('historial_clinico')->insert([
                'id_expediente' => $contexto->id_expediente,
                'id_tratamiento' => $id,
                'tipo_evento' => 'TRATAMIENTO',
                'fecha_evento' => now(),
                'id_usuario_registro' => $request->user()->getKey(),
            ]);
            $auditoria->registrar($request, 'M06', 'REGISTRAR_TRATAMIENTO', 'tratamiento', $id, 'Registro de tratamiento');

            return $id;
        });

        return redirect()->route('pacientes.consultas.diagnosticos.tratamientos.show', [$paciente, $consulta, $diagnostico, $id])
            ->with('estado', 'Tratamiento registrado.');
    }

    public function show(Request $request, int $paciente, int $consulta, int $diagnostico, int $tratamiento, AuditoriaClinica $auditoria)
    {
        $contexto = $this->contexto($paciente, $consulta, $diagnostico);
        $ficha = $this->tratamiento($contexto, $diagnostico, $tratamiento);
        $recetas = DB::table('receta')->where('id_tratamiento', $tratamiento)->orderByDesc('id_receta')->simplePaginate(10);
        $detalles = DB::table('detalle_receta')
            ->join('medicamento', 'medicamento.id_medicamento', '=', 'detalle_receta.id_medicamento')
            ->whereIn('id_receta', $recetas->pluck('id_receta'))
            ->orderBy('id_detalle')->get(['detalle_receta.*', 'medicamento.nombre', 'medicamento.presentacion'])->groupBy('id_receta');
        $ruta = [$paciente, $consulta, $diagnostico, $tratamiento];
        $puedeEmitir = $this->puedeEmitir($request, $contexto, $ficha);
        $auditoria->registrar($request, 'M06', 'CONSULTAR_TRATAMIENTO', 'tratamiento', $tratamiento, 'Consulta de tratamiento y recetas');

        return view('tratamientos.show', compact('contexto', 'ficha', 'recetas', 'detalles', 'ruta', 'puedeEmitir'));
    }

    public function createReceta(Request $request, int $paciente, int $consulta, int $diagnostico, int $tratamiento)
    {
        $contexto = $this->contexto($paciente, $consulta, $diagnostico);
        $ficha = $this->tratamiento($contexto, $diagnostico, $tratamiento);
        abort_unless($this->puedeEmitir($request, $contexto, $ficha), 403);

        $medicamentos = DB::table('medicamento')->where('estatus', 'ACTIVO')->orderBy('nombre')
            ->orderBy('presentacion')->get(['id_medicamento', 'nombre', 'presentacion']);
        $ruta = [$paciente, $consulta, $diagnostico, $tratamiento];

        return view('tratamientos.receta', compact('medicamentos', 'ruta'));
    }

    public function storeReceta(Request $request, int $paciente, int $consulta, int $diagnostico, int $tratamiento, AuditoriaClinica $auditoria)
    {
        $contexto = $this->contexto($paciente, $consulta, $diagnostico);
        abort_unless($this->puedeEmitir($request, $contexto, $this->tratamiento($contexto, $diagnostico, $tratamiento)), 403);

        $datos = $request->validate([
            'observaciones' => ['nullable', 'string'],
            'detalles' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'detalles.*' => ['required', 'array:id_medicamento,dosis,frecuencia,duracion,indicaciones'],
            'detalles.*.id_medicamento' => ['required', 'integer', 'min:1'],
            'detalles.*.dosis' => ['required', 'string', 'max:50'],
            'detalles.*.frecuencia' => ['required', 'string', 'max:50'],
            'detalles.*.duracion' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'detalles.*.indicaciones' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $paciente, $consulta, $diagnostico, $tratamiento, $datos, $auditoria) {
            $contexto = $this->contexto($paciente, $consulta, $diagnostico, bloquear: true);
            $ficha = $this->tratamiento($contexto, $diagnostico, $tratamiento, bloquear: true);
            abort_unless($this->puedeEmitir($request, $contexto, $ficha), 403);

            $ids = array_column($datos['detalles'], 'id_medicamento');
            $activos = DB::table('medicamento')->whereIn('id_medicamento', $ids)->where('estatus', 'ACTIVO')
                ->orderBy('id_medicamento')->sharedLock()->pluck('id_medicamento')->flip();
            foreach ($datos['detalles'] as $indice => $detalle) {
                if (! $activos->has((int) $detalle['id_medicamento'])) {
                    throw ValidationException::withMessages(["detalles.$indice.id_medicamento" => 'Selecciona un medicamento activo.']);
                }
            }

            $id = DB::table('receta')->insertGetId([
                'id_tratamiento' => $tratamiento,
                'observaciones' => $datos['observaciones'] ?? null,
            ], 'id_receta');
            foreach ($datos['detalles'] as $detalle) {
                DB::table('detalle_receta')->insert([
                    'id_receta' => $id,
                    'id_medicamento' => $detalle['id_medicamento'],
                    'dosis' => $detalle['dosis'],
                    'frecuencia' => $detalle['frecuencia'],
                    'duracion' => $detalle['duracion'],
                    'indicaciones' => $detalle['indicaciones'] ?? null,
                ]);
            }
            $auditoria->registrar($request, 'M06', 'EMITIR_RECETA', 'receta', $id, 'Emisión de receta');
        });

        return redirect()->route('pacientes.consultas.diagnosticos.tratamientos.show', [$paciente, $consulta, $diagnostico, $tratamiento])
            ->with('estado', 'Receta registrada.');
    }

    private function contexto(int $paciente, int $consulta, int $diagnostico, bool $bloquear = false): object
    {
        $query = DB::table('diagnostico')
            ->join('consulta_medica as consulta', 'consulta.id_consulta', '=', 'diagnostico.id_consulta')
            ->join('expediente_clinico as expediente', 'expediente.id_expediente', '=', 'diagnostico.id_expediente')
            ->join('paciente', 'paciente.id_paciente', '=', 'expediente.id_paciente')
            ->join('hospital_sede as sede', 'sede.id_sede', '=', 'expediente.id_sede')
            ->join('medico', 'medico.id_medico', '=', 'diagnostico.id_medico')
            ->where('diagnostico.id_diagnostico', $diagnostico)->where('consulta.id_consulta', $consulta)
            ->where('consulta.id_paciente', $paciente)->where('expediente.id_paciente', $paciente)
            ->whereColumn('consulta.id_expediente', 'expediente.id_expediente')
            ->select('expediente.id_paciente', 'expediente.id_expediente', 'expediente.numero_expediente',
                'diagnostico.descripcion_diagnostico', 'diagnostico.id_medico', 'medico.id_usuario as usuario_medico')
            ->selectRaw("(expediente.estado = 'ACTIVO' AND paciente.estado = 'ACTIVO' AND sede.estado = 'ACTIVO' AND medico.activo) as habilitado");
        if ($bloquear) {
            $query->sharedLock();
        }
        $contexto = $query->first();
        abort_if($contexto === null, 404);

        return $contexto;
    }

    private function tratamientos(object $contexto, int $diagnostico): Builder
    {
        return DB::table('tratamiento')
            ->join('estado_tratamiento', 'estado_tratamiento.id_estado', '=', 'tratamiento.id_estado')
            ->where('tratamiento.id_diagnostico', $diagnostico)->where('tratamiento.id_paciente', $contexto->id_paciente)
            ->select('tratamiento.*', 'estado_tratamiento.descripcion as estado');
    }

    private function tratamiento(object $contexto, int $diagnostico, int $tratamiento, bool $bloquear = false): object
    {
        $query = $this->tratamientos($contexto, $diagnostico)->where('tratamiento.id_tratamiento', $tratamiento);
        if ($bloquear) {
            $query->sharedLock();
        }
        $ficha = $query->first();
        abort_if($ficha === null, 404);

        return $ficha;
    }

    private function puedeEmitir(Request $request, object $contexto, object $ficha): bool
    {
        return $contexto->habilitado
            && $ficha->id_medico === $contexto->id_medico
            && $contexto->usuario_medico === $request->user()->getKey();
    }
}
