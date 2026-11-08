<?php

namespace App\Services;

class VocationalRecommendationService
{
    public const QUESTIONNAIRE_VERSION = 'openpsych-riasec-48-v1';

    /** @return array<string, string> */
    public function careerChoices(): array
    {
        return [
            'biologia_microbiologia' => 'Biología, microbiología y afines',
            'fisica' => 'Física',
            'geologia_ciencias_naturales' => 'Geología y otros programas de ciencias naturales',
            'ingenieria_administrativa' => 'Ingeniería administrativa y afines',
            'ingenieria_agricola_forestal' => 'Ingeniería agrícola, forestal y afines',
            'ingenieria_agroindustrial_alimentos' => 'Ingeniería agroindustrial, alimentos y afines',
            'ingenieria_agronomica_pecuaria' => 'Ingeniería agronómica, pecuaria y afines',
            'ingenieria_ambiental_sanitaria' => 'Ingeniería ambiental, sanitaria y afines',
            'ingenieria_biomedica' => 'Ingeniería biomédica y afines',
            'ingenieria_civil' => 'Ingeniería civil y afines',
            'ingenieria_minas_metalurgia' => 'Ingeniería de minas, metalurgia y afines',
            'ingenieria_sistemas' => 'Ingeniería de sistemas, telemática y afines',
            'ingenieria_electrica' => 'Ingeniería eléctrica y afines',
            'ingenieria_electronica_telecomunicaciones' => 'Ingeniería electrónica, telecomunicaciones y afines',
            'ingenieria_industrial' => 'Ingeniería industrial y afines',
            'ingenieria_mecanica' => 'Ingeniería mecánica y afines',
            'ingenieria_quimica' => 'Ingeniería química y afines',
            'matematicas_estadistica' => 'Matemáticas, estadística y afines',
            'otras_ingenierias' => 'Otras ingenierías',
            'quimica' => 'Química y afines',
        ];
    }

    /** @return array<string, string> */
    public function careerLabels(): array
    {
        $legacyChoices = [
            'ingenieria_mecatronica' => 'Ingeniería mecatrónica',
            'ciencia_datos' => 'Ciencia de datos',
            'ingenieria_ambiental' => 'Ingeniería ambiental',
            'matematicas_aplicadas' => 'Matemáticas aplicadas',
            'diseno_experiencia_digital' => 'Diseño de experiencia digital',
            'arquitectura' => 'Arquitectura',
            'educacion_ciencias' => 'Educación en ciencias',
            'emprendimiento_tecnologico' => 'Emprendimiento tecnológico',
        ];

        return $this->careerChoices() + $legacyChoices;
    }

    public function careerInterestLabel(?string $slug): string
    {
        return $slug !== null
            ? ($this->careerLabels()[$slug] ?? 'Sin especificar')
            : 'Sin especificar';
    }

    /**
     * @return array<string, array{label: string, description: string, questions: array<int, array{id: int, text: string}>}>
     */
    public function questionGroups(): array
    {
        return [
            'R' => [
                'label' => 'Realista',
                'description' => 'Trabajar con objetos, herramientas y tareas prácticas.',
                'questions' => [
                    ['id' => 1, 'text' => 'Probar la calidad de piezas antes de su envío.'],
                    ['id' => 2, 'text' => 'Colocar ladrillos o baldosas.'],
                    ['id' => 3, 'text' => 'Trabajar en una plataforma petrolera marina.'],
                    ['id' => 4, 'text' => 'Ensamblar componentes electrónicos.'],
                    ['id' => 5, 'text' => 'Operar una máquina rectificadora en una fábrica.'],
                    ['id' => 6, 'text' => 'Reparar un grifo dañado.'],
                    ['id' => 7, 'text' => 'Ensamblar productos en una fábrica.'],
                    ['id' => 8, 'text' => 'Instalar pisos en viviendas.'],
                ],
            ],
            'I' => [
                'label' => 'Investigador',
                'description' => 'Estudiar fenómenos, investigar y comprender cómo funcionan.',
                'questions' => [
                    ['id' => 9, 'text' => 'Estudiar la estructura del cuerpo humano.'],
                    ['id' => 10, 'text' => 'Estudiar el comportamiento de los animales.'],
                    ['id' => 11, 'text' => 'Investigar plantas o animales.'],
                    ['id' => 12, 'text' => 'Desarrollar un nuevo tratamiento o procedimiento médico.'],
                    ['id' => 13, 'text' => 'Realizar investigaciones biológicas.'],
                    ['id' => 14, 'text' => 'Estudiar ballenas y otros tipos de vida marina.'],
                    ['id' => 15, 'text' => 'Trabajar en un laboratorio de biología.'],
                    ['id' => 16, 'text' => 'Elaborar un mapa del fondo del océano.'],
                ],
            ],
            'A' => [
                'label' => 'Artístico',
                'description' => 'Crear, interpretar y expresar ideas de forma artística.',
                'questions' => [
                    ['id' => 17, 'text' => 'Dirigir un coro musical.'],
                    ['id' => 18, 'text' => 'Dirigir una obra de teatro.'],
                    ['id' => 19, 'text' => 'Diseñar obras artísticas para revistas.'],
                    ['id' => 20, 'text' => 'Escribir una canción.'],
                    ['id' => 21, 'text' => 'Escribir libros u obras de teatro.'],
                    ['id' => 22, 'text' => 'Tocar un instrumento musical.'],
                    ['id' => 23, 'text' => 'Realizar acrobacias para una película o programa de televisión.'],
                    ['id' => 24, 'text' => 'Diseñar escenografías para obras de teatro.'],
                ],
            ],
            'S' => [
                'label' => 'Social',
                'description' => 'Orientar, enseñar y ayudar a otras personas.',
                'questions' => [
                    ['id' => 25, 'text' => 'Brindar orientación profesional a otras personas.'],
                    ['id' => 26, 'text' => 'Hacer voluntariado en una organización sin ánimo de lucro.'],
                    ['id' => 27, 'text' => 'Ayudar a personas con problemas de consumo de drogas o alcohol.'],
                    ['id' => 28, 'text' => 'Enseñar a alguien una rutina de ejercicios.'],
                    ['id' => 29, 'text' => 'Ayudar a otras personas con problemas familiares.'],
                    ['id' => 30, 'text' => 'Supervisar las actividades de niñas y niños en un campamento.'],
                    ['id' => 31, 'text' => 'Enseñar a niñas y niños a leer.'],
                    ['id' => 32, 'text' => 'Ayudar a personas mayores con sus actividades diarias.'],
                ],
            ],
            'E' => [
                'label' => 'Emprendedor',
                'description' => 'Persuadir, vender, dirigir y emprender iniciativas.',
                'questions' => [
                    ['id' => 33, 'text' => 'Vender franquicias de restaurantes a otras personas.'],
                    ['id' => 34, 'text' => 'Vender productos en una tienda por departamentos.'],
                    ['id' => 35, 'text' => 'Administrar las operaciones de un hotel.'],
                    ['id' => 36, 'text' => 'Administrar un salón de belleza o una barbería.'],
                    ['id' => 37, 'text' => 'Dirigir un área dentro de una empresa grande.'],
                    ['id' => 38, 'text' => 'Administrar una tienda de ropa.'],
                    ['id' => 39, 'text' => 'Vender viviendas.'],
                    ['id' => 40, 'text' => 'Administrar una juguetería.'],
                ],
            ],
            'C' => [
                'label' => 'Convencional',
                'description' => 'Organizar información, registros y operaciones con precisión.',
                'questions' => [
                    ['id' => 41, 'text' => 'Generar los comprobantes mensuales de nómina de una oficina.'],
                    ['id' => 42, 'text' => 'Inventariar suministros usando un computador portátil.'],
                    ['id' => 43, 'text' => 'Usar un programa para generar facturas de clientes.'],
                    ['id' => 44, 'text' => 'Mantener los registros del personal de una empresa.'],
                    ['id' => 45, 'text' => 'Calcular y registrar datos estadísticos y numéricos.'],
                    ['id' => 46, 'text' => 'Operar una calculadora.'],
                    ['id' => 47, 'text' => 'Gestionar transacciones bancarias de clientes.'],
                    ['id' => 48, 'text' => 'Mantener registros de envíos y recibos.'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, description: string, questions: array<int, array{id: int, text: string}>}>
     */
    public function stemInterestGroups(): array
    {
        return [
            'biological_sciences' => [
                'label' => 'Ciencias biológicas',
                'description' => 'Organismos, microorganismos y procesos de la vida.',
                'questions' => [
                    ['id' => 49, 'text' => 'Me interesa observar organismos y comprender cómo viven e interactúan.'],
                    ['id' => 50, 'text' => 'Disfrutaría analizar muestras biológicas con instrumentos de laboratorio.'],
                    ['id' => 51, 'text' => 'Me gustaría investigar cómo cambian los seres vivos ante distintas condiciones.'],
                ],
            ],
            'physical_mathematical_sciences' => [
                'label' => 'Física y matemáticas',
                'description' => 'Fenómenos naturales, modelos y razonamiento cuantitativo.',
                'questions' => [
                    ['id' => 52, 'text' => 'Me interesa explicar fenómenos naturales mediante principios físicos.'],
                    ['id' => 53, 'text' => 'Disfruto construir modelos matemáticos para representar situaciones reales.'],
                    ['id' => 54, 'text' => 'Me gustaría analizar datos numéricos para identificar relaciones y patrones.'],
                ],
            ],
            'earth_sciences' => [
                'label' => 'Ciencias de la Tierra',
                'description' => 'Geología, territorio, recursos y dinámicas terrestres.',
                'questions' => [
                    ['id' => 55, 'text' => 'Me gustaría estudiar rocas, suelos y la historia de un territorio.'],
                    ['id' => 56, 'text' => 'Disfrutaría recoger información en campo para comprender cambios del paisaje.'],
                    ['id' => 57, 'text' => 'Me interesa analizar mapas y datos para localizar recursos o riesgos naturales.'],
                ],
            ],
            'organization_operations' => [
                'label' => 'Organización y operaciones',
                'description' => 'Gestión, productividad y mejora de procesos.',
                'questions' => [
                    ['id' => 58, 'text' => 'Me interesa encontrar formas de organizar mejor el trabajo de un equipo.'],
                    ['id' => 59, 'text' => 'Disfrutaría medir el desempeño de un proceso y proponer mejoras.'],
                    ['id' => 60, 'text' => 'Me gustaría planear cómo usar tiempo, materiales y presupuesto para lograr una meta.'],
                ],
            ],
            'agriculture_food' => [
                'label' => 'Agricultura y alimentos',
                'description' => 'Cultivos, producción agropecuaria y transformación de alimentos.',
                'questions' => [
                    ['id' => 61, 'text' => 'Me interesa mejorar el cultivo de plantas o la producción pecuaria.'],
                    ['id' => 62, 'text' => 'Disfrutaría probar métodos para producir alimentos de forma eficiente y sostenible.'],
                    ['id' => 63, 'text' => 'Me gustaría estudiar cómo transformar y conservar materias primas agrícolas.'],
                ],
            ],
            'environment_sanitation' => [
                'label' => 'Ambiente y saneamiento',
                'description' => 'Protección ambiental, agua, residuos y salud del entorno.',
                'questions' => [
                    ['id' => 64, 'text' => 'Me interesa evaluar cómo las actividades humanas afectan los ecosistemas.'],
                    ['id' => 65, 'text' => 'Disfrutaría diseñar soluciones para el tratamiento de agua o residuos.'],
                    ['id' => 66, 'text' => 'Me gustaría monitorear la calidad del aire, el agua o el suelo.'],
                ],
            ],
            'biomedical_health' => [
                'label' => 'Salud y tecnología biomédica',
                'description' => 'Tecnología aplicada a la salud y al cuidado de las personas.',
                'questions' => [
                    ['id' => 67, 'text' => 'Me interesa crear o mejorar dispositivos usados en el cuidado de la salud.'],
                    ['id' => 68, 'text' => 'Disfrutaría combinar conocimientos de ingeniería y biología para resolver necesidades médicas.'],
                    ['id' => 69, 'text' => 'Me gustaría probar si una tecnología médica funciona de forma segura y confiable.'],
                ],
            ],
            'infrastructure_mechanical' => [
                'label' => 'Infraestructura y sistemas mecánicos',
                'description' => 'Diseño, construcción y funcionamiento de estructuras y máquinas.',
                'questions' => [
                    ['id' => 70, 'text' => 'Me interesa diseñar o construir estructuras, vías o sistemas físicos.'],
                    ['id' => 71, 'text' => 'Disfrutaría comprender cómo se mueven las piezas y cómo funcionan las máquinas.'],
                    ['id' => 72, 'text' => 'Me gustaría probar materiales o diseños para comprobar su resistencia y funcionamiento.'],
                ],
            ],
            'computing_data' => [
                'label' => 'Computación y datos',
                'description' => 'Programación, sistemas de información y análisis de datos.',
                'questions' => [
                    ['id' => 73, 'text' => 'Me interesa escribir instrucciones para que un computador resuelva tareas.'],
                    ['id' => 74, 'text' => 'Disfrutaría diseñar o mantener sistemas que conectan personas e información.'],
                    ['id' => 75, 'text' => 'Me gustaría convertir grandes conjuntos de datos en información útil.'],
                ],
            ],
            'electrical_electronics' => [
                'label' => 'Electricidad, electrónica y telecomunicaciones',
                'description' => 'Circuitos, energía, señales y comunicaciones.',
                'questions' => [
                    ['id' => 76, 'text' => 'Me interesa comprender cómo se genera y distribuye la energía eléctrica.'],
                    ['id' => 77, 'text' => 'Disfrutaría diseñar o probar circuitos y componentes electrónicos.'],
                    ['id' => 78, 'text' => 'Me gustaría estudiar cómo se transmiten señales e información a distancia.'],
                ],
            ],
            'chemical_processes' => [
                'label' => 'Química y procesos de materiales',
                'description' => 'Sustancias, reacciones, materiales y procesos de transformación.',
                'questions' => [
                    ['id' => 79, 'text' => 'Me interesa investigar las propiedades y transformaciones de las sustancias.'],
                    ['id' => 80, 'text' => 'Disfrutaría diseñar procesos para transformar materias primas en productos útiles.'],
                    ['id' => 81, 'text' => 'Me gustaría probar materiales y analizar cómo se comportan en distintas condiciones.'],
                ],
            ],
        ];
    }

    /** @return array<int, int> */
    public function questionIds(): array
    {
        return collect($this->questionGroups())
            ->concat($this->stemInterestGroups())
            ->flatMap(static fn (array $group): array => array_column($group['questions'], 'id'))
            ->all();
    }

    public function questionCount(): int
    {
        return count($this->questionIds());
    }

    /**
     * @return array<int, string>
     */
    public function questionLabelsForVersion(?string $version): array
    {
        if ($version === self::QUESTIONNAIRE_VERSION) {
            return collect($this->questionGroups())
                ->concat($this->stemInterestGroups())
                ->flatMap(static fn (array $group): array => $group['questions'])
                ->mapWithKeys(static fn (array $question): array => [$question['id'] => $question['text']])
                ->all();
        }

        $legacyLabels = [
            1 => 'Me interesa armar o reparar objetos y dispositivos.',
            2 => 'Disfruto crear prototipos para resolver problemas concretos.',
            3 => 'Me gustaría aprender a usar herramientas o equipos técnicos.',
            4 => 'Prefiero experimentar con materiales antes que solo leer sobre ellos.',
            5 => 'Me gusta buscar patrones en datos o situaciones complejas.',
            6 => 'Disfruto plantear hipótesis y comprobarlas con evidencia.',
            7 => 'Resolver problemas de lógica o matemáticas me resulta estimulante.',
            8 => 'Suelo preguntarme cómo funcionan las cosas y busco explicaciones.',
            9 => 'Me interesa diseñar experiencias, objetos o contenidos visuales.',
            10 => 'Disfruto expresar ideas de formas originales.',
            11 => 'Me atraen los proyectos abiertos donde puedo proponer mi propio enfoque.',
            12 => 'Me gusta combinar creatividad y tecnología para crear algo nuevo.',
            13 => 'Disfruto explicar un tema para que otras personas lo comprendan.',
            14 => 'Me motiva colaborar en soluciones para mi comunidad.',
            15 => 'Me interesa escuchar y comprender diferentes perspectivas.',
            16 => 'Preferiría que mi trabajo tuviera un impacto directo en la vida de alguien.',
            17 => 'Me entusiasma coordinar un equipo para alcanzar una meta.',
            18 => 'Disfruto presentar y defender una idea ante otras personas.',
            19 => 'Me gustaría poner en marcha un proyecto propio.',
            20 => 'Me siento cómoda tomando decisiones cuando hay varias opciones.',
            21 => 'Me gusta ordenar información para que sea fácil de consultar.',
            22 => 'Disfruto revisar detalles y encontrar inconsistencias.',
            23 => 'Me siento a gusto siguiendo un proceso claro paso a paso.',
            24 => 'Me interesa usar hojas de cálculo, registros o bases de datos.',
        ];
        $legacyLabels += collect($this->stemInterestGroups())
            ->flatMap(static fn (array $group): array => $group['questions'])
            ->mapWithKeys(static fn (array $question): array => [$question['id'] - 24 => $question['text']])
            ->all();

        return $legacyLabels;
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

            $questionCount = count($group['questions']);
            $scores[$dimension] = (int) round((($total - $questionCount) / ($questionCount * 4)) * 100);
        }

        return $scores;
    }

    /**
     * @param  array<int|string, int|string>  $answers
     * @return array<string, int>
     */
    public function stemInterestScores(array $answers): array
    {
        $scores = [];
        $legacyStemAnswers = ! isset($answers[81]) && isset($answers[25]);

        foreach ($this->stemInterestGroups() as $area => $group) {
            $total = 0;
            $answered = 0;

            foreach ($group['questions'] as $question) {
                $questionId = $legacyStemAnswers ? $question['id'] - 24 : $question['id'];
                if (! isset($answers[$questionId])) {
                    continue;
                }

                $total += (int) $answers[$questionId];
                $answered++;
            }

            $scores[$area] = $answered === count($group['questions'])
                ? (int) round((($total - $answered) / ($answered * 4)) * 100)
                : 50;
        }

        return $scores;
    }

    /**
     * @param  array<int|string, int|string>  $answers
     */
    public function hasStemInterestAnswers(array $answers): bool
    {
        $legacyStemAnswers = ! isset($answers[81]) && isset($answers[25]);
        $questionIds = collect($this->stemInterestGroups())
            ->flatMap(static fn (array $group): array => array_column($group['questions'], 'id'));

        return $questionIds->every(static function (int $questionId) use ($answers, $legacyStemAnswers): bool {
            return isset($answers[$legacyStemAnswers ? $questionId - 24 : $questionId]);
        });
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
     * @param  array<string, int|float>|null  $academicScores
     * @return array<int, array{title: string, code: string, fit: int, description: string, riasec_fit: int, stem_fit: int, academic_fit: int|null}>
     */
    public function recommendations(array $scores, array $answers = [], ?array $academicScores = null): array
    {
        $careers = [
            ['title' => 'Biología, microbiología y afines', 'slug' => 'biologia_microbiologia', 'code' => 'ICR', 'areas' => ['biological_sciences'], 'description' => 'Investigar organismos, microorganismos y procesos biológicos en campo o laboratorio.'],
            ['title' => 'Física', 'slug' => 'fisica', 'code' => 'IRC', 'areas' => ['physical_mathematical_sciences'], 'description' => 'Explicar fenómenos naturales con experimentos, modelos y herramientas matemáticas.'],
            ['title' => 'Geología y otros programas de ciencias naturales', 'slug' => 'geologia_ciencias_naturales', 'code' => 'IRC', 'areas' => ['earth_sciences'], 'description' => 'Estudiar la Tierra, sus materiales, recursos y transformaciones.'],
            ['title' => 'Ingeniería administrativa y afines', 'slug' => 'ingenieria_administrativa', 'code' => 'ECR', 'areas' => ['organization_operations'], 'description' => 'Planear y mejorar la gestión, los recursos y las operaciones de organizaciones.'],
            ['title' => 'Ingeniería agrícola, forestal y afines', 'slug' => 'ingenieria_agricola_forestal', 'code' => 'RIC', 'areas' => ['agriculture_food', 'earth_sciences'], 'description' => 'Aplicar ingeniería a sistemas agrícolas, forestales y al manejo sostenible del territorio.'],
            ['title' => 'Ingeniería agroindustrial, alimentos y afines', 'slug' => 'ingenieria_agroindustrial_alimentos', 'code' => 'IRC', 'areas' => ['agriculture_food', 'chemical_processes'], 'description' => 'Diseñar y mejorar procesos para transformar, conservar y distribuir alimentos.'],
            ['title' => 'Ingeniería agronómica, pecuaria y afines', 'slug' => 'ingenieria_agronomica_pecuaria', 'code' => 'RIC', 'areas' => ['agriculture_food', 'earth_sciences'], 'description' => 'Mejorar sistemas de cultivos y producción pecuaria usando ciencia y tecnología.'],
            ['title' => 'Ingeniería ambiental, sanitaria y afines', 'slug' => 'ingenieria_ambiental_sanitaria', 'code' => 'IRS', 'areas' => ['environment_sanitation'], 'description' => 'Desarrollar soluciones para el ambiente, el agua, los residuos y el saneamiento.'],
            ['title' => 'Ingeniería biomédica y afines', 'slug' => 'ingenieria_biomedica', 'code' => 'IRC', 'areas' => ['biomedical_health', 'biological_sciences'], 'description' => 'Diseñar y evaluar tecnologías para apoyar la salud y la atención médica.'],
            ['title' => 'Ingeniería civil y afines', 'slug' => 'ingenieria_civil', 'code' => 'RIC', 'areas' => ['infrastructure_mechanical'], 'description' => 'Planear y construir infraestructura, estructuras y sistemas para las comunidades.'],
            ['title' => 'Ingeniería de minas, metalurgia y afines', 'slug' => 'ingenieria_minas_metalurgia', 'code' => 'RIC', 'areas' => ['earth_sciences', 'chemical_processes'], 'description' => 'Estudiar y desarrollar la extracción y transformación responsable de recursos y materiales.'],
            ['title' => 'Ingeniería de sistemas, telemática y afines', 'slug' => 'ingenieria_sistemas', 'code' => 'IRC', 'areas' => ['computing_data'], 'description' => 'Diseñar software, plataformas, redes y soluciones digitales para necesidades reales.'],
            ['title' => 'Ingeniería eléctrica y afines', 'slug' => 'ingenieria_electrica', 'code' => 'RIC', 'areas' => ['electrical_electronics'], 'description' => 'Diseñar y analizar sistemas de generación, distribución y uso de energía eléctrica.'],
            ['title' => 'Ingeniería electrónica, telecomunicaciones y afines', 'slug' => 'ingenieria_electronica_telecomunicaciones', 'code' => 'IRC', 'areas' => ['electrical_electronics', 'computing_data'], 'description' => 'Crear y mantener circuitos, dispositivos y sistemas de comunicación.'],
            ['title' => 'Ingeniería industrial y afines', 'slug' => 'ingenieria_industrial', 'code' => 'ECR', 'areas' => ['organization_operations'], 'description' => 'Analizar sistemas de producción y mejorar procesos, calidad y uso de recursos.'],
            ['title' => 'Ingeniería mecánica y afines', 'slug' => 'ingenieria_mecanica', 'code' => 'RIC', 'areas' => ['infrastructure_mechanical'], 'description' => 'Diseñar, analizar y mejorar máquinas, mecanismos y sistemas de energía.'],
            ['title' => 'Ingeniería química y afines', 'slug' => 'ingenieria_quimica', 'code' => 'IRC', 'areas' => ['chemical_processes'], 'description' => 'Diseñar procesos para transformar sustancias y materias primas de manera segura.'],
            ['title' => 'Matemáticas, estadística y afines', 'slug' => 'matematicas_estadistica', 'code' => 'ICR', 'areas' => ['physical_mathematical_sciences', 'computing_data'], 'description' => 'Desarrollar modelos y métodos para analizar datos y resolver problemas cuantitativos.'],
            ['title' => 'Otras ingenierías', 'slug' => 'otras_ingenierias', 'code' => 'RIC', 'areas' => [], 'description' => 'Explorar otras áreas de la ingeniería según tus intereses técnicos y de resolución de problemas.'],
            ['title' => 'Química y afines', 'slug' => 'quimica', 'code' => 'ICR', 'areas' => ['chemical_processes'], 'description' => 'Investigar las propiedades, composición y transformación de las sustancias.'],
        ];
        $academicSubjects = [
            'biologia_microbiologia' => ['natural_sciences'],
            'fisica' => ['mathematics', 'natural_sciences'],
            'geologia_ciencias_naturales' => ['mathematics', 'natural_sciences'],
            'ingenieria_administrativa' => ['mathematics'],
            'ingenieria_agricola_forestal' => ['mathematics', 'natural_sciences'],
            'ingenieria_agroindustrial_alimentos' => ['mathematics', 'natural_sciences'],
            'ingenieria_agronomica_pecuaria' => ['mathematics', 'natural_sciences'],
            'ingenieria_ambiental_sanitaria' => ['mathematics', 'natural_sciences'],
            'ingenieria_biomedica' => ['mathematics', 'natural_sciences'],
            'ingenieria_civil' => ['mathematics', 'natural_sciences'],
            'ingenieria_minas_metalurgia' => ['mathematics', 'natural_sciences'],
            'ingenieria_sistemas' => ['mathematics'],
            'ingenieria_electrica' => ['mathematics'],
            'ingenieria_electronica_telecomunicaciones' => ['mathematics'],
            'ingenieria_industrial' => ['mathematics'],
            'ingenieria_mecanica' => ['mathematics', 'natural_sciences'],
            'ingenieria_quimica' => ['mathematics', 'natural_sciences'],
            'matematicas_estadistica' => ['mathematics'],
            'otras_ingenierias' => ['mathematics'],
            'quimica' => ['mathematics', 'natural_sciences'],
        ];
        $stemScores = $this->stemInterestScores($answers);

        foreach ($careers as &$career) {
            $riasecFit = (int) round(
                ($scores[$career['code'][0]] * 0.5)
                + ($scores[$career['code'][1]] * 0.3)
                + ($scores[$career['code'][2]] * 0.2)
            );
            $areaScores = $career['areas'] === []
                ? array_values($stemScores)
                : array_map(static fn (string $area): int => $stemScores[$area], $career['areas']);
            $stemFit = (int) round(array_sum($areaScores) / count($areaScores));
            $relevantAcademicScores = array_filter(
                array_map(
                    static fn (string $subject): int|float|null => $academicScores[$subject] ?? null,
                    $academicSubjects[$career['slug']],
                ),
                static fn (int|float|null $score): bool => $score !== null,
            );
            $academicFit = $relevantAcademicScores === []
                ? null
                : (int) round(array_sum($relevantAcademicScores) / count($relevantAcademicScores));
            $career['riasec_fit'] = $riasecFit;
            $career['stem_fit'] = $stemFit;
            $career['academic_fit'] = $academicFit;
            $career['fit'] = $academicFit === null
                ? (int) round(($riasecFit * 0.45) + ($stemFit * 0.55))
                : (int) round(($riasecFit * 0.36) + ($stemFit * 0.44) + ($academicFit * 0.2));
            unset($career['slug'], $career['areas']);
        }
        unset($career);

        usort($careers, static fn (array $first, array $second): int => $second['fit'] <=> $first['fit']);

        return array_slice($careers, 0, 4);
    }
}
