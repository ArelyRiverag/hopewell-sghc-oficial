@extends('pacientes.layout')

@section('title', 'Sedes y consultorios')

@section('content')
    <p><a class="accion" href="{{ route('sedes.create') }}">Dar de alta una sede</a></p>

    <form method="GET" action="{{ route('sedes.index') }}">
        <label for="q">Buscar por código o nombre</label>
        <input id="q" name="q" type="search" maxlength="120" value="{{ $busqueda }}">
        <button>Buscar</button>
        @if ($busqueda !== '')
            <a href="{{ route('sedes.index') }}">Limpiar búsqueda</a>
        @endif
    </form>

    <ul>
        @forelse ($sedes as $sede)
            <li>
                <a href="{{ route('sedes.show', $sede->id_sede) }}">{{ $sede->codigo }} · {{ $sede->nombre }}</a>
                @if ($sede->estado === 'INACTIVO')
                    <span>· Inactiva</span>
                @endif
            </li>
        @empty
            <li>No se encontraron sedes en esta página.</li>
        @endforelse
    </ul>

    <nav aria-label="Páginas de sedes">
        @if ($sedes->previousPageUrl())
            <a href="{{ $sedes->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($sedes->nextPageUrl())
            <a href="{{ $sedes->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
