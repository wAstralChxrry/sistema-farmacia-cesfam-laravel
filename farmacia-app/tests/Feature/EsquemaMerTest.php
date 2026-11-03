<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EsquemaMerTest extends TestCase
{
    use RefreshDatabase;

    public function test_todas_las_tablas_y_claves_unicas_del_mer_estan_presentes(): void
    {
        $expected = [
            'roles' => [['id'], ['nombre']], 'permisos' => [['id'], ['clave']],
            'rol_permiso' => [['rol_id', 'permiso_id']], 'users' => [['id'], ['rut']],
            'audit_events' => [['id']], 'categorias' => [['id'], ['nombre']],
            'productos' => [['id'], ['codigo_barras']], 'establecimientos' => [['id'], ['codigo']],
            'lotes' => [['id'], ['producto_id', 'numero_lote']], 'existencias' => [['lote_id', 'establecimiento_id', 'ubicacion']],
            'movimientos_stock' => [['id']], 'remesas' => [['id'], ['guia_despacho']],
            'remesa_detalle' => [['id'], ['remesa_id', 'lote_id']], 'pedidos' => [['id'], ['numero_orden']],
            'pedido_detalle' => [['id'], ['pedido_id', 'producto_id']], 'alertas' => [['id']],
            'unidosis' => [['id'], ['rotulo_codigo']], 'insumos_carro_paro' => [['id']],
            'pacientes' => [['id'], ['rut']], 'programas_salud' => [['id'], ['codigo']],
            'cuotas_paciente' => [['id'], ['paciente_id', 'programa_id', 'producto_id', 'periodo']],
            'recetas' => [['id'], ['numero']], 'dispensaciones' => [['id'], ['numero_comprobante']],
            'dispensacion_detalle' => [['id']], 'terceros_retiro' => [['id'], ['dispensacion_id']],
            'libro_controlados' => [['id'], ['dispensacion_detalle_id']],
        ];
        foreach ($expected as $table => $keys) {
            $this->assertTrue(Schema::hasTable($table), "Falta la tabla {$table}");
            $indexes = Schema::getIndexes($table);
            foreach ($keys as $columns) {
                $matching = collect($indexes)->contains(fn ($index) => ($index['unique'] || $index['primary']) && $index['columns'] === $columns);
                $this->assertTrue($matching, "Falta clave única {$table}: ".implode(', ', $columns));
            }
        }
        $this->assertTrue(Schema::hasColumns('audit_events', ['actor_user_id', 'event_key', 'entidad', 'entidad_id', 'details', 'ip_address', 'created_at']));
        $this->assertTrue(Schema::hasColumns('movimientos_stock', ['lote_id', 'establecimiento_id', 'user_id', 'ubicacion', 'tipo', 'cantidad', 'referencia_tipo', 'referencia_id', 'created_at']));
    }

    public function test_relaciones_y_reglas_de_borrado_coinciden_con_el_mer(): void
    {
        $expected = [
            'users' => ['role_id' => ['roles', 'restrict']],
            'rol_permiso' => ['rol_id' => ['roles', 'cascade'], 'permiso_id' => ['permisos', 'cascade']],
            'audit_events' => ['actor_user_id' => ['users', 'set null']],
            'productos' => ['categoria_id' => ['categorias', 'restrict']],
            'lotes' => ['producto_id' => ['productos', 'restrict']],
            'existencias' => ['lote_id' => ['lotes', 'restrict'], 'establecimiento_id' => ['establecimientos', 'restrict']],
            'movimientos_stock' => ['lote_id' => ['lotes', 'restrict'], 'establecimiento_id' => ['establecimientos', 'restrict'], 'user_id' => ['users', 'restrict']],
            'remesas' => ['establecimiento_id' => ['establecimientos', 'restrict'], 'usuario_id' => ['users', 'restrict']],
            'remesa_detalle' => ['remesa_id' => ['remesas', 'restrict'], 'lote_id' => ['lotes', 'restrict']],
            'pedidos' => ['establecimiento_id' => ['establecimientos', 'restrict'], 'usuario_id' => ['users', 'restrict']],
            'pedido_detalle' => ['pedido_id' => ['pedidos', 'restrict'], 'producto_id' => ['productos', 'restrict']],
            'alertas' => ['producto_id' => ['productos', 'restrict'], 'lote_id' => ['lotes', 'restrict'], 'insumo_id' => ['insumos_carro_paro', 'restrict'], 'establecimiento_id' => ['establecimientos', 'restrict']],
            'unidosis' => ['producto_id' => ['productos', 'restrict'], 'lote_id' => ['lotes', 'restrict'], 'usuario_id' => ['users', 'restrict'], 'establecimiento_id' => ['establecimientos', 'restrict']],
            'cuotas_paciente' => ['paciente_id' => ['pacientes', 'restrict'], 'programa_id' => ['programas_salud', 'restrict'], 'producto_id' => ['productos', 'restrict']],
            'recetas' => ['paciente_id' => ['pacientes', 'restrict']],
            'dispensaciones' => ['receta_id' => ['recetas', 'restrict'], 'paciente_id' => ['pacientes', 'restrict'], 'usuario_id' => ['users', 'restrict'], 'qf_autoriza_id' => ['users', 'restrict']],
            'dispensacion_detalle' => ['dispensacion_id' => ['dispensaciones', 'restrict'], 'lote_id' => ['lotes', 'restrict']],
            'terceros_retiro' => ['dispensacion_id' => ['dispensaciones', 'restrict']],
            'libro_controlados' => ['producto_id' => ['productos', 'restrict'], 'lote_id' => ['lotes', 'restrict'], 'qf_usuario_id' => ['users', 'restrict'], 'dispensacion_detalle_id' => ['dispensacion_detalle', 'restrict'], 'corrige_id' => ['libro_controlados', 'restrict']],
        ];
        foreach ($expected as $table => $columns) {
            $foreignKeys = Schema::getForeignKeys($table);
            foreach ($columns as $column => [$target, $action]) {
                $matching = collect($foreignKeys)->contains(fn ($fk) => $fk['columns'] === [$column] && $fk['foreign_table'] === $target && strtolower($fk['on_delete']) === $action);
                $this->assertTrue($matching, "Falta FK o regla {$table}.{$column} → {$target} ({$action})");
            }
        }
    }
}
