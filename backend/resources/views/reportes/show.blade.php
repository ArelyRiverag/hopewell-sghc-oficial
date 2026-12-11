@extends('pacientes.layout')

@section('title', $titulo)

@section('content')
    <p><a href="{{ route('reportes.index') }}">Volver a reportes</a></p>
    <p>Reporte {{ $ficha->id_reporte }} · Generado el {{ \Illuminate\Support\Carbon::parse($ficha->fecha_generacion)->timezone($zona)->format('d/m/Y H:i') }}</p>
    <p>Los resultados reflejan los datos actuales para los filtros guardados. Las fechas de atención se muestran en hora de Ciudad de México.</p>
    <dl>
        <div><dt>Paciente</dt><dd>{{ $ficha->nombre_paciente === null ? 'Todos' : trim($ficha->nombre_paciente.' '.$ficha->apellido_paterno.' '.$ficha->apellido_materno) }}</dd></div>
        <div><dt>Médico</dt><dd>{{ $ficha->nombre_medico ?? 'Todos' }}</dd></div>
        <div><dt>Sede del expediente</dt><dd>{{ $ficha->nombre_sede ?? 'Todas' }}</dd></div>
        <div><dt>Desde</dt><dd>{{ $ficha->fecha_inicio ?? 'Sin límite inicial' }}</dd></div>
        <div><dt>Hasta</dt><dd>{{ $ficha->fecha_fin ?? 'Sin límite final' }}</dd></div>
    </dl>

    <section aria-labelledby="titulo-resumen">
        <h2 id="titulo-resumen">Resumen</h2>
        <dl>
            <div><dt>Pacientes con consultas</dt><dd>{{ $resumen->pacientes }}</dd></div>
            <div><dt>Consultas</dt><dd>{{ $resumen->consultas }}</dd></div>
            <div><dt>Diagnósticos</dt><dd>{{ $resumen->diagnosticos }}</dd></div>
            <div><dt>Tratamientos</dt><dd>{{ $resumen->tratamientos }}</dd></div>
        </dl>
    </section>

    <section aria-labelledby="titulo-consultas">
        <h2 id="titulo-consultas">Consultas incluidas</h2>
        <ul>
            @forelse ($consultas as $consulta)
                <li>
                    <a href="{{ route('pacientes.consultas.show', [$consulta->id_paciente, $consulta->id_consulta]) }}">
                        {{ \Illuminate\Support\Carbon::parse($consulta->fecha_hora_consulta)->timezone($zona)->format('d/m/Y H:i') }}
                        · {{ $consulta->nombre }} {{ $consulta->apellido_paterno }} {{ $consulta->apellido_materno }}
                    </a>
                    <p>{{ $consulta->medico }} · {{ $consulta->sede }} · {{ ucfirst(strtolower($consulta->estado_consulta)) }}</p>
                </li>
            @empty
                <li>No hay consultas en esta página para los filtros guardados.</li>
            @endforelse
        </ul>
        <nav aria-label="Páginas de consultas del reporte">
            @if ($consultas->previousPageUrl())
                <a href="{{ $consultas->previousPageUrl() }}">Página anterior</a>
            @endif
            @if ($consultas->nextPageUrl())
                <a href="{{ $consultas->nextPageUrl() }}">Página siguiente</a>
            @endif
        </nav>
    </section>
@endsection
