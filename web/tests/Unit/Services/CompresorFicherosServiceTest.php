<?php

namespace Tests\Unit\Services;

use App\Services\CompresorFicherosService;
use App\Support\TipoImagen;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CompresorFicherosServiceTest extends TestCase
{
    private array $temporales = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['resucitado.ficheros.ghostscript' => null]);
    }

    protected function tearDown(): void
    {
        foreach ($this->temporales as $ruta) {
            @unlink($ruta);
        }
        parent::tearDown();
    }

    private function comprimir(UploadedFile $fichero, TipoImagen $tipo): ?File
    {
        $resultado = (new CompresorFicherosService)->comprimir($fichero, $tipo);
        if ($resultado !== null) {
            $this->temporales[] = $resultado->getPathname();
        }

        return $resultado;
    }

    private function medidas(File $fichero): array
    {
        $info = getimagesize($fichero->getPathname());
        $this->assertNotFalse($info);

        return $info;
    }

    public function test_reduce_las_fotos_grandes_y_las_pasa_a_webp(): void
    {
        if ((imagetypes() & IMG_WEBP) === 0) {
            $this->markTestSkipped('GD sin soporte WebP.');
        }

        $original = UploadedFile::fake()->image('estandarte.jpg', 3000, 2000);
        $resultado = $this->comprimir($original, TipoImagen::Foto);

        $this->assertNotNull($resultado);
        $info = $this->medidas($resultado);
        $this->assertSame([1280, 853, 'image/webp'], [$info[0], $info[1], $info['mime']]);
        $this->assertLessThan($original->getSize(), $resultado->getSize());
        $this->assertSame('webp', $resultado->guessExtension());
    }

    public function test_los_retratos_se_guardan_en_jpeg_para_los_pdf(): void
    {
        $resultado = $this->comprimir(UploadedFile::fake()->image('presidente.png', 900, 1200), TipoImagen::Retrato);

        $this->assertNotNull($resultado);
        $info = $this->medidas($resultado);
        $this->assertSame([450, 600, 'image/jpeg'], [$info[0], $info[1], $info['mime']]);
    }

    public function test_no_amplia_las_imagenes_pequenas(): void
    {
        $resultado = $this->comprimir(UploadedFile::fake()->image('ticket.jpg', 200, 100), TipoImagen::Documento);

        $this->assertNotNull($resultado);
        $info = $this->medidas($resultado);
        $this->assertSame([200, 100], [$info[0], $info[1]]);
    }

    public function test_endereza_las_fotos_del_movil_segun_el_exif(): void
    {
        if (! function_exists('exif_read_data')) {
            $this->markTestSkipped('Sin extensión exif.');
        }

        $resultado = $this->comprimir($this->jpegConOrientacion(300, 100, 6), TipoImagen::Retrato);

        $this->assertNotNull($resultado);
        $info = $this->medidas($resultado);
        $this->assertSame([100, 300], [$info[0], $info[1]]);
    }

    public function test_sin_ghostscript_los_pdf_se_guardan_tal_cual(): void
    {
        $this->assertNull($this->comprimir(UploadedFile::fake()->create('factura.pdf', 50, 'application/pdf'), TipoImagen::Documento));
    }

    public function test_un_fichero_que_no_es_imagen_se_guarda_tal_cual(): void
    {
        $this->assertNull($this->comprimir(UploadedFile::fake()->createWithContent('foto.jpg', 'no soy una imagen'), TipoImagen::Foto));
    }

    private function jpegConOrientacion(int $ancho, int $alto, int $orientacion): UploadedFile
    {
        $imagen = imagecreatetruecolor($ancho, $alto);
        $this->assertNotFalse($imagen);
        ob_start();
        imagejpeg($imagen);
        $jpeg = (string) ob_get_clean();

        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientacion, 0).pack('V', 0);
        $app1 = "Exif\0\0".$tiff;
        $segmento = "\xFF\xE1".pack('n', strlen($app1) + 2).$app1;

        return UploadedFile::fake()->createWithContent('movil.jpg', substr($jpeg, 0, 2).$segmento.substr($jpeg, 2));
    }
}
