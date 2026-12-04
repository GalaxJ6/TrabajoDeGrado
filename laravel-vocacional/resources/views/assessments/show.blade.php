@extends('layouts.app')

@section('title', 'Mi perfil RIASEC')

@section('content')
<main class="results-page">
    <header class="results-heading">
        <div><span class="section-kicker">TU INFORME VOCACIONAL · {{ $assessment->completed_at->translatedFormat('d M Y') }}</span><h1>{{ $profileLabel }} <span>Tu combinación principal</span></h1><p>Una lectura de tus intereses para abrir nuevas posibilidades académicas.</p><p class="career-interest-note">Te interesa explorar: <strong>{{ $careerInterest }}</strong></p></div>
        <a class="button button-light" href="{{ route('assessments.create') }}">Repetir el test <span aria-hidden="true">↗</span></a>
    </header>

    <section class="results-grid">
        <div class="results-dimensions">
            <div class="results-section-heading"><div><span class="section-kicker">LAS SEIS DIMENSIONES</span><h2>Tu mapa de intereses</h2></div><span class="results-scale">0–100</span></div>
            @foreach ($dimensionLabels as $code => $label)
                <div class="dimension-score"><div class="dimension-score-label"><span><b>{{ $code }}</b>{{ $label }}</span><strong>{{ $assessment->riasec_scores[$code] }}</strong></div><div class="score-track"><i style="width: {{ $assessment->riasec_scores[$code] }}%"></i></div></div>
            @endforeach
            <p class="results-caption">Los tres caracteres del código resumen tus dimensiones más altas. Los empates se mantienen en el orden RIASEC.</p>
        </div>

        <section class="career-results" aria-labelledby="career-title">
            <div class="results-section-heading"><div><span class="section-kicker">RUTAS PARA EXPLORAR</span><h2 id="career-title">Carreras relacionadas</h2></div><span class="career-count">{{ count($recommendations) }} opciones</span></div>
            <p class="results-caption">Laravel ordena estas opciones con reglas transparentes; no son la salida de un único modelo predictivo. Cada puntaje muestra los componentes usados para calcular la afinidad orientativa.</p>
            <div class="career-list">
                @foreach ($recommendations as $index => $career)
                    <article class="career-item">
                        <span class="career-rank">0{{ $index + 1 }}</span>
                        <div class="career-copy"><h3>{{ $career['title'] }}</h3><p>{{ $career['description'] }}</p><span class="career-code">Perfil de referencia {{ $career['code'] }}</span></div>
                        <div class="career-fit">
                            <strong>{{ $career['fit'] }}%</strong>
                            <small>Afinidad orientativa</small>
                            @if ($career['academic_fit'] !== null)
                                <small>RIASEC {{ $career['riasec_fit'] }} (36 %) · Preferencias STEM {{ $career['stem_fit'] }} (44 %) · Académico {{ $career['academic_fit'] }} (20 %)</small>
                            @else
                                <small>RIASEC {{ $career['riasec_fit'] }} (45 %) · Preferencias STEM {{ $career['stem_fit'] }} (55 %)</small>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </section>

    @if ($hasStemInterestAnswers)
        <section class="results-dimensions" aria-labelledby="stem-results-title">
            <div class="results-section-heading"><div><span class="section-kicker">PREFERENCIAS DE ACTIVIDAD</span><h2 id="stem-results-title">Tus áreas STEM de interés</h2></div><span class="results-scale">0–100</span></div>
            @foreach ($stemInterestGroups as $area => $group)
                <div class="dimension-score">
                    <div class="dimension-score-label"><span><b>+</b>{{ $group['label'] }}</span><strong>{{ $stemInterestScores[$area] }}</strong></div>
                    <div class="score-track"><i style="width: {{ $stemInterestScores[$area] }}%"></i></div>
                </div>
            @endforeach
            <p class="results-caption">Estos puntajes reflejan cuánto te atraen las actividades descritas; no miden habilidades ni rendimiento académico.</p>
        </section>
    @endif

    @if ($assessment->riasec_prediction)
        <section class="results-benchmark">
            <div>
                <span class="section-kicker">CLASIFICACIÓN EXPERIMENTAL · {{ $assessment->riasec_prediction['model'] }}</span>
                <h2>Afinidad STEM estimada</h2>
                <p>Este clasificador separado se entrenó con las 48 respuestas individuales de OpenPsychometrics y etiquetas proxy inferidas del campo libre de carrera (major). No predice puntajes Saber 11 ni cambia el orden de las carreras recomendadas. Su score no está calibrado ni validado para Colombia y no determina qué carrera puedes elegir.</p>
            </div>
            <div class="benchmark-values">
                <div><span>Clase estimada</span><strong>{{ $assessment->riasec_prediction['label'] }}</strong></div>
                <div><span>Score proxy STEM (no calibrado)</span><strong>{{ number_format($assessment->riasec_prediction['stem_probability'] * 100, 1) }}<small> %</small></strong></div>
            </div>
        </section>
    @endif

    @if ($assessment->academic_predictions)
        <section class="results-benchmark">
            <div><span class="section-kicker">REGRESIÓN EXPERIMENTAL · RANDOM FOREST</span><h2>Puntajes Saber 11 estimados</h2><p>Este modelo se entrenó por separado con microdatos históricos ICFES para estimar seis puntajes a partir del periodo y el contexto escolar; no clasifica perfiles vocacionales ni afinidad STEM. No son resultados oficiales ni predicen admisión o éxito académico.</p></div>
            <div class="benchmark-values">
                @foreach (['mathematics' => 'Matemáticas', 'natural_sciences' => 'Ciencias naturales', 'global' => 'Puntaje global', 'english' => 'Inglés', 'critical_reading' => 'Lectura crítica', 'social_studies' => 'Sociales y ciudadanas'] as $subject => $label)
                    <div><span>{{ $label }} · estimado</span><strong>{{ $assessment->academic_predictions[$subject] }}<small> / {{ $subject === 'global' ? '500' : '100' }}</small></strong></div>
                    @if (isset($assessment->academic_scores[$subject]))
                        <div><span>{{ $label }} · ingresado</span><strong>{{ $assessment->academic_scores[$subject] }}<small> / 100</small></strong></div>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    @if ($benchmark)
        <section class="results-benchmark">
            <div><span class="section-kicker">REFERENCIA ICFES</span><h2>Contexto académico</h2><p>{{ number_format($benchmark['records']) }} registros anónimos del archivo {{ $benchmark['source'] }}.</p></div>
            <div class="benchmark-values">
                <div><span>Promedio matemáticas</span><strong>{{ $benchmark['overall']['mathematics'] }}<small> / 100</small></strong></div>
                <div><span>Promedio ciencias naturales</span><strong>{{ $benchmark['overall']['natural_sciences'] }}<small> / 100</small></strong></div>
                @if ($assessment->academic_scores)
                    <div><span>Tu puntaje matemáticas</span><strong>{{ $assessment->academic_scores['mathematics'] ?? '—' }}<small> / 100</small></strong></div>
                    <div><span>Tu puntaje ciencias naturales</span><strong>{{ $assessment->academic_scores['natural_sciences'] ?? '—' }}<small> / 100</small></strong></div>
                @endif
            </div>
        </section>
    @endif

    <aside class="orientation-note">
        <strong>Cómo se construye esta orientación</strong>
        <p>El perfil RIASEC se calcula con la clave de tus respuestas y las preferencias STEM reflejan las actividades que elegiste; no son predicciones de los modelos. El modelo Random Forest estima puntajes Saber 11 con datos históricos ICFES y el clasificador RIASEC estima por separado una etiqueta STEM proxy con datos de OpenPsychometrics. Esas fuentes no contienen a las mismas personas, así que los modelos no se entrenaron como un sistema conjunto.</p>
        <p>Laravel combina el perfil RIASEC, tus preferencias STEM y el componente académico disponible para ordenar carreras con las ponderaciones indicadas en cada opción. Si ingresaste puntajes oficiales de Matemáticas o Ciencias, sustituyen las estimaciones correspondientes. Esta lectura es orientativa, no un diagnóstico: el cuestionario en español no está validado psicométricamente para Colombia, no predice admisión ni éxito profesional y ningún puntaje limita las carreras que puedes elegir.</p>
    </aside>
</main>
@endsection