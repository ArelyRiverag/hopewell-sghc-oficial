@extends('pacientes.layout')

@section('title', 'Alta de sede')

@section('content')
    <p><a href="{{ route('sedes.index') }}">Volver a sedes</a></p>

    <form method="POST" action="{{ route('sedes.store') }}">
        @csrf

        @foreach ([
            'nombre' => ['Nombre oficial', 120, 'text', true],
            'codigo' => ['Código institucional', 20, 'text', true],
            'tipo' => ['Tipo de establecimiento', 30, 'text', true],
            'calle' => ['Calle', 120, 'text', true],
            'numero_exterior' => ['Número exterior', 20, 'text', false],
            'numero_interior' => ['Número interior', 20, 'text', false],
            'colonia' => ['Colonia', 100, 'text', true],
            'municipio_alcaldia' => ['Municipio o alcaldía', 100, 'text', true],
            'estado_region' => ['Estado o región', 100, 'text', true],
            'codigo_postal' => ['Código postal', 5, 'text', true],
            'telefono' => ['Teléfono', 20, 'tel', false],
            'correo_contacto' => ['Correo institucional', 254, 'email', false],
        ] as $campo => [$etiqueta, $maximo, $tipo, $obligatorio])
            <label for="{{ $campo }}">{{ $etiqueta }}{{ $obligatorio ? '' : ' (opcional)' }}</label>
            <input id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}" maxlength="{{ $maximo }}"
                   value="{{ is_scalar(old($campo)) ? old($campo) : '' }}" @required($obligatorio)
                   @if ($campo === 'codigo_postal') inputmode="numeric" pattern="[0-9]{5}" @endif>
        @endforeach

        <label for="descripcion">Descripción (opcional)</label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="500">{{ is_scalar(old('descripcion')) ? old('descripcion') : '' }}</textarea>

        <button>Registrar sede</button>
    </form>
@endsection
