@extends('pacientes.layout')

@section('title', 'Ficha de médico')

@section('content')
    <p><a href="{{ route('medicos.index') }}">Volver a médicos</a></p>
    <h2>{{ $ficha->nombre_completo }}</h2>
    <dl>
        <div><dt>Sede</dt><dd>{{ $ficha->sede }}</dd></div>
        <div><dt>Estado</dt><dd>{{ $ficha->activo ? 'Activo' : 'Inactivo' }}</dd></div>
        <div><dt>RFC</dt><dd>{{ $ficha->rfc }}</dd></div>
        <div><dt>CURP</dt><dd>{{ $ficha->curp }}</dd></div>
        <div><dt>Cédula profesional</dt><dd>{{ $ficha->cedula_profesional }}</dd></div>
        @if ($ficha->telefono !== null)
            <div><dt>Teléfono</dt><dd>{{ $ficha->telefono }}</dd></div>
        @endif
        @if ($ficha->correo !== null)
            <div><dt>Correo profesional</dt><dd>{{ $ficha->correo }}</dd></div>
        @endif
    </dl>

    <section aria-labelledby="especialidades">
        <h2 id="especialidades">Especialidades</h2>
        <ul>
            @forelse ($especialidades as $especialidad)
                <li>
                    {{ $especialidad->nombre_especialidad }}
                    @if ($especialidad->estado_especialidad !== 'ACTIVA' || $especialidad->marca_baja_logica)
                        <span>· Inactiva</span>
                    @endif
                </li>
            @empty
                <li>Sin especialidades asignadas.</li>
            @endforelse
        </ul>
    </section>
@endsection
