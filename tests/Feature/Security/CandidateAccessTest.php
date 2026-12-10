<?php

namespace Tests\Feature\Security;

use App\Models\Answer;
use App\Models\Candidate;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeAssignment(Candidate $candidate, Test $test, string $status = 'in_progress', $expiresAt = null): TestAssignment
    {
        return TestAssignment::create([
            'candidate_id' => $candidate->id,
            'test_id'      => $test->id,
            'assigned_by'  => User::factory()->create()->id,
            'status'       => $status,
            'expires_at'   => $expiresAt,
        ]);
    }

    private function makeQuestion(Test $test): array
    {
        $q = Question::create(['test_id' => $test->id, 'text' => 'P', 'type' => 'multiple_choice', 'points' => 1, 'order' => 1]);
        $o = QuestionOption::create(['question_id' => $q->id, 'text' => 'A', 'value' => 1, 'is_correct' => true, 'order' => 1]);

        return [$q, $o];
    }

    public function test_candidato_no_puede_responder_la_asignacion_de_otro(): void
    {
        $a = Candidate::factory()->create(['status' => 'active']);
        $b = Candidate::factory()->create(['status' => 'active']);
        $test = Test::factory()->create();
        [$q, $o] = $this->makeQuestion($test);
        $assignmentB = $this->makeAssignment($b, $test);

        $this->withSession(['candidate_id' => $a->id])
            ->postJson(route('candidate.answer', $assignmentB), ['question_id' => $q->id, 'question_option_id' => $o->id])
            ->assertForbidden();

        $this->assertSame(0, Answer::count());
    }

    public function test_candidato_no_ve_resultado_ni_consentimiento_ajeno(): void
    {
        $a = Candidate::factory()->create(['status' => 'active']);
        $b = Candidate::factory()->create(['status' => 'active']);
        $assignmentB = $this->makeAssignment($b, Test::factory()->create(), 'completed');

        $this->withSession(['candidate_id' => $a->id])
            ->get(route('candidate.result', $assignmentB))
            ->assertRedirect(route('candidate.access'));
        $this->withSession(['candidate_id' => $a->id])
            ->get(route('candidate.consent', $assignmentB))
            ->assertRedirect(route('candidate.access'));
    }

    public function test_no_se_puede_responder_una_prueba_finalizada(): void
    {
        $c = Candidate::factory()->create(['status' => 'active']);
        $test = Test::factory()->create();
        [$q, $o] = $this->makeQuestion($test);
        $assignment = $this->makeAssignment($c, $test, 'completed');

        $this->withSession(['candidate_id' => $c->id])
            ->postJson(route('candidate.answer', $assignment), ['question_id' => $q->id, 'question_option_id' => $o->id])
            ->assertStatus(409);

        $this->assertSame(0, Answer::count());
    }

    public function test_no_se_puede_responder_una_prueba_expirada(): void
    {
        $c = Candidate::factory()->create(['status' => 'active']);
        $test = Test::factory()->create();
        [$q, $o] = $this->makeQuestion($test);
        $assignment = $this->makeAssignment($c, $test, 'in_progress', now()->subDay());

        $this->withSession(['candidate_id' => $c->id])
            ->postJson(route('candidate.answer', $assignment), ['question_id' => $q->id, 'question_option_id' => $o->id])
            ->assertStatus(409);

        $this->assertSame(0, Answer::count());
    }

    public function test_pregunta_u_opcion_de_otra_prueba_es_rechazada(): void
    {
        $c = Candidate::factory()->create(['status' => 'active']);
        $test = Test::factory()->create();
        $other = Test::factory()->create();
        [$q, $o] = $this->makeQuestion($test);
        [$qOther, $oOther] = $this->makeQuestion($other);
        $assignment = $this->makeAssignment($c, $test);

        $session = $this->withSession(['candidate_id' => $c->id]);

        // Pregunta de otra prueba
        $session->postJson(route('candidate.answer', $assignment), ['question_id' => $qOther->id, 'question_option_id' => $oOther->id])
            ->assertStatus(422);
        // Opción que no pertenece a la pregunta
        $session->postJson(route('candidate.answer', $assignment), ['question_id' => $q->id, 'question_option_id' => $oOther->id])
            ->assertStatus(422);

        $this->assertSame(0, Answer::count());

        // Caso válido
        $session->postJson(route('candidate.answer', $assignment), ['question_id' => $q->id, 'question_option_id' => $o->id])
            ->assertOk();
        $this->assertSame(1, Answer::count());
    }

    public function test_respuestas_guardadas_se_serializan_sin_romper_atributos_html(): void
    {
        $c = Candidate::factory()->create(['status' => 'active']);
        $test = Test::factory()->create();
        $q = Question::create(['test_id' => $test->id, 'text' => 'Abierta', 'type' => 'open', 'points' => 1, 'order' => 1]);
        $assignment = $this->makeAssignment($c, $test);
        Answer::create([
            'test_assignment_id' => $assignment->id,
            'question_id'        => $q->id,
            'text_answer'        => '"></div><script>alert(1)</script>',
            'score'              => 0,
        ]);

        $html = $this->withSession(['candidate_id' => $c->id])
            ->get(route('candidate.start', $assignment))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('savedAnswers: {"', $html);
    }

    public function test_acceso_con_codigo_regenera_el_id_de_sesion(): void
    {
        $c = Candidate::factory()->create(['status' => 'active', 'access_code' => 'ABCD1234']);

        $this->startSession();
        $before = session()->getId();

        $this->post(route('candidate.access.post'), ['access_code' => 'ABCD1234'])
            ->assertRedirect(route('candidate.dashboard'));

        $this->assertNotSame($before, session()->getId());
        $this->assertSame($c->id, session('candidate_id'));
    }

    public function test_ruta_de_candidato_sin_sesion_redirige_al_acceso(): void
    {
        $assignment = $this->makeAssignment(Candidate::factory()->create(), Test::factory()->create(), 'pending');

        $this->post(route('candidate.answer', $assignment), [])->assertRedirect(route('candidate.access'));
    }

    public function test_codigo_de_acceso_tiene_limite_de_intentos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('candidate.access.post'), ['access_code' => 'ZZZZ000'.$i]);
        }

        $this->post(route('candidate.access.post'), ['access_code' => 'ZZZZ0009'])->assertStatus(429);
    }
}
