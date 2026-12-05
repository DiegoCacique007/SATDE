<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nombre' => mb_strtoupper(trim((string) $this->nombre))]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:20', 'regex:/^\d{4}-[A-Z]$/', Rule::unique('periodos', 'nombre')->ignore($this->route('periodo'))],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
        ];
    }

    public function messages(): array
    {
        return ['nombre.regex' => 'El nombre debe tener el formato AAAA-L, por ejemplo 2027-A.'];
    }
}
