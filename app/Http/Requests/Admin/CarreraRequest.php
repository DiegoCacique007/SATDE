<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarreraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['clave' => mb_strtoupper(trim((string) $this->clave))]);
    }

    public function rules(): array
    {
        return [
            'clave' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('carreras', 'clave')->ignore($this->route('carrera'))],
            'nombre' => ['required', 'string', 'max:120'],
        ];
    }
}
