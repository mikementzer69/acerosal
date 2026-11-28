<?php

namespace App\Http\Requests\Iva;

use Illuminate\Foundation\Http\FormRequest;

class GuardarCorrelativoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cod_establecimiento' => strtoupper(trim((string)$this->input('cod_establecimiento', 'M001'))),
            'cod_punto_venta'     => strtoupper(trim((string)$this->input('cod_punto_venta', 'P001'))),
            'activo'              => $this->boolean('activo', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'tipo_dte'            => ['sometimes', 'required', 'string', 'in:01,03,04,05,06,11,14'],
            'anio'                => ['required', 'integer', 'min:2020', 'max:2100'],
            'cod_establecimiento' => ['required', 'string', 'size:4', 'regex:/^[A-Z0-9]{4}$/'],
            'cod_punto_venta'     => ['required', 'string', 'size:4', 'regex:/^[A-Z0-9]{4}$/'],
            'ultimo_correlativo'  => ['required', 'integer', 'min:0', 'max:999999999999999'],
            'activo'              => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'cod_establecimiento.size'  => 'El código de establecimiento debe tener exactamente 4 caracteres (ej. M001).',
            'cod_establecimiento.regex' => 'El establecimiento solo permite letras mayúsculas y números (ej. M001).',
            'cod_punto_venta.size'      => 'El punto de venta debe tener exactamente 4 caracteres (ej. P001).',
            'cod_punto_venta.regex'     => 'El punto de venta solo permite letras mayúsculas y números (ej. P001).',
            'ultimo_correlativo.min'    => 'El último correlativo debe ser 0 o mayor.',
        ];
    }
}
