@extends('pacientes.layout')

@section('title', 'Reportes clínicos')

@section('content')
    <p><a class="accion" href="{{ route('reportes.create') }}">Generar reporte</a></p>
    <ul>
        @forelse ($reportes as $reporte)
            <li>
                <a href="{{ route('reportes.show', $reporte->id_reporte) }}">{{ $tipos[$reporte->tipo_reporte] ?? $reporte->tipo_reporte }} · {{ $reporte->id_reporte }}</a>
                <p>Generado el {{ \Illuminate\Support\Carbon::parse($reporte->fecha_generacion)->timezone($zona)->format('d/m/Y H:i') }}</p>
            </li>
        @empty
            <li>Aún no tienes reportes en esta página.</li>
        @endforelse
    </ul>

    <nav aria-label="Páginas de reportes">
        @if ($reportes->previousPageUrl())
            <a href="{{ $reportes->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($reportes->nextPageUrl())
            <a href="{{ $reportes->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
