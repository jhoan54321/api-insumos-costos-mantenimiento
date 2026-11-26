<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInsumoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_mantenimiento'  => 'required|integer|min:1',
            'documento_tecnico' => 'required|string|max:30',
            'descripcion'       => 'required|string|max:255',
            'costo'             => 'required|numeric|min:0.01',
        ];
    }

    public function messages(): array
    {
        return [
            'id_mantenimiento.required'  => 'El ID del mantenimiento es obligatorio.',
            'documento_tecnico.required' => 'El documento del técnico es obligatorio.',
            'descripcion.required'       => 'La descripción del repuesto o insumo es obligatoria.',
            'costo.required'             => 'El costo del insumo es obligatorio.',
            'costo.numeric'              => 'El costo debe ser un valor numérico válido.',
        ];
    }
}
