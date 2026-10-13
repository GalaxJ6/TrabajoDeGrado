<?php

namespace App\Services;

class VocationalRecommendationService
{
    /** @return array<string, string> */
    public function careerChoices(): array
    {
        return [
            'ingenieria_sistemas' => 'Ingeniería de sistemas',
            'ingenieria_mecatronica' => 'Ingeniería mecatrónica',
            'ciencia_datos' => 'Ciencia de datos',
            'ingenieria_ambiental' => 'Ingeniería ambiental',
            'matematicas_aplicadas' => 'Matemáticas aplicadas',
            'diseno_experiencia_digital' => 'Diseño de experiencia digital',
            'arquitectura' => 'Arquitectura',
            'educacion_ciencias' => 'Educación en ciencias',
            'emprendimiento_tecnologico' => 'Emprendimiento tecnológico',
        ];
    }

    /**
     * @return array<string, array{label: string, description: string, questions: array<int, array{id: int, text: string}>}>
     */
    public function questionGroups(): array
    {
        return [
            'R' => [
                'label' => 'Realista',
                'description' => 'Construir, probar y resolver con las manos.',
                'questions' => [
                    ['id' => 1, 'text' => 'Me interesa armar o reparar objetos y dispositivos.'],
                    ['id' => 2, 'text' => 'Disfruto crear prototipos para resolver problemas concretos.'],
                    ['id' => 3, 'text' => 'Me gustaría aprender a usar herramientas o equipos técnicos.'],
                    ['id' => 4, 'text' => 'Prefiero experimentar con materiales antes que solo leer sobre ellos.'],
                ],
            ],
            'I' => [
                'label' => 'Investigador',
                'description' => 'Analizar preguntas, datos y fenómenos.',
                'questions' => [
                    ['id' => 5, 'text' => 'Me gusta buscar patrones en datos o situaciones complejas.'],
                    ['id' => 6, 'text' => 'Disfruto plantear hipótesis y comprobarlas con evidencia.'],
                    ['id' => 7, 'text' => 'Resolver problemas de lógica o matemáticas me resulta estimulante.'],
                    ['id' => 8, 'text' => 'Suelo preguntarme cómo funcionan las cosas y busco explicaciones.'],
                ],
            ],
            'A' => [
                'label' => 'Artístico',
                'description' => 'Imaginar alternativas y expresarlas con originalidad.',
                'questions' => [
                    ['id' => 9, 'text' => 'Me interesa diseñar experiencias, objetos o contenidos visuales.'],
                    ['id' => 10, 'text' => 'Disfruto expresar ideas de formas originales.'],
                    ['id' => 11, 'text' => 'Me atraen los proyectos abiertos donde puedo proponer mi propio enfoque.'],
                    ['id' => 12, 'text' => 'Me gusta combinar creatividad y tecnología para crear algo nuevo.'],
                ],
            ],
            'S' => [
                'label' => 'Social',
                'description' => 'Acompañar, enseñar y construir con otras personas.',
                'questions' => [
                    ['id' => 13, 'text' => 'Disfruto explicar un tema para que otras personas lo comprendan.'],
                    ['id' => 14, 'text' => 'Me motiva colaborar en soluciones para mi comunidad.'],
                    ['id' => 15, 'text' => 'Me interesa escuchar y comprender diferentes perspectivas.'],
                    ['id' => 16, 'text' => 'Preferiría que mi trabajo tuviera un impacto directo en la vida de alguien.'],
                ],
            ],
            'E' => [
                'label' => 'Emprendedor',
                'description' => 'Impulsar ideas, comunicar y liderar iniciativas.',
                'questions' => [
                    ['id' => 17, 'text' => 'Me entusiasma coordinar un equipo para alcanzar una meta.'],
                    ['id' => 18, 'text' => 'Disfruto presentar y defender una idea ante otras personas.'],
                    ['id' => 19, 'text' => 'Me gustaría poner en marcha un proyecto propio.'],
                    ['id' => 20, 'text' => 'Me siento cómoda tomando decisiones cuando hay varias opciones.'],
                ],
            ],
            'C' => [
                'label' => 'Convencional',
                'description' => 'Organizar información y trabajar con precisión.',
                'questions' => [
                    ['id' => 21, 'text' => 'Me gusta ordenar información para que sea fácil de consultar.'],
                    ['id' => 22, 'text' => 'Disfruto revisar detalles y encontrar inconsistencias.'],
                    ['id' => 23, 'text' => 'Me siento a gusto siguiendo un proceso claro paso a paso.'],
                    ['id' => 24, 'text' => 'Me interesa usar hojas de cálculo, registros o bases de datos.'],
                ],
            ],
        ];
    }

    /**
     * @param  array<int|string, int|string>  $answers
     * @return array<string, int>
     */
    public function score(array $answers): array
    {
        $scores = [];

        foreach ($this->questionGroups() as $dimension => $group) {
            $total = 0;

            foreach ($group['questions'] as $question) {
                $total += (int) $answers[$question['id']];
            }

            $scores[$dimension] = (int) round((($total - 4) / 16) * 100);
        }

        return $scores;
    }

    /**
     * @param  array<string, int>  $scores
     * @return array{code: string, dimensions: array<int, string>}
     */
    public function profile(array $scores): array
    {
        $order = array_keys($this->questionGroups());
        $dimensions = $order;

        usort($dimensions, static function (string $first, string $second) use ($scores, $order): int {
            return ($scores[$second] <=> $scores[$first])
                ?: (array_search($first, $order, true) <=> array_search($second, $order, true));
        });

        return ['code' => implode('', array_slice($dimensions, 0, 3)), 'dimensions' => $dimensions];
    }

    public function profileLabel(string $code): string
    {
        $labels = collect($this->questionGroups())
            ->mapWithKeys(static fn (array $group, string $dimension): array => [$dimension => $group['label']]);

        return collect(str_split($code))
            ->map(static fn (string $dimension): string => $labels[$dimension] ?? 'Dimensión no identificada')
            ->implode(' · ');
    }

    /**
     * @param  array<string, int>  $scores
     * @return array<int, array{title: string, code: string, fit: int, description: string}>
     */
    public function recommendations(array $scores): array
    {
        $careers = [
            ['title' => 'Ingeniería de sistemas', 'slug' => 'ingenieria_sistemas', 'code' => 'IRC', 'description' => 'Diseñar software, plataformas y soluciones digitales para necesidades reales.'],
            ['title' => 'Ingeniería mecatrónica', 'slug' => 'ingenieria_mecatronica', 'code' => 'RIC', 'description' => 'Integrar mecánica, electrónica y programación para crear sistemas automatizados.'],
            ['title' => 'Ciencia de datos', 'slug' => 'ciencia_datos', 'code' => 'ICR', 'description' => 'Encontrar patrones y convertir datos en decisiones comprensibles.'],
            ['title' => 'Ingeniería ambiental', 'slug' => 'ingenieria_ambiental', 'code' => 'RIS', 'description' => 'Aplicar ciencia y tecnología al cuidado de ecosistemas y comunidades.'],
            ['title' => 'Matemáticas aplicadas', 'slug' => 'matematicas_aplicadas', 'code' => 'ICR', 'description' => 'Modelar problemas y desarrollar métodos para resolverlos.'],
            ['title' => 'Diseño de experiencia digital', 'slug' => 'diseno_experiencia_digital', 'code' => 'AIC', 'description' => 'Crear productos digitales útiles combinando investigación y diseño.'],
            ['title' => 'Arquitectura', 'slug' => 'arquitectura', 'code' => 'AIR', 'description' => 'Proyectar espacios funcionales mediante pensamiento visual y técnico.'],
            ['title' => 'Educación en ciencias', 'slug' => 'educacion_ciencias', 'code' => 'SIR', 'description' => 'Acercar ideas científicas a otras personas a través de experiencias de aprendizaje.'],
            ['title' => 'Emprendimiento tecnológico', 'slug' => 'emprendimiento_tecnologico', 'code' => 'EIR', 'description' => 'Convertir una oportunidad en un proyecto tecnológico sostenible.'],
        ];

        foreach ($careers as &$career) {
            $career['fit'] = (int) round(
                ($scores[$career['code'][0]] * 0.5)
                + ($scores[$career['code'][1]] * 0.3)
                + ($scores[$career['code'][2]] * 0.2)
            );
        }
        unset($career);

        usort($careers, static fn (array $first, array $second): int => $second['fit'] <=> $first['fit']);

        return array_slice($careers, 0, 4);
    }
}
