@extends('pacientes.layout')

@section('title', 'Ficha de sede')

@section('content')
    <p><a href="{{ route('sedes.index') }}">Volver a sedes</a></p>
    <h2>{{ $ficha->nombre }}</h2>
    <dl>
        <div><dt>Código institucional</dt><dd>{{ $ficha->codigo }}</dd></div>
        <div><dt>Tipo de establecimiento</dt><dd>{{ $ficha->tipo }}</dd></div>
        <div><dt>Estado de la sede</dt><dd>{{ $ficha->estado === 'ACTIVO' ? 'Activa' : 'Inactiva' }}</dd></div>
        @foreach ([
            'calle' => 'Calle',
            'numero_exterior' => 'Número exterior',
            'numero_interior' => 'Número interior',
            'colonia' => 'Colonia',
            'municipio_alcaldia' => 'Municipio o alcaldía',
            'estado_region' => 'Estado o región',
            'codigo_postal' => 'Código postal',
            'telefono' => 'Teléfono',
            'correo_contacto' => 'Correo institucional',
        ] as $campo => $etiqueta)
            @if ($ficha->$campo !== null)
                <div><dt>{{ $etiqueta }}</dt><dd>{{ $ficha->$campo }}</dd></div>
            @endif
        @endforeach
    </dl>
    @if ($ficha->descripcion !== null)
        <p style="white-space: pre-wrap">{{ $ficha->descripcion }}</p>
    @endif

    <section aria-labelledby="consultorios">
        <h2 id="consultorios">Consultorios</h2>
        @if ($ficha->estado === 'ACTIVO')
            <a class="accion" href="{{ route('sedes.consultorios.create', $ficha->id_sede) }}">Dar de alta un consultorio</a>
        @endif
        <ul>
            @forelse ($consultorios as $consultorio)
                <li>
                    <a href="{{ route('sedes.consultorios.show', [$ficha->id_sede, $consultorio->id_consultorio]) }}">Consultorio {{ $consultorio->numero_consultorio }}</a>
                    @if ($consultorio->estado === 'INACTIVO')
                        <span>· Inactivo</span>
                    @endif
                </li>
            @empty
                <li>No hay consultorios en esta página.</li>
            @endforelse
        </ul>
        <nav aria-label="Páginas de consultorios">
            @if ($consultorios->previousPageUrl())
                <a href="{{ $consultorios->previousPageUrl() }}">Página anterior</a>
            @endif
            @if ($consultorios->nextPageUrl())
                <a href="{{ $consultorios->nextPageUrl() }}">Página siguiente</a>
            @endif
        </nav>
    </section>
@endsection
