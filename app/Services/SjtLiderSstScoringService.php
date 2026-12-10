<?php

namespace App\Services;

use App\Models\DimensionScore;
use App\Models\TestAssignment;

/**
 * Califica el SJT Líder SG-SST (Test de Juicio Situacional).
 *
 * 20 ítems, 4 dimensiones x 5 ítems. Cada opción vale 0–3 puntos.
 * Rango por dimensión: 0–15. Total: 0–60.
 *
 * Reglas de alerta (limitan el nivel final a "Medio" como máximo):
 *   - Integridad: >= 1 respuesta de 0 puntos en 'integridad'.
 *   - Riesgo operativo: >= 2 respuestas de 0 puntos en 'decision_presion'.
 *
 * Baremo provisional por criterio experto; recalibrar con datos locales.
 */
class SjtLiderSstScoringService
{
    public const DIMENSIONS = [
        'integridad'       => 'Apego a normas e integridad ética',
        'decision_presion' => 'Toma de decisiones bajo presión',
        'comunicacion'     => 'Comunicación asertiva e influencia',
        'rigor'            => 'Atención al detalle y rigor analítico',
    ];

    public const DIMENSION_MAX = 15;
    public const TOTAL_MAX     = 60;

    /** [puntaje_mínimo, etiqueta, level de DimensionScore] */
    public const DIMENSION_BANDS = [
        [13, 'Fortaleza',     'alto'],
        [10, 'Adecuado',      'medio'],
        [8,  'En desarrollo', 'bajo'],
        [0,  'Brecha',        'muy_bajo'],
    ];

    /** Puntaje máximo (inclusive) para considerar una dimensión como brecha. */
    public const GAP_MAX = 7;

    /** [puntaje_mínimo, nivel, level de DimensionScore] */
    public const TOTAL_BANDS = [
        [54, 'Sobresaliente', 'muy_alto'],
        [46, 'Alto',          'alto'],
        [36, 'Medio',         'medio'],
        [0,  'Bajo',          'bajo'],
    ];

    /** Nivel máximo cuando se dispara una alerta. */
    public const ALERT_CAP_LEVEL = 'Medio';

    public const ALERT_INTEGRITY_MIN_ZEROS = 1;
    public const ALERT_PRESSURE_MIN_ZEROS  = 2;

    public const INTERPRETATIONS = [
        'Bajo'          => 'Desempeño equivalente o apenas superior al azar. Tiende a aceptar el riesgo, delegar decisiones críticas o ceder ante la presión productiva. Perfil de alto riesgo para un cargo con responsabilidad legal sobre el SG-SST. Recomendación: no continuar en el proceso para este cargo.',
        'Medio'         => 'Conoce y en general cumple la norma, pero responde de forma rígida o pasiva. Puede funcionar con supervisión cercana, pero tendrá dificultad para liderar el cambio cultural. Recomendación: continuar solo con entrevista por competencias enfocada en las dimensiones más bajas.',
        'Alto'          => 'Criterio sólido: busca equilibrar seguridad, cumplimiento y continuidad operativa, y maneja la presión con asertividad en la mayoría de los casos. Perfil ajustado al rol. Recomendación: avanzar y verificar en entrevista con ejemplos concretos.',
        'Sobresaliente' => 'Elige de forma consistente respuestas que resuelven la situación y atacan la causa de fondo (procesos, incentivos, cultura). Liderazgo estratégico en SST. Recomendación: avanzar con prioridad y confirmar en entrevista que el puntaje no se debe a familiaridad con este tipo de pruebas.',
    ];

    private const KEY_TOTAL           = 'sjt_total';
    private const KEY_ZEROS_INTEGRITY = 'sjt_ceros_integridad';
    private const KEY_ZEROS_PRESSURE  = 'sjt_ceros_presion';

    public function calculate(TestAssignment $assignment): void
    {
        $assignment->load(['test.questions.options', 'answers.option']);

        $scores = array_fill_keys(array_keys(self::DIMENSIONS), 0);
        $zeros  = array_fill_keys(array_keys(self::DIMENSIONS), 0);

        foreach ($assignment->test->questions as $question) {
            $dim = $question->dimension;
            if (!isset($scores[$dim])) {
                continue;
            }

            $answer = $assignment->answers->firstWhere('question_id', $question->id);
            if (!$answer || !$answer->question_option_id) {
                continue; // sin opción: suma 0 y no cuenta como cero crítico
            }

            $option = $question->options->firstWhere('id', $answer->question_option_id);
            if (!$option) {
                continue;
            }

            $value = (int) $option->value;
            $scores[$dim] += $value;
            if ($value === 0) {
                $zeros[$dim]++;
            }
        }

        $total = array_sum($scores);

        [$scoreLevel] = $this->totalBand($total);
        $finalLevel   = $this->applyAlerts($scoreLevel, $zeros);
        $finalKey     = $this->totalBandByLabel($finalLevel)[2];

        DimensionScore::where('test_assignment_id', $assignment->id)->delete();

        foreach (self::DIMENSIONS as $key => $name) {
            [$label, $levelKey] = $this->dimensionBand($scores[$key]);

            DimensionScore::create([
                'test_assignment_id' => $assignment->id,
                'dimension_key'      => $key,
                'dimension_name'     => $name,
                'raw_score'          => $scores[$key],
                'normalized_score'   => round($scores[$key] / self::DIMENSION_MAX * 100, 2),
                'level'              => $levelKey,
                'interpretation'     => $label,
            ]);
        }

        DimensionScore::create([
            'test_assignment_id' => $assignment->id,
            'dimension_key'      => self::KEY_TOTAL,
            'dimension_name'     => 'SJT Líder SG-SST — Puntuación Total',
            'raw_score'          => $total,
            'normalized_score'   => round($total / self::TOTAL_MAX * 100, 2),
            'level'              => $finalKey,
            'interpretation'     => self::INTERPRETATIONS[$finalLevel],
        ]);

        DimensionScore::create([
            'test_assignment_id' => $assignment->id,
            'dimension_key'      => self::KEY_ZEROS_INTEGRITY,
            'dimension_name'     => 'Respuestas críticas (0) — Integridad',
            'raw_score'          => $zeros['integridad'],
            'normalized_score'   => 0,
            'level'              => 'medio',
            'interpretation'     => null,
        ]);

        DimensionScore::create([
            'test_assignment_id' => $assignment->id,
            'dimension_key'      => self::KEY_ZEROS_PRESSURE,
            'dimension_name'     => 'Respuestas críticas (0) — Decisión bajo presión',
            'raw_score'          => $zeros['decision_presion'],
            'normalized_score'   => 0,
            'level'              => 'medio',
            'interpretation'     => null,
        ]);
    }

    /**
     * Resumen listo para la vista, a partir de las DimensionScore ya guardadas.
     * No recalcula nada contra las respuestas.
     */
    public static function summary(TestAssignment $assignment): ?array
    {
        $rows = DimensionScore::where('test_assignment_id', $assignment->id)->get()->keyBy('dimension_key');

        if ($rows->isEmpty() || !$rows->has(self::KEY_TOTAL)) {
            return null;
        }

        $self  = new self();
        $total = (int) round((float) $rows[self::KEY_TOTAL]->raw_score);

        [$scoreLevel] = $self->totalBand($total);
        $finalLevel   = $self->totalLevelFromKey($rows[self::KEY_TOTAL]->level) ?? $scoreLevel;

        $zerosIntegrity = (int) round((float) ($rows[self::KEY_ZEROS_INTEGRITY]->raw_score ?? 0));
        $zerosPressure  = (int) round((float) ($rows[self::KEY_ZEROS_PRESSURE]->raw_score ?? 0));

        $alertas = [];
        if ($zerosIntegrity >= self::ALERT_INTEGRITY_MIN_ZEROS) {
            $alertas[] = 'Alerta de integridad: ' . $zerosIntegrity
                . ($zerosIntegrity === 1 ? ' respuesta crítica' : ' respuestas críticas')
                . ' en ' . self::DIMENSIONS['integridad'];
        }
        if ($zerosPressure >= self::ALERT_PRESSURE_MIN_ZEROS) {
            $alertas[] = 'Alerta de riesgo operativo: ' . $zerosPressure . ' respuestas críticas en '
                . self::DIMENSIONS['decision_presion'];
        }

        $dimensiones = [];
        foreach (self::DIMENSIONS as $key => $name) {
            $score = (int) round((float) ($rows[$key]->raw_score ?? 0));
            $dimensiones[] = [
                'clave'     => $key,
                'nombre'    => $name,
                'puntaje'   => $score,
                'maximo'    => self::DIMENSION_MAX,
                'banda'     => $self->dimensionBand($score)[0],
                'es_brecha' => $score <= self::GAP_MAX,
            ];
        }

        return [
            'total'               => $total,
            'maximo'              => self::TOTAL_MAX,
            'porcentaje'          => round($total / self::TOTAL_MAX * 100, 1),
            'nivel_por_puntaje'   => $scoreLevel,
            'nivel_final'         => $finalLevel,
            'limitado_por_alerta' => $finalLevel !== $scoreLevel,
            'alertas'             => $alertas,
            'dimensiones'         => $dimensiones,
            'interpretacion'      => self::INTERPRETATIONS[$finalLevel],
        ];
    }

    /** @return array{0:string,1:string} [etiqueta, level] */
    private function dimensionBand(int $score): array
    {
        foreach (self::DIMENSION_BANDS as [$min, $label, $level]) {
            if ($score >= $min) {
                return [$label, $level];
            }
        }
        return ['Brecha', 'muy_bajo'];
    }

    /** @return array{0:string,1:int,2:string} [nivel, mínimo, level] */
    private function totalBand(int $total): array
    {
        foreach (self::TOTAL_BANDS as [$min, $label, $level]) {
            if ($total >= $min) {
                return [$label, $min, $level];
            }
        }
        return ['Bajo', 0, 'bajo'];
    }

    /** @return array{0:string,1:int,2:string} */
    private function totalBandByLabel(string $label): array
    {
        foreach (self::TOTAL_BANDS as $band) {
            if ($band[1] === $label) {
                return [$band[1], $band[0], $band[2]];
            }
        }
        return ['Bajo', 0, 'bajo'];
    }

    private function totalLevelFromKey(?string $levelKey): ?string
    {
        foreach (self::TOTAL_BANDS as [, $label, $level]) {
            if ($level === $levelKey) {
                return $label;
            }
        }
        return null;
    }

    /** Limita el nivel a "Medio" si hay alguna alerta activa. */
    private function applyAlerts(string $level, array $zeros): string
    {
        $alert = $zeros['integridad'] >= self::ALERT_INTEGRITY_MIN_ZEROS
            || $zeros['decision_presion'] >= self::ALERT_PRESSURE_MIN_ZEROS;

        if ($alert && in_array($level, ['Alto', 'Sobresaliente'], true)) {
            return self::ALERT_CAP_LEVEL;
        }

        return $level;
    }
}
