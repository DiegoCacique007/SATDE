<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlumnoRequest extends FormRequest
{
    public const TIPOS_INGRESO = ['Examen', 'Revalidación', 'Equivalencia'];
    public const GENEROS = ['M' => 'Mujer', 'H' => 'Hombre', 'O' => 'Otro', 'ND' => 'No declarado'];

    public function authorize(): bool
    {
        return $this->user()?->rol === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['matricula' => mb_strtoupper(trim((string) $this->matricula))]);
    }

    public function rules(): array
    {
        return [
            // Datos escolares
            'matricula' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Z-]+$/', Rule::unique('alumnos', 'matricula')->ignore($this->route('alumno'))],
            'nombre' => ['required', 'string', 'max:120'],
            'carrera_id' => ['required', 'exists:carreras,id'],
            'semestre' => ['required', 'integer', 'between:1,12'],
            'promedio_bachillerato' => ['nullable', 'numeric', 'between:0,10'],
            'puntaje_admision' => ['nullable', 'integer', 'between:0,100'],
            'tipo_ingreso' => ['nullable', Rule::in(self::TIPOS_INGRESO)],

            // Tutor: debe ser tutor activo de la misma carrera
            'tutor_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('rol', 'tutor')->where('activo', true)->whereNull('deleted_at'),
                function (string $atributo, mixed $valor, Closure $fallar) {
                    $tutor = User::find($valor);
                    if ($tutor && (int) $tutor->carrera_id !== (int) $this->carrera_id) {
                        $fallar('El tutor debe pertenecer a la misma carrera que el alumno.');
                    }
                },
            ],

            // Datos protegidos (solo para auditoría de equidad)
            'genero' => ['nullable', Rule::in(array_keys(self::GENEROS))],
            'fecha_nacimiento' => ['nullable', 'date', 'before:-15 years'],
            'estado_civil' => ['nullable', 'string', 'max:20'],
            'foraneo' => ['nullable', 'boolean'],
            'escolaridad_padres' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'matricula.regex' => 'La matrícula solo puede tener números, letras y guiones.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento no es válida para un alumno universitario.',
        ];
    }

    public function datosAlumno(): array
    {
        return $this->safe()->only(['matricula', 'nombre', 'carrera_id', 'semestre', 'promedio_bachillerato', 'puntaje_admision', 'tipo_ingreso']);
    }

    public function datosSensibles(): array
    {
        return [
            ...$this->safe()->only(['genero', 'fecha_nacimiento', 'estado_civil', 'escolaridad_padres']),
            'foraneo' => $this->boolean('foraneo'),
        ];
    }
}
