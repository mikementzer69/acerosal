<?php

namespace App\Http\Requests\Iva;

use Illuminate\Foundation\Http\FormRequest;

class GuardarEmisorDteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nitLimpio = preg_replace('/\D/', '', trim((string)$this->input('nit', '')));
        $nrcLimpio = preg_replace('/\D/', '', trim((string)$this->input('nrc', '')));
        $mhUser = preg_replace('/\D/', '', trim((string)$this->input('mh_user', '')));

        $this->merge([
            'nit'                       => $nitLimpio,
            'nrc'                       => $nrcLimpio,
            'mh_user'                   => $mhUser ?: $nitLimpio,
            'cod_establecimiento_local' => strtoupper(trim((string)$this->input('cod_establecimiento_local', 'M001'))),
            'cod_punto_venta_local'     => strtoupper(trim((string)$this->input('cod_punto_venta_local', 'P001'))),
            'cod_establecimiento_mh'    => strtoupper(trim((string)$this->input('cod_establecimiento_mh', ''))) ?: null,
            'cod_punto_venta_mh'        => strtoupper(trim((string)$this->input('cod_punto_venta_mh', ''))) ?: null,
            'departamento'              => str_pad(trim((string)$this->input('departamento', '06')), 2, '0', STR_PAD_LEFT),
            'municipio'                 => str_pad(trim((string)$this->input('municipio', '23')), 2, '0', STR_PAD_LEFT),
            'activo'                    => $this->boolean('activo', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_empresa'                => ['required', 'integer', 'min:1'],
            'nit'                       => ['required', 'string', 'regex:/^\d{14}$/'],
            'nrc'                       => ['required', 'string', 'min:2', 'max:12'],
            'nombre_razon_social'       => ['required', 'string', 'max:250'],
            'nombre_comercial'          => ['nullable', 'string', 'max:250'],
            'cod_actividad'             => ['required', 'string', 'max:10'],
            'desc_actividad'            => ['required', 'string', 'max:250'],
            'tipo_establecimiento'      => ['required', 'string', 'in:01,02,04,07,20'],
            'cod_establecimiento_mh'    => ['nullable', 'string', 'max:4'],
            'cod_establecimiento_local' => ['required', 'string', 'size:4', 'regex:/^[A-Z0-9]{4}$/'],
            'cod_punto_venta_mh'        => ['nullable', 'string', 'max:4'],
            'cod_punto_venta_local'     => ['required', 'string', 'size:4', 'regex:/^[A-Z0-9]{4}$/'],
            'departamento'              => ['required', 'string', 'size:2'],
            'municipio'                 => ['required', 'string', 'size:2'],
            'direccion_complemento'     => ['required', 'string', 'max:250'],
            'telefono'                  => ['required', 'string', 'max:30'],
            'correo'                    => ['required', 'email', 'max:120'],
            'mail_host'                 => ['nullable', 'string', 'max:150'],
            'mail_port'                 => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption'           => ['nullable', 'string', 'in:tls,ssl'],
            'mail_username'             => ['nullable', 'string', 'max:150'],
            'mail_password'             => ['nullable', 'string', 'max:255'],
            'mail_from_address'         => ['nullable', 'email', 'max:150'],
            'mail_from_name'            => ['nullable', 'string', 'max:150'],
            'ambiente'                  => ['required', 'string', 'in:00,01'],
            'mh_user'                   => ['required', 'string', 'regex:/^\d{14}$/'],
            'mh_password'               => ['nullable', 'string', 'max:255'],
            'certificate_password'      => ['nullable', 'string', 'max:255'],
            'certificado_crt'           => ['nullable', 'file', 'max:512'],
            'activo'                    => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nit.regex'                       => 'El NIT debe tener exactamente 14 dígitos sin guiones (ej. 06140302870017).',
            'mh_user.regex'                   => 'El usuario API MH debe ser el NIT de 14 dígitos sin guiones.',
            'cod_establecimiento_local.size'  => 'El código de establecimiento debe tener 4 caracteres (ej. M001).',
            'cod_punto_venta_local.size'      => 'El punto de venta debe tener 4 caracteres (ej. P001).',
            'certificado_crt.max'             => 'El archivo .crt no debe superar 512 KB.',
        ];
    }
}
