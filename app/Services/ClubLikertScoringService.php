<?php

namespace App\Services;

use App\Models\DimensionScore;
use App\Models\TestAssignment;

/**
 * Base común de las escalas Likert 1–5 del contexto Club (EMC-CLUB-01 y ELS-CLUB-01).
 *
 * Suma simple por factor (5 ítems: 5–25; DS 4 ítems: 4–20). Los ítems marcados
 * como reverse_scored se invierten (6 - valor); las escalas actuales no tienen.
 * Rangos por factor (provisionales): 5–11 Bajo, 12–18 Medio, 19–25 Alto.
 */
abstract class ClubLikertScoringService
{
    public const FACTOR_ITEMS = 5;
    public const DS_ITEMS     = 4;
    public const FACTOR_MAX   = 25;
    public const DS_MAX       = 20;
    public const DS_ALERT_MIN = 17;

    /** [puntaje_mínimo, etiqueta, level de DimensionScore] */
    public const BANDS = [
        [19, 'Alto',  'alto'],
        [12, 'Medio', 'medio'],
        [0,  'Bajo',  'bajo'],
    ];

    /** Nombre del JSON en database/data (sin extensión). */
    abstract protected static function dataFile(): string;

    /** @return array<string,array> factores del JSON indexados por clave */
    protected static function factorsMeta(): array
    {
        static $cache = [];

        $file = static::dataFile();
        if (!isset($cache[$file])) {
            $data = json_decode(
                file_get_contents(database_path("data/{$file}.json")),
                true, 512, JSON_THROW_ON_ERROR
            );
            $cache[$file] = collect($data['factores'])->keyBy('clave')->all();
        }

        return $cache[$file];
    }

    /**
     * Suma por dimensión (clave de factor) a partir de las respuestas.
     *
     * @param  string[]  $keys
     * @return array<string,int>
     */
    protected function sumByFactor(TestAssignment $assignment, array $keys): array
    {
        $assignment->load(['test.questions.options', 'answers']);

        $sums = array_fill_keys($keys, 0);

        foreach ($assignment->test->questions as $question) {
            $dim = $question->dimension;
            if (!isset($sums[$dim])) {
                continue;
            }

            $answer = $assignment->answers->firstWhere('question_id', $question->id);
            if (!$answer || !$answer->question_option_id) {
                continue;
            }

            $option = $question->options->firstWhere('id', $answer->question_option_id);
            if (!$option) {
                continue;
            }

            $value = (int) $option->value;
            $sums[$dim] += $question->reverse_scored ? 6 - $value : $value;
        }

        return $sums;
    }

    /** @return array{0:string,1:string} [etiqueta, level] */
    protected static function band(int $raw): array
    {
        foreach (static::BANDS as [$min, $label, $level]) {
            if ($raw >= $min) {
                return [$label, $level];
            }
        }
        return ['Bajo', 'bajo'];
    }

    protected static function itemsOf(string $key): int
    {
        return $key === 'DS' ? self::DS_ITEMS : self::FACTOR_ITEMS;
    }

    protected static function maxOf(string $key): int
    {
        return $key === 'DS' ? self::DS_MAX : self::FACTOR_MAX;
    }

    protected static function normalize(string $key, int $raw): float
    {
        $min = self::itemsOf($key);
        $max = self::maxOf($key);

        return round(max(0, ($raw - $min)) / ($max - $min) * 100, 2);
    }

    /** Texto de interpretación de un factor según su nivel. */
    protected static function factorText(string $key, string $label): string
    {
        $meta = static::factorsMeta()[$key];

        return match ($label) {
            'Alto'  => $meta['alto'],
            'Bajo'  => $meta['bajo'],
            default => $meta['descripcion'],
        };
    }

    protected function saveFactorRows(TestAssignment $assignment, array $sums, callable $textFor): void
    {
        foreach ($sums as $key => $raw) {
            [$label, $level] = self::band($raw);

            DimensionScore::create([
                'test_assignment_id' => $assignment->id,
                'dimension_key'      => $key,
                'dimension_name'     => static::factorsMeta()[$key]['nombre'],
                'raw_score'          => $raw,
                'normalized_score'   => self::normalize($key, $raw),
                'level'              => $level,
                'interpretation'     => $label . '. ' . $textFor($key, $label),
            ]);
        }
    }

    /** Lee los puntajes guardados: [clave => entero]. */
    protected static function storedRaw(TestAssignment $assignment): \Illuminate\Support\Collection
    {
        return DimensionScore::where('test_assignment_id', $assignment->id)->get()->keyBy('dimension_key');
    }
}
