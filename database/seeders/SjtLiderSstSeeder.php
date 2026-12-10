<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Test;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SjtLiderSstSeeder extends Seeder
{
    private const DIMENSIONES = [
        'Apego a normas e integridad ética'     => 'integridad',
        'Toma de decisiones bajo presión'       => 'decision_presion',
        'Comunicación asertiva e influencia'    => 'comunicacion',
        'Atención al detalle y rigor analítico' => 'rigor',
    ];

    public function run(): void
    {
        $path = database_path('data/sjt_lider_sst.json');
        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $admin = User::where('role', 'admin')->first() ?? User::first();

            $attributes = [
                'name'             => 'SJT Líder SG-SST (Juicio Situacional)',
                'description'      => 'Test de Juicio Situacional para el rol de Líder SG-SST. Evalúa integridad y apego a normas, toma de decisiones bajo presión, comunicación asertiva e influencia, y atención al detalle y rigor analítico.',
                'instructions'     => $data['prueba']['instrucciones'],
                'time_limit'       => 30,
                'passing_score'    => 60,
                'is_active'        => true,
                'module'           => 'competencias',
                'evaluator_scored' => false,
                'scoring_method'   => 'dimensional',
            ];

            $test = Test::where('test_type', 'sjt_lider_sst')->first();

            if ($test) {
                $test->update($attributes);

                if ($test->assignments()->whereHas('answers')->exists()) {
                    $this->command?->warn('SJT Líder SG-SST: la prueba ya tiene respuestas; no se modificaron preguntas ni opciones.');
                    return;
                }

                $test->questions()->delete(); // las opciones caen por cascade
            } else {
                $test = Test::create($attributes + [
                    'test_type'  => 'sjt_lider_sst',
                    'created_by' => $admin?->id,
                ]);
            }

            foreach ($data['items'] as $item) {
                $question = Question::create([
                    'test_id'     => $test->id,
                    'text'        => $item['escenario'],
                    'type'        => 'multiple_choice',
                    'points'      => 3,
                    'order'       => $item['id'],
                    'is_required' => true,
                    'dimension'   => self::DIMENSIONES[$item['dimension']],
                    'category'    => null,
                ]);

                foreach ($item['opciones'] as $i => $opcion) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'text'        => $opcion['texto'],
                        'value'       => $opcion['puntaje'],
                        'is_correct'  => $opcion['puntaje'] == 3,
                        'order'       => $i + 1,
                    ]);
                }
            }
        });
    }
}
