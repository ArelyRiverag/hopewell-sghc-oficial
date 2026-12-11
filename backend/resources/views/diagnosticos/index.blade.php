@extends('pacientes.layout')

@section('title', 'Diagnósticos de la consulta')

@section('content')
    <p><a href="{{ route('pacientes.consultas.show', [$paciente, $consulta]) }}">Volver a la consulta</a></p>
    <p>Expediente {{ $atencion->numero_expediente }} · {{ $atencion->medico }}</p>
    @if ($atencion->habilitada)
        <a class="accion" href="{{ route('pacientes.consultas.diagnosticos.create', [$paciente, $consulta]) }}">Registrar diagnóstico</a>
    @endif

    @forelse ($diagnosticos as $diagnostico)
        <section>
            <h2>Diagnóstico {{ $diagnostico->id_diagnostico }}</h2>
            <p style="white-space: pre-wrap">{{ $diagnostico->descripcion_diagnostico }}</p>
            @if ($diagnostico->observaciones !== null)
                <h3>Observaciones</h3>
                <p style="white-space: pre-wrap">{{ $diagnostico->observaciones }}</p>
            @endif
            @if ($diagnostico->padecimiento !== null)
                <p>Padecimiento asociado · <a href="{{ route('padecimientos.show', $diagnostico->id_padecimiento) }}">{{ $diagnostico->padecimiento }}</a></p>
            @endif
            <p><a href="{{ route('pacientes.consultas.diagnosticos.tratamientos.index', [$paciente, $consulta, $diagnostico->id_diagnostico]) }}">Tratamientos de este diagnóstico</a></p>
        </section>
    @empty
        <p>No hay diagnósticos registrados en esta página.</p>
    @endforelse

    <nav aria-label="Páginas de diagnósticos">
        @if ($diagnosticos->previousPageUrl())
            <a href="{{ $diagnosticos->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($diagnosticos->nextPageUrl())
            <a href="{{ $diagnosticos->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
