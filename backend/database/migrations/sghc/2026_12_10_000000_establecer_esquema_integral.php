<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Las migraciones del SGHC requieren una conexión PostgreSQL.');
        }

        $base = $this->sqlBase();
        DB::statement('SET LOCAL search_path = public, pg_catalog');
        DB::select("SELECT pg_advisory_xact_lock(hashtext('hopewell_sghc_esquema_integral'))");

        $referencia = 'sghc_ref_'.bin2hex(random_bytes(8));
        DB::statement("CREATE SCHEMA $referencia");
        DB::statement("SET LOCAL search_path = $referencia, pg_catalog");
        DB::unprepared($base);
        DB::statement('SET LOCAL search_path = public, pg_catalog');

        $esperado = $this->firma($referencia);
        $existente = array_intersect_key($this->firma('public'), $esperado);

        if ($existente === []) {
            DB::unprepared($base);
        } else {
            $faltantes = array_keys(array_diff_key($esperado, $existente));
            $diferentes = array_keys(array_filter(
                $existente,
                fn (array $firma, string $tabla) => $firma !== $esperado[$tabla],
                ARRAY_FILTER_USE_BOTH,
            ));

            if ($faltantes || $diferentes) {
                throw new RuntimeException('El esquema instalado no coincide con la línea base. Tablas faltantes: '
                    .implode(', ', $faltantes).'. Tablas con diferencias: '.implode(', ', $diferentes).'.');
            }
        }

        $this->validarCatalogos();
        DB::statement("DROP SCHEMA $referencia CASCADE");
    }

    public function down(): void
    {
        throw new RuntimeException('La línea base puede estar asociada a datos existentes. Los cambios se realizan con nuevas migraciones.');
    }

    private function sqlBase(): string
    {
        $archivos = ['sghc_integral.sql', 'infraestructura_laravel.sql'];
        $sql = [];
        foreach ($archivos as $archivo) {
            $contenido = file_get_contents(database_path('schema/'.$archivo));
            if ($contenido === false) {
                throw new RuntimeException("No se pudo leer $archivo.");
            }

            // Laravel controla la transacción y el esquema. Los permisos se administran por entorno.
            $sql[] = preg_replace(
                '/^(?:BEGIN;|COMMIT;|SET LOCAL search_path = public, pg_catalog;|GRANT [^\r\n]+;)\r?$/m',
                '',
                $contenido,
            );
        }

        return implode("\n", $sql);
    }

    private function firma(string $esquema): array
    {
        $tablas = DB::select(<<<'SQL'
            SELECT tabla.relname AS nombre,
                (
                    SELECT jsonb_agg(jsonb_build_array(
                        a.attname, format_type(a.atttypid, a.atttypmod),
                        a.attnotnull, a.attidentity, a.attgenerated, pg_get_expr(d.adbin, d.adrelid),
                        (SELECT collname FROM pg_collation WHERE oid = a.attcollation)
                    ) ORDER BY a.attnum)::text
                    FROM pg_attribute a
                    LEFT JOIN pg_attrdef d ON d.adrelid = a.attrelid AND d.adnum = a.attnum
                    WHERE a.attrelid = tabla.oid AND a.attnum > 0 AND NOT a.attisdropped
                ) AS columnas,
                (
                    SELECT jsonb_agg(jsonb_build_array(c.conname, pg_get_constraintdef(c.oid), c.convalidated)
                        ORDER BY c.conname)::text
                    FROM pg_constraint c WHERE c.conrelid = tabla.oid
                ) AS restricciones,
                (
                    SELECT jsonb_agg(jsonb_build_array(pg_get_indexdef(i.indexrelid), i.indisvalid)
                        ORDER BY indice.relname)::text
                    FROM pg_index i JOIN pg_class indice ON indice.oid = i.indexrelid
                    WHERE i.indrelid = tabla.oid
                ) AS indices
            FROM pg_class tabla
            JOIN pg_namespace espacio ON espacio.oid = tabla.relnamespace
            WHERE espacio.nspname = ? AND tabla.relkind = 'r'
            ORDER BY tabla.relname
            SQL, [$esquema]);

        $firma = [];
        foreach ($tablas as $tabla) {
            $firma[$tabla->nombre] = array_map(
                fn (?string $valor) => $valor === null ? null : str_replace($esquema.'.', '', $valor),
                [$tabla->columnas, $tabla->restricciones, $tabla->indices],
            );
        }

        return $firma;
    }

    private function validarCatalogos(): void
    {
        $modulos = array_map(fn (int $numero) => sprintf('M%02d', $numero), range(1, 13));
        $estados = ['PROGRAMADA', 'CONFIRMADA', 'CANCELADA', 'REPROGRAMADA', 'ATENDIDA'];

        if (DB::table('public.modulo')->whereIn('codigo_modulo', $modulos)->count() !== count($modulos)
            || DB::table('public.estado_cita')->whereIn('descripcion', $estados)->count() !== count($estados)) {
            throw new RuntimeException('Faltan valores requeridos en los catálogos de módulos o estados de cita.');
        }
    }
};
