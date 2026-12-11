@extends('pacientes.layout')

@section('title', 'Tratamiento')

@section('content')
    <p><a href="{{ route('pacientes.consultas.diagnosticos.tratamientos.index', array_slice($ruta, 0, 3)) }}">Volver a tratamientos</a></p>
    <p>Expediente {{ $contexto->numero_expediente }}</p>
    <dl>
        <div><dt>Estado</dt><dd>{{ $ficha->estado }}</dd></div>
        <div><dt>Inicio</dt><dd>{{ $ficha->fecha_inicio }}</dd></div>
        <div><dt>Duración estimada</dt><dd>{{ $ficha->duracion }} días</dd></div>
    </dl>
    <p style="white-space: pre-wrap">{{ $ficha->descripcion }}</p>
    @foreach (['indicaciones' => 'Indicaciones', 'observaciones' => 'Observaciones'] as $campo => $etiqueta)
        @if ($ficha->$campo !== null)
            <h2>{{ $etiqueta }}</h2>
            <p style="white-space: pre-wrap">{{ $ficha->$campo }}</p>
        @endif
    @endforeach

    <section aria-labelledby="recetas">
        <h2 id="recetas">Recetas</h2>
        @if ($puedeEmitir)
            <a class="accion" href="{{ route('pacientes.consultas.diagnosticos.tratamientos.recetas.create', $ruta) }}">Registrar receta</a>
        @endif

        @forelse ($recetas as $receta)
            <h3>Receta {{ $receta->id_receta }} · {{ $receta->fecha_receta }}</h3>
            @if ($receta->observaciones !== null)
                <p style="white-space: pre-wrap">{{ $receta->observaciones }}</p>
            @endif
            <ul>
                @foreach ($detalles->get($receta->id_receta, []) as $detalle)
                    <li>
                        <strong>{{ $detalle->nombre }} · {{ $detalle->presentacion }}</strong>
                        <dl>
                            <div><dt>Dosis</dt><dd>{{ $detalle->dosis }}</dd></div>
                            <div><dt>Frecuencia</dt><dd>{{ $detalle->frecuencia }}</dd></div>
                            <div><dt>Duración</dt><dd>{{ $detalle->duracion }} días</dd></div>
                        </dl>
                        @if ($detalle->indicaciones !== null)
                            <p style="white-space: pre-wrap">{{ $detalle->indicaciones }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @empty
            <p>No hay recetas registradas en esta página.</p>
        @endforelse

        <nav aria-label="Páginas de recetas">
            @if ($recetas->previousPageUrl())
                <a href="{{ $recetas->previousPageUrl() }}">Página anterior</a>
            @endif
            @if ($recetas->nextPageUrl())
                <a href="{{ $recetas->nextPageUrl() }}">Página siguiente</a>
            @endif
        </nav>
    </section>
@endsection
