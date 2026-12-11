@extends('pacientes.layout')

@section('title', 'Consultas médicas')

@section('content')
    <p><a href="{{ route('pacientes.show', $paciente) }}">Volver a la ficha del paciente</a></p>
    @if ($expediente->estado === 'ACTIVO' && $expediente->estado_paciente === 'ACTIVO')
        <a class="accion" href="{{ route('pacientes.consultas.create', $paciente) }}">Registrar consulta</a>
    @endif
    <ul>
        @forelse ($consultas as $consulta)
            <li>
                <a href="{{ route('pacientes.consultas.show', [$paciente, $consulta->id_consulta]) }}">
                    {{ \Illuminate\Support\Carbon::parse($consulta->fecha_hora_consulta)->timezone('America/Mexico_City')->format('d/m/Y H:i') }}
                    · {{ ucfirst(strtolower($consulta->estado_consulta)) }}
                </a>
            </li>
        @empty
            <li>No hay consultas registradas en esta página.</li>
        @endforelse
    </ul>
    <nav aria-label="Páginas de consultas">
        @if ($consultas->previousPageUrl())
            <a href="{{ $consultas->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($consultas->nextPageUrl())
            <a href="{{ $consultas->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
