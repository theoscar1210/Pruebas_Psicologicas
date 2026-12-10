<?php

use App\Models\Test;
use Database\Seeders\SjtLiderSstSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Sin usuarios (BD vacía, p. ej. tests) no hay a quién asignar created_by: omitir.
        if (!\App\Models\User::query()->exists()) {
            return;
        }

        // $this->command es null aquí; el seeder usa nullsafe (?->).
        (new SjtLiderSstSeeder)->run();
    }

    public function down(): void
    {
        // Preguntas y opciones se eliminan por cascade (FK cascadeOnDelete).
        Test::where('test_type', 'sjt_lider_sst')->delete();
    }
};
