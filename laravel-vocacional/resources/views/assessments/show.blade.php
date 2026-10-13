@extends('layouts.app')

@section('title', 'Mi perfil RIASEC')

@section('content')
<main class="results-page">
    <header class="results-heading">
        <div><span class="section-kicker">TU INFORME VOCACIONAL · {{ $assessment->completed_at->translatedFormat('d M Y') }}</span><h1>{{ $assessment->result_code }} <span>Tu combinación principal</span></h1><p>Una lectura de tus intereses para abrir nuevas posibilidades académicas.</p><p class="career-interest-note">Te interesa explorar: <strong>{{ $careerInterest }}</strong></p></div>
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
            <div class="career-list">
                @foreach ($recommendations as $index => $career)
                    <article class="career-item">
                        <span class="career-rank">0{{ $index + 1 }}</span>
                        <div class="career-copy"><h3>{{ $career['title'] }}</h3><p>{{ $career['description'] }}</p><span class="career-code">Perfil de referencia {{ $career['code'] }}</span></div>
                        <div class="career-fit"><strong>{{ $career['fit'] }}%</strong><small>Coincidencia RIASEC</small></div>
                    </article>
                @endforeach
            </div>
        </section>
    </section>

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

    <aside class="orientation-note"><strong>Lectura orientativa, no un diagnóstico.</strong> Esta herramienta no sustituye una evaluación psicométrica ni predice admisión o éxito laboral. La afinidad se calcula con perfiles RIASEC de referencia; contrástala con tus metas, experiencias y orientación profesional. Ningún puntaje limita las carreras que puedes elegir.</aside>
</main>
@endsection