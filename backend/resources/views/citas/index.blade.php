@extends('pacientes.layout')

@section('title', 'Agenda de citas')

@section('content')
    <p><a class="accion" href="{{ route('citas.create') }}">Programar cita</a></p>

    <form method="GET" action="{{ route('citas.index') }}">
        <label for="fecha">Filtrar por fecha</label>
        <input type="date" id="fecha" name="fecha" value="{{ $fecha }}">
        <button>Consultar agenda</button>
        @if ($fecha !== null)
            <a href="{{ route('citas.index') }}">Mostrar todas las fechas</a>
        @endif
    </form>

    <ul>
        @forelse ($citas as $cita)
            <li>
                <a href="{{ route('citas.show', $cita->id_cita) }}">
                    {{ $cita->fecha_cita }} · {{ substr($cita->hora_cita, 0, 5) }} · {{ $cita->nombre }} {{ $cita->apellido_paterno }} {{ $cita->apellido_materno }}
                </a>
                <p>{{ $cita->medico }} · {{ $cita->sede }}, consultorio {{ $cita->numero_consultorio }} · {{ ucfirst(strtolower($cita->estado)) }}</p>
            </li>
        @empty
            <li>No hay citas en esta página.</li>
        @endforelse
    </ul>

    <nav aria-label="Páginas de citas">
        @if ($citas->previousPageUrl())
            <a href="{{ $citas->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($citas->nextPageUrl())
            <a href="{{ $citas->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
