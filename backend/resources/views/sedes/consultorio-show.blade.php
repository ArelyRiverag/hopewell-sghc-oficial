@extends('pacientes.layout')

@section('title', 'Ficha de consultorio')

@section('content')
    <p><a href="{{ route('sedes.show', $ficha->id_sede) }}">Volver a {{ $ficha->nombre }}</a></p>

    <h2>Consultorio {{ $espacio->numero_consultorio }}</h2>
    <dl>
        <div><dt>Sede</dt><dd>{{ $ficha->codigo }} · {{ $ficha->nombre }}</dd></div>
        <div><dt>Estado del consultorio</dt><dd>{{ $espacio->estado === 'ACTIVO' ? 'Activo' : 'Inactivo' }}</dd></div>
        @if ($espacio->piso !== null)
            <div><dt>Piso o nivel</dt><dd>{{ $espacio->piso }}</dd></div>
        @endif
    </dl>
    @if ($espacio->descripcion !== null)
        <p style="white-space: pre-wrap">{{ $espacio->descripcion }}</p>
    @endif
@endsection
