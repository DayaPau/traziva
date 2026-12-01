<?php

namespace Tests\Feature;

use App\Models\Aplicacion;
use App\Models\AplicacionDetalle;
use App\Models\Auditoria;
use App\Models\Cosecha;
use App\Models\Cultivo;
use App\Models\EventoFitosanitario;
use App\Models\Insumo;
use App\Models\Nave;
use App\Models\Observacion;
use App\Models\PlagaEnfermedad;
use App\Models\Plantacion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sprint 6: sanidad (eventos + aplicaciones con varios productos), cosecha en g/kg/lb y observaciones etiquetadas. */
class SanidadYObservacionesTest extends TestCase
{
    use RefreshDatabase;

    private Plantacion $p;
    private User $resp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->resp = User::where('email', 'responsable@traziva.test')->firstOrFail();
        $this->p = Plantacion::create([
            'codigo' => 'FRU-N06-202509', 'cultivo_id' => Cultivo::create(['nombre' => 'Frutilla'])->id,
            'nave_id' => Nave::create(['numero' => '6'])->id, 'fecha_siembra' => '2025-09-01',
        ]);
        Insumo::create(['nombre' => 'Yaramila', 'categoria' => 'fertilizante']);
        Insumo::create(['nombre' => 'Poliquel calcio', 'categoria' => 'fertilizante']);
        PlagaEnfermedad::create(['nombre' => 'Pulgón', 'tipo' => 'plaga']);
    }

    private function usuario(string $rol): User
    {
        return User::where('email', "$rol@traziva.test")->firstOrFail();
    }

    private function aplicacion(array $cambios = []): array
    {
        return $cambios + [
            'fecha_aplicacion' => '2025-10-10', 'objetivo' => 'fertilizacion',
            'detalles' => [
                ['insumo_id' => Insumo::where('nombre', 'Yaramila')->value('id'), 'dosis_cantidad' => 200, 'dosis_unidad' => 'g', 'base_tipo' => 'por_volumen_mezcla', 'base_valor' => 100],
                ['insumo_id' => Insumo::where('nombre', 'Poliquel calcio')->value('id'), 'dosis_cantidad' => 5, 'dosis_unidad' => 'ml', 'base_tipo' => 'por_planta'],
            ],
        ];
    }

    // --- Aplicaciones con varios productos -------------------------------------------

    public function test_aplicacion_con_dos_productos_y_dosis_completa_en_el_historial(): void
    {
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion())
            ->assertSessionHasNoErrors()->assertRedirect("/plantaciones/{$this->p->id}#sanidad");

        $a = Aplicacion::with('detalles.insumo')->firstOrFail();
        $this->assertCount(2, $a->detalles);
        $this->assertSame(['200 g en 100 L de mezcla', '5 ml por planta'], $a->detalles->pluck('dosis_texto')->sort()->values()->all());

        $html = $this->actingAs($this->usuario('docente'))->get("/plantaciones/{$this->p->id}")->assertOk();
        $html->assertSee('Yaramila')->assertSee('200 g en 100 L de mezcla')->assertSee('5 ml por planta');
        // Historial: cada producto con su dosis.
        $this->assertSame(2, Auditoria::where('entidad', 'aplicacion_detalles')->where('accion', 'crear')->count());
        $html->assertSee('Producto del evento')->assertSee('dosis_cantidad');
    }

    public function test_validaciones_de_la_aplicacion(): void
    {
        $url = "/plantaciones/{$this->p->id}/aplicaciones";
        $base = $this->aplicacion();
        $yara = $base['detalles'][0];

        $casos = [
            'detalles' => ['detalles' => []],
            'detalles.0.dosis_cantidad' => ['detalles' => [['dosis_cantidad' => 0] + $yara]],
            'detalles.0.dosis_unidad' => ['detalles' => [['dosis_unidad' => 'taza'] + $yara]],
            'detalles.0.base_valor' => ['detalles' => [['base_valor' => null] + $yara]],
            'detalles.1.insumo_id' => ['detalles' => [$yara, $yara]], // producto repetido
            'plaga_enfermedad_id' => ['objetivo' => 'control_fitosanitario'],
            'fecha_aplicacion' => ['fecha_aplicacion' => today()->addDay()->toDateString()],
            'fecha_aplicacion ' => ['fecha_aplicacion' => '2025-08-01'], // antes de la siembra
        ];
        foreach ($casos as $campo => $cambio) {
            $this->actingAs($this->resp)->post($url, array_merge($base, $cambio))->assertSessionHasErrors(trim($campo));
        }
        $this->assertSame(0, Aplicacion::count());
    }

    public function test_evento_de_otra_plantacion_no_se_puede_ligar(): void
    {
        $otra = Plantacion::create(['codigo' => 'MOR-N04-202410', 'cultivo_id' => Cultivo::create(['nombre' => 'Mora'])->id, 'fecha_siembra' => '2024-10-01']);
        $ajeno = EventoFitosanitario::create(['plantacion_id' => $otra->id, 'plaga_enfermedad_id' => PlagaEnfermedad::first()->id, 'fecha_evento' => '2025-10-01', 'nivel_afectacion' => 'alto']);

        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion(['evento_fitosanitario_id' => $ajeno->id]))
            ->assertSessionHasErrors('evento_fitosanitario_id');
    }

    public function test_editar_aplicacion_reemplaza_productos_y_queda_auditado(): void
    {
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion());
        $a = Aplicacion::firstOrFail();

        $this->actingAs($this->resp)->get("/aplicaciones/{$a->id}/editar")->assertOk()->assertSee('Agregar otro producto');
        $datos = $this->aplicacion(['detalles' => [$this->aplicacion()['detalles'][0]]]);
        $datos['detalles'][0]['dosis_cantidad'] = 250;
        $this->actingAs($this->resp)->put("/aplicaciones/{$a->id}", $datos)->assertSessionHasNoErrors();

        $this->assertSame(['250 g en 100 L de mezcla'], $a->fresh()->detalles->pluck('dosis_texto')->all());
        $this->assertSame(2, Auditoria::where('entidad', 'aplicacion_detalles')->where('accion', 'eliminar')->count());
    }

    // --- Eventos fitosanitarios ------------------------------------------------------------

    public function test_registrar_evento_y_ligarlo_a_una_aplicacion(): void
    {
        $this->actingAs($this->resp)->get("/plantaciones/{$this->p->id}/eventos/crear")->assertOk();
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/eventos", [
            'plaga_enfermedad_id' => PlagaEnfermedad::first()->id, 'fecha_evento' => '2025-10-05', 'nivel_afectacion' => 'alto', 'descripcion' => 'Camas 2 y 3',
        ])->assertRedirect("/plantaciones/{$this->p->id}#sanidad");

        $e = EventoFitosanitario::firstOrFail();
        $this->assertTrue(Auditoria::where('entidad', 'eventos_fitosanitarios')->where('accion', 'crear')->exists());

        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion([
            'objetivo' => 'control_fitosanitario', 'plaga_enfermedad_id' => $e->plaga_enfermedad_id, 'evento_fitosanitario_id' => $e->id,
        ]))->assertSessionHasNoErrors();
        $this->assertSame($e->id, Aplicacion::firstOrFail()->evento_fitosanitario_id);

        // Una aplicación no puede ligarse a un evento posterior a ella.
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion([
            'fecha_aplicacion' => '2025-10-01', 'evento_fitosanitario_id' => $e->id,
        ]))->assertSessionHasErrors('evento_fitosanitario_id');
    }

    public function test_evento_valida_nivel_y_plaga(): void
    {
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/eventos", ['fecha_evento' => '2025-10-05', 'nivel_afectacion' => 'grave'])
            ->assertSessionHasErrors(['plaga_enfermedad_id', 'nivel_afectacion']);
    }

    public function test_seccion_sanidad_lista_y_filtra(): void
    {
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion());
        EventoFitosanitario::create(['plantacion_id' => $this->p->id, 'plaga_enfermedad_id' => PlagaEnfermedad::first()->id, 'fecha_evento' => '2025-10-05', 'nivel_afectacion' => 'medio']);
        $doc = $this->usuario('estudiante');

        $this->actingAs($doc)->get('/sanidad')->assertOk()->assertSee('Yaramila')->assertSee('200 g en 100 L de mezcla')->assertDontSee('/editar');
        $this->actingAs($doc)->get('/sanidad?ver=monitoreo')->assertOk()->assertSee('Pulgón');
        $this->actingAs($doc)->get('/sanidad?objetivo=control_fitosanitario')->assertDontSee('Yaramila');
        $this->actingAs($doc)->get('/dashboard')->assertSee(route('sanidad.index'));
    }

    public function test_eventos_fitosanitarios_se_ven_como_en_el_excel_de_amanecer(): void
    {
        // D-18: lo que Amanecer llama «eventos fitosanitarios» = aplicación, plaga, dosis y fecha.
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion());
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion([
            'objetivo' => 'control_fitosanitario', 'plaga_enfermedad_id' => PlagaEnfermedad::first()->id, 'fecha_aplicacion' => '2025-11-08',
            'detalles' => [['insumo_id' => Insumo::where('nombre', 'Yaramila')->value('id'), 'dosis_cantidad' => 100, 'dosis_unidad' => 'g', 'base_tipo' => 'por_volumen_mezcla', 'base_valor' => 200]],
        ]));

        $res = $this->actingAs($this->usuario('docente'))->get('/sanidad')->assertOk();
        $res->assertSeeInOrder(['Eventos fitosanitarios', 'Monitoreo de plagas'])
            ->assertSeeInOrder(['Fecha', 'Plantación', 'Aplicación', 'Plaga', 'Dosis'])
            ->assertSee('Fertilización')->assertSee('Pulgón')->assertSee('100 g en 200 L de mezcla');

        $this->actingAs($this->usuario('docente'))->get("/plantaciones/{$this->p->id}")
            ->assertSee('Eventos fitosanitarios')->assertSee('Monitoreo de plagas (opcional)');
    }

    public function test_docente_y_estudiante_no_registran_sanidad_ni_observaciones(): void
    {
        $e = EventoFitosanitario::create(['plantacion_id' => $this->p->id, 'plaga_enfermedad_id' => PlagaEnfermedad::first()->id, 'fecha_evento' => '2025-10-05', 'nivel_afectacion' => 'medio']);
        $o = Observacion::create(['plantacion_id' => $this->p->id, 'fecha' => '2025-10-06', 'etiqueta' => 'otra', 'texto' => 'Nota']);

        foreach (['docente', 'estudiante'] as $rol) {
            $u = $this->usuario($rol);
            $this->actingAs($u)->get("/plantaciones/{$this->p->id}/aplicaciones/crear")->assertForbidden();
            $this->actingAs($u)->post("/plantaciones/{$this->p->id}/aplicaciones", $this->aplicacion())->assertForbidden();
            $this->actingAs($u)->post("/plantaciones/{$this->p->id}/eventos", [])->assertForbidden();
            $this->actingAs($u)->get("/eventos/{$e->id}/editar")->assertForbidden();
            $this->actingAs($u)->post("/plantaciones/{$this->p->id}/observaciones", [])->assertForbidden();
            $this->actingAs($u)->put("/observaciones/{$o->id}", ['etiqueta' => 'otra', 'fecha_observacion' => '2025-10-06', 'texto' => 'X'])->assertForbidden();
            $this->actingAs($u)->get("/plantaciones/{$this->p->id}")->assertDontSee('Registrar evento fitosanitario')->assertDontSee('Registrar observación');
        }
        $this->assertSame(0, Aplicacion::count());
    }

    // --- Cosecha en g / kg / lb (acta #2) --------------------------------------------------

    public function test_cosecha_en_gramos_y_libras_se_guarda_en_kg(): void
    {
        $url = "/plantaciones/{$this->p->id}/cosechas";
        $this->actingAs($this->resp)->post($url, ['fecha_cosecha' => '2025-12-01', 'unidad' => 'g', 'cantidad_kg' => 2500, 'merma_kg' => 300])->assertSessionHasNoErrors();
        $this->actingAs($this->resp)->post($url, ['fecha_cosecha' => '2025-12-08', 'unidad' => 'lb', 'cantidad_kg' => 10, 'merma_kg' => 1])->assertSessionHasNoErrors();

        $c = Cosecha::orderBy('fecha_cosecha')->get();
        $this->assertEquals([2.5, 0.3], [$c[0]->cantidad_kg, $c[0]->merma_kg]);
        $this->assertEqualsWithDelta(4.536, $c[1]->cantidad_kg, 0.001);
        $this->assertEqualsWithDelta(0.454, $c[1]->merma_kg, 0.001);

        // La regla merma ≤ cantidad se aplica ya convertida; una unidad inventada se rechaza.
        $this->actingAs($this->resp)->post($url, ['fecha_cosecha' => '2025-12-15', 'unidad' => 'g', 'cantidad_kg' => 500, 'merma_kg' => 600])->assertSessionHasErrors('merma_kg');
        $this->actingAs($this->resp)->post($url, ['fecha_cosecha' => '2025-12-15', 'unidad' => 'arroba', 'cantidad_kg' => 1])->assertSessionHasErrors('unidad');
    }

    // --- Observaciones etiquetadas (acta #4) ---------------------------------------------------

    public function test_registrar_y_editar_observacion_etiquetada(): void
    {
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/observaciones", [
            'etiqueta' => 'terminacion_cosecha', 'fecha_observacion' => '2025-12-20', 'texto' => 'Terminó la producción por ácaros',
        ])->assertRedirect("/plantaciones/{$this->p->id}#observaciones");

        $o = Observacion::firstOrFail();
        $this->assertSame('terminacion_cosecha', $o->etiqueta);
        $this->actingAs($this->usuario('docente'))->get("/plantaciones/{$this->p->id}")->assertSee('Terminación de cosecha')->assertSee('Terminó la producción por ácaros');

        $this->actingAs($this->resp)->get("/observaciones/{$o->id}/editar")->assertOk();
        $this->actingAs($this->resp)->put("/observaciones/{$o->id}", ['etiqueta' => 'inicio_cosecha', 'fecha_observacion' => '2025-12-21', 'texto' => 'Nuevo ciclo'])->assertRedirect();
        $this->assertSame('inicio_cosecha', $o->fresh()->etiqueta);
        $this->assertTrue(Auditoria::where('entidad', 'observaciones')->where('accion', 'modificar')->exists());

        // Etiqueta fuera de la lista y fecha futura: rechazadas. Con observaciones, la plantación ya no se elimina.
        $this->actingAs($this->resp)->post("/plantaciones/{$this->p->id}/observaciones", ['etiqueta' => 'chisme', 'fecha_observacion' => today()->addDay()->toDateString(), 'texto' => 'x'])
            ->assertSessionHasErrors(['etiqueta', 'fecha_observacion', 'texto']);
        $this->assertTrue($this->p->fresh()->tieneRegistros());
    }
}
