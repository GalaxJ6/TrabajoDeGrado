@extends('layouts.app')

@section('title', 'Test vocacional RIASEC')

@section('content')
<main class="assessment-page">
    <header class="assessment-heading">
        <span class="section-kicker">MODELO DE INTERESES DE HOLLAND · RIASEC</span>
        <h1>Explora lo que te interesa.</h1>
        <p>Lee cada afirmación pensando en lo que disfrutas, no en lo que otras personas esperan de ti. No hay respuestas correctas.</p>
    </header>

    @if ($errors->any())
        <div class="form-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <form class="assessment-form" action="{{ route('assessments.store') }}" method="POST">
        @csrf
        <div class="likert-key"><span>1 · No me interesa</span><span>2</span><span>3 · No estoy segura</span><span>4</span><span>5 · Me interesa mucho</span></div>

        @foreach ($questionGroups as $code => $group)
            <section class="dimension-section" aria-labelledby="dimension-{{ $code }}">
                <header class="dimension-heading">
                    <span class="dimension-code">{{ $code }}</span>
                    <div><h2 id="dimension-{{ $code }}">{{ $group['label'] }}</h2><p>{{ $group['description'] }}</p></div>
                </header>
                <div class="question-list">
                    @foreach ($group['questions'] as $question)
                        <fieldset class="question-item">
                            <legend><span>{{ str_pad((string) $question['id'], 2, '0', STR_PAD_LEFT) }}</span>{{ $question['text'] }}</legend>
                            <div class="likert-options">
                                @foreach (range(1, 5) as $value)
                                    <label class="likert-choice">
                                        <input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $value }}" @checked(old('answers.'.$question['id']) == $value) required>
                                        <span>{{ $value }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </section>
        @endforeach

        <section class="academic-inputs career-choice" aria-labelledby="career-interest-title">
            <div><span class="section-kicker">PARA PERSONALIZAR EL ANÁLISIS</span><h2 id="career-interest-title">¿Qué carrera te gustaría explorar?</h2><p>Esta respuesta sirve para comparar intereses y aspiraciones en los resultados agregados del proyecto.</p></div>
            <div class="field-group"><label for="career-interest">Carrera de interés</label><select id="career-interest" name="career_interest" required><option value="">Selecciona una carrera</option>@foreach ($careerChoices as $slug => $label)<option value="{{ $slug }}" @selected(old('career_interest') === $slug)>{{ $label }}</option>@endforeach</select>@error('career_interest')<span class="field-error">{{ $message }}</span>@enderror</div>
        </section>

        <section class="academic-inputs" aria-labelledby="academic-title">
            <div><span class="section-kicker">OPCIONAL</span><h2 id="academic-title">Añade un poco de contexto académico.</h2><p>Si tienes puntajes recientes de Saber 11, puedes incluirlos para compararlos con el referente agregado.</p></div>
            <div class="academic-fields">
                <div class="field-group"><label for="mathematics">Matemáticas <span class="optional-label">0–100</span></label><input id="mathematics" name="academic[mathematics]" type="number" min="0" max="100" step="1" value="{{ old('academic.mathematics') }}">@error('academic.mathematics')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="field-group"><label for="natural-sciences">Ciencias naturales <span class="optional-label">0–100</span></label><input id="natural-sciences" name="academic[natural_sciences]" type="number" min="0" max="100" step="1" value="{{ old('academic.natural_sciences') }}">@error('academic.natural_sciences')<span class="field-error">{{ $message }}</span>@enderror</div>
            </div>
        </section>

        <div class="assessment-submit"><p>Tu resultado quedará visible solo para tu cuenta.</p><button class="button button-dark" type="submit">Ver mi perfil <span aria-hidden="true">↗</span></button></div>
    </form>
</main>
@endsection