<?php

namespace App\Http\Requests\Iva;

use Illuminate\Foundation\Http\FormRequest;

class VentasDiariasFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $hoy = now()->toDateString();

        $this->merge([
            'fecha_inicio' => $this->input('fecha_inicio') ?: $hoy,
            'fecha_fin'    => $this->input('fecha_fin') ?: ($this->input('fecha_inicio') ?: $hoy),
        ]);
    }

    public function rules(): array
    {
        return [
            'fecha_inicio'        => ['required', 'date', 'date_format:Y-m-d'],
            'fecha_fin'           => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'tipo_dte'            => ['nullable', 'string', 'in:01,03,05,06,11'],
            'condicion_operacion' => ['nullable', 'integer', 'in:1,2'],
            'forma_pago'          => ['nullable', 'string', 'in:01,02,03,04,05'],
            'id_vendedor'         => ['nullable', 'string', 'max:50'],
            'incluir_anulados'    => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_inicio.required'    => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date_format' => 'La fecha de inicio debe tener formato YYYY-MM-DD.',
            'fecha_fin.required'       => 'La fecha de fin es obligatoria.',
            'fecha_fin.date_format'    => 'La fecha de fin debe tener formato YYYY-MM-DD.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'tipo_dte.in'              => 'El tipo de DTE seleccionado no es válido.',
            'condicion_operacion.in'   => 'La condición de operación seleccionada no es válida.',
            'forma_pago.in'            => 'La forma de pago seleccionada no es válida.',
        ];
    }
}
