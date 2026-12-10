<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Candidate;
use App\Models\DimensionScore;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\User;
use App\Services\SjtLiderSstScoringService;
use App\Services\TestScoringService;
use Database\Seeders\SjtLiderSstSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SjtLiderSstScoringTest extends TestCase
{
    use RefreshDatabase; // phpunit.xml usa sqlite en memoria: no toca la BD de desarrollo

    private Test $test;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->seed(SjtLiderSstSeeder::class);
        $this->test = Test::where('test_type', 'sjt_lider_sst')->firstOrFail();
    }

    /**
     * Crea la asignación con respuestas y ejecuta la calificación real.
     *
     * @param  callable  $valueFor  fn(string $dimension, int $indexInDimension): int  (valor 0–3 de la opción)
     */
    private function scoreWith(callable $valueFor): TestAssignment
    {
        $candidate = Candidate::factory()->create();

        $assignment = TestAssignment::create([
            'candidate_id' => $candidate->id,
            'test_id'      => $this->test->id,
            'assigned_by'  => $this->admin->id,
            'status'       => 'in_progress',
        ]);

        $counters = [];
        foreach ($this->test->questions()->with('options')->orderBy('order')->get() as $question) {
            $dim = $question->dimension;
            $i   = $counters[$dim] = ($counters[$dim] ?? -1) + 1;

            $option = $question->options->firstWhere('value', $valueFor($dim, $i));
            $this->assertNotNull($option, 'La pregunta no tiene opción con el valor pedido');

            Answer::create([
                'test_assignment_id' => $assignment->id,
                'question_id'        => $question->id,
                'question_option_id' => $option->id,
            ]);
        }

        app(TestScoringService::class)->calculate($assignment);

        return $assignment->fresh();
    }

    public function test_respuestas_optimas_dan_sobresaliente_sin_alertas(): void
    {
        $assignment = $this->scoreWith(fn () => 3);

        $summary = SjtLiderSstScoringService::summary($assignment);

        $this->assertSame(60, $summary['total']);
        $this->assertSame('Sobresaliente', $summary['nivel_final']);
        $this->assertSame('Sobresaliente', $summary['nivel_por_puntaje']);
        $this->assertFalse($summary['limitado_por_alerta']);
        $this->assertSame([], $summary['alertas']);
        $this->assertCount(4, $summary['dimensiones']);
        foreach ($summary['dimensiones'] as $d) {
            $this->assertSame(15, $d['puntaje']);
            $this->assertSame('Fortaleza', $d['banda']);
            $this->assertFalse($d['es_brecha']);
        }

        $this->assertEquals(100, $assignment->result->percentage);
        $this->assertSame('muy_alto', DimensionScore::where('test_assignment_id', $assignment->id)
            ->where('dimension_key', 'sjt_total')->value('level'));
    }

    public function test_cero_en_integridad_limita_a_medio(): void
    {
        $assignment = $this->scoreWith(fn ($dim, $i) => ($dim === 'integridad' && $i === 0) ? 0 : 3);

        $summary = SjtLiderSstScoringService::summary($assignment);

        $this->assertSame(57, $summary['total']);
        $this->assertSame('Sobresaliente', $summary['nivel_por_puntaje']);
        $this->assertSame('Medio', $summary['nivel_final']);
        $this->assertTrue($summary['limitado_por_alerta']);
        $this->assertCount(1, $summary['alertas']);
        $this->assertStringContainsString('Alerta de integridad', $summary['alertas'][0]);
    }

    public function test_ceros_en_decision_presion(): void
    {
        $dos = $this->scoreWith(fn ($dim, $i) => ($dim === 'decision_presion' && $i < 2) ? 0 : 3);
        $s = SjtLiderSstScoringService::summary($dos);
        $this->assertSame(54, $s['total']);
        $this->assertSame('Medio', $s['nivel_final']);
        $this->assertTrue($s['limitado_por_alerta']);
        $this->assertStringContainsString('riesgo operativo', $s['alertas'][0]);

        $uno = $this->scoreWith(fn ($dim, $i) => ($dim === 'decision_presion' && $i === 0) ? 0 : 3);
        $s = SjtLiderSstScoringService::summary($uno);
        $this->assertSame(57, $s['total']);
        $this->assertSame('Sobresaliente', $s['nivel_final']);
        $this->assertFalse($s['limitado_por_alerta']);
        $this->assertSame([], $s['alertas']);
    }

    public function test_puntaje_bajo_da_nivel_bajo_y_brechas(): void
    {
        $assignment = $this->scoreWith(fn () => 1);

        $summary = SjtLiderSstScoringService::summary($assignment);

        $this->assertSame(20, $summary['total']);
        $this->assertSame('Bajo', $summary['nivel_final']);
        $this->assertFalse($summary['limitado_por_alerta']);
        foreach ($summary['dimensiones'] as $d) {
            $this->assertSame(5, $d['puntaje']);
            $this->assertSame('Brecha', $d['banda']);
            $this->assertTrue($d['es_brecha']);
        }
    }

    public function test_recalcular_no_duplica_filas(): void
    {
        $assignment = $this->scoreWith(fn () => 2);
        app(SjtLiderSstScoringService::class)->calculate($assignment);

        // 4 dimensiones + total + 2 contadores de ceros
        $this->assertSame(7, DimensionScore::where('test_assignment_id', $assignment->id)->count());
    }
}
