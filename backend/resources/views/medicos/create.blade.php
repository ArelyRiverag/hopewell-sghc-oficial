@extends('pacientes.layout')

@section('title', 'Alta de médico')

@section('content')
    <p><a href="{{ route('medicos.index') }}">Volver a médicos</a></p>
    @if ($sedes->isEmpty())
        <p>Para registrar médicos, primero debe existir una sede activa.</p>
    @else
        <form method="POST" action="{{ route('medicos.store') }}" autocomplete="off">
            @csrf
            @foreach ([
                'nombre_completo' => ['Nombre completo', 150, 'text', true],
                'rfc' => ['RFC', 13, 'text', true],
                'curp' => ['CURP', 18, 'text', true],
                'cedula_profesional' => ['Cédula profesional', 20, 'text', true],
                'telefono' => ['Teléfono', 15, 'tel', false],
                'correo' => ['Correo profesional', 150, 'email', false],
            ] as $campo => [$etiqueta, $maximo, $tipo, $obligatorio])
                <label for="{{ $campo }}">{{ $etiqueta }}{{ $obligatorio ? '' : ' (opcional)' }}</label>
                <input id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}" maxlength="{{ $maximo }}"
                       value="{{ is_scalar(old($campo)) ? old($campo) : '' }}" @required($obligatorio)>
            @endforeach

            <label for="id_sede">Sede</label>
            <select id="id_sede" name="id_sede" required>
                <option value="">Selecciona</option>
                @foreach ($sedes as $sede)
                    <option value="{{ $sede->id_sede }}" @selected(is_scalar(old('id_sede')) && (string) old('id_sede') === (string) $sede->id_sede)>{{ $sede->nombre }}</option>
                @endforeach
            </select>

            <fieldset>
                <legend>Especialidades (opcional)</legend>
                @php($seleccionadas = array_map('strval', array_filter((array) old('especialidades'), 'is_scalar')))
                @forelse ($especialidades as $especialidad)
                    <label style="display: flex; align-items: center; gap: .5rem; margin: .5rem 0">
                        <input type="checkbox" name="especialidades[]" value="{{ $especialidad->id_especialidad }}"
                               style="width: auto; margin: 0" @checked(in_array((string) $especialidad->id_especialidad, $seleccionadas, true))>
                        {{ $especialidad->nombre_especialidad }}
                    </label>
                @empty
                    <p>El catálogo aún no tiene especialidades activas.</p>
                @endforelse
            </fieldset>

            <p><button>Registrar médico</button></p>
        </form>
    @endif
@endsection
