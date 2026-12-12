<?php

namespace App\Services;

use App\DAO\Contracts\HermanoDaoInterface;
use App\DTO\FiltroHermanos;
use App\DTO\Listado;
use App\DTO\OpcionesListado;
use App\Models\Hermano;
use App\Support\Domicilio;

class ListadoService
{
    public const COLUMNAS = [
        'numero' => 'Nº',
        'nombre_listado' => 'Apellidos y nombre',
        'nombre_completo' => 'Nombre y apellidos',
        'dni' => 'DNI',
        'domicilio' => 'Domicilio',
        'localidad' => 'Localidad',
        'codigo_postal' => 'C.P.',
        'telefono' => 'Teléfono',
        'email' => 'Correo electrónico',
        'edad' => 'Edad',
        'fecha_nacimiento' => 'Nacimiento',
        'sexo' => 'Sexo',
        'cabeza_familia' => 'Cabeza de familia',
        'anio_alta' => 'Año alta',
        'antiguedad' => 'Antigüedad (años)',
        'costalero' => 'Costalero',
        'trono' => 'Trono',
        'entidad_pago' => 'Domicilio de pago',
        'iban' => 'IBAN',
        'fecha_baja' => 'Fecha baja',
        'causa_baja' => 'Motivo baja',
        'miembros_domicilio' => 'Hermanos en el domicilio',
    ];

    public const TIPOS = [
        'alfabetico' => ['titulo' => 'Listado alfabético', 'icono' => 'sort-alpha-down', 'descripcion' => 'Hermanos activos ordenados por apellidos.'],
        'numerico' => ['titulo' => 'Listado numérico', 'icono' => 'sort-numeric-down', 'descripcion' => 'Hermanos activos por número de hermano.'],
        'domicilio' => ['titulo' => 'Listado por domicilio', 'icono' => 'house', 'descripcion' => 'Agrupados por domicilio.'],
        'familias' => ['titulo' => 'Listado por familias', 'icono' => 'people', 'descripcion' => 'Agrupados por cabeza de familia.'],
        'edades' => ['titulo' => 'Listado por edades', 'icono' => 'hourglass-split', 'descripcion' => 'Filtra por rango de edad y sexo.'],
        'nuevos' => ['titulo' => 'Hermanos nuevos', 'icono' => 'person-plus', 'descripcion' => 'Altas de un año cofrade.'],
        'costaleros' => ['titulo' => 'Costaleros', 'icono' => 'person-arms-up', 'descripcion' => 'Costaleros activos, por trono.'],
        'bajas' => ['titulo' => 'Hermanos de baja', 'icono' => 'person-x', 'descripcion' => 'Bajas con fecha y motivo.'],
        'personalizado' => ['titulo' => 'Listado personalizado', 'icono' => 'sliders', 'descripcion' => 'Combina todos los filtros, el orden y las columnas que quieras.'],
    ];

    public function __construct(private readonly HermanoDaoInterface $hermanos) {}

    public function existe(string $tipo): bool
    {
        return array_key_exists($tipo, self::TIPOS);
    }

    public function filtroPara(string $tipo, FiltroHermanos $filtro): FiltroHermanos
    {
        return match ($tipo) {
            'numerico' => $filtro->con(['orden' => 'numerico']),
            'domicilio' => $filtro->con(['orden' => 'domicilio']),
            'familias' => $filtro->con(['orden' => 'familia']),
            'edades' => $filtro->con(['orden' => $filtro->orden === 'alfabetico' ? 'edad' : $filtro->orden]),
            'nuevos' => $filtro->con(['orden' => 'numerico']),
            'costaleros' => $filtro->con(['costalero' => true]),
            'bajas' => $filtro->con(['estado' => 'bajas']),
            'personalizado' => $filtro,
            default => $filtro->con(['orden' => 'alfabetico']),
        };
    }

    public function generar(string $tipo, FiltroHermanos $filtro, ?OpcionesListado $opciones = null): Listado
    {
        $opciones ??= new OpcionesListado;
        $hermanos = $this->hermanos($tipo, $filtro, $opciones);
        $claves = $opciones->columnas ?? $this->columnasPorDefecto($tipo);
        if ($opciones->unoPorDomicilio && ! in_array('miembros_domicilio', $claves, true)) {
            $claves[] = 'miembros_domicilio';
        }

        $agrupador = match ($tipo) {
            'domicilio' => fn (Hermano $h): string => trim("{$h->domicilio} · {$h->localidad}"),
            'familias' => fn (Hermano $h): string => $h->cabeza_familia ?: 'Sin cabeza de familia',
            'costaleros' => fn (Hermano $h): string => $h->trono->nombre ?? 'Sin trono asignado',
            default => fn (Hermano $h): string => '',
        };

        $grupos = [];
        foreach ($hermanos as $fila) {
            $grupos[$agrupador($fila['hermano'])][] = array_map(
                fn (string $clave): string => $this->valor($clave, $fila['hermano'], $fila['miembros']),
                $claves,
            );
        }

        return new Listado(
            titulo: (self::TIPOS[$tipo]['titulo'] ?? 'Listado').($opciones->unoPorDomicilio ? ' (uno por domicilio)' : ''),
            cabeceras: array_map(fn (string $clave) => self::COLUMNAS[$clave], $claves),
            grupos: $grupos,
            total: count($hermanos),
        );
    }

    /** @return list<string> */
    public function emails(string $tipo, FiltroHermanos $filtro, ?OpcionesListado $opciones = null): array
    {
        $emails = [];
        foreach ($this->hermanos($tipo, $filtro, ($opciones ?? new OpcionesListado)) as $fila) {
            $email = mb_strtolower(trim((string) $fila['hermano']->email));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails[$email] = $email;
            }
        }

        return array_values($emails);
    }

    /** @return list<string> */
    public function columnasPorDefecto(string $tipo): array
    {
        $base = ['numero', 'nombre_listado', 'domicilio', 'localidad', 'telefono', 'edad'];

        return match ($tipo) {
            'edades' => [...$base, 'sexo'],
            'nuevos' => [...$base, 'anio_alta'],
            'costaleros' => [...$base, 'trono'],
            'familias' => [...$base, 'cabeza_familia'],
            'bajas' => [...$base, 'fecha_baja', 'causa_baja'],
            default => $base,
        };
    }

    /** @return list<array{hermano: Hermano, miembros: int}> */
    private function hermanos(string $tipo, FiltroHermanos $filtro, OpcionesListado $opciones): array
    {
        $hermanos = $this->hermanos->listar($this->filtroPara($tipo, $filtro))
            ->filter(fn (Hermano $h) => (! $opciones->soloConEmail || filled($h->email))
                && (! $opciones->soloConTelefono || filled($h->telefono)));

        if (! $opciones->unoPorDomicilio) {
            return $hermanos->map(fn (Hermano $h) => ['hermano' => $h, 'miembros' => 1])->values()->all();
        }

        $porDomicilio = [];
        foreach ($hermanos as $hermano) {
            $clave = Domicilio::clave($hermano->domicilio, $hermano->codigo_postal, $hermano->localidad);
            if (isset($porDomicilio[$clave])) {
                $porDomicilio[$clave]['miembros']++;
            } else {
                $porDomicilio[$clave] = ['hermano' => $hermano, 'miembros' => 1];
            }
        }

        return array_values($porDomicilio);
    }

    private function valor(string $clave, Hermano $h, int $miembros): string
    {
        return (string) match ($clave) {
            'numero' => $h->numero,
            'nombre_listado' => $h->nombre_listado,
            'nombre_completo' => $h->nombre_completo,
            'dni' => $h->dni,
            'domicilio' => $h->domicilio,
            'localidad' => $h->direccion_completa,
            'codigo_postal' => $h->codigo_postal,
            'telefono' => $h->telefono,
            'email' => $h->email,
            'edad' => $h->edad,
            'fecha_nacimiento' => $h->fecha_nacimiento?->format('d/m/Y'),
            'sexo' => $h->sexo_nombre,
            'cabeza_familia' => $h->cabeza_familia,
            'anio_alta' => $h->anioAlta->nombre,
            'antiguedad' => $h->fecha_alta ? (int) $h->fecha_alta->diffInYears(now(), true) : now()->year - $h->anioAlta->anio_inicio,
            'costalero' => $h->costalero ? 'Sí' : 'No',
            'trono' => $h->trono?->nombre,
            'entidad_pago' => $h->entidadPago?->descripcion,
            'iban' => $h->iban_oculto,
            'fecha_baja' => $h->fecha_baja?->format('d/m/Y'),
            'causa_baja' => $h->causaBaja?->nombre,
            'miembros_domicilio' => $miembros,
            default => '',
        };
    }
}
