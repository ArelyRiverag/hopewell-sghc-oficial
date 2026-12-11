@extends('pacientes.layout')

@section('title', 'Registrar diagnóstico')

@section('content')
    <p><a href="{{ route('pacientes.consultas.diagnosticos.index', [$paciente, $consulta]) }}">Volver a diagnósticos</a></p>
    <dl>
        <div><dt>Expediente</dt><dd>{{ $atencion->numero_expediente }}</dd></div>
        <div><dt>Médico responsable</dt><dd>{{ $atencion->medico }}</dd></div>
        <div><dt>Motivo de consulta</dt><dd>{{ $atencion->motivo_consulta }}</dd></div>
    </dl>

    <form method="POST" action="{{ route('pacientes.consultas.diagnosticos.store', [$paciente, $consulta]) }}" autocomplete="off">
        @csrf
        <label for="descripcion_diagnostico">Descripción clínica</label>
        <textarea id="descripcion_diagnostico" name="descripcion_diagnostico" rows="5" required>{{ old('descripcion_diagnostico') }}</textarea>

        <label for="observaciones">Observaciones (opcional)</label>
        <textarea id="observaciones" name="observaciones" rows="3">{{ old('observaciones') }}</textarea>

        @if ($padecimientos->isNotEmpty())
            <label for="id_padecimiento">Padecimiento asociado (opcional)</label>
            <select id="id_padecimiento" name="id_padecimiento">
                <option value="">Sin padecimiento asociado</option>
                @foreach ($padecimientos as $padecimiento)
                    <option value="{{ $padecimiento->id_padecimiento }}" @selected((string) old('id_padecimiento') === (string) $padecimiento->id_padecimiento)>{{ $padecimiento->codigo }} · {{ $padecimiento->nombre }}</option>
                @endforeach
            </select>
        @endif

        <button>Guardar diagnóstico</button>
    </form>
@endsection
