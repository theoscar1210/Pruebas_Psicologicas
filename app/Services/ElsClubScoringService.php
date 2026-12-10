<?php

namespace App\Services;

use App\Models\DimensionScore;
use App\Models\TestAssignment;

/**
 * Califica ELS-CLUB-01 (liderazgo en seguridad, 34 ítems Likert 1–5).
 *
 * Factores EJE, INS, CON, PAR, SEG, PAS (5 ítems) y DS (4 ítems, validez).
 * PAS (liderazgo pasivo) se interpreta al revés: alto es desfavorable.
 * Índice de liderazgo en seguridad = EJE+INS+CON+PAR+SEG (25–125):
 *   25–74 Bajo, 75–99 Medio, 100–125 Alto.
 * Alertas: PAS >= 15; EJE <= 14; DS >= 17 (validez).
 * Baremo provisional por criterio experto; requiere validación local.
 */
class ElsClubScoringService extends ClubLikertScoringService
{
    public const POSITIVE = ['EJE', 'INS', 'CON', 'PAR', 'SEG'];
    public const FACTORS  = ['EJE', 'INS', 'CON', 'PAR', 'SEG', 'PAS'];

    public const KEY_INDEX = 'els_indice';
    public const INDEX_MAX = 125;

    /** [mínimo, etiqueta, level] */
    public const INDEX_BANDS = [
        [100, 'Alto',  'alto'],
        [75,  'Medio', 'medio'],
        [0,   'Bajo',  'bajo'],
    ];

    public const ALERT_PAS_MIN = 15;
    public const ALERT_EJE_MAX = 14;

    protected static function dataFile(): string
    {
        return 'els_club';
    }

    public function calculate(TestAssignment $assignment): void
    {
        $sums = $this->sumByFactor($assignment, [...self::FACTORS, 'DS']);

        DimensionScore::where('test_assignment_id', $assignment->id)->delete();

        $this->saveFactorRows($assignment, $sums, function ($key, $label) {
            $text = self::factorText($key, $label);
            if ($key === 'PAS') {
                $text .= $label === 'Alto'
                    ? ' (Puntaje alto en este factor es desfavorable.)'
                    : ' (Puntaje bajo en este factor es favorable.)';
            }
            return $text;
        });

        $index = array_sum(array_intersect_key($sums, array_flip(self::POSITIVE)));
        [$label, $level] = self::indexBand($index);

        $text = "Índice de liderazgo en seguridad: {$label} ({$index}/" . self::INDEX_MAX . ').';
        if ($alerts = self::alerts($sums)) {
            $text .= ' ' . implode(' ', $alerts);
        }

        DimensionScore::create([
            'test_assignment_id' => $assignment->id,
            'dimension_key'      => self::KEY_INDEX,
            'dimension_name'     => 'ELS-CLUB — Índice de liderazgo en seguridad',
            'raw_score'          => $index,
            'normalized_score'   => round(($index - 25) / (self::INDEX_MAX - 25) * 100, 2),
            'level'              => $level,
            'interpretation'     => $text,
        ]);
    }

    /** @return array{0:string,1:string} */
    private static function indexBand(int $index): array
    {
        foreach (self::INDEX_BANDS as [$min, $label, $level]) {
            if ($index >= $min) {
                return [$label, $level];
            }
        }
        return ['Bajo', 'bajo'];
    }

    /** @return string[] */
    private static function alerts(array $s): array
    {
        $a = [];
        if (($s['PAS'] ?? 0) >= self::ALERT_PAS_MIN) {
            $a[] = 'Alerta: indicios de liderazgo pasivo (promedio de 3 o más en el factor).';
        }
        if (($s['EJE'] ?? 0) <= self::ALERT_EJE_MAX) {
            $a[] = 'Alerta: baja coherencia entre lo que exige y lo que hace.';
        }
        if (($s['DS'] ?? 0) >= self::DS_ALERT_MIN) {
            $a[] = 'Validez: posibles respuestas idealizadas; interpretar con cautela.';
        }
        return $a;
    }

    /** Resumen para la vista, a partir de las DimensionScore guardadas. */
    public static function summary(TestAssignment $assignment): ?array
    {
        $rows = self::storedRaw($assignment);

        if (!$rows->has(self::KEY_INDEX)) {
            return null;
        }

        $raw = [];
        foreach ([...self::FACTORS, 'DS'] as $k) {
            $raw[$k] = (int) round((float) ($rows[$k]->raw_score ?? 0));
        }

        $factores = [];
        foreach (self::FACTORS as $k) {
            $factores[] = [
                'clave'         => $k,
                'nombre'        => self::factorsMeta()[$k]['nombre'],
                'puntaje'       => $raw[$k],
                'maximo'        => self::FACTOR_MAX,
                'nivel'         => self::band($raw[$k])[0],
                'desfavorable'  => $k === 'PAS', // alto = malo
            ];
        }

        $index = (int) round((float) $rows[self::KEY_INDEX]->raw_score);

        return [
            'indice'         => $index,
            'indice_maximo'  => self::INDEX_MAX,
            'indice_nivel'   => self::indexBand($index)[0],
            'factores'       => $factores,
            'alertas'        => self::alerts($raw),
            'ds'             => [
                'puntaje'    => $raw['DS'],
                'maximo'     => self::DS_MAX,
                'idealizado' => $raw['DS'] >= self::DS_ALERT_MIN,
            ],
            'interpretacion' => $rows[self::KEY_INDEX]->interpretation,
        ];
    }
}
