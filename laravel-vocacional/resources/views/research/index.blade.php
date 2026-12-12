@extends('layouts.app')

@section('title', 'Datos recopilados')

@section('content')
<main class="research-page">
    <header class="research-heading">
        <div><span class="section-kicker">ANALÍTICA DEL PROYECTO · DATOS AGREGADOS</span><h1>Datos recopilados</h1><p>Explora tendencias sin consultar nombres, correos ni respuestas individuales.</p></div>
        <span class="research-lock">SOLO AGREGADOS</span>
    </header>

    <section class="research-counts" aria-label="Conteos de la recopilación">
        <article><span class="section-kicker">CUENTAS REGISTRADAS</span><strong>{{ number_format($registeredCount) }}</strong><small>Personas inscritas en el sistema</small></article>
        <article><span class="section-kicker">EVALUACIONES CON PERFIL</span><strong>{{ number_format($participantCount) }}</strong><small>Último perfil por cuenta; se actualiza con los filtros</small></article>
    </section>

    <form class="research-filters" action="{{ route('research.index') }}" method="GET">
        <div class="field-group"><label for="filter-gender">Género</label><select id="filter-gender" name="gender"><option value="">Todos</option><option value="mujer" @selected(($filters['gender'] ?? '') === 'mujer')>Mujer</option><option value="hombre" @selected(($filters['gender'] ?? '') === 'hombre')>Hombre</option><option value="prefiero_no_decir" @selected(($filters['gender'] ?? '') === 'prefiero_no_decir')>Prefiere no responder</option></select></div>
        <div class="field-group"><label for="filter-career">Carrera de interés</label><select id="filter-career" name="career"><option value="">Todas las carreras</option>@foreach ($careerChoices as $slug => $label)<option value="{{ $slug }}" @selected(($filters['career'] ?? '') === $slug)>{{ $label }}</option>@endforeach</select></div>
        <div class="research-filter-actions"><button class="button button-dark" type="submit">Aplicar filtros</button><a class="text-link" href="{{ route('research.index') }}">Limpiar</a></div>
    </form>

    <section class="research-tables">
        <article class="research-table-panel">
            <header><span class="section-kicker">ASPIRACIÓN VOCACIONAL</span><h2>Personas por carrera</h2></header>
            @if ($careerCounts->isEmpty())
                <p class="research-empty">Aún no hay evaluaciones para mostrar.</p>
            @else
                <div class="research-bars">
                    @foreach ($careerCounts as $career => $count)
                        <div class="research-bar-row">                        <span>{{ $careerLabels[$career] ?? $career }}</span><div class="research-bar-track"><i style="width: {{ ($count / max(1, $participantCount)) * 100 }}%"></i></div><strong>{{ $count }}</strong></div>
                    @endforeach
                </div>
            @endif
        </article>
        <article class="research-table-panel">
            <header><span class="section-kicker">PERFIL RIASEC</span><h2>Combinaciones registradas</h2></header>
            @if ($profileCounts->isEmpty())
                <p class="research-empty">Aún no hay evaluaciones para mostrar.</p>
            @else
                <div class="research-bars">
                    @foreach ($profileCounts as $profile => $count)
                        <div class="research-bar-row"><span>{{ $profile }}</span><div class="research-bar-track"><i style="width: {{ ($count / max(1, $participantCount)) * 100 }}%"></i></div><strong>{{ $count }}</strong></div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>

    <section class="research-table-panel research-gender-panel">
        <header><span class="section-kicker">COMPOSICIÓN DE LA MUESTRA</span><h2>Participantes por género</h2></header>
        @if ($genderCounts->isEmpty())
            <p class="research-empty">Aún no hay evaluaciones para mostrar.</p>
        @else
            <div class="research-gender-list">@foreach ($genderCounts as $gender => $count)<div><span>{{ ['mujer' => 'Mujer', 'hombre' => 'Hombre', 'prefiero_no_decir' => 'Prefiere no responder'][$gender] ?? 'Sin especificar' }}</span><strong>{{ $count }}</strong></div>@endforeach</div>
        @endif
    </section>

    <section class="research-table-panel research-gender-analysis">
        <header>
            <span class="section-kicker">FASE 4 · MUESTRA SIMULADA</span>
            <h2>Afinidad STEM por género</h2>
            <p>Comparación descriptiva de 32 perfiles simulados y su clasificación proxy STEM.</p>
        </header>
        @if ($genderAnalysis->isEmpty())
            <p class="research-empty">Aún no hay resultados para comparar.</p>
        @else
            <div class="research-overflow">
                <table class="research-data-table">
                    <thead><tr><th>Grupo</th><th>Participantes</th><th>Clasificación STEM</th><th>Porcentaje STEM</th><th>Score proxy promedio</th></tr></thead>
                    <tbody>
                        @foreach ($genderAnalysis as $analysis)
                            <tr>
                                <th>{{ ['mujer' => 'Mujeres', 'hombre' => 'Hombres', 'prefiero_no_decir' => 'Prefiere no responder'][$analysis['gender']] ?? 'Sin especificar' }}</th>
                                <td>{{ $analysis['participants'] }}</td>
                                <td>{{ $analysis['stem_participants'] }}</td>
                                <td>{{ number_format($analysis['stem_percentage'], 1) }}%</td>
                                <td>{{ number_format($analysis['average_stem_probability'] * 100, 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($genderStemGap !== null)
                <p class="research-gap-summary"><strong>Diferencia entre géneros:</strong> {{ number_format($genderStemGap, 1) }} puntos porcentuales.</p>
            @endif
            <p class="research-caveat">Esta muestra es simulada y muestra una brecha moderada en los resultados posteriores al test. La comparación es descriptiva: no demuestra que el test cause la reducción de la brecha ni establece una relación causal.</p>
        @endif
    </section>

    <section class="research-table-panel research-affinity-charts">
        <header>
            <span class="section-kicker">FASE 4 · GRÁFICAS DE COMPOSICIÓN</span>
            <h2>Distribución de afinidad STEM</h2>
            <p>Las tortas comparan la participación femenina y masculina dentro de cada clasificación de la muestra simulada.</p>
        </header>
        @if ($genderAffinityCharts->every(fn (array $chart): bool => $chart['total'] === 0))
            <p class="research-empty">Aún no hay clasificaciones para representar.</p>
        @else
            <div class="research-pie-grid">
                @foreach ($genderAffinityCharts as $chart)
                    <article class="research-pie-card">
                        <div class="research-pie" style="--women-share: {{ $chart['women_percentage'] }}%;" role="img" aria-label="{{ $chart['label'] }}: {{ $chart['women'] }} mujeres y {{ $chart['men'] }} hombres">
                            <span>{{ $chart['total'] }}</span>
                        </div>
                        <div class="research-pie-content">
                            <h3>{{ $chart['label'] === 'STEM' ? 'Sí afines con STEM' : 'No afines con STEM' }}</h3>
                            <p>{{ $chart['total'] }} estudiantes clasificados</p>
                            <ul class="research-pie-legend">
                                <li><span class="legend-women"></span><strong>Mujeres</strong><b>{{ $chart['women'] }} · {{ number_format($chart['women_percentage'], 1) }}%</b></li>
                                <li><span class="legend-men"></span><strong>Hombres</strong><b>{{ $chart['men'] }} · {{ number_format($chart['men_percentage'], 1) }}%</b></li>
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="research-caveat">La gráfica de “sí afines” muestra el género de quienes recibieron clasificación STEM; la de “no afines” muestra el género de quienes recibieron clasificación no STEM. Los porcentajes se calculan dentro de cada grupo.</p>
        @endif
    </section>

    @if ($benchmark)
        <section class="research-benchmark">
            <header><span class="section-kicker">MICRODATOS ICFES · {{ number_format($benchmark['records']) }} CASOS COMPLETOS</span><h2>Seis resultados Saber 11</h2><p>Promedios descriptivos del archivo {{ $benchmark['source'] }}. No son predicciones de carrera.</p></header>
            @php($scoreLabels = ['global' => 'Global', 'natural_sciences' => 'C. naturales', 'english' => 'Inglés', 'critical_reading' => 'Lectura crítica', 'mathematics' => 'Matemáticas', 'social_studies' => 'Sociales'])
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Grupo</th><th>Personas</th>@foreach ($scoreLabels as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach (['F' => 'Mujeres', 'M' => 'Hombres'] as $code => $label)
                        @if (isset($benchmark['by_gender'][$code]))
                            <tr><th>{{ $label }}</th><td>{{ number_format($benchmark['by_gender'][$code]['students']) }}</td>@foreach ($scoreLabels as $subject => $subjectLabel)<td>{{ $benchmark['by_gender'][$code][$subject] }}</td>@endforeach</tr>
                        @endif
                    @endforeach
                    @foreach (['RURAL' => 'Zona rural', 'URBANA' => 'Zona urbana'] as $code => $label)
                        @if (isset($benchmark['by_area'][$code]))
                            <tr><th>{{ $label }}</th><td>{{ number_format($benchmark['by_area'][$code]['students']) }}</td>@foreach ($scoreLabels as $subject => $subjectLabel)<td>{{ $benchmark['by_area'][$code][$subject] }}</td>@endforeach</tr>
                        @endif
                    @endforeach
                </tbody>
            </table></div>
            <p class="research-caveat">Comparaciones descriptivas, no causales. La base no contiene carrera elegida ni respuestas RIASEC y no demuestra por sí sola brechas atribuibles al género.</p>
        </section>
    @endif

    @if ($riasecMetrics)
        @php($selectedRiasecMetrics = $riasecMetrics['models'][$riasecMetrics['selected_model']])
        <section class="research-models">
            <header><span class="section-kicker">CLASIFICACIÓN EXPERIMENTAL · OPENPSYCHOMETRICS</span><h2>Afinidad STEM proxy</h2><p>El modelo clasifica las 48 respuestas individuales según etiquetas proxy inferidas del campo libre `major`; no representa una etiqueta verificada de carrera para cada perfil.</p></header>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Modelo seleccionado</th><th>Accuracy de prueba</th><th>Línea base mayoritaria</th><th>Precisión STEM</th><th>Recall STEM</th><th>F1 STEM</th><th>F1 macro CV (5 pliegues)</th></tr></thead>
                <tbody><tr>
                    <th>{{ $riasecMetrics['selected_model'] }}</th>
                    <td>{{ number_format($selectedRiasecMetrics['test']['accuracy'] * 100, 1) }}%</td>
                    <td>{{ isset($selectedRiasecMetrics['test']['majority_baseline_accuracy']) ? number_format($selectedRiasecMetrics['test']['majority_baseline_accuracy'] * 100, 1).'%' : 'No disponible en este reporte' }}</td>
                    <td>{{ number_format($selectedRiasecMetrics['test']['precision_stem'] * 100, 1) }}%</td>
                    <td>{{ number_format($selectedRiasecMetrics['test']['recall_stem'] * 100, 1) }}%</td>
                    <td>{{ number_format($selectedRiasecMetrics['test']['f1_stem'] * 100, 1) }}%</td>
                    <td>{{ number_format($selectedRiasecMetrics['cross_validation']['f1_macro_mean'] * 100, 1) }}%</td>
                </tr></tbody>
            </table></div>
            <h3>Matriz de confusión · prueba reservada</h3>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Real \ estimada</th>@foreach ($selectedRiasecMetrics['test']['confusion_matrix_labels'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($selectedRiasecMetrics['test']['confusion_matrix'] as $actualIndex => $row)
                        <tr><th>{{ $selectedRiasecMetrics['test']['confusion_matrix_labels'][$actualIndex] }}</th>@foreach ($row as $predictedCount)<td>{{ number_format($predictedCount) }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table></div>
            <p class="research-caveat">Evaluación sobre una muestra de {{ number_format($riasecMetrics['sample_size']) }} filas de {{ number_format($riasecMetrics['available_labeled_rows']) }} respuestas etiquetables de OpenPsychometrics, separada 80/20. SMOTE se aplica únicamente dentro de los pliegues de entrenamiento. Las etiquetas se derivan de una regla sobre `major`, no de una clasificación profesional validada; este rendimiento no demuestra precisión para estudiantes colombianos ni se combina con los datos Saber 11.</p>
        </section>
    @endif

    @if ($modelMetrics)
        <section class="research-models">
            <header><span class="section-kicker">ESTIMACIÓN DE PUNTAJES · NO DE CARRERAS</span><h2>¿Qué tan cerca calculan los modelos?</h2><p>Los cálculos usan seis puntajes Saber 11. No estiman carreras ni miden la capacidad de una persona.</p></header>
            <div class="research-table-panel">
                <h3>Cómo leer estos resultados</h3>
                <p>Se comparó cada estimación con puntajes reales que el modelo no había usado para aprender. El error resume la distancia promedio entre ambos. Se calcula en cada materia y se ajusta según su puntaje máximo; por eso se expresa como porcentaje de la escala, no como porcentaje de estudiantes acertados.</p>
                <p>Para comprobar que el resultado no dependa de una sola división de los datos, el aprendizaje también se repitió en {{ $modelMetrics['cross_validation_folds'] }} grupos. Una diferencia pequeña entre esas repeticiones indica resultados más estables.</p>
            </div>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Forma de estimar</th><th>Error medio en la prueba</th><th>Estabilidad entre grupos</th><th>Diferencias de puntajes reflejadas</th></tr></thead>
                <tbody>
                    @foreach ($modelMetrics['models'] as $modelName => $metrics)
                        <tr>
                            <th>
                                @if ($modelName === 'Random Forest')
                                    Árboles de decisión combinados (Random Forest)
                                @elseif ($modelName === 'KNN')
                                    Comparación con casos de puntajes similares (KNN)
                                @else
                                    {{ $modelName }}
                                @endif
                            </th>
                            <td>{{ number_format((float) $metrics['test']['nmae_percent'], 1) }}% de la escala</td>
                            <td>{{ number_format((float) $metrics['cross_validation']['nmae_percent_mean'], 1) }}% ± {{ number_format((float) $metrics['cross_validation']['nmae_percent_std'], 1) }} puntos</td>
                            <td>{{ number_format((float) $metrics['test']['r2_mean'] * 100, 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <p class="research-caveat">“Diferencias de puntajes reflejadas” describe qué tanto el modelo reproduce las variaciones observadas; no es una probabilidad de acertar. Puede ser negativa si el modelo funciona peor que usar el promedio.</p>

            <h3>Distancia promedio por materia</h3>
            <p>Esta tabla muestra cuántos puntos se alejan, en promedio, las estimaciones de los puntajes reales.</p>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Materia</th><th>Error medio de árboles</th><th>Diferencias reflejadas</th><th>Error medio por casos similares</th><th>Diferencias reflejadas</th></tr></thead>
                <tbody>
                    @foreach ($modelMetrics['targets'] as $targetColumn => $targetLabel)
                        <tr>
                            <th>{{ $targetLabel }}</th>
                            <td>{{ number_format((float) $modelMetrics['models']['Random Forest']['test']['mae_by_target'][$targetLabel], 1) }} puntos</td>
                            <td>{{ number_format((float) $modelMetrics['models']['Random Forest']['test']['r2_by_target'][$targetLabel] * 100, 1) }}%</td>
                            <td>{{ number_format((float) $modelMetrics['models']['KNN']['test']['mae_by_target'][$targetLabel], 1) }} puntos</td>
                            <td>{{ number_format((float) $modelMetrics['models']['KNN']['test']['r2_by_target'][$targetLabel] * 100, 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>

            <h3>Revisión del error por género</h3>
            <p>El género no se usa para estimar los puntajes; esta comparación sirve para revisar si el error cambia entre grupos.</p>
            <div class="research-gender-list model-gender-metrics">
                @foreach ($modelMetrics['models'] as $modelName => $metrics)
                    <div>
                        <span>{{ $modelName }} · Mujeres ({{ $metrics['test']['mae_by_gender']['F']['students'] ?? 0 }} en la prueba)</span>
                        <strong>{{ isset($metrics['test']['mae_by_gender']['F']) ? number_format((float) $metrics['test']['mae_by_gender']['F']['nmae_percent'], 1).'%' : 'Sin datos' }}</strong>
                        <span>{{ $modelName }} · Hombres ({{ $metrics['test']['mae_by_gender']['M']['students'] ?? 0 }} en la prueba)</span>
                        <strong>{{ isset($metrics['test']['mae_by_gender']['M']) ? number_format((float) $metrics['test']['mae_by_gender']['M']['nmae_percent'], 1).'%' : 'Sin datos' }}</strong>
                    </div>
                @endforeach
            </div>
            <p class="research-caveat">Evaluación realizada con {{ number_format($modelMetrics['sample_size']) }} registros: {{ number_format($modelMetrics['train_size']) }} para aprender y {{ number_format($modelMetrics['test_size']) }} para comprobar las estimaciones. Son resultados sobre esta muestra Saber 11 y no deben usarse para limitar opciones académicas individuales.</p>
        </section>
    @endif

    <p class="orientation-note">Estos agregados apoyan el análisis del proyecto y no deben usarse para restringir opciones académicas individuales.</p>
</main>
@endsection