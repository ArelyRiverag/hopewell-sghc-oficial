@extends('pacientes.layout')

@section('title', 'Programar cita')

@section('content')
    <p><a href="{{ route('citas.index') }}">Volver a la agenda</a></p>

    @if ($pacientes->isEmpty() || $medicos->isEmpty() || $consultorios->isEmpty())
        <p>Para programar una cita se necesita un paciente activo y una sede activa con médico y consultorio disponibles.</p>
    @else
        <form method="POST" action="{{ route('citas.store') }}" autocomplete="off">
            @csrf

            <label for="id_paciente">Paciente</label>
            <select id="id_paciente" name="id_paciente" required>
                <option value="">Selecciona</option>
                @foreach ($pacientes as $paciente)
                    <option value="{{ $paciente->id_paciente }}" @selected(is_scalar(old('id_paciente')) && (string) old('id_paciente') === (string) $paciente->id_paciente)>
                        {{ $paciente->nombre }} {{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }} · {{ $paciente->id_paciente }}
                    </option>
                @endforeach
            </select>

            <label for="id_medico">Médico</label>
            <select id="id_medico" name="id_medico" required>
                <option value="">Selecciona</option>
                @foreach ($medicos as $medico)
                    <option value="{{ $medico->id_medico }}" @selected(is_scalar(old('id_medico')) && (string) old('id_medico') === (string) $medico->id_medico)>
                        {{ $medico->nombre_completo }} · {{ $medico->sede }}
                    </option>
                @endforeach
            </select>

            <label for="id_consultorio">Consultorio de la sede del médico</label>
            <select id="id_consultorio" name="id_consultorio" required>
                <option value="">Selecciona</option>
                @foreach ($consultorios as $consultorio)
                    <option value="{{ $consultorio->id_consultorio }}" @selected(is_scalar(old('id_consultorio')) && (string) old('id_consultorio') === (string) $consultorio->id_consultorio)>
                        {{ $consultorio->numero_consultorio }} · {{ $consultorio->sede }}
                    </option>
                @endforeach
            </select>

            <label for="fecha_cita">Fecha</label>
            <input id="fecha_cita" name="fecha_cita" type="date" value="{{ is_scalar(old('fecha_cita')) ? old('fecha_cita') : '' }}" required>

            <label for="hora_cita">Hora local de la sede</label>
            <input id="hora_cita" name="hora_cita" type="time" value="{{ is_scalar(old('hora_cita')) ? old('hora_cita') : '' }}" required>

            <button>Programar cita</button>
        </form>
    @endif
@endsection
