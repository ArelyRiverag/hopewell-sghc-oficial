@extends('pacientes.layout')

@section('title', 'Registrar receta')

@section('content')
    <p><a href="{{ route('pacientes.consultas.diagnosticos.tratamientos.show', $ruta) }}">Volver al tratamiento</a></p>

    @if ($medicamentos->isEmpty())
        <p>Para registrar una receta, primero debe haber medicamentos activos en el catálogo.</p>
    @else
        <form method="POST" action="{{ route('pacientes.consultas.diagnosticos.tratamientos.recetas.store', $ruta) }}" autocomplete="off">
            @csrf
            <label for="observaciones">Observaciones generales (opcional)</label>
            <textarea name="observaciones" id="observaciones" rows="3">{{ old('observaciones') }}</textarea>

            <div id="detalles">
                @php($anteriores = old('detalles'))
                @foreach (is_array($anteriores) && $anteriores ? array_values(array_slice($anteriores, 0, 50)) : [[]] as $indice => $detalle)
                    @include('tratamientos.detalle', ['indice' => $indice, 'detalle' => array_filter((array) $detalle, 'is_scalar')])
                @endforeach
            </div>
            <template id="plantilla-detalle">
                @include('tratamientos.detalle', ['indice' => 0, 'detalle' => []])
            </template>
            <p><button type="button" id="agregar-detalle" hidden>Agregar otro medicamento</button></p>
            <p><button>Guardar receta</button></p>
        </form>

        <script>
            const detalles = document.querySelector('#detalles');
            const plantilla = document.querySelector('#plantilla-detalle');
            const agregar = document.querySelector('#agregar-detalle');

            function actualizarDetalles() {
                const filas = detalles.querySelectorAll('[data-detalle]');
                filas.forEach((fila, indice) => {
                    fila.querySelector('legend').textContent = 'Medicamento ' + (indice + 1);
                    fila.querySelector('[data-quitar]').hidden = filas.length === 1;
                    fila.querySelectorAll('[data-campo]').forEach(campo => {
                        campo.name = 'detalles[' + indice + '][' + campo.dataset.campo + ']';
                    });
                });
                agregar.disabled = filas.length >= 50;
            }

            agregar.hidden = false;
            agregar.addEventListener('click', () => {
                detalles.append(plantilla.content.cloneNode(true));
                actualizarDetalles();
                detalles.lastElementChild.querySelector('select').focus();
            });
            detalles.addEventListener('click', evento => {
                if (evento.target.matches('[data-quitar]')) {
                    evento.target.closest('[data-detalle]').remove();
                    actualizarDetalles();
                    agregar.focus();
                }
            });
            actualizarDetalles();
        </script>
    @endif
@endsection
