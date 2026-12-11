@extends('pacientes.layout')

@section('title', 'Alta de paciente')

@section('content')
    @if ($sedes->isEmpty())
        <p>Para registrar pacientes, primero debe existir una sede activa en el SGHC.</p>
    @else
        <form method="POST" action="{{ route('pacientes.store') }}" autocomplete="off">
            @csrf

            @foreach ([
                'nombre' => ['Nombre', 100, true],
                'apellido_paterno' => ['Apellido paterno', 100, true],
                'apellido_materno' => ['Apellido materno', 110, false],
                'curp' => ['CURP', 18, true],
            ] as $campo => [$etiqueta, $maximo, $obligatorio])
                <label for="{{ $campo }}">{{ $etiqueta }}{{ $obligatorio ? '' : ' (opcional)' }}</label>
                <input id="{{ $campo }}" name="{{ $campo }}" maxlength="{{ $maximo }}"
                       value="{{ old($campo) }}" @required($obligatorio)>
            @endforeach

            <label for="fecha_nacimiento">Fecha de nacimiento</label>
            <input id="fecha_nacimiento" name="fecha_nacimiento" type="date"
                   max="{{ now()->toDateString() }}" value="{{ old('fecha_nacimiento') }}" required>

            <label for="sexo">Sexo</label>
            <select id="sexo" name="sexo" required>
                <option value="">Selecciona</option>
                @foreach ($opcionesSexo as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(old('sexo') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>

            <label for="telefono">Teléfono</label>
            <input id="telefono" name="telefono" type="tel" maxlength="15" value="{{ old('telefono') }}" required>

            <label for="correo_electronico">Correo electrónico (opcional)</label>
            <input id="correo_electronico" name="correo_electronico" type="email" maxlength="255" value="{{ old('correo_electronico') }}">

            <label for="domicilio">Domicilio</label>
            <textarea id="domicilio" name="domicilio" rows="2" maxlength="250" required>{{ old('domicilio') }}</textarea>

            <label for="id_sede">Sede</label>
            <select id="id_sede" name="id_sede" required>
                <option value="">Selecciona</option>
                @foreach ($sedes as $sede)
                    <option value="{{ $sede->id_sede }}" @selected((string) old('id_sede') === (string) $sede->id_sede)>{{ $sede->nombre }}</option>
                @endforeach
            </select>

            <button>Registrar paciente</button>
        </form>
    @endif
@endsection
