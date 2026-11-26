<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PagarInsumoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metodo_pago' => 'required|string|in:Fondo de caja menor,Facturado a cliente,Aprobación interna',
        ];
    }

    public function messages(): array
    {
        return [
            'metodo_pago.required' => 'El método de pago es obligatorio.',
            'metodo_pago.in'       => 'El método de pago debe ser: Fondo de caja menor, Facturado a cliente o Aprobación interna.',
        ];
    }
}
