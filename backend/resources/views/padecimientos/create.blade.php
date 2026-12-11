@extends('pacientes.layout')

@section('title', 'Alta de padecimiento')

@section('content')
    <p><a href="{{ route('padecimientos.index') }}">Volver al catálogo</a></p>

    <form method="POST" action="{{ route('padecimientos.store') }}">
        @csrf
        <label for="codigo">Código del catálogo</label>
        <input id="codigo" name="codigo" maxlength="20" value="{{ old('codigo') }}" required>

        <label for="nombre">Nombre clínico</label>
        <input id="nombre" name="nombre" maxlength="150" value="{{ old('nombre') }}" required>

        <label for="descripcion">Descripción técnica (opcional)</label>
        <textarea id="descripcion" name="descripcion" rows="4" maxlength="500">{{ old('descripcion') }}</textarea>

        <button>Registrar padecimiento</button>
    </form>
@endsection
