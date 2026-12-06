<?php

namespace App\Services;

use App\Models\BitacoraAcceso;
use App\Models\PlanIntervencion;
use App\Models\Prediccion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Redacta el plan de intervención con un modelo de lenguaje local (Ollama).
 *
 * Generación anclada: la IA solo recibe los factores SHAP y los escenarios del alumno
 * (sin nombre, matrícula ni variables protegidas) y cada recomendación debe citar
 * la fuente de la que sale. Las que no citan una fuente válida se descartan.
 */
class GeneradorPlan
{
    private const MAX_RECOMENDACIONES = 4;

    /**
     * Variables que miden lo mismo se agrupan en un tema (solo se usa la de mayor peso),
     * y cada tema trae la acción institucional que le corresponde. Esto evita que la IA
     * repita la misma recomendación y la ancla a servicios que el TESVB sí ofrece.
     */
    private const TEMAS = [
        'adeudo' => ['economico', 'Convenio de pago con Servicios Escolares o gestión de beca'],
        'colegiatura_al_corriente' => ['economico', 'Convenio de pago con Servicios Escolares o gestión de beca'],

        'becado' => ['beca', 'Revisar si puede solicitar una beca institucional o federal'],
        's2_aprobadas' => ['aprobacion', 'Asesoría académica en las materias reprobadas o pendientes'],
        's2_tasa_aprobacion' => ['aprobacion', 'Asesoría académica en las materias reprobadas o pendientes'],
        's2_promedio' => ['aprobacion', 'Asesoría académica en las materias reprobadas o pendientes'],
        's2_sin_evaluar' => ['evaluacion', 'Tutoría individual para ponerse al corriente con evaluaciones pendientes'],
        's2_sin_evaluaciones' => ['evaluacion', 'Tutoría individual para ponerse al corriente con evaluaciones pendientes'],
        's2_evaluaciones' => ['evaluacion', 'Tutoría individual para ponerse al corriente con evaluaciones pendientes'],
        'cambio_promedio' => ['caida', 'Tutoría individual para entender qué cambió este semestre'],
        'cambio_aprobacion' => ['caida', 'Tutoría individual para entender qué cambió este semestre'],
        'primera_opcion' => ['vocacion', 'Orientación vocacional con el área psicopedagógica'],
        'orden_solicitud' => ['vocacion', 'Orientación vocacional con el área psicopedagógica'],
        'ingreso_cambio_carrera' => ['vocacion', 'Orientación vocacional con el área psicopedagógica'],
        'ingreso_otra_fase' => ['vocacion', 'Orientación vocacional con el área psicopedagógica'],
    ];

    private const SISTEMA = <<<'TXT'
        Eres asesor de tutorías del Tecnológico de Estudios Superiores de Valle de Bravo (TESVB).
        Redactas planes de intervención breves y prácticos para que un tutor ayude a un alumno en riesgo de abandonar sus estudios.

        Reglas:
        1. Usa SOLO los datos que se te dan. No inventes situaciones, causas ni datos personales.
        2. Escribe exactamente UNA recomendación por cada fuente, en el mismo orden, y pon su identificador en el campo "fuente".
           NUNCA escribas los identificadores (F1, E1…) ni la palabra "fuente" en el título ni en el detalle.
        3. Propón acciones concretas que la escuela puede ofrecer: tutoría individual, asesoría académica por materia,
           atención psicopedagógica, gestión de becas, convenio de pago con Servicios Escolares, contacto con la familia.
        4. Cada fuente trae una "acción sugerida": úsala como base. Una sola acción por recomendación; no repitas acciones.
        5. No hagas diagnósticos médicos ni psicológicos, no juzgues al alumno y escribe en español de México, con trato respetuoso.
        6. Título: máximo 10 palabras, empieza con un verbo. Detalle: 2 o 3 oraciones que expliquen qué hacer y por qué.
           Plazo: corto, por ejemplo "Esta semana", "2 semanas" o "Antes del siguiente corte".
        TXT;

    public function generar(Prediccion $prediccion, User $tutor): PlanIntervencion

    {
        $prediccion->loadMissing(['factores', 'contrafactuales.cambios', 'alumno']);
        $fuentes = $this->fuentes($prediccion);
        if (! $fuentes) {
            throw new RuntimeException('Este alumno todavía no tiene factores ni escenarios calculados por el modelo.');
        }

        $prompt = $this->prompt($prediccion, $fuentes);
        $inicio = microtime(true);
        $respuesta = $this->consultar($prompt);
        $milisegundos = (int) round((microtime(true) - $inicio) * 1000);

        $recomendaciones = $this->validar($respuesta, $fuentes);
        if (! $recomendaciones) {
            throw new RuntimeException('La IA no devolvió recomendaciones ligadas a los datos del alumno. Intenta de nuevo.');
        }

        return DB::transaction(function () use ($prediccion, $tutor, $prompt, $milisegundos, $recomendaciones) {
            $plan = PlanIntervencion::create([
                'prediccion_id' => $prediccion->id,
                'tutor_id' => $tutor->id,
                'estado' => 'generado',
                'modelo_llm' => Str::limit(config('services.ollama.modelo'), 60, ''),
                'hash_prompt' => hash('sha256', $prompt),
                'tiempo_respuesta_ms' => $milisegundos,
            ]);
            foreach ($recomendaciones as $i => $r) {
                $plan->recomendaciones()->create([...$r, 'orden' => $i + 1]);
            }
            BitacoraAcceso::registrar('generar_plan', $prediccion->alumno_id);

            return $plan;

        });
    }

    /** Un factor por tema (F1, F2…) y el escenario más sencillo (E1), cada uno con su acción sugerida. */
    private function fuentes(Prediccion $prediccion): array
    {
        $fuentes = [];
        $temas = [];
        $n = 1;
        foreach ($prediccion->factores->filter(fn ($f) => $f->impacto > 0)->sortByDesc('impacto') as $f) {
            [$tema, $accion] = self::TEMAS[$f->variable] ?? [$f->variable, 'Tutoría individual para revisar la situación'];
            if (isset($temas[$tema])) {
                continue;  // ya hay una fuente de este tema
            }
            $temas[$tema] = true;
            $fuentes['F'.$n++] = [
                'tipo_fuente' => 'shap',
                'factor_shap_id' => $f->id,
                'texto' => sprintf('%s = %s (sube el riesgo %d puntos). Acción sugerida: %s.',
                    $f->etiqueta, $f->valor, round($prediccion->puntos($f->impacto)), $accion),
            ];
            if ($n > 3) {
                break;
            }
        }
        if ($c = $prediccion->contrafactuales->sortBy('probabilidad_resultante')->first()) {
            $cambios = $c->cambios->map(fn ($x) => "{$x->etiqueta()}: {$x->valor_actual} → {$x->valor_propuesto}")->implode('; ');
            $fuentes['E1'] = [
                'tipo_fuente' => 'contrafactual',
                'contrafactual_id' => $c->id,
                'texto' => sprintf('Escenario: %s (%s); el riesgo bajaría a %d %%. Acción sugerida: acordar con el alumno esta meta concreta para el siguiente corte y darle seguimiento.',
                    $c->titulo, $cambios, round($c->probabilidad_resultante * 100)),

            ];
        }

        return $fuentes;
    }

    private function prompt(Prediccion $prediccion, array $fuentes): string
    {
        $lineas = collect($fuentes)->map(fn ($f, $id) => "[{$id}] {$f['texto']}")->implode("\n");

        return <<<TXT
            Alumno de {$prediccion->alumno->semestre}.º semestre con {$prediccion->porcentaje()} % de probabilidad de abandono (nivel {$prediccion->nivel}).

            Fuentes disponibles:
            {$lineas}

            Escribe exactamente una recomendación por fuente ({$this->total($fuentes)} en total), en el mismo orden.
            TXT;
    }

    private function total(array $fuentes): int
    {
        return min(count($fuentes), self::MAX_RECOMENDACIONES);
    }

    /** Quita del texto las etiquetas internas que a veces escribe el modelo ("La fuente [F1] indica que…"). */
    private function limpiar(string $texto): string
    {
        $texto = preg_replace('/\s*\((?:ver\s+)?fuentes?\s*\[?[FE]\d+\]?\)/iu', '', $texto);
        $texto = preg_replace('/\b(?:la|según la)\s+fuente\s*\[?[FE]\d+\]?\s*(?:indica|muestra|señala)\s+que\s+/iu', '', $texto);
        $texto = preg_replace('/\s*\(?\[?\b[FE]\d+\b\]?\)?/u', '', $texto);
        $texto = preg_replace('/\s{2,}/u', ' ', trim($texto));

        $texto = preg_replace('/\s+([.,;:])/u', '$1', $texto);

        return mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1);
    }

    private function consultar(string $prompt): array
    {
        $esquema = [
            'type' => 'object',
            'properties' => [
                'recomendaciones' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'titulo' => ['type' => 'string'],
                            'detalle' => ['type' => 'string'],
                            'plazo' => ['type' => 'string'],
                            'fuente' => ['type' => 'string'],
                        ],
                        'required' => ['titulo', 'detalle', 'plazo', 'fuente'],
                    ],
                ],
            ],
            'required' => ['recomendaciones'],
        ];

        $respuesta = Http::timeout((int) config('services.ollama.timeout', 180))
            ->post(rtrim(config('services.ollama.url'), '/').'/api/chat', [
                'model' => config('services.ollama.modelo'),
                'stream' => false,
                'format' => $esquema,        // salida estructurada: Ollama obliga a responder con este JSON

                'options' => ['temperature' => 0.3],
                'messages' => [
                    ['role' => 'system', 'content' => self::SISTEMA],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ])->throw();

        $contenido = json_decode($respuesta->json('message.content', ''), true);

        return is_array($contenido) ? ($contenido['recomendaciones'] ?? []) : [];
    }

    /** Solo se guardan recomendaciones completas que citan una fuente real (sin repetir fuente). */
    private function validar(array $respuesta, array $fuentes): array
    {
        $usadas = [];
        $validas = [];
        foreach ($respuesta as $r) {
            $id = strtoupper(trim((string) ($r['fuente'] ?? ''), " []"));
            if (! isset($fuentes[$id]) || isset($usadas[$id]) || blank($r['titulo'] ?? null) || blank($r['detalle'] ?? null)) {
                continue;
            }
            $usadas[$id] = true;
            $fuente = $fuentes[$id];
            $validas[] = [
                'titulo' => Str::limit($this->limpiar($r['titulo']), 150, ''),
                'detalle' => $this->limpiar($r['detalle']),
                'plazo' => filled($r['plazo'] ?? null) ? Str::limit(trim($r['plazo']), 60, '') : null,
                'tipo_fuente' => $fuente['tipo_fuente'],
                'factor_shap_id' => $fuente['factor_shap_id'] ?? null,
                'contrafactual_id' => $fuente['contrafactual_id'] ?? null,
            ];

            if (count($validas) === self::MAX_RECOMENDACIONES) {
                break;
            }
        }

        return $validas;
    }
}
