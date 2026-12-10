<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $password): array
    {
        return [
            'name' => 'Nuevo Usuario', 'email' => 'nuevo@example.com', 'role' => 'hr',
            'password' => $password, 'password_confirmation' => $password,
        ];
    }

    public function test_admin_no_puede_crear_usuario_con_contrasena_debil(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['corta1A', 'todominusculas123', 'SOLOMAYUSCULAS123', 'SinNumeroAlguno'] as $weak) {
            $this->actingAs($admin)->post(route('admin.users.store'), $this->payload($weak))
                ->assertSessionHasErrors('password');
        }
        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.com']);
    }

    public function test_admin_puede_crear_usuario_con_contrasena_fuerte(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), $this->payload('Clave-Segura-2026'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'nuevo@example.com', 'role' => 'hr']);
    }

    public function test_perfil_no_permite_escalar_rol_por_mass_assignment(): void
    {
        $hr = User::factory()->create(['role' => 'hr']);

        $this->actingAs($hr)->patch(route('admin.profile.update'), [
            'name' => $hr->name, 'email' => $hr->email, 'role' => 'admin', 'is_active' => 0,
        ]);

        $this->assertSame('hr', $hr->fresh()->role);
        $this->assertTrue($hr->fresh()->is_active);
    }
}
