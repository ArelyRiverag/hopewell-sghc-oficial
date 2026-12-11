@extends('pacientes.layout')

@section('title', 'Ficha de cita')

@section('content')
    <p><a href="{{ route('citas.index') }}">Volver a la agenda</a></p>
    <h2>Cita {{ $ficha->id_cita }}</h2>
    <dl>
        <div><dt>Fecha</dt><dd>{{ $ficha->fecha_cita }}</dd></div>
        <div><dt>Hora local de la sede</dt><dd>{{ substr($ficha->hora_cita, 0, 5) }}</dd></div>
        <div><dt>Estado</dt><dd>{{ ucfirst(strtolower($ficha->estado)) }}</dd></div>
        <div><dt>Paciente</dt><dd><a href="{{ route('pacientes.show', $ficha->id_paciente) }}">{{ $ficha->nombre }} {{ $ficha->apellido_paterno }} {{ $ficha->apellido_materno }}</a></dd></div>
        <div><dt>Médico</dt><dd><a href="{{ route('medicos.show', $ficha->id_medico) }}">{{ $ficha->medico }}</a></dd></div>
        <div><dt>Consultorio</dt><dd><a href="{{ route('sedes.consultorios.show', [$ficha->id_sede, $ficha->id_consultorio]) }}">{{ $ficha->numero_consultorio }} · {{ $ficha->sede }}</a></dd></div>
    </dl>
@endsection
