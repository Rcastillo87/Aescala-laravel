<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveCobrosPlanillaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('planilla.saveCobros');
    }

    public function rules(): array
    {
        return [
            'id_proyecto'              => ['required', 'integer', 'exists:proyectos,id'],
            'cobros'                   => ['required', 'array'],
            'cobros.*'                 => ['array'],
            'cobros.*.*.forma_pago'    => ['sometimes', 'nullable', 'integer', Rule::in([0, 50, 100])],
            'cobros.*.*.confirmacion'  => ['sometimes', 'nullable', 'integer', Rule::in([0, 50, 100])],
            'cobros.*.*.fecha_pago_1'  => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'cobros.*.*.fecha_pago_2'  => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return [
            'cobros'                   => 'Cobros',
            'cobros.*.*.forma_pago'    => 'Forma de pago',
            'cobros.*.*.confirmacion'  => 'Confirmación',
            'cobros.*.*.fecha_pago_1'  => 'Fecha de pago 1',
            'cobros.*.*.fecha_pago_2'  => 'Fecha de pago 2',
        ];
    }
}