<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DAO\Contracts\MovimientoDaoInterface;
use App\DAO\Contracts\ReunionDaoInterface;
use App\Models\Hermano;
use App\Models\Movimiento;
use App\Models\Reunion;
use App\Models\User;
use App\Support\Menu;
use App\Support\Moneda;
use Illuminate\Support\Str;

class BusquedaService
{
    public const LIMITE = 6;

    public function __construct(
        private readonly HermanoDaoInterface $hermanos,
        private readonly MovimientoDaoInterface $movimientos,
        private readonly ReunionDaoInterface $reuniones,
    ) {}

    /** @return list<array{grupo: string, titulo: string, detalle: string, url: string, icono: string}> */
    public function buscar(string $texto, User $usuario): array
    {
        $texto = Str::squish($texto);
        if (mb_strlen($texto) < 2) {
            return [];
        }

        $resultados = [];

        if ($usuario->can('hermanos.ver')) {
            foreach ($this->hermanos->buscarRapido($texto, self::LIMITE) as $hermano) {
                $resultados[] = $this->deHermano($hermano);
            }
        }

        if ($usuario->can('tesoreria.ver') && ! ctype_digit($texto)) {
            foreach ($this->movimientos->buscarRapido($texto, self::LIMITE) as $movimiento) {
                $resultados[] = $this->deMovimiento($movimiento);
            }
        }

        if ($usuario->can('reuniones.ver') && ! ctype_digit($texto)) {
            foreach ($this->reuniones->buscarRapido($texto, self::LIMITE) as $reunion) {
                $resultados[] = $this->deReunion($reunion);
            }
        }

        return [...$resultados, ...$this->paginas($texto, $usuario)];
    }

    /** @return list<array{grupo: string, titulo: string, detalle: string, url: string, icono: string}> */
    private function paginas(string $texto, User $usuario): array
    {
        $buscado = $this->normalizar($texto);
        $resultado = [];

        foreach (Menu::paraUsuario($usuario, true) as $enlace) {
            if (! isset($enlace['ruta'])) {
                continue;
            }

            $pajar = $this->normalizar($enlace['texto'].' '.($enlace['claves'] ?? ''));
            if (str_contains($pajar, $buscado)) {
                $resultado[] = [
                    'grupo' => 'Ir a…',
                    'titulo' => (string) $enlace['texto'],
                    'detalle' => '',
                    'url' => route($enlace['ruta']),
                    'icono' => (string) $enlace['icono'],
                ];
            }
        }

        return $resultado;
    }

    /** @return array{grupo: string, titulo: string, detalle: string, url: string, icono: string} */
    private function deHermano(Hermano $hermano): array
    {
        return [
            'grupo' => 'Hermanos',
            'titulo' => "{$hermano->numero} · {$hermano->nombre_listado}",
            'detalle' => trim($hermano->domicilio.' · '.$hermano->localidad.($hermano->baja ? ' · DE BAJA' : '')),
            'url' => route('hermanos.show', $hermano->id),
            'icono' => $hermano->baja ? 'person-x' : 'person',
        ];
    }

    /** @return array{grupo: string, titulo: string, detalle: string, url: string, icono: string} */
    private function deMovimiento(Movimiento $movimiento): array
    {
        return [
            'grupo' => 'Tesorería',
            'titulo' => $movimiento->concepto,
            'detalle' => $movimiento->fecha->format('d/m/Y').' · '.$movimiento->categoria->nombre.' · '.Moneda::formatear($movimiento->importeConSigno()),
            'url' => route('tesoreria.movimientos.show', $movimiento->id),
            'icono' => $movimiento->esGasto() ? 'arrow-up-right-circle' : 'arrow-down-left-circle',
        ];
    }

    /** @return array{grupo: string, titulo: string, detalle: string, url: string, icono: string} */
    private function deReunion(Reunion $reunion): array
    {
        return [
            'grupo' => 'Reuniones',
            'titulo' => $reunion->titulo,
            'detalle' => $reunion->fecha->format('d/m/Y').($reunion->lugar ? ' · '.$reunion->lugar : ''),
            'url' => route('reuniones.show', $reunion->id),
            'icono' => 'calendar-event',
        ];
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }
}
