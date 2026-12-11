@extends('pacientes.layout')

@section('title', 'Pacientes')

@section('content')
    <a class="accion" href="{{ route('pacientes.create') }}">Dar de alta a un paciente</a>

    @if ($pacientes->isEmpty())
        <p>No hay pacientes en esta página.</p>
    @else
        <ul>
            @foreach ($pacientes as $paciente)
                <li>
                    <a href="{{ route('pacientes.show', $paciente->id_paciente) }}">
                        {{ $paciente->nombre }} {{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }}
                    </a>
                    @if ($paciente->estado === 'INACTIVO')
                        <span>· Inactivo</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <nav aria-label="Páginas de pacientes">
        @if ($pacientes->previousPageUrl())
            <a href="{{ $pacientes->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($pacientes->nextPageUrl())
            <a href="{{ $pacientes->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
