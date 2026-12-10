<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ElsClubSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/els_club.json');
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $admin = User::where('role', 'admin')->first() ?? User::first();

            $attributes = [
                'name'             => 'Escala de Liderazgo (ELS-CLUB)',
                'description'      => 'Autorreporte Likert de 34 ítems sobre liderazgo en seguridad (ejemplo, inspiración, consideración, participación, seguimiento, liderazgo pasivo) con escala de deseabilidad social. Contexto club. Baremo provisional.',
                'instructions'     => $data['escala']['instrucciones'],
                'time_limit'       => 25,
                'passing_score'    => 0, // escala sin punto de corte de aprobación (la columna no admite null)
                'is_active'        => true,
                'module'           => 'competencias',
                'evaluator_scored' => false,
                'scoring_method'   => 'dimensional',
            ];

            $test = Test::where('test_type', 'els_club')->first();

            if ($test) {
                $test->update($attributes);

                if ($test->assignments()->whereHas('answers')->exists()) {
                    $this->command?->warn('ELS-CLUB: la prueba ya tiene respuestas; no se modificaron preguntas ni opciones.');
                    return;
                }

                $test->questions()->delete(); // las opciones caen por cascade
            } else {
                $test = Test::create($attributes + [
                    'test_type'  => 'els_club',
                    'created_by' => $admin?->id,
                ]);
            }

            foreach ($data['items'] as $item) {
                $question = Question::create([
                    'test_id'        => $test->id,
                    'text'           => $item['texto'],
                    'type'           => 'likert',
                    'points'         => 5,
                    'order'          => $item['id'],
                    'is_required'    => true,
                    'dimension'      => $item['factor'],
                    'reverse_scored' => false, // la escala no tiene ítems invertidos
                    'category'       => null,
                ]);

                foreach ($data['escala']['opciones_respuesta'] as $i => $opcion) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'text'        => $opcion['etiqueta'],
                        'value'       => $opcion['valor'],
                        'is_correct'  => false,
                        'order'       => $i + 1,
                    ]);
                }
            }
        });
    }
}
