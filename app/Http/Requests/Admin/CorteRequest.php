<?php

namespace App\Http\Requests\Admin;

use App\Models\Periodo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'admin';
    }

    /** Al crear, el periodo viene en la ruta; al editar, se toma del corte. */
    private function periodo(): Periodo
    {
        return $this->route('periodo') ?? $this->route('corte')->periodo;
    }

    public function rules(): array
    {
        $periodo = $this->periodo();

        return [
            'numero' => [
                'required', 'integer', 'between:0,4',
                Rule::unique('cortes', 'numero')->where('periodo_id', $periodo->id)->ignore($this->route('corte')),
            ],
            'fecha_corte' => [
                'required', 'date',
                'after_or_equal:' . $periodo->fecha_inicio->toDateString(),
                'before_or_equal:' . $periodo->fecha_fin->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return ['numero.unique' => 'Ese número de corte ya existe en el periodo.'];
    }
}
