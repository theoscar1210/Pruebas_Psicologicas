<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Candidate;
use App\Models\DimensionScore;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\User;
use App\Services\EmcClubScoringService;
use App\Services\TestScoringService;
use Database\Seeders\EmcClubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmcClubScoringTest extends TestCase
{
    use RefreshDatabase;

    private Test $test;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->seed(EmcClubSeeder::class);
        $this->test = Test::where('test_type', 'emc_club')->firstOrFail();
    }

    /** @param callable $valueFor fn(string $factor): int  valor Likert 1–5 */
    private function scoreWith(callable $valueFor): TestAssignment
    {
        $assignment = TestAssignment::create([
            'candidate_id' => Candidate::factory()->create()->id,
            'test_id'      => $this->test->id,
            'assigned_by'  => $this->admin->id,
            'status'       => 'in_progress',
        ]);

        foreach ($this->test->questions()->with('options')->orderBy('order')->get() as $q) {
            $option = $q->options->firstWhere('value', $valueFor($q->dimension));
            Answer::create([
                'test_assignment_id' => $assignment->id,
                'question_id'        => $q->id,
                'question_option_id' => $option->id,
            ]);
        }

        app(TestScoringService::class)->calculate($assignment);

        return $assignment->fresh();
    }

    public function test_seeder_crea_preguntas_y_opciones(): void
    {
        $this->assertSame(29, $this->test->questions()->count());
        $this->assertSame(29 * 5, \App\Models\QuestionOption::whereIn('question_id', $this->test->questions()->pluck('id'))->count());
        $counts = $this->test->questions()->pluck('dimension')->countBy()->all();
        $this->assertEquals(['COL' => 5, 'COM' => 5, 'IMP' => 5, 'ACO' => 5, 'EVI' => 5, 'DS' => 4], $counts);
        $this->assertSame('likert', $this->test->questions()->first()->type);
        $this->assertSame(['Nunca', 'Rara vez', 'A veces', 'Con frecuencia', 'Siempre'],
            $this->test->questions()->first()->options()->orderBy('order')->pluck('text')->all());

        // idempotente
        $this->seed(EmcClubSeeder::class);
        $this->assertSame(1, Test::where('test_type', 'emc_club')->count());
        $this->assertSame(29, Test::where('test_type', 'emc_club')->first()->questions()->count());
    }

    public function test_perfil_ideal_sin_alertas(): void
    {
        // COL alto (5), COM medio (3), IMP medio (3), ACO bajo (1), EVI bajo (1), DS bajo (1)
        $map = ['COL' => 5, 'COM' => 3, 'IMP' => 3, 'ACO' => 1, 'EVI' => 1, 'DS' => 1];
        $s = EmcClubScoringService::summary($this->scoreWith(fn ($f) => $map[$f]));

        $byKey = collect($s['estilos'])->keyBy('clave');
        $this->assertSame(['Alto', 'Medio', 'Medio', 'Bajo', 'Bajo'],
            array_map(fn ($k) => $byKey[$k]['nivel'], ['COL', 'COM', 'IMP', 'ACO', 'EVI']));
        $this->assertSame(['Colaborar'], $s['predominantes']);
        $this->assertSame([], $s['alertas']);
        $this->assertFalse($s['ds']['idealizado']);
    }

    public function test_alertas(): void
    {
        $s = EmcClubScoringService::summary($this->scoreWith(fn ($f) => 5));
        $this->assertCount(3, $s['alertas']); // EVI, ACO, DS (IMP alto pero COL alto)
        $this->assertTrue($s['ds']['idealizado']);

        // IMP alto con COL bajo
        $map = ['COL' => 1, 'COM' => 3, 'IMP' => 5, 'ACO' => 1, 'EVI' => 1, 'DS' => 1];
        $s = EmcClubScoringService::summary($this->scoreWith(fn ($f) => $map[$f]));
        $this->assertCount(1, $s['alertas']);
        $this->assertStringContainsString('confrontativo', $s['alertas'][0]);
    }

    public function test_empate_reporta_ambos_estilos_y_cortes(): void
    {
        // COL = 5*4 = 20 (Alto); COM = 4*4+3 = 19 -> a 1 punto: se reportan ambos
        $assignment = $this->scoreWith(fn ($f) => match ($f) {
            'COL' => 4, 'COM' => 4, default => 1,
        });
        $comQ = $this->test->questions()->where('dimension', 'COM')->orderBy('order')->first();
        Answer::where('test_assignment_id', $assignment->id)->where('question_id', $comQ->id)
            ->update(['question_option_id' => $comQ->options()->where('value', 3)->value('id')]);
        app(TestScoringService::class)->calculate($assignment);

        $s = EmcClubScoringService::summary($assignment->fresh());
        $this->assertSame(['Colaborar', 'Comprometer'], $s['predominantes']);

        // Cortes: 11 Bajo / 12 Medio / 18 Medio / 19 Alto
        $this->assertSame(
            ['Alto', 'Alto'],
            [collect($s['estilos'])->firstWhere('clave', 'COL')['nivel'], collect($s['estilos'])->firstWhere('clave', 'COM')['nivel']]
        );
    }

    public function test_recalcular_no_duplica_filas(): void
    {
        $assignment = $this->scoreWith(fn () => 3);
        app(EmcClubScoringService::class)->calculate($assignment);

        // 5 estilos + DS + resumen
        $this->assertSame(7, DimensionScore::where('test_assignment_id', $assignment->id)->count());
    }

    public function test_item_invertido_si_se_marca(): void
    {
        $q = $this->test->questions()->where('dimension', 'EVI')->first();
        $q->update(['reverse_scored' => true]);

        $s = EmcClubScoringService::summary($this->scoreWith(fn () => 5));
        $evi = collect($s['estilos'])->firstWhere('clave', 'EVI');
        $this->assertSame(21, $evi['puntaje']); // 4*5 + (6-5)
    }
}
