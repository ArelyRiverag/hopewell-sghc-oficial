@extends('pacientes.layout')

@section('title', 'Ficha de paciente')

@section('content')
    <h2>{{ $ficha->nombre }} {{ $ficha->apellido_paterno }} {{ $ficha->apellido_materno }}</h2>
    <dl>
        <div><dt>CURP</dt><dd>{{ $ficha->curp }}</dd></div>
        <div><dt>Fecha de nacimiento</dt><dd>{{ $ficha->fecha_nacimiento }}</dd></div>
        <div><dt>Sexo</dt><dd>{{ ucfirst(strtolower(str_replace('_', ' ', $ficha->sexo))) }}</dd></div>
        <div><dt>Teléfono</dt><dd>{{ $ficha->telefono }}</dd></div>
        <div><dt>Correo electrónico</dt><dd>{{ $ficha->correo_electronico ?? 'Sin correo registrado' }}</dd></div>
        <div><dt>Domicilio</dt><dd>{{ $ficha->domicilio }}</dd></div>
        <div><dt>Sede</dt><dd>{{ $ficha->sede }}</dd></div>
        <div><dt>Estado del paciente</dt><dd>{{ ucfirst(strtolower($ficha->estado)) }}</dd></div>
    </dl>

    <section aria-labelledby="titulo-expediente">
        <h2 id="titulo-expediente">Expediente clínico</h2>
        @if ($expediente)
            <p><a href="{{ route('pacientes.consultas.index', $ficha->id_paciente) }}">Consultas médicas</a></p>
            <dl>
                <div><dt>Folio</dt><dd>{{ $expediente->numero_expediente }}</dd></div>
                <div><dt>Fecha de apertura</dt><dd>{{ \Illuminate\Support\Carbon::parse($expediente->fecha_apertura)->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</dd></div>
                <div><dt>Estado</dt><dd>{{ ucfirst(strtolower($expediente->estado)) }}</dd></div>
            </dl>
        @elseif ($ficha->estado === 'ACTIVO' && $ficha->estado_sede === 'ACTIVO')
            <form method="POST" action="{{ route('pacientes.expediente.store', $ficha->id_paciente) }}">
                @csrf
                <button>Abrir expediente</button>
            </form>
        @else
            <p>Para abrir el expediente, el paciente y su sede deben estar activos.</p>
        @endif
    </section>
@endsection
