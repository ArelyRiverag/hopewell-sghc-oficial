@extends('pacientes.layout')

@section('title', 'Registrar tratamiento')

@section('content')
    <p><a href="{{ route('pacientes.consultas.diagnosticos.tratamientos.index', $ruta) }}">Volver a tratamientos</a></p>
    <p style="white-space: pre-wrap">{{ $contexto->descripcion_diagnostico }}</p>

    @if ($estados->isEmpty())
        <p>Para registrar un tratamiento, primero debe cargarse el catálogo aprobado de estados de tratamiento.</p>
    @else
        <form method="POST" action="{{ route('pacientes.consultas.diagnosticos.tratamientos.store', $ruta) }}" autocomplete="off">
            @csrf
            <label for="id_estado">Estado</label>
            <select name="id_estado" id="id_estado" required>
                <option value="">Selecciona</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->id_estado }}" @selected((string) old('id_estado') === (string) $estado->id_estado)>{{ $estado->descripcion }}</option>
                @endforeach
            </select>

            <label for="descripcion">Descripción del tratamiento</label>
            <textarea name="descripcion" id="descripcion" rows="4" required>{{ old('descripcion') }}</textarea>

            <label for="duracion">Duración estimada en días</label>
            <input type="number" min="1" step="1" name="duracion" id="duracion" value="{{ old('duracion') }}" required>

            <label for="fecha_inicio">Fecha de inicio (por defecto, hoy)</label>
            <input type="date" name="fecha_inicio" id="fecha_inicio" value="{{ old('fecha_inicio') }}">

            <label for="indicaciones">Indicaciones (opcional)</label>
            <textarea name="indicaciones" id="indicaciones" rows="3">{{ old('indicaciones') }}</textarea>

            <label for="observaciones">Observaciones (opcional)</label>
            <textarea name="observaciones" id="observaciones" rows="3">{{ old('observaciones') }}</textarea>

            <button>Guardar tratamiento</button>
        </form>
    @endif
@endsection
