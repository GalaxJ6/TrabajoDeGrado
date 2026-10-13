@extends('layouts.app')

@section('title', 'Mi panel')

@section('content')
<main class="dashboard-page">
    <section class="dashboard-heading">
        <div>
            <span class="section-kicker">TU ESPACIO DE ORIENTACIÓN</span>
            <h1>Hola, {{ str(auth()->user()->name)->before(' ') }}.</h1>
            <p>Un punto de partida para explorar tus intereses y tus opciones académicas.</p>
        </div>
        <a class="button button-dark" href="{{ route('assessments.create') }}">{{ $assessment ? 'Repetir el test' : 'Hacer el test vocacional' }} <span aria-hidden="true">↗</span></a>
    </section>

    @if ($assessment)
        <section class="dashboard-profile" aria-labelledby="profile-title">
            <div class="dashboard-profile-copy">
                <span class="section-kicker">TU PERFIL MÁS RECIENTE · {{ $assessment->completed_at->translatedFormat('d M Y') }}</span>
                <h2 id="profile-title">{{ $assessment->result_code }} <span>Tu combinación de intereses</span></h2>
                <p>Consulta las seis dimensiones y las rutas académicas relacionadas con tu perfil.</p>
                <a class="text-link" href="{{ route('assessments.show', $assessment) }}">Ver informe completo <span aria-hidden="true">↗</span></a>
            </div>
            <div class="dashboard-score-list">
                @foreach ($assessment->riasec_scores as $code => $score)
                    <div class="compact-score"><span>{{ $code }}</span><div class="score-track"><i style="width: {{ $score }}%"></i></div><strong>{{ $score }}</strong></div>
                @endforeach
            </div>
        </section>
    @else
        <section class="dashboard-start">
            <div class="start-index">01 <span>/ PRIMER PASO</span></div>
            <div><h2>¿Qué actividades despiertan tu curiosidad?</h2><p>Responde 24 afirmaciones y obtén un perfil inicial basado en las seis dimensiones RIASEC de Holland.</p></div>
            <a class="button button-light" href="{{ route('assessments.create') }}">Comenzar <span aria-hidden="true">↗</span></a>
        </section>
    @endif

    <section class="benchmark-strip" aria-labelledby="benchmark-title">
        <div class="benchmark-copy">
            <span class="section-kicker">REFERENTE ACADÉMICO · SABER 11</span>
            <h2 id="benchmark-title">Tus intereses, con contexto.</h2>
            <p>Promedios agregados del dataset ICFES para matemáticas y ciencias naturales. No predicen admisión ni éxito profesional.</p>
        </div>
        @if ($benchmark)
            @php($scoreLabels = ['global' => 'Global', 'natural_sciences' => 'Ciencias', 'english' => 'Inglés', 'critical_reading' => 'Lectura', 'mathematics' => 'Matemáticas', 'social_studies' => 'Sociales'])
            <div class="benchmark-values">
                @foreach ($scoreLabels as $subject => $label)
                    <div><span>{{ $label }}</span><strong>{{ $benchmark['overall'][$subject] }}<small> / {{ $subject === 'global' ? '500' : '100' }}</small></strong></div>
                @endforeach
                <small class="benchmark-sample">{{ number_format($benchmark['records']) }} registros válidos · {{ $benchmark['source'] }}</small>
            </div>
        @else
            <p class="benchmark-empty">Referencia pendiente de analizar.</p>
        @endif
        @if ($benchmark)
            <div class="benchmark-comparison">
                <span class="section-kicker">DESGLOSE DESCRIPTIVO · NO CAUSAL</span>
                <table>
                    <thead><tr><th>Grupo</th><th>Estudiantes</th><th>Matemáticas</th><th>Ciencias</th></tr></thead>
                    <tbody>
                        @foreach (['F' => 'Mujeres', 'M' => 'Hombres'] as $gender => $label)
                            @if (isset($benchmark['by_gender'][$gender]))
                                <tr><th>{{ $label }}</th><td>{{ number_format($benchmark['by_gender'][$gender]['students']) }}</td><td>{{ $benchmark['by_gender'][$gender]['mathematics'] }}</td><td>{{ $benchmark['by_gender'][$gender]['natural_sciences'] }}</td></tr>
                            @endif
                        @endforeach
                        @foreach (['RURAL' => 'Zona rural', 'URBANA' => 'Zona urbana'] as $area => $label)
                            @if (isset($benchmark['by_area'][$area]))
                                <tr><th>{{ $label }}</th><td>{{ number_format($benchmark['by_area'][$area]['students']) }}</td><td>{{ $benchmark['by_area'][$area]['mathematics'] }}</td><td>{{ $benchmark['by_area'][$area]['natural_sciences'] }}</td></tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="orientation-note">El perfil es exploratorio, no un diagnóstico psicométrico validado. Ningún puntaje determina qué carreras puedes estudiar.</p>
</main>
@endsection