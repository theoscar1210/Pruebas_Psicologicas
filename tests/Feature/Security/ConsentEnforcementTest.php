<?php

namespace Tests\Feature\Security;

use App\Models\Candidate;
use App\Models\Consent;
use App\Models\Test;
use App\Models\TestAssignment;
use App\Models\TscSlSession;
use App\Models\TteSlSession;
use App\Models\User;
use App\Models\WarteggSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsentEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private function setup_flow(string $testType, string $sessionClass): array
    {
        $candidate = Candidate::factory()->create(['status' => 'active']);
        $test = Test::factory()->create();
        $test->forceFill(['test_type' => $testType])->save();
        $assignment = TestAssignment::create([
            'candidate_id' => $candidate->id,
            'test_id'      => $test->id,
            'assigned_by'  => User::factory()->create()->id,
            'status'       => 'pending',
        ]);
        $sessionClass::create([
            'candidate_id' => $candidate->id,
            'assignment_id' => $assignment->id,
            'status' => 'pending',
        ]);

        return [$candidate, $assignment];
    }

    private function giveConsent(Candidate $c, TestAssignment $a, string $type): void
    {
        Consent::create([
            'candidate_id' => $c->id, 'assignment_id' => $a->id, 'test_type' => $type,
            'consent_version' => '1.0', 'ip_address' => '127.0.0.1', 'user_agent' => 'phpunit', 'consented_at' => now(),
        ]);
    }

    public static function flows(): array
    {
        return [
            'wartegg'  => ['wartegg', WarteggSession::class, 'candidate.wartegg.draw', 'candidate.wartegg.start'],
            'tsc-sl'   => ['tsc_sl', TscSlSession::class, 'candidate.tsc-sl.module1', 'candidate.tsc-sl.start'],
            'tsc-sl-h' => ['tsc_sl_h', TscSlSession::class, 'candidate.tsc-sl-h.module1', 'candidate.tsc-sl-h.start'],
            'tte-sl'   => ['tte_sl', TteSlSession::class, 'candidate.tte-sl.module1', 'candidate.tte-sl.start'],
        ];
    }

    /** @dataProvider flows */
    public function test_sin_consentimiento_redirige_a_instrucciones(string $type, string $sessionClass, string $route, string $startRoute): void
    {
        [$c, $a] = $this->setup_flow($type, $sessionClass);

        $this->withSession(['candidate_id' => $c->id])
            ->get(route($route, $a))
            ->assertRedirect(route($startRoute, $a));

        $this->assertSame('pending', $a->fresh()->status);
    }

    /** @dataProvider flows */
    public function test_con_consentimiento_permite_el_modulo(string $type, string $sessionClass, string $route, string $startRoute): void
    {
        [$c, $a] = $this->setup_flow($type, $sessionClass);
        $this->giveConsent($c, $a, $type);

        $this->withSession(['candidate_id' => $c->id])
            ->get(route($route, $a))
            ->assertOk();
    }

    public function test_wartegg_guardar_caja_sin_consentimiento_responde_403(): void
    {
        [$c, $a] = $this->setup_flow('wartegg', WarteggSession::class);

        $this->withSession(['candidate_id' => $c->id])
            ->postJson(route('candidate.wartegg.save-box', $a), ['box_number' => 1, 'drawing_data' => 'x'])
            ->assertStatus(403);
    }

    /** @dataProvider modules */
    public function test_guardar_modulo1_sin_consentimiento_redirige(string $type, string $sessionClass, string $startRoute, string $storeRoute): void
    {
        [$c, $a] = $this->setup_flow($type, $sessionClass);
        $m1 = array_fill(1, 20, 'A');

        $this->withSession(['candidate_id' => $c->id])
            ->post(route($storeRoute, $a), ['m1' => $m1])
            ->assertRedirect(route($startRoute, $a));

        $this->assertSame('pending', $sessionClass::first()->status);
    }

    public static function modules(): array
    {
        return [
            'tsc-sl'   => ['tsc_sl', TscSlSession::class, 'candidate.tsc-sl.start', 'candidate.tsc-sl.module1.store'],
            'tsc-sl-h' => ['tsc_sl_h', TscSlSession::class, 'candidate.tsc-sl-h.start', 'candidate.tsc-sl-h.module1.store'],
            'tte-sl'   => ['tte_sl', TteSlSession::class, 'candidate.tte-sl.start', 'candidate.tte-sl.module1.store'],
        ];
    }
}
