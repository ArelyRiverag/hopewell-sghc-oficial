@extends('pacientes.layout')

@section('title', 'Catálogo de especialidades')

@section('content')
    <p><a class="accion" href="{{ route('especialidades.create') }}">Dar de alta una especialidad</a></p>

    <form method="GET" action="{{ route('especialidades.index') }}">
        <label for="q">Buscar por nombre</label>
        <input id="q" name="q" type="search" maxlength="100" value="{{ $busqueda }}">
        <button>Buscar</button>
        @if ($busqueda !== '')
            <a href="{{ route('especialidades.index') }}">Limpiar búsqueda</a>
        @endif
    </form>

    <ul>
        @forelse ($especialidades as $especialidad)
            <li>
                <a href="{{ route('especialidades.show', $especialidad->id_especialidad) }}">{{ $especialidad->nombre_especialidad }}</a>
                · {{ $especialidad->marca_baja_logica || $especialidad->estado_especialidad === 'INACTIVA' ? 'Inactiva' : 'Activa' }}
            </li>
        @empty
            <li>No se encontraron especialidades en esta página.</li>
        @endforelse
    </ul>

    <nav aria-label="Páginas de especialidades">
        @if ($especialidades->previousPageUrl())
            <a href="{{ $especialidades->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($especialidades->nextPageUrl())
            <a href="{{ $especialidades->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
