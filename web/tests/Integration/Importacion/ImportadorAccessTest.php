<?php

namespace Tests\Integration\Importacion;

use App\DTO\ResultadoImportacion;
use App\Exceptions\ReglaNegocioException;
use App\Models\AnioCofrade;
use App\Models\Cargo;
use App\Models\EntidadPago;
use App\Models\Hermano;
use App\Models\ImporteCuota;
use App\Models\MiembroJunta;
use App\Models\Reunion;
use App\Services\Importacion\ImportadorAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ImportadorAccessTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURES = __DIR__.'/../../Fixtures/access';

    private function importar(): ResultadoImportacion
    {
        return app(ImportadorAccess::class)->importar(self::FIXTURES);
    }

    private function hermano(int $numero): Hermano
    {
        return Hermano::query()->where('numero', $numero)->firstOrFail();
    }

    public function test_omite_la_ficha_duplicada(): void
    {
        $resultado = $this->importar();

        $this->assertSame(3, Hermano::query()->count());
        $this->assertSame(3, $resultado->totales['hermanos']);
        $this->assertSame(1, $resultado->totales['hermanos_omitidos']);
        $this->assertContains('Ficha duplicada del hermano nº 2 (id Access 3): omitida.', $resultado->avisos);
        $this->assertTrue($this->hermano(2)->baja);
    }

    public function test_crea_los_anios_cofrades_que_faltan_y_marca_el_actual(): void
    {
        $resultado = $this->importar();

        $this->assertEqualsCanonicalizing([2017, 2024, 2025, 2026], AnioCofrade::query()->pluck('anio_inicio')->all());
        $this->assertSame(2026, AnioCofrade::query()->where('actual', true)->sole()->anio_inicio);
        $this->assertContains('El año cofrade 2025/26 no existía en el catálogo de Access: creado.', $resultado->avisos);
        $this->assertContains("Año cofrade con formato desconocido en el catálogo: 'basura'.", $resultado->avisos);
        $this->assertSame(2025, $this->hermano(2)->anioAlta->anio_inicio);
    }

    public function test_interpreta_anio_de_alta_con_formato_fecha(): void
    {
        $this->importar();
        $juan = $this->hermano(3);

        $this->assertSame('2018-06-08', $juan->fecha_alta?->toDateString());
        $this->assertSame(2017, $juan->anioAlta->anio_inicio);
    }

    public function test_normaliza_los_datos_personales_y_bancarios(): void
    {
        $this->importar();
        $pedro = $this->hermano(1);

        $this->assertSame('12345678Z', $pedro->dni);
        $this->assertSame('Jaén', $pedro->provincia);
        $this->assertSame('Jaén', $this->hermano(3)->provincia);
        $this->assertSame('Córdoba', $this->hermano(2)->provincia);
        $this->assertSame('H', $pedro->sexo);
        $this->assertSame('1980-02-01', $pedro->fecha_nacimiento->toDateString());
        $this->assertSame('ES9121000418450200051332', $pedro->iban);
        $this->assertSame('CAIXESBBXXX', $pedro->bic);
        $this->assertSame('Domicilio Particular', $pedro->entidadPago?->nombre);
        $this->assertNull($this->hermano(3)->apellido2);
        $this->assertSame('pedro@example.com', $pedro->email);
    }

    public function test_fecha_de_nacimiento_de_relleno_queda_como_desconocida(): void
    {
        $resultado = $this->importar();
        $juan = $this->hermano(3);

        $this->assertNull($juan->fecha_nacimiento);
        $this->assertNull($juan->edad);
        $this->assertTrue($juan->esMayorDeEdad());
        $this->assertContains('Fecha de nacimiento de relleno (01/01/1901) importada como desconocida en los hermanos nº 3. Revisa sus fichas.', $resultado->avisos);
        $this->assertNull($juan->dni);
        $this->assertContains('1 DNIs de relleno (00000000) importados como vacíos.', $resultado->avisos);
    }

    public function test_bajas_costaleros_y_datos_no_validos(): void
    {
        $this->importar();
        $lucia = $this->hermano(2);

        $this->assertSame('M', $lucia->sexo);
        $this->assertTrue($lucia->costalero);
        $this->assertSame('Palio', $lucia->trono?->nombre);
        $this->assertSame('2024-05-01', $lucia->fecha_baja?->toDateString());
        $this->assertSame('Otros', $lucia->causaBaja?->nombre);
        $this->assertNull($lucia->email);
        $this->assertStringContainsString('Nota previa', (string) $lucia->observaciones);
        $this->assertStringContainsString('Email original no válido: no-es-email', (string) $lucia->observaciones);
        $this->assertStringContainsString('Motivo de baja original: doble ficha (1)', (string) $lucia->observaciones);
        $this->assertSame('Unicaja', $lucia->entidadPago?->nombre);
        $this->assertSame('2103', $lucia->entidadPago?->entidad);
        $this->assertFalse($this->hermano(3)->baja);
    }

    public function test_catalogos_sin_duplicados_por_erratas(): void
    {
        $this->importar();

        $this->assertSame(3, Cargo::query()->count());
        $this->assertSame(7.1, Cargo::query()->where('nombre', 'Consejeroa de Prioste')->sole()->orden);
        $this->assertSame(2, EntidadPago::query()->count());
    }

    public function test_junta_vincula_por_nombre_y_omite_cargos_repetidos(): void
    {
        $resultado = $this->importar();
        $junta = MiembroJunta::query()->with('cargo')->get()->keyBy(fn ($m) => $m->cargo->nombre);

        $this->assertCount(2, $junta);
        $this->assertSame($this->hermano(1)->id, $junta['Presidente/a']->hermano_id);
        $this->assertNull($junta['Vocalia de Culto']->hermano_id);
        $this->assertSame('Persona Externa', $junta['Vocalia de Culto']->nombre);
        $this->assertContains("Cargo 'Presidente/a' repetido en 2026/27: omitido.", $resultado->avisos);
    }

    public function test_reuniones_asistentes_e_importes(): void
    {
        $this->importar();
        $reunion = Reunion::query()->with('asistentes')->sole();

        $this->assertSame('2026-03-01', $reunion->fecha->toDateString());
        $this->assertCount(1, $reunion->asistentes);
        $this->assertSame(46, (int) $reunion->asistentes->first()->pivot->edad);
        $this->assertTrue((bool) $reunion->asistentes->first()->pivot->sorteo);

        $importe = ImporteCuota::query()->sole();
        $this->assertSame(2026, $importe->anioCofrade->anio_inicio);
        $this->assertSame('6.00', $importe->importe_menor);
    }

    public function test_no_registra_actividad_durante_la_importacion(): void
    {
        $this->importar();

        $this->assertSame(0, Activity::query()->count());
    }

    public function test_no_importa_dos_veces(): void
    {
        $this->importar();

        $this->expectException(ReglaNegocioException::class);
        $this->importar();
    }

    public function test_directorio_inexistente(): void
    {
        $this->expectException(ReglaNegocioException::class);
        app(ImportadorAccess::class)->importar(self::FIXTURES.'/no-existe');
    }

    public function test_comando_artisan(): void
    {
        $this->artisan('resucitado:importar', ['directorio' => self::FIXTURES])
            ->expectsOutput('Importación completada.')
            ->assertSuccessful();

        $this->artisan('resucitado:importar', ['directorio' => self::FIXTURES])
            ->assertFailed();
    }
}
