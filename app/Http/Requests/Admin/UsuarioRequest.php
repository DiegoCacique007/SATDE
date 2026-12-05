<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->email)),
            // El administrador no pertenece a una carrera
            'carrera_id' => $this->rol === 'admin' ? null : $this->carrera_id,
        ]);
    }

    public function rules(): array
    {
        $creando = $this->isMethod('post');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('usuario'))],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'carrera_id' => ['nullable', 'required_unless:rol,admin', 'exists:carreras,id'],
            'password' => [$creando ? 'required' : 'nullable', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return ['carrera_id.required_unless' => 'Los tutores y coordinadores deben tener una carrera.'];
    }
}
