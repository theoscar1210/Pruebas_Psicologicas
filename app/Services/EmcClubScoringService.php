<?php

namespace App\Services;

use App\Models\DimensionScore;
use App\Models\TestAssignment;

/**
 * Califica EMC-CLUB-01 (estilos de manejo de conflicto, 29 ítems Likert 1–5).
 *
 * Factores COL, COM, IMP, ACO, EVI (5 ítems) y escala de control DS (4 ítems).
 * Alertas:
 *   EVI >= 19; ACO >= 19; IMP >= 19 y COL <= 11; DS >= 17 (validez).
 * Baremo provisional por criterio experto; requiere validación local.
 */
class EmcClubScoringService extends ClubLikertScoringService
{
    public const STYLES = ['COL', 'COM', 'IMP', 'ACO', 'EVI'];

    public const KEY_SUMMARY = 'emc_resumen';

    public const ALERT_HIGH = 19;
    public const COL_LOW_MAX = 11;

    protected static function dataFile(): string
    {
        return 'emc_club';
    }

    public function calculate(TestAssignment $assignment): void
    {
        $sums = $this->sumByFactor($assignment, [...self::STYLES, 'DS']);

        DimensionScore::where('test_assignment_id', $assignment->id)->delete();

        $this->saveFactorRows($assignment, $sums, fn ($k, $l) => self::factorText($k, $l));

        $styles = array_intersect_key($sums, array_flip(self::STYLES));
        $pred   = self::predominant($styles);
        $alerts = self::alerts($sums);

        $text = 'Estilo predominante: ' . implode(' y ', array_map(
            fn ($k) => self::factorsMeta()[$k]['nombre'],
            $pred
        )) . '.';
        if ($alerts) {
            $text .= ' ' . implode(' ', $alerts);
        }

        DimensionScore::create([
            'test_assignment_id' => $assignment->id,
            'dimension_key'      => self::KEY_SUMMARY,
            'dimension_name'     => 'EMC-CLUB — Resumen',
            'raw_score'          => max($styles),
            'normalized_score'   => self::normalize('COL', max($styles)),
            'level'              => 'medio',
            'interpretation'     => $text,
        ]);
    }

    /** @return string[] claves de estilo con mayor puntaje (empates a 1 punto o menos se reportan juntos) */
    private static function predominant(array $styles): array
    {
        arsort($styles);
        $top  = array_key_first($styles);
        $max  = $styles[$top];
        $keys = [];
        foreach ($styles as $k => $v) {
            if ($max - $v <= 1) {
                $keys[] = $k;
            }
        }
        // Un estilo a 1 punto del máximo se reporta junto con él (regla del JSON)
        return $keys;
    }

    /** @return string[] */
    private static function alerts(array $s): array
    {
        $a = [];
        if (($s['EVI'] ?? 0) >= self::ALERT_HIGH) {
            $a[] = 'Alerta: tendencia a evitar conflictos que requieren intervención.';
        }
        if (($s['ACO'] ?? 0) >= self::ALERT_HIGH) {
            $a[] = 'Alerta: tendencia a ceder ante la presión de jefes, directivos o socios.';
        }
        if (($s['IMP'] ?? 0) >= self::ALERT_HIGH && ($s['COL'] ?? 0) <= self::COL_LOW_MAX) {
            $a[] = 'Alerta: estilo confrontativo con baja búsqueda de acuerdos.';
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

        if (!$rows->has(self::KEY_SUMMARY)) {
            return null;
        }

        $raw = [];
        foreach ([...self::STYLES, 'DS'] as $k) {
            $raw[$k] = (int) round((float) ($rows[$k]->raw_score ?? 0));
        }

        $estilos = [];
        foreach (self::STYLES as $k) {
            $estilos[] = [
                'clave'   => $k,
                'nombre'  => self::factorsMeta()[$k]['nombre'],
                'puntaje' => $raw[$k],
                'maximo'  => self::FACTOR_MAX,
                'nivel'   => self::band($raw[$k])[0],
                'alerta'  => in_array($k, ['EVI', 'ACO'], true) && $raw[$k] >= self::ALERT_HIGH,
            ];
        }

        return [
            'estilos'        => $estilos,
            'predominantes'  => array_map(fn ($k) => self::factorsMeta()[$k]['nombre'],
                                    self::predominant(array_intersect_key($raw, array_flip(self::STYLES)))),
            'alertas'        => self::alerts($raw),
            'ds'             => [
                'puntaje'   => $raw['DS'],
                'maximo'    => self::DS_MAX,
                'idealizado' => $raw['DS'] >= self::DS_ALERT_MIN,
            ],
            'interpretacion' => $rows[self::KEY_SUMMARY]->interpretation,
        ];
    }
}
