<fieldset data-detalle>
    <legend>Medicamento {{ $indice + 1 }}</legend>
    <label>Medicamento
        <select name="detalles[{{ $indice }}][id_medicamento]" data-campo="id_medicamento" required>
            <option value="">Selecciona</option>
            @foreach ($medicamentos as $medicamento)
                <option value="{{ $medicamento->id_medicamento }}" @selected((string) ($detalle['id_medicamento'] ?? '') === (string) $medicamento->id_medicamento)>
                    {{ $medicamento->nombre }} · {{ $medicamento->presentacion }}
                </option>
            @endforeach
        </select>
    </label>

    @foreach (['dosis' => 'Dosis prescrita', 'frecuencia' => 'Frecuencia'] as $campo => $etiqueta)
        <label>{{ $etiqueta }}
            <input name="detalles[{{ $indice }}][{{ $campo }}]" data-campo="{{ $campo }}" maxlength="50"
                   value="{{ $detalle[$campo] ?? '' }}" required>
        </label>
    @endforeach

    <label>Duración en días
        <input type="number" min="1" step="1" name="detalles[{{ $indice }}][duracion]" data-campo="duracion"
               value="{{ $detalle['duracion'] ?? '' }}" required>
    </label>

    <label>Indicaciones adicionales (opcional)
        <textarea name="detalles[{{ $indice }}][indicaciones]" data-campo="indicaciones" rows="2">{{ $detalle['indicaciones'] ?? '' }}</textarea>
    </label>

    <button type="button" data-quitar hidden>Quitar medicamento</button>
</fieldset>
