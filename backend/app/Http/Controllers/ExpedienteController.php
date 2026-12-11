<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaClinica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpedienteController extends Controller
{
    public function store(Request $request, int $paciente, AuditoriaClinica $auditoria)
    {
        $creado = DB::transaction(function () use ($request, $paciente, $auditoria) {
            $ficha = DB::table('paciente')->where('id_paciente', $paciente)->lockForUpdate()->first();
            abort_if($ficha === null, 404);

            if (DB::table('expediente_clinico')->where('id_paciente', $ficha->id_paciente)->exists()) {
                return false;
            }

            $sede = DB::table('hospital_sede')->where('id_sede', $ficha->id_sede)->sharedLock()->first(['estado']);
            if ($ficha->estado !== 'ACTIVO' || $sede?->estado !== 'ACTIVO') {
                throw ValidationException::withMessages(['expediente' => 'Solo se puede abrir un expediente para un paciente activo de una sede activa.']);
            }

            $id = DB::table('expediente_clinico')->insertGetId([
                'numero_expediente' => 'EXP-'.$ficha->id_paciente,
                'id_paciente' => $ficha->id_paciente,
                'id_sede' => $ficha->id_sede,
                'id_usuario_apertura' => $request->user()->getKey(),
            ], 'id_expediente');
            $auditoria->registrar($request, 'M03', 'ABRIR_EXPEDIENTE', 'expediente_clinico', $id, 'Apertura de expediente clínico');

            return true;
        });

        return redirect()->route('pacientes.show', $paciente)->with('estado', $creado
            ? 'Expediente abierto.'
            : 'El paciente ya tiene un expediente.');
    }
}
