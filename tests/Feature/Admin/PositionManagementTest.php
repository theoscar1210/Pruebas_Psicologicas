<?php

namespace Tests\Feature\Admin;

use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use RefreshDatabase;

    // El middleware two-factor solo exige el desafío si el usuario tiene
    // two_factor_confirmed_at; los usuarios de prueba no lo tienen.

    public function test_admin_puede_ver_formulario_de_creacion(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.positions.create'))->assertOk();
    }

    public function test_admin_crea_cargo_y_ve_confirmacion(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.positions.store'), [
                'name' => 'Sommelier',
                'description' => 'Asesora vinos',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.positions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('positions', ['name' => 'Sommelier']);

        $this->actingAs($admin)->get(route('admin.positions.index'))
            ->assertOk()
            ->assertSee('Sommelier');
    }

    public function test_descripcion_demasiado_larga_muestra_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.positions.create'))
            ->post(route('admin.positions.store'), [
                'name' => 'Cargo largo',
                'description' => str_repeat('a', 501),
            ])
            ->assertRedirect(route('admin.positions.create'))
            ->assertSessionHasErrors('description');

        $this->assertDatabaseMissing('positions', ['name' => 'Cargo largo']);

        $this->actingAs($admin)->get(route('admin.positions.create'))
            ->assertOk()
            ->assertSee('Revisa los siguientes campos:');
    }

    public function test_nombre_duplicado_muestra_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Position::factory()->create(['name' => 'Chef']);

        $this->actingAs($admin)
            ->from(route('admin.positions.create'))
            ->post(route('admin.positions.store'), ['name' => 'Chef'])
            ->assertRedirect(route('admin.positions.create'))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Position::where('name', 'Chef')->count());
    }

    public function test_psicologo_puede_crear_cargo(): void
    {
        $psicologo = User::factory()->create(['role' => 'psicologo']);

        $this->actingAs($psicologo)
            ->post(route('admin.positions.store'), ['name' => 'Barista'])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseHas('positions', ['name' => 'Barista']);
    }

    public function test_hr_recibe_403(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);

        $this->actingAs($hr)->get(route('admin.positions.create'))->assertForbidden();
        $this->actingAs($hr)
            ->post(route('admin.positions.store'), ['name' => 'Barista'])
            ->assertForbidden();

        $this->assertDatabaseMissing('positions', ['name' => 'Barista']);
    }
}
