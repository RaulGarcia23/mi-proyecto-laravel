<?php

namespace Tests\Feature;

use App\Models\Hermano;
use App\Services\CopiaSeguridadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AjustesYCopiasTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajustes_se_guardan_y_se_aplican(): void
    {
        $this->entrarComo('admin');

        $this->get('/ajustes')->assertOk()->assertSee('Indica el CIF');
        $this->put('/ajustes', ['nombre_oficial' => 'Hermandad Nueva', 'localidad' => 'Jaén', 'cif' => 'X1'])->assertSessionHasErrors('cif');
        $this->put('/ajustes', ['nombre_oficial' => 'Hermandad Nueva', 'localidad' => 'Jaén', 'cif' => 'g-23.123.456', 'sepa_sufijo' => '001'])->assertSessionHas('ok');

        $this->assertSame('Hermandad Nueva', config('resucitado.nombre_oficial'));
        $this->assertSame('G23123456', config('resucitado.cif'));
        $this->get('/ajustes')->assertOk()->assertSee('001G23123456');
    }

    public function test_solo_el_administrador_gestiona_ajustes_y_copias(): void
    {
        $this->entrarComo('secretaria');

        $this->get('/ajustes')->assertForbidden();
        $this->get('/copias')->assertForbidden();
        $this->post('/copias/descargar')->assertForbidden();
    }

    public function test_descarga_de_copia_con_base_de_datos_y_ficheros(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('junta/foto.jpg', 'imagen');
        $hermano = Hermano::factory()->create(['nombre' => "O'Donnell"]);
        $this->entrarComo('admin');

        $respuesta = $this->post('/copias/descargar')->assertOk()->assertHeader('content-type', 'application/zip');
        $zip = $this->abrir($respuesta->baseResponse->getFile()->getPathname());

        $sql = (string) $zip->getFromName('base-de-datos.sql');
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('INSERT INTO `hermanos`', $sql);
        $this->assertStringContainsString("'O''Donnell'", $sql);
        $this->assertSame('imagen', $zip->getFromName('ficheros/junta/foto.jpg'));
        $this->assertNotFalse($zip->getFromName('LEEME.txt'));
        $zip->close();

        $this->get('/copias')->assertOk()->assertSee('Sin contraseña');
        $this->assertSame($hermano->id, Hermano::query()->value('id'));
    }

    public function test_copia_cifrada(): void
    {
        Storage::fake('local');
        $ruta = app(CopiaSeguridadService::class)->generar('una-clave-larga');
        $zip = $this->abrir($ruta);

        $this->assertNotSame(0, $zip->statName('base-de-datos.sql')['encryption_method'] ?? 0);
        $zip->setPassword('una-clave-larga');
        $this->assertStringContainsString('CREATE TABLE', (string) $zip->getFromName('base-de-datos.sql'));
        $zip->close();
        @unlink($ruta);

        $this->entrarComo('admin');
        $this->post('/copias/descargar', ['contrasena' => 'corta', 'contrasena_confirmation' => 'corta'])->assertSessionHasErrors('contrasena');
    }

    public function test_la_copia_se_puede_restaurar_en_sqlite(): void
    {
        Hermano::factory()->count(3)->create();
        $destino = (string) tempnam(sys_get_temp_dir(), 'sql');
        app(CopiaSeguridadService::class)->volcarBaseDeDatos($destino);

        $restaurada = new \PDO('sqlite::memory:');
        $restaurada->exec((string) file_get_contents($destino));
        @unlink($destino);

        $this->assertSame(3, (int) $restaurada->query('SELECT COUNT(*) FROM hermanos')->fetchColumn());
    }

    private function abrir(string $ruta): ZipArchive
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($ruta));

        return $zip;
    }
}
