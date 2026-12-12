<?php

namespace Tests\Feature;

use App\Models\Noticia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizarImagenesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reduce_y_pasa_a_webp_las_fotos_ya_subidas(): void
    {
        if (! extension_loaded('gd') || (imagetypes() & IMG_WEBP) === 0) {
            $this->markTestSkipped('GD sin soporte WebP.');
        }

        config(['resucitado.ficheros.disco' => 'local']);
        Storage::fake('local');
        $grande = UploadedFile::fake()->image('movil.jpg', 3000, 2000);
        Storage::disk('local')->put('web/noticias/movil.jpg', (string) file_get_contents($grande->getRealPath()));
        Storage::disk('local')->put('web/noticias/perdida.jpg', 'no soy una imagen');
        $noticia = Noticia::query()->create(['titulo' => 'Con foto', 'slug' => 'con-foto', 'cuerpo' => 'Texto', 'publicada' => true, 'imagen' => 'web/noticias/movil.jpg']);
        Noticia::query()->create(['titulo' => 'Rota', 'slug' => 'rota', 'cuerpo' => 'Texto', 'publicada' => true, 'imagen' => 'web/noticias/perdida.jpg']);
        Noticia::query()->create(['titulo' => 'Sin fichero', 'slug' => 'sin-fichero', 'cuerpo' => 'Texto', 'publicada' => true, 'imagen' => 'web/noticias/no-existe.jpg']);

        $this->artisan('resucitado:optimizar-imagenes')->expectsOutputToContain('Optimizadas 1 imágenes')->assertSuccessful();

        $ruta = (string) $noticia->fresh()?->imagen;
        $this->assertStringStartsWith('web/noticias/', $ruta);
        $this->assertStringEndsWith('.webp', $ruta);
        Storage::disk('local')->assertMissing('web/noticias/movil.jpg');
        $tamano = getimagesizefromstring((string) Storage::disk('local')->get($ruta));
        $this->assertSame([1280, 853], [$tamano[0], $tamano[1]]);

        $this->artisan('resucitado:optimizar-imagenes')->expectsOutputToContain('No había ninguna imagen que optimizar')->assertSuccessful();
        $this->assertSame($ruta, $noticia->fresh()?->imagen);
    }
}
