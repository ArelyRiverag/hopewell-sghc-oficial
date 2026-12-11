@extends('pacientes.layout')

@section('title', 'Catálogo de padecimientos')

@section('content')
    <p><a class="accion" href="{{ route('padecimientos.create') }}">Dar de alta un padecimiento</a></p>

    <form method="GET" action="{{ route('padecimientos.index') }}">
        <label for="q">Buscar por código o nombre</label>
        <input id="q" name="q" type="search" maxlength="150" value="{{ $busqueda }}">
        <button>Buscar</button>
        @if ($busqueda !== '')
            <a href="{{ route('padecimientos.index') }}">Limpiar búsqueda</a>
        @endif
    </form>

    <ul>
        @forelse ($padecimientos as $padecimiento)
            <li>
                <a href="{{ route('padecimientos.show', $padecimiento->id_padecimiento) }}">
                    {{ $padecimiento->codigo }} · {{ $padecimiento->nombre }}
                </a>
                @if (! $padecimiento->activo)
                    <span>· Inactivo</span>
                @endif
            </li>
        @empty
            <li>No se encontraron padecimientos en esta página.</li>
        @endforelse
    </ul>

    <nav aria-label="Páginas del catálogo">
        @if ($padecimientos->previousPageUrl())
            <a href="{{ $padecimientos->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($padecimientos->nextPageUrl())
            <a href="{{ $padecimientos->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
