<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\Reunion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_editar_y_ver_en_el_mes(): void
    {
        $anio = $this->anioActualConImporte();
        $dia = now()->addDays(2);
        $this->entrarComo('secretaria');

        $this->get('/agenda/nuevo?fecha='.$dia->toDateString())->assertOk();
        $this->post('/agenda', ['titulo' => 'Triduo', 'tipo' => 'culto', 'fecha' => $dia->toDateString()])->assertSessionHasErrors('hora_inicio');
        $this->post('/agenda', ['titulo' => 'Triduo', 'tipo' => 'culto', 'fecha' => $dia->toDateString(), 'hora_inicio' => '20:00', 'hora_fin' => '21:30', 'lugar' => 'Parroquia'])
            ->assertRedirect('/agenda?mes='.$dia->format('Y-m'));
        $this->post('/agenda', ['titulo' => 'Mudá', 'tipo' => 'inventado', 'fecha' => $dia->toDateString(), 'todo_el_dia' => '1'])->assertSessionHasErrors('tipo');

        $evento = Evento::query()->sole();
        $this->assertSame([$dia->toDateString().' 20:00', $dia->toDateString().' 21:30'], [$evento->inicio->format('Y-m-d H:i'), $evento->fin?->format('Y-m-d H:i')]);

        Reunion::query()->create(['anio_cofrade_id' => $anio->id, 'fecha' => $dia->toDateString(), 'titulo' => 'Igualá del palio', 'tipo' => 'iguala']);
        $this->get('/agenda?mes='.$dia->format('Y-m'))->assertOk()->assertSee('Triduo')->assertSee('Igualá del palio');
        $this->get('/gestion')->assertOk()->assertSee('Triduo');

        $this->get("/agenda/{$evento->id}/editar")->assertOk();
        $this->put("/agenda/{$evento->id}", ['titulo' => 'Quinario', 'tipo' => 'culto', 'fecha' => $dia->toDateString(), 'todo_el_dia' => '1'])->assertRedirect();
        $this->assertSame(['Quinario', true, null], [$evento->fresh()?->titulo, $evento->fresh()?->todo_el_dia, $evento->fresh()?->fin]);
        $this->delete("/agenda/{$evento->id}")->assertRedirect('/agenda');
        $this->assertSame(0, Evento::query()->count());
    }

    public function test_calendario_ics_con_enlace_personal(): void
    {
        $usuario = $this->entrarComo('consulta');
        Evento::query()->create(['titulo' => 'Besamanos, día grande', 'tipo' => 'culto', 'inicio' => now()->addDays(3)->setTime(18, 0), 'todo_el_dia' => false, 'lugar' => 'Iglesia']);

        $this->get('/agenda')->assertOk();
        $this->get('/agenda/nuevo')->assertForbidden();
        $token = (string) $usuario->fresh()?->token_calendario;
        $this->assertSame(48, strlen($token));

        auth()->logout();
        $ics = $this->get("/calendario/{$token}.ics")->assertOk()->assertHeader('content-type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', (string) $ics);
        $this->assertStringContainsString('SUMMARY:Besamanos\, día grande', (string) $ics);
        $this->assertStringContainsString('LOCATION:Iglesia', (string) $ics);
        $this->get('/calendario/otrotoken.ics')->assertNotFound();

        $this->actingAs($usuario);
        $this->post('/agenda/enlace')->assertSessionHas('ok');
        $this->assertNotSame($token, $usuario->fresh()?->token_calendario);
        $this->get("/calendario/{$token}.ics")->assertNotFound();
    }
}
