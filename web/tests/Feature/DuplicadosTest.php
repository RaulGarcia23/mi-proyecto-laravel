<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\Hermano;
use App\Models\PrestamoTunica;
use App\Models\ReciboCuota;
use App\Models\Reunion;
use App\Models\Tunica;
use App\Services\DuplicadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class DuplicadosTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_detectar_y_descartar(): void
    {
        $base = ['nombre' => 'Francisco', 'apellido1' => 'Gómez', 'apellido2' => 'Ruiz', 'fecha_nacimiento' => '1956-01-01'];
        Hermano::factory()->create(['numero' => 1] + $base);
        Hermano::factory()->create(['numero' => 2, 'nombre' => 'FRANCISCO', 'apellido1' => 'GOMEZ'] + $base);
        Hermano::factory()->create(['numero' => 3, 'nombre' => 'Manuel', 'apellido1' => 'García', 'dni' => '52533574X']);
        Hermano::factory()->create(['numero' => 4, 'nombre' => 'Asunción', 'apellido1' => 'Contreras', 'dni' => '52533574X']);
        $e = Hermano::factory()->create(['numero' => 5, 'nombre' => 'José', 'apellido1' => 'Pérez', 'apellido2' => 'Gil', 'fecha_nacimiento' => '1950-01-01']);
        $f = Hermano::factory()->create(['numero' => 6, 'nombre' => 'José', 'apellido1' => 'Pérez', 'apellido2' => 'Gil', 'fecha_nacimiento' => '1980-01-01']);
        $this->entrarComo('secretaria');

        $parejas = app(DuplicadoService::class)->buscar();
        $this->assertSame([
            [1, 2, 'seguro', 'Mismo nombre y fecha de nacimiento'],
            [3, 4, 'probable', 'Mismo DNI pero distinto nombre (¿DNI mal copiado?)'],
            [5, 6, 'posible', 'Mismo nombre y apellidos'],
        ], array_map(fn (array $p) => [$p['a']->numero, $p['b']->numero, $p['nivel'], $p['motivo']], $parejas));

        $this->get('/hermanos/duplicados')->assertOk()->assertSee('Casi seguro')->assertSee('¿DNI mal copiado?');
        $this->get('/gestion')->assertOk()->assertSee('1 posible ficha duplicada');

        $this->post('/hermanos/duplicados/descartar', ['a' => $f->id, 'b' => $e->id])->assertSessionHas('ok');
        $this->post('/hermanos/duplicados/descartar', ['a' => $e->id, 'b' => $f->id])->assertSessionHas('ok');
        $this->assertCount(2, app(DuplicadoService::class)->buscar());
    }

    public function test_unir_mueve_todo_a_la_ficha_que_se_conserva(): void
    {
        $base = ['nombre' => 'Francisco', 'apellido1' => 'Gómez', 'apellido2' => 'Ruiz', 'fecha_nacimiento' => '1956-01-01'];
        $a = Hermano::factory()->create(['numero' => 195, 'telefono' => '600111222', 'email' => null, 'dni' => null, 'domicilio' => 'Avda. Europa, 42'] + $base);
        $b = Hermano::factory()->create(['numero' => 196, 'telefono' => '699999999', 'email' => 'paco@ejemplo.es', 'dni' => '12345678Z', 'domicilio' => 'C/ Real, 1'] + $base);

        $anterior = AnioCofrade::factory()->create(['anio_inicio' => $this->anio->anio_inicio - 1]);
        $this->recibo($a, $this->anio, 'pendiente', 'A1');
        $cobrado = $this->recibo($b, $this->anio, 'cobrado', 'B1');
        $antiguo = $this->recibo($b, $anterior, 'cobrado', 'B0');
        $reunion = Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-03-01', 'titulo' => 'Cabildo']);
        $otra = Reunion::query()->create(['anio_cofrade_id' => $this->anio->id, 'fecha' => '2026-04-01', 'titulo' => 'Cabildo 2']);
        $reunion->asistentes()->attach([$a->id => ['edad' => 70, 'sorteo' => false], $b->id => ['edad' => 70, 'sorteo' => false]]);
        $otra->asistentes()->attach($b->id, ['edad' => 70, 'sorteo' => false]);
        $tunica = Tunica::query()->create(['codigo' => 'T-0001', 'talla' => 'L']);
        PrestamoTunica::query()->create(['tunica_id' => $tunica->id, 'hermano_id' => $b->id, 'anio_cofrade_id' => $this->anio->id, 'fecha_entrega' => now()->toDateString(), 'fianza' => 0]);

        $this->entrarComo('secretaria');
        $this->get("/hermanos/duplicados/{$a->id}/{$b->id}")->assertOk()->assertSee('Recibos de cuota: 2')->assertSee('paco@ejemplo.es');
        $this->get("/hermanos/duplicados/{$a->id}/{$a->id}")->assertSessionHas('error', 'Elige dos fichas distintas.');

        $datos = ['a_id' => $a->id, 'b_id' => $b->id, 'conservar' => 'a', 'campos' => ['telefono' => 'a', 'domicilio' => 'b', 'dni' => 'b']];
        $this->post('/hermanos/duplicados/unir', $datos)->assertSessionHasErrors('confirmar');
        $this->post('/hermanos/duplicados/unir', $datos + ['confirmar' => '1'])->assertRedirect("/hermanos/{$a->id}")
            ->assertSessionHas('ok', 'Ficha nº 196 unida a esta. Se han pasado: recibos de cuota (2), asistencias a reuniones (1), préstamos de túnica (1).');

        $this->assertNull(Hermano::query()->find($b->id));
        $a->refresh();
        $this->assertSame(['600111222', 'C/ Real, 1', '12345678Z', 'paco@ejemplo.es', 195], [$a->telefono, $a->domicilio, $a->dni, $a->email, $a->numero]);
        $this->assertEqualsCanonicalizing([$cobrado->id, $antiguo->id], ReciboCuota::query()->where('hermano_id', $a->id)->pluck('id')->all());
        $this->assertSame(1, ReciboCuota::query()->where('anio_cofrade_id', $this->anio->id)->count());
        $this->assertSame($a->id, PrestamoTunica::query()->value('hermano_id'));
        $this->assertSame([$a->id], $otra->asistentes()->pluck('hermanos.id')->all());
        $this->assertSame(1, $reunion->asistentes()->count());

        $registro = Activity::query()->where('description', 'Unida con la ficha duplicada nº 196')->sole();
        $this->assertSame($a->id, $registro->subject_id);
        $this->assertSame('12345678Z', $registro->getProperty('ficha_unida')['dni'] ?? null);
    }

    public function test_solo_quien_edita_hermanos(): void
    {
        $this->entrarComo('consulta');
        $this->get('/hermanos/duplicados')->assertForbidden();
        $this->post('/hermanos/duplicados/unir', [])->assertForbidden();
    }

    private function recibo(Hermano $hermano, AnioCofrade $anio, string $estado, string $numero): ReciboCuota
    {
        return ReciboCuota::query()->create([
            'anio_cofrade_id' => $anio->id,
            'hermano_id' => $hermano->id,
            'numero' => $numero,
            'importe' => 20,
            'mayor_de_edad' => true,
            'forma_pago' => 'efectivo',
            'estado' => $estado,
        ]);
    }
}
