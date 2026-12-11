@extends('pacientes.layout')

@section('title', 'Bitácora de auditoría')

@section('content')
    <form method="GET" action="{{ route('auditoria.index') }}">
        <label for="id_usuario">Usuario</label>
        <select id="id_usuario" name="id_usuario">
            <option value="">Todos los usuarios</option>
            @foreach ($usuarios as $usuario)
                <option value="{{ $usuario->id_usuario }}" @selected((string) ($filtros['id_usuario'] ?? '') === (string) $usuario->id_usuario)>
                    {{ $usuario->correo_electronico }}
                </option>
            @endforeach
        </select>

        <label for="id_modulo">Módulo</label>
        <select id="id_modulo" name="id_modulo">
            <option value="">Todos los módulos</option>
            @foreach ($modulos as $modulo)
                <option value="{{ $modulo->id_modulo }}" @selected((string) ($filtros['id_modulo'] ?? '') === (string) $modulo->id_modulo)>
                    {{ $modulo->codigo_modulo }} · {{ $modulo->nombre_modulo }}
                </option>
            @endforeach
        </select>

        <label for="id_accion">Acción</label>
        <select id="id_accion" name="id_accion">
            <option value="">Todas las acciones</option>
            @foreach ($acciones as $accion)
                <option value="{{ $accion->id_accion }}" @selected((string) ($filtros['id_accion'] ?? '') === (string) $accion->id_accion)>
                    {{ $accion->nombre_accion }}
                </option>
            @endforeach
        </select>

        <label for="fecha_inicio">Desde</label>
        <input type="date" id="fecha_inicio" name="fecha_inicio" value="{{ $filtros['fecha_inicio'] ?? '' }}">

        <label for="fecha_fin">Hasta</label>
        <input type="date" id="fecha_fin" name="fecha_fin" value="{{ $filtros['fecha_fin'] ?? '' }}">

        <button>Consultar bitácora</button>
        @if (array_filter($filtros))
            <a href="{{ route('auditoria.index') }}">Limpiar filtros</a>
        @endif
    </form>

    <form method="POST" action="{{ route('auditoria.exportar') }}" style="margin-top: 1rem">
        @csrf
        @foreach (array_filter($filtros) as $campo => $valor)
            <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
        @endforeach
        <button>Exportar resultados CSV</button>
    </form>

    @if ($eventos->isEmpty())
        <p>No se encontraron eventos en esta página.</p>
    @else
        <div role="region" aria-label="Resultados de auditoría" tabindex="0" style="overflow-x: auto; margin-top: 1rem">
            <table style="width: 100%; border-spacing: .6rem; text-align: left">
                <caption>Eventos de auditoría · hora de Ciudad de México</caption>
                <thead>
                    <tr>
                        <th scope="col">Fecha y hora</th>
                        <th scope="col">Usuario</th>
                        <th scope="col">Módulo</th>
                        <th scope="col">Acción y detalle</th>
                        <th scope="col">Registro</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($eventos as $evento)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($evento->fecha_hora)->timezone($zona)->format('d/m/Y H:i:s') }}</td>
                            <td>
                                {{ $evento->usuario }}
                                @if ($evento->rol !== null)
                                    <br>{{ $evento->rol }}
                                @endif
                                @if ($evento->ip_origen !== null)
                                    <br>IP {{ $evento->ip_origen }}
                                @endif
                            </td>
                            <td>{{ $evento->codigo_modulo }} · {{ $evento->modulo }}</td>
                            <td><strong>{{ $evento->accion }}</strong><br>{{ $evento->detalle_accion }}</td>
                            <td>
                                Evento {{ $evento->id_auditoria }}
                                @if ($evento->entidad_afectada !== null)
                                    <br>{{ $evento->entidad_afectada }} {{ $evento->id_registro_afectado }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <nav aria-label="Páginas de auditoría">
        @if ($eventos->previousPageUrl())
            <a href="{{ $eventos->previousPageUrl() }}">Página anterior</a>
        @endif
        @if ($eventos->nextPageUrl())
            <a href="{{ $eventos->nextPageUrl() }}">Página siguiente</a>
        @endif
    </nav>
@endsection
