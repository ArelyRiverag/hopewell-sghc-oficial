@extends('pacientes.layout')

@section('title', 'Ficha de padecimiento')

@section('content')
    <p><a href="{{ route('padecimientos.index') }}">Volver al catálogo</a></p>
    <h2>{{ $ficha->nombre }}</h2>
    <dl>
        <div><dt>Código</dt><dd>{{ $ficha->codigo }}</dd></div>
        <div><dt>Estado</dt><dd>{{ $ficha->activo ? 'Activo' : 'Inactivo' }}</dd></div>
    </dl>
    @if ($ficha->descripcion !== null)
        <h3>Descripción técnica</h3>
        <p style="white-space: pre-wrap">{{ $ficha->descripcion }}</p>
    @endif
@endsection
