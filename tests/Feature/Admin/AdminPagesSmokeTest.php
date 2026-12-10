<?php

namespace Tests\Feature\Admin;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Question;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\User;
use Database\Seeders\SjtLiderSstSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_rutas_get_admin_sin_parametros_no_devuelven_500(): void
    {
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name
                || ! in_array('GET', $route->methods(), true)
                || ! (str_starts_with($name, 'admin.') || $name === 'dashboard')
                || $route->parameterNames() !== []) {
                continue;
            }

            $response = $this->actingAs($this->admin)->get('/'.ltrim($route->uri(), '/'));
            $status = $response->getStatusCode();

            $this->assertLessThan(500, $status, "La ruta {$name} devolvió {$status}");
            $this->assertTrue(
                $status === 200 || ($status >= 300 && $status < 400),
                "La ruta {$name} devolvió {$status}"
            );
            $checked++;
        }

        $this->assertGreaterThan(5, $checked);
    }

    public function test_pantallas_con_parametros_responden_200(): void
    {
        $this->seed(SjtLiderSstSeeder::class);
        $test = Test::where('test_type', 'sjt_lider_sst')->firstOrFail();
        $position = Position::factory()->create();
        $candidate = Candidate::factory()->create(['position_id' => $position->id]);
        TestAssignment::create([
            'candidate_id' => $candidate->id,
            'test_id' => $test->id,
            'position_id' => $position->id,
            'assigned_by' => $this->admin->id,
            'status' => 'pending',
        ]);

        $urls = [
            route('admin.positions.edit', $position),
            route('admin.tests.edit', $test),
            route('admin.tests.questions.index', $test),
            route('admin.candidates.show', $candidate),
            route('admin.candidates.edit', $candidate),
            route('admin.assessments.select', $candidate),
            route('admin.profile.show', $candidate),
        ];

        foreach ($urls as $url) {
            $status = $this->actingAs($this->admin)->get($url)->getStatusCode();
            $this->assertSame(200, $status, "{$url} devolvió {$status}");
        }

        $this->assertTrue(Question::where('test_id', $test->id)->exists());
    }

    public function test_show_de_prueba_redirige_a_preguntas(): void
    {
        $test = Test::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.tests.show', $test))
            ->assertRedirect(route('admin.tests.questions.index', $test));
    }

    public function test_cargo_no_tiene_ruta_show(): void
    {
        $this->assertFalse(Route::has('admin.positions.show'));
    }
}
