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

    @if ($smallSample)
        <p class="research-suppression" role="status">Hay menos de cinco perfiles con esos filtros. Para proteger la privacidad, se ocultan los desgloses.</p>
    @else
        <section class="research-tables">
            <article class="research-table-panel">
                <header><span class="section-kicker">ASPIRACIÓN VOCACIONAL</span><h2>Personas por carrera</h2></header>
                @if ($careerCounts->isEmpty())
                    <p class="research-empty">Aún no hay evaluaciones para mostrar.</p>
                @else
                    <div class="research-bars">
                        @foreach ($careerCounts as $career => $count)
                            <div class="research-bar-row"><span>{{ $careerChoices[$career] ?? $career }}</span><div class="research-bar-track"><i style="width: {{ ($count / max(1, $participantCount)) * 100 }}%"></i></div><strong>{{ $count }}</strong></div>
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
    @endif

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

    @if ($modelMetrics)
        <section class="research-models">
            <header><span class="section-kicker">PREDICCIÓN DE PUNTAJES · NO DE CARRERAS</span><h2>Modelos supervisados</h2><p>MAE normalizado expresa el error como porcentaje de cada escala; R² resume variación explicada.</p></header>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Algoritmo</th><th>NMAE CV (%)</th><th>NMAE test (%)</th><th>R² promedio test</th></tr></thead>
                <tbody>@foreach ($modelMetrics['models'] as $modelName => $metrics)<tr><th>{{ $modelName }}</th><td>{{ $metrics['cross_validation']['nmae_percent_mean'] }} ± {{ $metrics['cross_validation']['nmae_percent_std'] }}</td><td>{{ $metrics['test']['nmae_percent'] }}</td><td>{{ $metrics['test']['r2_mean'] }}</td></tr>@endforeach</tbody>
            </table></div>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Resultado</th><th>RF · MAE</th><th>RF · R²</th><th>KNN · MAE</th><th>KNN · R²</th></tr></thead>
                <tbody>@foreach ($modelMetrics['targets'] as $targetColumn => $targetLabel)<tr><th>{{ $targetLabel }}</th><td>{{ $modelMetrics['models']['Random Forest']['test']['mae_by_target'][$targetLabel] }}</td><td>{{ $modelMetrics['models']['Random Forest']['test']['r2_by_target'][$targetLabel] }}</td><td>{{ $modelMetrics['models']['KNN']['test']['mae_by_target'][$targetLabel] }}</td><td>{{ $modelMetrics['models']['KNN']['test']['r2_by_target'][$targetLabel] }}</td></tr>@endforeach</tbody>
            </table></div>
            <div class="research-gender-list model-gender-metrics">@foreach ($modelMetrics['models'] as $modelName => $metrics)<div><span>{{ $modelName }} · NMAE mujeres</span><strong>{{ $metrics['test']['mae_by_gender']['F']['nmae_percent'] ?? '—' }}%</strong><span>{{ $modelName }} · NMAE hombres</span><strong>{{ $metrics['test']['mae_by_gender']['M']['nmae_percent'] ?? '—' }}%</strong></div>@endforeach</div>
            <p class="research-caveat">Muestra: {{ number_format($modelMetrics['sample_size']) }} registros balanceados por género; separación 80/20 y validación cruzada de cinco pliegues. El conjunto ICFES no permite entrenar clasificadores de carrera.</p>
        </section>
    @endif

    <p class="orientation-note">Estos agregados apoyan el análisis del proyecto y no deben usarse para restringir opciones académicas individuales.</p>
</main>
@endsection