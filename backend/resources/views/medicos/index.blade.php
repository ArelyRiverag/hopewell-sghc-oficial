@extends('pacientes.layout')

@section('title', 'Médicos')

@section('content')
    <p><a class="accion" href="{{ route('medicos.create') }}">Dar de alta un médico</a></p>

    <form method="GET" action="{{ route('medicos.index') }}">
        <label for="q">Buscar por nombre</label>
        <input id="q" name="q" type="search" maxlength="150" value="{{ $busqueda }}">
        <button>Buscar</button>
        @if ($busqueda !== '')
            <a href="{{ route('medicos.index') }}">Limpiar búsqueda</a>
        @endif
    </form>

    <ul>
        @forelse ($medicos as $medico)
            <li>
                <a href="{{ route('medicos.show', $medico->id_medico) }}">{{ $medico->nombre_completo }}</a>
                · {{ $medico->sede }}
                @if (! $medico->activo)
                    <span>· Inactivo</span>
                @endif
            </li>
        @empty
            <li>No se encontraron médicos en esta página.</li>
        @endforelse
    </ul>

    <nav aria-label="Páginas del directorio">
        @if ($medicos->previousPageUrl())
            <a href="{{ $medicos->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($medicos->nextPageUrl())
            <a href="{{ $medicos->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
