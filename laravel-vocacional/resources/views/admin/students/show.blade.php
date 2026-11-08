@extends('layouts.app')

@section('title', 'Detalle de estudiante')

@section('content')
<main class="research-page">
    <header class="research-heading">
        <div><span class="section-kicker">ADMINISTRACIÓN · INFORMACIÓN CONFIDENCIAL</span><h1>{{ $student->name }}</h1><p>{{ $student->email }} · {{ ['mujer' => 'Mujer', 'hombre' => 'Hombre', 'prefiero_no_decir' => 'Prefiere no responder'][$student->gender] ?? 'Sin especificar' }}</p></div>
        <a class="text-link" href="{{ route('admin.students.index') }}">Volver a estudiantes</a>
    </header>

    @forelse ($assessments as $assessment)
        <section class="research-table-panel">
            <header><span class="section-kicker">EVALUACIÓN · {{ $assessment->completed_at?->format('d/m/Y H:i') ?? 'Fecha no disponible' }}</span><h2>Perfil {{ $profileLabels[$assessment->result_code] ?? 'Sin especificar' }}</h2></header>
            <p><strong>Carrera de interés:</strong> {{ $careerInterestLabels[$assessment->id] ?? 'Sin especificar' }}</p>
            <h3>Carreras recomendadas para explorar</h3>
            <p>Estas opciones combinan el perfil RIASEC, las áreas STEM de interés y las estimaciones Saber 11 disponibles. Son sugerencias orientativas, no una predicción de admisión ni un límite para elegir otras carreras.</p>
            @if (($careerRecommendations[$assessment->id] ?? []) === [])
                <p class="research-empty">No hay puntajes disponibles para calcular recomendaciones en esta evaluación.</p>
            @else
                <div class="research-overflow"><table class="research-data-table">
                    <thead><tr><th>Opción</th><th>Afinidad orientativa</th><th>Por qué explorarla</th></tr></thead>
                    <tbody>
                        @foreach ($careerRecommendations[$assessment->id] as $recommendation)
                            <tr>
                                <th>{{ $recommendation['title'] }}</th>
                                <td>{{ $recommendation['fit'] }}%</td>
                                <td>{{ $recommendation['description'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif

            <h3>Puntajes RIASEC</h3>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Dimensión</th><th>Puntaje</th></tr></thead>
                <tbody>@foreach ($assessment->riasec_scores ?? [] as $dimension => $score)<tr><th>{{ $dimension }}</th><td>{{ $score }}</td></tr>@endforeach</tbody>
            </table></div>

            @if ($assessment->academic_scores)
                <h3>Puntajes académicos</h3>
                <div class="research-overflow"><table class="research-data-table">
                    <thead><tr><th>Área</th><th>Puntaje</th></tr></thead>
                    <tbody>
                        @foreach ($assessment->academic_scores as $area => $score)
                            <tr><th>{{ ['mathematics' => 'Matemáticas', 'natural_sciences' => 'Ciencias naturales'][$area] ?? $area }}</th><td>{{ $score }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif

            @if ($assessment->academic_predictions)
                <h3>Estimaciones Saber 11 de Random Forest</h3>
                <div class="research-overflow"><table class="research-data-table">
                    <thead><tr><th>Área</th><th>Estimación</th></tr></thead>
                    <tbody>
                        @foreach ($assessment->academic_predictions as $area => $score)
                            <tr><th>{{ ['mathematics' => 'Matemáticas', 'natural_sciences' => 'Ciencias naturales', 'global' => 'Puntaje global', 'english' => 'Inglés', 'critical_reading' => 'Lectura crítica', 'social_studies' => 'Sociales y ciudadanas'][$area] ?? $area }}</th><td>{{ $score }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
            @if ($assessment->riasec_prediction)
                <p>Clasificación proxy experimental de afinidad STEM: {{ $assessment->riasec_prediction['label'] }}
                    (score STEM no calibrado: {{ number_format($assessment->riasec_prediction['stem_probability'] * 100, 1) }} %; modelo {{ $assessment->riasec_prediction['model'] }}).
                    La etiqueta se deriva de `major` autodeclarados en OpenPsychometrics y no está validada para Colombia.</p>
            @endif

            <h3>Respuestas individuales</h3>
            <div class="research-overflow"><table class="research-data-table">
                <thead><tr><th>Pregunta</th><th>Respuesta (1–5)</th></tr></thead>
                <tbody>
                    @foreach ($assessment->answers ?? [] as $questionId => $answer)
                        <tr><th>{{ $questionLabels[$assessment->id][$questionId] ?? 'Pregunta '.$questionId }}</th><td>{{ $answer }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        </section>
    @empty
        <section class="research-table-panel"><p class="research-empty">Este estudiante aún no ha completado evaluaciones.</p></section>
    @endforelse

    {{ $assessments->links() }}
</main>
@endsection
