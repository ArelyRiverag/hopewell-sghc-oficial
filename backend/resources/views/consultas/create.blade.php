@extends('pacientes.layout')

@section('title', 'Registrar consulta médica')

@section('content')
    <p><a href="{{ route('pacientes.consultas.index', $paciente) }}">Volver a consultas</a></p>
    @if ($medicos->isEmpty())
        <p>Para registrar una consulta, la sede del expediente debe tener un médico activo.</p>
    @else
        <form method="POST" action="{{ route('pacientes.consultas.store', $paciente) }}" autocomplete="off">
            @csrf
            <label for="id_medico">Médico responsable</label>
            <select id="id_medico" name="id_medico" required>
                <option value="">Selecciona</option>
                @foreach ($medicos as $medico)
                    <option value="{{ $medico->id_medico }}" @selected((string) old('id_medico') === (string) $medico->id_medico)>{{ $medico->nombre_completo }}</option>
                @endforeach
            </select>

            @foreach ([
                'motivo_consulta' => ['Motivo de consulta', 1000, true],
                'padecimiento_actual' => ['Padecimiento actual', 5000, false],
                'antecedentes_relevantes' => ['Antecedentes relevantes', 5000, false],
                'plan_indicaciones' => ['Plan e indicaciones', 5000, false],
            ] as $campo => [$etiqueta, $maximo, $obligatorio])
                <label for="{{ $campo }}">{{ $etiqueta }}</label>
                <textarea id="{{ $campo }}" name="{{ $campo }}" rows="3" maxlength="{{ $maximo }}" @required($obligatorio)>{{ old($campo) }}</textarea>
            @endforeach

            <label for="fecha_seguimiento">Fecha de seguimiento</label>
            <input id="fecha_seguimiento" name="fecha_seguimiento" type="date" value="{{ old('fecha_seguimiento') }}">

            <label for="costo_consulta">Costo de la consulta</label>
            <input id="costo_consulta" name="costo_consulta" type="number" min="0" step="0.01" value="{{ old('costo_consulta') }}">

            <fieldset>
                <legend>Signos vitales (opcional)</legend>
                <label for="fecha_hora_medicion">Fecha y hora de medición (Ciudad de México)</label>
                <input id="fecha_hora_medicion" name="fecha_hora_medicion" type="datetime-local" value="{{ old('fecha_hora_medicion') }}">
                @foreach ($signos as $campo => [$etiqueta, , , $paso])
                    <label for="{{ $campo }}">{{ $etiqueta }}</label>
                    <input id="{{ $campo }}" name="{{ $campo }}" type="number" step="{{ $paso }}" value="{{ old($campo) }}">
                @endforeach
            </fieldset>

            <p><button>Guardar borrador</button></p>
        </form>
    @endif
@endsection
