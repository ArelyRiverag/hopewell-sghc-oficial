@extends('pacientes.layout')

@section('title', 'Tratamientos del diagnóstico')

@section('content')
    <p><a href="{{ route('pacientes.consultas.diagnosticos.index', array_slice($ruta, 0, 2)) }}">Volver a diagnósticos</a></p>
    <p>Expediente {{ $contexto->numero_expediente }}</p>
    <p style="white-space: pre-wrap">{{ $contexto->descripcion_diagnostico }}</p>

    @if ($contexto->habilitado)
        <a class="accion" href="{{ route('pacientes.consultas.diagnosticos.tratamientos.create', $ruta) }}">Registrar tratamiento</a>
    @endif

    <ul>
        @forelse ($tratamientos as $tratamiento)
            <li>
                <a href="{{ route('pacientes.consultas.diagnosticos.tratamientos.show', [...$ruta, $tratamiento->id_tratamiento]) }}">
                    Tratamiento {{ $tratamiento->id_tratamiento }} · {{ $tratamiento->estado }}
                </a>
                <p style="white-space: pre-wrap">{{ \Illuminate\Support\Str::limit($tratamiento->descripcion, 150) }}</p>
            </li>
        @empty
            <li>No hay tratamientos registrados en esta página.</li>
        @endforelse
    </ul>
    <nav aria-label="Páginas de tratamientos">
        @if ($tratamientos->previousPageUrl())
            <a href="{{ $tratamientos->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($tratamientos->nextPageUrl())
            <a href="{{ $tratamientos->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
