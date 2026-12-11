@extends('pacientes.layout')

@section('title', 'Ficha de especialidad')

@section('content')
    <p><a href="{{ route('especialidades.index') }}">Volver al catálogo</a></p>
    <h2>{{ $ficha->nombre_especialidad }}</h2>
    <dl>
        <div><dt>Estado</dt><dd>{{ $ficha->marca_baja_logica || $ficha->estado_especialidad === 'INACTIVA' ? 'Inactiva' : 'Activa' }}</dd></div>
        <div><dt>Médicos vinculados</dt><dd>{{ $vinculos }}</dd></div>
        @if ($ficha->motivo_eliminacion !== null)
            <div><dt>Motivo de baja</dt><dd>{{ $ficha->motivo_eliminacion }}</dd></div>
        @endif
    </dl>

    <h3>Descripción técnica</h3>
    <p style="white-space: pre-wrap">{{ $ficha->descripcion_tecnica }}</p>

    @unless ($ficha->marca_baja_logica)
        <section aria-labelledby="titulo-baja">
            <h2 id="titulo-baja">Baja lógica</h2>
            <p>La especialidad dejará de estar disponible para nuevas asignaciones. Los médicos vinculados conservarán la relación.</p>
            <form method="POST" action="{{ route('especialidades.baja', $ficha->id_especialidad) }}">
                @csrf
                <input type="hidden" name="version_registro" value="{{ $ficha->version_registro }}">
                <label for="motivo_eliminacion">Motivo de baja (opcional)</label>
                <textarea id="motivo_eliminacion" name="motivo_eliminacion" rows="2" maxlength="250">{{ is_scalar(old('motivo_eliminacion')) ? old('motivo_eliminacion') : '' }}</textarea>
                <button>Dar de baja</button>
            </form>
        </section>
    @endunless
@endsection
