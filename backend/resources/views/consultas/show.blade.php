@extends('pacientes.layout')

@section('title', 'Consulta médica')

@section('content')
    <p><a href="{{ route('pacientes.consultas.index', $paciente) }}">Volver a consultas</a></p>
    <p><a href="{{ route('pacientes.consultas.diagnosticos.index', [$paciente, $ficha->id_consulta]) }}">Diagnósticos de la consulta</a></p>
    <dl>
        <div><dt>Fecha de atención</dt><dd>{{ \Illuminate\Support\Carbon::parse($ficha->fecha_hora_consulta)->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</dd></div>
        <div><dt>Médico responsable</dt><dd>{{ $ficha->medico }}</dd></div>
        <div><dt>Estado</dt><dd>{{ ucfirst(strtolower($ficha->estado_consulta)) }}</dd></div>
        <div><dt>Motivo de consulta</dt><dd>{{ $ficha->motivo_consulta }}</dd></div>
        @foreach ([
            'padecimiento_actual' => 'Padecimiento actual',
            'antecedentes_relevantes' => 'Antecedentes relevantes',
            'plan_indicaciones' => 'Plan e indicaciones',
            'fecha_seguimiento' => 'Fecha de seguimiento',
            'costo_consulta' => 'Costo de la consulta',
        ] as $campo => $etiqueta)
            @if ($ficha->$campo !== null)
                <div><dt>{{ $etiqueta }}</dt><dd>{{ $ficha->$campo }}</dd></div>
            @endif
        @endforeach
    </dl>

    <section>
        <h2>Signos vitales</h2>
        @forelse ($mediciones as $medicion)
            <p>{{ \Illuminate\Support\Carbon::parse($medicion->fecha_hora_medicion)->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</p>
            <dl>
                @foreach ($signos as $campo => [$etiqueta])
                    @if ($medicion->$campo !== null)
                        <div><dt>{{ $etiqueta }}</dt><dd>{{ $medicion->$campo }}</dd></div>
                    @endif
                @endforeach
                @if ($medicion->imc !== null)
                    <div><dt>IMC (kg/m²)</dt><dd>{{ $medicion->imc }}</dd></div>
                @endif
            </dl>
        @empty
            <p>No hay signos vitales registrados.</p>
        @endforelse
    </section>
@endsection
