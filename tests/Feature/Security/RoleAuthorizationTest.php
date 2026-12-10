<?php

namespace Tests\Feature\Security;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_al_login_en_rutas_admin(): void
    {
        foreach (['admin.users.index', 'admin.candidates.index', 'admin.reports.index', 'dashboard'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_hr_no_accede_a_rutas_de_administracion(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);

        $this->actingAs($hr)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.tests.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.positions.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.data-deletion.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.perfiles.index'))->assertForbidden();
    }

    public function test_psicologo_no_accede_a_gestion_de_usuarios_ni_eliminacion_de_datos(): void
    {
        $psi = User::factory()->create(['role' => 'psicologo']);

        $this->actingAs($psi)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($psi)->get(route('admin.data-deletion.index'))->assertForbidden();
    }

    public function test_hr_no_puede_eliminar_candidato_ni_asignaciones_ni_asignar_pruebas(): void
    {
        $hr        = User::factory()->create(['role' => 'hr']);
        $candidate = Candidate::factory()->create(['status' => 'active']);
        $test      = Test::factory()->create();
        $assignment = TestAssignment::create([
            'candidate_id' => $candidate->id,
            'test_id'      => $test->id,
            'assigned_by'  => $hr->id,
            'status'       => 'pending',
        ]);

        $this->actingAs($hr)->delete(route('admin.candidates.destroy', $candidate))->assertForbidden();
        $this->actingAs($hr)->delete(route('admin.assignments.destroy', $assignment))->assertForbidden();
        $this->actingAs($hr)->post(route('admin.candidates.assign-test', $candidate), ['test_id' => $test->id])->assertForbidden();

        $this->assertDatabaseHas('candidates', ['id' => $candidate->id]);
        $this->assertDatabaseHas('test_assignments', ['id' => $assignment->id]);
    }

    public function test_psicologo_si_puede_eliminar_una_asignacion(): void
    {
        $psi        = User::factory()->create(['role' => 'psicologo']);
        $candidate  = Candidate::factory()->create();
        $assignment = TestAssignment::create([
            'candidate_id' => $candidate->id,
            'test_id'      => Test::factory()->create()->id,
            'assigned_by'  => $psi->id,
            'status'       => 'pending',
        ]);

        $this->actingAs($psi)->delete(route('admin.assignments.destroy', $assignment))->assertRedirect();
        $this->assertDatabaseMissing('test_assignments', ['id' => $assignment->id]);
    }

    public function test_pregunta_de_otra_prueba_no_se_puede_modificar_via_url_anidada(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $testA = Test::factory()->create();
        $testB = Test::factory()->create();
        $question = \App\Models\Question::create([
            'test_id' => $testB->id, 'text' => 'P', 'type' => 'open', 'points' => 1, 'order' => 1,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tests.questions.destroy', [$testA, $question]))
            ->assertNotFound();

        $this->assertDatabaseHas('questions', ['id' => $question->id]);
    }

    public function test_usuario_desactivado_pierde_su_sesion_abierta(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_solicitud_de_eliminacion_ya_procesada_no_se_puede_reprocesar(): void
    {
        $admin     = User::factory()->create(['role' => 'admin']);
        $candidate = Candidate::factory()->create();
        $deletion  = \App\Models\DataDeletionRequest::create([
            'candidate_id' => $candidate->id,
            'status'       => 'rejected',
            'ip_address'   => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.data-deletion.approve', $deletion))
            ->assertNotFound();

        $this->assertDatabaseHas('candidates', ['id' => $candidate->id]);
    }
}
