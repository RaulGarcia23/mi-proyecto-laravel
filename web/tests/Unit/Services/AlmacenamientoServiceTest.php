<?php

namespace Tests\Unit\Services;

use App\Exceptions\ReglaNegocioException;
use App\Services\AlmacenamientoService;
use App\Support\TipoImagen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlmacenamientoServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['resucitado.ficheros.disco' => 'r2', 'resucitado.ficheros.limite_gb' => 0.000003, 'resucitado.ficheros.ghostscript' => null]);
        Storage::fake('r2');
    }

    private function servicio(): AlmacenamientoService
    {
        return app(AlmacenamientoService::class);
    }

    private function documento(): UploadedFile
    {
        return UploadedFile::fake()->create('factura.pdf', 1, 'application/pdf');
    }

    public function test_guarda_si_cabe_en_el_limite(): void
    {
        Storage::disk('r2')->put('facturas/previa.pdf', str_repeat('x', 1000));

        $ruta = $this->servicio()->guardar($this->documento(), 'facturas', TipoImagen::Documento);

        Storage::disk('r2')->assertExists($ruta);
    }

    public function test_rechaza_el_fichero_que_superaria_el_limite_gratuito(): void
    {
        Storage::disk('r2')->put('facturas/previa.pdf', str_repeat('x', 2500));

        try {
            $this->servicio()->guardar($this->documento(), 'facturas', TipoImagen::Documento);
            $this->fail('Debería haber rechazado el fichero.');
        } catch (ReglaNegocioException $e) {
            $this->assertStringContainsString('límite gratuito', $e->getMessage());
            $this->assertStringContainsString('Contacte con el administrador', $e->getMessage());
        }

        $this->assertCount(1, Storage::disk('r2')->allFiles());
    }

    public function test_el_limite_se_comprueba_con_la_imagen_ya_comprimida(): void
    {
        if ((imagetypes() & IMG_WEBP) === 0) {
            $this->markTestSkipped('GD sin soporte WebP.');
        }

        Storage::disk('r2')->put('enseres/previa.jpg', str_repeat('x', 500));
        $foto = UploadedFile::fake()->image('foto.jpg', 3000, 2000);
        $this->assertGreaterThan(3000, $foto->getSize());

        $ruta = $this->servicio()->guardar($foto, 'enseres', TipoImagen::Foto);

        Storage::disk('r2')->assertExists($ruta);
    }

    public function test_rechaza_copiar_si_ya_se_supero_el_limite(): void
    {
        Storage::disk('r2')->put('junta/a.jpg', str_repeat('x', 2000));

        $this->expectException(ReglaNegocioException::class);
        $this->servicio()->copiar('junta/a.jpg', 'junta/b.jpg');
    }

    public function test_el_disco_local_no_tiene_limite(): void
    {
        config(['resucitado.ficheros.disco' => 'local']);
        Storage::fake('local');
        Storage::disk('local')->put('copias/grande.zip', str_repeat('x', 5000));

        $ruta = $this->servicio()->guardar($this->documento(), 'facturas', TipoImagen::Documento);

        Storage::disk('local')->assertExists($ruta);
    }
}
