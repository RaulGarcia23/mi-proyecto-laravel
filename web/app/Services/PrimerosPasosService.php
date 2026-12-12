<?php

namespace App\Services;

use App\DAO\Contracts\CategoriaMovimientoDaoInterface;
use App\DAO\Contracts\CuentaDaoInterface;
use App\DAO\Contracts\ImporteCuotaDaoInterface;
use App\DAO\Contracts\SitioCortejoDaoInterface;
use App\DAO\Contracts\TronoDaoInterface;
use App\DAO\Contracts\UsuarioDaoInterface;
use App\Models\Cuenta;
use App\Models\SitioCortejo;

class PrimerosPasosService
{
    public function __construct(
        private readonly AnioCofradeService $anios,
        private readonly ImporteCuotaDaoInterface $importes,
        private readonly CuentaDaoInterface $cuentas,
        private readonly CategoriaMovimientoDaoInterface $categorias,
        private readonly TronoDaoInterface $tronos,
        private readonly SitioCortejoDaoInterface $sitios,
        private readonly JuntaService $junta,
        private readonly UsuarioDaoInterface $usuarios,
        private readonly CopiaSeguridadService $copias,
        private readonly AjusteService $ajustes,
    ) {}

    public const CLAVES = ['datos', 'cuota', 'banco', 'categorias', 'pasos', 'sitios', 'junta', 'usuarios', 'copia'];

    /** @return list<array{clave: string, titulo: string, descripcion: string, icono: string, url: string, hecho: bool}> */
    public function pasos(): array
    {
        $actual = $this->anios->actual();

        return [
            $this->paso('datos', 'Datos de la hermandad', 'Nombre oficial, localidad y CIF. Salen en actas, certificados y remesas.', 'building', route('ajustes.index'),
                trim((string) config('resucitado.cif')) !== ''),
            $this->paso('cuota', "Cuota de {$actual->nombre}", 'Importe de la cuota de mayores y menores para generar los recibos.', 'cash-coin', route('cuotas.index'),
                $this->importes->vigentePara($actual) !== null),
            $this->paso('banco', 'Cuenta del banco con IBAN', 'Necesaria para las remesas SEPA y para apuntar ingresos y gastos.', 'bank', route('catalogos.listar', 'cuentas'),
                $this->cuentas->todos()->contains(fn (Cuenta $c) => $c->tipo === 'banco' && ! empty($c->iban))),
            $this->paso('categorias', 'Categorías de ingresos y gastos', 'Cuotas, donativos, flores, cera… para la tesorería y el presupuesto.', 'tags', route('catalogos.listar', 'categorias-movimiento'),
                $this->categorias->deTipo('ingreso')->isNotEmpty() && $this->categorias->deTipo('gasto')->isNotEmpty()),
            $this->paso('pasos', 'Pasos de la hermandad', 'Para costaleros, papeletas de sitio y el cortejo.', 'flag', route('catalogos.listar', 'tronos'),
                $this->tronos->todos()->isNotEmpty()),
            $this->paso('sitios', 'Precios de las papeletas de sitio', 'Precio y plazas de cada sitio del cortejo.', 'ticket-perforated', route('catalogos.listar', 'sitios-cortejo'),
                $this->sitios->todos()->contains(fn (SitioCortejo $s) => (float) $s->precio > 0)),
            $this->paso('junta', "Junta directiva de {$actual->nombre}", 'Presidente, secretario y demás cargos: firman actas y certificados.', 'award', route('junta.index'),
                $this->junta->deAnio($actual)->isNotEmpty()),
            $this->paso('usuarios', 'Usuarios para secretaría y tesorería', 'Cada persona con su usuario y solo los permisos que necesita.', 'people', route('usuarios.index'),
                $this->usuarios->todos()->count() > 1),
            $this->paso('copia', 'Primera copia de seguridad', 'Descárgala y guárdala fuera del ordenador (USB o nube).', 'cloud-download', route('copias.index'),
                $this->copias->ultimaCopia() !== null),
        ];
    }

    /** @return array{hechos: int, total: int, omitidos: int, pendientes: list<array{clave: string, titulo: string, descripcion: string, icono: string, url: string, hecho: bool}>} */
    public function resumen(): array
    {
        $pasos = $this->pasos();
        $omitidos = $this->ajustes->primerosPasosOmitidos();
        $sinHacer = array_values(array_filter($pasos, fn (array $p) => ! $p['hecho']));
        $pendientes = array_values(array_filter($sinHacer, fn (array $p) => ! in_array($p['clave'], $omitidos, true)));

        return [
            'hechos' => count($pasos) - count($sinHacer),
            'total' => count($pasos),
            'omitidos' => count($sinHacer) - count($pendientes),
            'pendientes' => $pendientes,
        ];
    }

    public function omitir(string $clave): void
    {
        $claves = $clave === 'todos'
            ? array_column(array_filter($this->pasos(), fn (array $p) => ! $p['hecho']), 'clave')
            : [$clave];

        $this->ajustes->guardarPrimerosPasosOmitidos([...$this->ajustes->primerosPasosOmitidos(), ...array_intersect($claves, self::CLAVES)]);
    }

    public function restaurar(): void
    {
        $this->ajustes->guardarPrimerosPasosOmitidos([]);
    }

    public function omitidos(): int
    {
        return count($this->ajustes->primerosPasosOmitidos());
    }

    /** @return array{clave: string, titulo: string, descripcion: string, icono: string, url: string, hecho: bool} */
    private function paso(string $clave, string $titulo, string $descripcion, string $icono, string $url, bool $hecho): array
    {
        return compact('clave', 'titulo', 'descripcion', 'icono', 'url', 'hecho');
    }
}
