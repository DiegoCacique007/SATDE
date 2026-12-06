<?php

namespace App\Http\Requests;

use App\Models\Alumno;
use App\Models\Intervencion;
use App\Models\PlanIntervencion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IntervencionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $intervencion = $this->route('intervencion');

        return ! $intervencion || $this->user()->can('update', $intervencion);
    }

    public function rules(): array
    {
        return [
            'alumno_id' => ['required', 'integer', 'exists:alumnos,id'],
            'tipo' => ['required', Rule::in(array_keys(Intervencion::TIPOS))],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'fecha_seguimiento' => ['nullable', 'date', 'after_or_equal:fecha'],
            'plan_intervencion_id' => ['nullable', 'integer', 'exists:planes_intervencion,id'],
            // Solo tiene sentido si la intervención sigue un plan (CHECK ck_int_siguio)
            'siguio_recomendacion' => ['exclude_without:plan_intervencion_id', 'nullable', 'in:si,parcial,no'],
            'observaciones' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'alumno_id' => 'alumno',
            'tipo' => 'tipo de intervención',
            'fecha_seguimiento' => 'fecha de seguimiento',
            'plan_intervencion_id' => 'plan de intervención',
            'siguio_recomendacion' => '¿siguió la recomendación?',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $alumno = Alumno::find($this->integer('alumno_id'));
                if (! $this->user()->can('view', $alumno)) {
                    $validator->errors()->add('alumno_id', 'Este alumno no está asignado a ti.');
                    return;
                }

                if ($this->filled('plan_intervencion_id')) {
                    $plan = PlanIntervencion::with('prediccion')->find($this->integer('plan_intervencion_id'));
                    if ($plan?->prediccion?->alumno_id !== $alumno->id) {
                        $validator->errors()->add('plan_intervencion_id', 'El plan no corresponde a este alumno.');
                    }
                }
            },
        ];
    }
}
