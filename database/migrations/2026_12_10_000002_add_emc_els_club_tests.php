<?php

use App\Models\Test;
use Database\Seeders\ElsClubSeeder;
use Database\Seeders\EmcClubSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Sin usuarios (BD vacía, p. ej. tests) no hay a quién asignar created_by: omitir.
        if (!\App\Models\User::query()->exists()) {
            return;
        }

        // $this->command es null aquí; los seeders usan nullsafe (?->).
        (new EmcClubSeeder)->run();
        (new ElsClubSeeder)->run();
    }

    public function down(): void
    {
        // Preguntas y opciones se eliminan por cascade (FK cascadeOnDelete).
        Test::whereIn('test_type', ['emc_club', 'els_club'])->delete();
    }
};
