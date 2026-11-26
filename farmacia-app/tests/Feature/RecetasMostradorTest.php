<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecetasMostradorTest extends TestCase
{
    use RefreshDatabase;

    public function test_recetas_no_vigentes_permiten_completar_detalle_pero_no_dispensar(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $paciente = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente', 'telefono' => '12345678']);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Recetas ficticias']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto', 'categoria_id' => $categoria, 'codigo_barras' => 'REC-1', 'stock_minimo' => 0]);
        $site = DB::table('establecimientos')->insertGetId(['codigo' => 'REC', 'nombre' => 'Centro']);
        $this->actingAs($tecnico)->withSession(['mostrador.paciente_id' => $paciente]);

        foreach ([['VENCIDA', today()->subDays(20), today()->subDay()], ['FUTURA', today()->addDay(), today()->addDays(20)]] as [$numero, $emision, $vencimiento]) {
            $this->post('/mostrador/recetas', ['paciente_id' => $paciente, 'numero' => $numero, 'prescriptor' => 'Profesional ficticio', 'tipo' => 'ESTANDAR', 'fecha_emision' => $emision->toDateString(), 'vigente_hasta' => $vencimiento->toDateString()])->assertRedirect('/mostrador')->assertSessionHasNoErrors();
            $receta = DB::table('recetas')->where('numero', $numero)->value('id');
            $this->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertRedirect('/mostrador')->assertSessionHasNoErrors();
            $this->from('/mostrador')->post('/mostrador', ['solicitud_id' => (string) Str::uuid(), 'paciente_id' => $paciente, 'receta_id' => $receta, 'establecimiento_id' => $site, 'lineas' => [['producto_id' => $producto, 'programa_id' => 1, 'cantidad' => 1]]])->assertSessionHasErrors('receta_id');
        }
        $this->get('/mostrador')->assertOk()->assertSee('Receta VENCIDA')->assertSee('Receta FUTURA')
            ->assertSee('Vencida. No disponible para dispensación.')->assertSee('Aún no vigente. No disponible para dispensación.')
            ->assertViewHas('recetas', fn ($recetas) => $recetas->isEmpty());
        $this->assertDatabaseCount('receta_productos', 2);
        $this->assertDatabaseCount('dispensaciones', 0);
    }

    public function test_correccion_auditada_exige_paciente_autorizado_y_se_bloquea_por_cualquier_dispensacion(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $paciente = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente', 'telefono' => '12345678']);
        $otroPaciente = DB::table('pacientes')->insertGetId(['rut' => '11111111-1', 'nombre' => 'Otro', 'telefono' => '12345678']);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Recetas ficticias']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto uno', 'categoria_id' => $categoria, 'codigo_barras' => 'REC-1', 'stock_minimo' => 0]);
        $otro = DB::table('productos')->insertGetId(['nombre' => 'Producto dos', 'categoria_id' => $categoria, 'codigo_barras' => 'REC-2', 'stock_minimo' => 0]);
        $receta = DB::table('recetas')->insertGetId(['paciente_id' => $paciente, 'numero' => 'REC-1', 'prescriptor' => 'Profesional', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDay()->toDateString()]);
        $this->actingAs($tecnico)->withSession(['mostrador.paciente_id' => $paciente])->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertRedirect('/mostrador');
        $this->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$otro]])->assertRedirect('/mostrador')->assertSessionHasNoErrors();
        $event = DB::table('audit_events')->where('event_key', 'receta.productos_actualizados')->where('entidad_id', $receta)->first();
        $this->assertNotNull($event);
        $details = json_decode($event->details, true);
        $this->assertSame([$producto], $details['productos_anteriores']);
        $this->assertSame([$otro], $details['productos_nuevos']);
        $this->assertDatabaseMissing('receta_productos', ['receta_id' => $receta, 'producto_id' => $producto]);
        $this->assertDatabaseHas('receta_productos', ['receta_id' => $receta, 'producto_id' => $otro]);

        $this->withSession(['mostrador.paciente_id' => $otroPaciente])->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => UserRole::Vendedor]))->withSession(['mostrador.paciente_id' => $paciente])->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertForbidden();
        DB::table('dispensaciones')->insert(['receta_id' => $receta, 'paciente_id' => $paciente, 'usuario_id' => $tecnico->id, 'estado' => 'PENDIENTE_AUTORIZACION', 'total' => 0, 'fecha_hora' => now()]);
        $this->actingAs($tecnico)->withSession(['mostrador.paciente_id' => $paciente])->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertSessionHasErrors('receta');
        $this->get('/mostrador')->assertOk()->assertSee('El detalle no se puede modificar porque la receta tiene dispensaciones registradas');
        $this->assertDatabaseHas('receta_productos', ['receta_id' => $receta, 'producto_id' => $otro]);
    }

    public function test_producto_desactivado_no_puede_anadirse_al_detalle(): void
    {
        $tecnico = User::factory()->create(['role' => UserRole::TecnicoFarmacia]);
        $paciente = DB::table('pacientes')->insertGetId(['rut' => '12345678-5', 'nombre' => 'Paciente', 'telefono' => '12345678']);
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Recetas ficticias']);
        $producto = DB::table('productos')->insertGetId(['nombre' => 'Producto', 'categoria_id' => $categoria, 'codigo_barras' => 'REC-1', 'stock_minimo' => 0, 'activo' => false]);
        $receta = DB::table('recetas')->insertGetId(['paciente_id' => $paciente, 'numero' => 'REC-1', 'prescriptor' => 'Profesional', 'tipo' => 'ESTANDAR', 'fecha_emision' => today()->toDateString(), 'vigente_hasta' => today()->addDay()->toDateString()]);
        $this->actingAs($tecnico)->withSession(['mostrador.paciente_id' => $paciente])->post("/mostrador/recetas/{$receta}/productos", ['productos' => [$producto]])->assertSessionHasErrors('productos.0');
        $this->assertDatabaseCount('receta_productos', 0);
    }
}
