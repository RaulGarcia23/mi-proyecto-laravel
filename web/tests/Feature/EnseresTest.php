<?php

namespace Tests\Feature;

use App\Models\Enser;
use App\Models\PrestamoEnser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnseresTest extends TestCase
{
    use RefreshDatabase;

    public function test_alta_con_codigo_automatico_y_foto(): void
    {
        Storage::fake('local');
        $this->entrarComo('secretaria');

        $this->get('/enseres/nuevo')->assertOk()->assertSee('INV-0001');
        $this->post('/enseres', $this->datos(['codigo' => '', 'foto' => UploadedFile::fake()->image('estandarte.jpg', 300, 400)]))->assertRedirect();
        $this->post('/enseres', $this->datos(['nombre' => 'Bocina', 'codigo' => null]))->assertRedirect();

        [$primero, $segundo] = Enser::query()->orderBy('id')->get()->all();
        $this->assertSame(['INV-0001', 'INV-0002'], [$primero->codigo, $segundo->codigo]);
        Storage::disk('local')->assertExists((string) $primero->foto);
        $this->get("/enseres/{$primero->id}/foto")->assertOk();

        $this->post('/enseres', $this->datos(['codigo' => 'inv-0001']))->assertSessionHas('error', 'Ya existe un enser con el código INV-0001.');
        $this->put("/enseres/{$primero->id}", $this->datos(['codigo' => 'INV-0001', 'quitar_foto' => '1', 'estado' => 'restauracion']))->assertSessionHas('ok');
        Storage::disk('local')->assertMissing((string) $primero->foto);
        $this->assertSame('restauracion', $primero->fresh()?->estado);

        $this->get('/enseres?estado=restauracion')->assertOk()->assertSee('Estandarte');
        $this->get('/enseres?q=bocina')->assertOk()->assertSee('Bocina')->assertDontSee('Estandarte corporativo');
        $this->get('/enseres/exportar')->assertOk();
        $this->get('/enseres/exportar?formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->delete("/enseres/{$segundo->id}")->assertRedirect(route('enseres.index'));
        $this->assertSame(1, Enser::query()->count());
    }

    public function test_prestamo_y_devolucion(): void
    {
        $this->entrarComo('secretaria');
        $enser = Enser::query()->create(['codigo' => 'INV-0001', 'nombre' => 'Cruz de guía', 'estado' => 'bueno', 'cantidad' => 1]);

        $this->post("/enseres/{$enser->id}/devolver", ['fecha_devolucion' => now()->toDateString()])->assertSessionHas('error', 'Este enser no está prestado.');
        $this->post("/enseres/{$enser->id}/prestar", ['prestado_a' => 'Hermandad de la Veracruz', 'fecha_salida' => now()->subDays(10)->toDateString(), 'fecha_prevista' => now()->subDay()->toDateString()])->assertSessionHas('ok');
        $this->post("/enseres/{$enser->id}/prestar", ['prestado_a' => 'Otra', 'fecha_salida' => now()->toDateString()])->assertSessionHas('error');

        $this->get('/enseres?prestados=1')->assertOk()->assertSee('Cruz de guía')->assertSee('retrasado');
        $this->get("/enseres/{$enser->id}")->assertOk()->assertSee('Hermandad de la Veracruz');

        $this->post("/enseres/{$enser->id}/devolver", ['fecha_devolucion' => now()->subDays(20)->toDateString()])->assertSessionHas('error');
        $this->post("/enseres/{$enser->id}/devolver", ['fecha_devolucion' => now()->toDateString(), 'observaciones' => 'Vuelve bien'])->assertSessionHas('ok');
        $prestamo = PrestamoEnser::query()->sole();
        $this->assertSame([now()->toDateString(), 'Vuelve bien'], [$prestamo->fecha_devolucion?->toDateString(), $prestamo->observaciones]);
        $this->get('/enseres?prestados=1')->assertOk()->assertDontSee('Cruz de guía');

        $this->post("/enseres/{$enser->id}/prestar", ['prestado_a' => 'Parroquia', 'fecha_salida' => now()->toDateString()])->assertSessionHas('ok');
        $this->assertSame('Parroquia', $enser->fresh()?->prestamoActivo?->prestado_a);

        $baja = Enser::query()->create(['codigo' => 'INV-0002', 'nombre' => 'Viejo', 'estado' => 'baja', 'cantidad' => 1]);
        $this->post("/enseres/{$baja->id}/prestar", ['prestado_a' => 'X', 'fecha_salida' => now()->toDateString()])->assertSessionHas('error');
        $this->get('/enseres')->assertOk()->assertDontSee('Viejo');
    }

    public function test_tesoreria_ve_pero_no_edita_y_la_directiva_no_ve(): void
    {
        $enser = Enser::query()->create(['codigo' => 'INV-0001', 'nombre' => 'Cruz de guía', 'estado' => 'bueno', 'cantidad' => 1]);
        $this->entrarComo('consulta');
        $this->get('/enseres')->assertForbidden();

        $this->entrarComo('tesoreria');

        $this->get('/enseres')->assertOk()->assertSee('Cruz de guía')->assertDontSee('Nuevo enser');
        $this->get("/enseres/{$enser->id}")->assertOk();
        $this->post('/enseres', $this->datos())->assertForbidden();
        $this->post("/enseres/{$enser->id}/prestar", ['prestado_a' => 'X', 'fecha_salida' => now()->toDateString()])->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Estandarte corporativo',
            'categoria' => 'Insignias',
            'ubicacion' => 'Almacén',
            'estado' => 'bueno',
            'cantidad' => 1,
            'valor' => '1500',
        ];
    }
}
