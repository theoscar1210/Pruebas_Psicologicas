<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Candidate;
use App\Models\DimensionScore;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\User;
use App\Services\ElsClubScoringService;
use App\Services\TestScoringService;
use Database\Seeders\ElsClubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElsClubScoringTest extends TestCase
{
    use RefreshDatabase;

    private Test $test;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->seed(ElsClubSeeder::class);
        $this->test = Test::where('test_type', 'els_club')->firstOrFail();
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
        $this->assertSame(34, $this->test->questions()->count());
        $this->assertSame(34 * 5, QuestionOption::whereIn('question_id', $this->test->questions()->pluck('id'))->count());
        $counts = $this->test->questions()->pluck('dimension')->countBy()->all();
        $this->assertEquals(['EJE' => 5, 'INS' => 5, 'CON' => 5, 'PAR' => 5, 'SEG' => 5, 'PAS' => 5, 'DS' => 4], $counts);

        $this->seed(ElsClubSeeder::class);
        $this->assertSame(1, Test::where('test_type', 'els_club')->count());
        $this->assertSame(34, Test::where('test_type', 'els_club')->first()->questions()->count());
    }

    public function test_perfil_ideal_sin_alertas(): void
    {
        $map = ['EJE' => 5, 'INS' => 4, 'CON' => 5, 'PAR' => 5, 'SEG' => 5, 'PAS' => 1, 'DS' => 1];
        $s = ElsClubScoringService::summary($this->scoreWith(fn ($f) => $map[$f]));

        $this->assertSame(120, $s['indice']); // 25+20+25+25+25
        $this->assertSame('Alto', $s['indice_nivel']);
        $this->assertSame([], $s['alertas']);
        $pas = collect($s['factores'])->firstWhere('clave', 'PAS');
        $this->assertSame(5, $pas['puntaje']);
        $this->assertSame('Bajo', $pas['nivel']);
        $this->assertTrue($pas['desfavorable']);
    }

    public function test_alertas_pas_eje_y_ds(): void
    {
        $s = ElsClubScoringService::summary($this->scoreWith(fn ($f) => 5));
        // PAS=25, DS=20 -> alertas de pasivo y validez; EJE=25 no alerta
        $this->assertCount(2, $s['alertas']);
        $this->assertSame(125, $s['indice']);

        $s = ElsClubScoringService::summary($this->scoreWith(fn ($f) => 3)); // PAS=15 y EJE=15
        $this->assertCount(1, $s['alertas']);
        $this->assertStringContainsString('pasivo', $s['alertas'][0]);
        $this->assertSame(75, $s['indice']);
        $this->assertSame('Medio', $s['indice_nivel']);

        $s = ElsClubScoringService::summary($this->scoreWith(fn ($f) => $f === 'EJE' ? 2 : 1)); // EJE=10
        $this->assertCount(1, $s['alertas']);
        $this->assertStringContainsString('coherencia', $s['alertas'][0]);
        $this->assertSame('Bajo', $s['indice_nivel']);
    }

    public function test_recalcular_no_duplica_filas(): void
    {
        $assignment = $this->scoreWith(fn () => 3);
        app(ElsClubScoringService::class)->calculate($assignment);

        // 6 factores + DS + índice
        $this->assertSame(8, DimensionScore::where('test_assignment_id', $assignment->id)->count());
    }

    public function test_item_invertido_si_se_marca(): void
    {
        $this->test->questions()->where('dimension', 'SEG')->first()->update(['reverse_scored' => true]);

        $s = ElsClubScoringService::summary($this->scoreWith(fn () => 5));
        $this->assertSame(21, collect($s['factores'])->firstWhere('clave', 'SEG')['puntaje']);
    }
}
