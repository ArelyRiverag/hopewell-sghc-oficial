@extends('pacientes.layout')

@section('title', 'Generar reporte clínico')

@section('content')
    <p><a href="{{ route('reportes.index') }}">Volver a reportes</a></p>

    <form method="POST" action="{{ route('reportes.store') }}">
        @csrf
        <label for="tipo_reporte">Tipo de reporte</label>
        <select id="tipo_reporte" name="tipo_reporte" required>
            <option value="">Selecciona</option>
            @foreach ($tipos as $clave => $tipo)
                <option value="{{ $clave }}" @selected(old('tipo_reporte') === $clave)>{{ $tipo }}</option>
            @endforeach
        </select>
        <p>Selecciona el paciente, médico o sede que corresponda al tipo de reporte. Puedes combinar filtros. Para un reporte por período, indica ambas fechas.</p>

        <label for="id_paciente">Paciente</label>
        <select id="id_paciente" name="id_paciente">
            <option value="">Todos los pacientes</option>
            @foreach ($pacientes as $paciente)
                <option value="{{ $paciente->id_paciente }}" @selected(is_scalar(old('id_paciente')) && (string) old('id_paciente') === (string) $paciente->id_paciente)>
                    {{ $paciente->nombre }} {{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }} · {{ $paciente->id_paciente }}
                </option>
            @endforeach
        </select>

        <label for="id_medico">Médico</label>
        <select id="id_medico" name="id_medico">
            <option value="">Todos los médicos</option>
            @foreach ($medicos as $medico)
                <option value="{{ $medico->id_medico }}" @selected(is_scalar(old('id_medico')) && (string) old('id_medico') === (string) $medico->id_medico)>
                    {{ $medico->nombre_completo }} · {{ $medico->id_medico }}
                </option>
            @endforeach
        </select>

        <label for="id_sede">Sede del expediente</label>
        <select id="id_sede" name="id_sede">
            <option value="">Todas las sedes</option>
            @foreach ($sedes as $sede)
                <option value="{{ $sede->id_sede }}" @selected(is_scalar(old('id_sede')) && (string) old('id_sede') === (string) $sede->id_sede)>
                    {{ $sede->codigo }} · {{ $sede->nombre }}
                </option>
            @endforeach
        </select>

        <label for="fecha_inicio">Desde</label>
        <input id="fecha_inicio" name="fecha_inicio" type="date" value="{{ is_scalar(old('fecha_inicio')) ? old('fecha_inicio') : '' }}">

        <label for="fecha_fin">Hasta</label>
        <input id="fecha_fin" name="fecha_fin" type="date" value="{{ is_scalar(old('fecha_fin')) ? old('fecha_fin') : '' }}">

        <button>Generar reporte</button>
    </form>
@endsection
