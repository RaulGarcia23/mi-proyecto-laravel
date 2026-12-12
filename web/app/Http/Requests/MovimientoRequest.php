<?php

namespace App\Http\Requests;

use App\Models\Movimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $decimal = fn (mixed $valor) => is_string($valor) ? str_replace(',', '.', trim($valor)) : $valor;

        $this->merge([
            'con_iva' => $this->boolean('con_iva'),
            'quitar_factura' => $this->boolean('quitar_factura'),
            'importe' => $decimal($this->input('importe')),
            'base_imponible' => $decimal($this->input('base_imponible')),
            'iva_porcentaje' => $decimal($this->input('iva_porcentaje')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(array_keys(Movimiento::TIPOS))],
            'fecha' => ['required', 'date', 'after:2000-01-01', 'before_or_equal:'.now()->addYear()->toDateString()],
            'concepto' => ['required', 'string', 'max:255'],
            'categoria_id' => ['required', 'integer', 'exists:categorias_movimiento,id'],
            'cuenta_id' => ['required', 'integer', 'exists:cuentas,id'],
            'anio_cofrade_id' => ['nullable', 'integer', 'exists:anios_cofrades,id'],
            'proveedor_id' => ['nullable', 'integer', 'exists:proveedores,id'],
            'con_iva' => ['boolean'],
            'importe' => ['exclude_if:con_iva,true', 'required', 'numeric', 'gt:0', 'max:9999999'],
            'base_imponible' => ['exclude_unless:con_iva,true', 'required', 'numeric', 'gt:0', 'max:9999999'],
            'iva_porcentaje' => ['exclude_unless:con_iva,true', 'required', 'numeric', 'between:0,100'],
            'estado' => ['required', Rule::in(array_keys(Movimiento::ESTADOS))],
            'numero_factura' => ['nullable', 'string', 'max:50'],
            'factura' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'quitar_factura' => ['boolean'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'categoria_id' => 'categoría',
            'cuenta_id' => 'cuenta',
            'anio_cofrade_id' => 'año cofrade',
            'proveedor_id' => 'proveedor',
            'base_imponible' => 'base imponible',
            'iva_porcentaje' => 'porcentaje de IVA',
            'numero_factura' => 'número de factura',
        ];
    }
}
