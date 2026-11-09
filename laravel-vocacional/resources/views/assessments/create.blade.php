@extends('layouts.app')

@section('title', 'Test vocacional RIASEC')

@section('content')
<main class="assessment-page">
    <header class="assessment-heading">
        <span class="section-kicker">RIASEC · ACTIVIDADES STEM · CONTEXTO SABER 11</span>
        <h1>Explora lo que te interesa.</h1>
        <p>Completa 48 actividades de interés RIASEC basadas en ítems públicos de OpenPsychometrics, 33 preferencias STEM y el contexto de tu colegio para estimar puntajes Saber 11. La traducción es exploratoria y no está validada psicométricamente para Colombia.</p>
    </header>

    @if ($errors->any())
        <div class="form-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <form class="assessment-form" action="{{ route('assessments.store') }}" method="POST">
        @csrf
        <div class="likert-key"><span>1 · No me gustaría</span><span>2</span><span>3 · Neutral</span><span>4</span><span>5 · Me gustaría mucho</span></div>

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

        <section class="stem-interest-section" aria-labelledby="stem-interest-title">
            <header class="dimension-heading">
                <span class="dimension-code">STEM</span>
                <div><h2 id="stem-interest-title">Intereses en áreas STEM</h2><p>Estas actividades ayudan a diferenciar los campos de estudio. Valora tu interés, no qué tan buena o bueno crees que eres en cada una.</p></div>
            </header>
            <div class="likert-key"><span>1 · No me gustaría</span><span>2</span><span>3 · Neutral</span><span>4</span><span>5 · Me gustaría mucho</span></div>
            @foreach ($stemInterestGroups as $group)
                <section class="dimension-section">
                    <header class="dimension-heading">
                        <div><h3>{{ $group['label'] }}</h3><p>{{ $group['description'] }}</p></div>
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
        </section>

        <section class="academic-inputs" aria-labelledby="academic-context-title">
            <div>
                <span class="section-kicker">MODELO ICFES · RANDOM FOREST</span>
                <h2 id="academic-context-title">Contexto para la estimación académica</h2>
                <p>El modelo usa características del periodo y del colegio. No solicita género ni usa esa variable para predecir. Selecciona la ubicación en Colombia; los municipios disponibles dependen del departamento del colegio. La nacionalidad se fija en Colombia. El contexto y las estimaciones se guardan con tu evaluación y solo se muestran en tu cuenta y en la administración autorizada.</p>
            </div>
            <div class="academic-fields">
                <div class="field-group">
                    <label for="academic-period">Periodo Saber 11</label>
                    <input id="academic-period" name="academic_context[periodo]" type="number" min="20000" max="20999" step="1" value="{{ old('academic_context.periodo') }}" placeholder="20252" required>
                    @error('academic_context.periodo')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="school-area">Zona del colegio</label>
                    <select id="school-area" name="academic_context[cole_area_ubicacion]" required>
                        <option value="">Selecciona</option>
                        <option value="URBANA" @selected(old('academic_context.cole_area_ubicacion') === 'URBANA')>Urbana</option>
                        <option value="RURAL" @selected(old('academic_context.cole_area_ubicacion') === 'RURAL')>Rural</option>
                    </select>
                    @error('academic_context.cole_area_ubicacion')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="school-bilingual">¿El colegio es bilingüe?</label>
                    <select id="school-bilingual" name="academic_context[cole_bilingue]" required>
                        <option value="">Selecciona</option>
                        <option value="S" @selected(old('academic_context.cole_bilingue') === 'S')>Sí</option>
                        <option value="N" @selected(old('academic_context.cole_bilingue') === 'N')>No</option>
                    </select>
                    @error('academic_context.cole_bilingue')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="school-department">Departamento del colegio</label>
                    <select id="school-department" name="academic_context[cole_depto_ubicacion]" required>
                        <option value="">Selecciona un departamento</option>
                        @foreach ($departments as $code => $label)
                            <option value="{{ $code }}" @selected(old('academic_context.cole_depto_ubicacion') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('academic_context.cole_depto_ubicacion')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="school-gender">Tipo de colegio</label>
                    <select id="school-gender" name="academic_context[cole_genero]" required>
                        <option value="">Selecciona</option>
                        <option value="MIXTO" @selected(old('academic_context.cole_genero') === 'MIXTO')>Mixto</option>
                        <option value="FEMENINO" @selected(old('academic_context.cole_genero') === 'FEMENINO')>Femenino</option>
                        <option value="MASCULINO" @selected(old('academic_context.cole_genero') === 'MASCULINO')>Masculino</option>
                    </select>
                    @error('academic_context.cole_genero')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="school-municipality">Ciudad o municipio del colegio</label>
                    <select id="school-municipality" name="academic_context[cole_mcpio_ubicacion]" required>
                        <option value="">Selecciona un municipio</option>
                    </select>
                    @error('academic_context.cole_mcpio_ubicacion')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="school-main-campus">¿Es la sede principal?</label>
                    <select id="school-main-campus" name="academic_context[cole_sede_principal]" required>
                        <option value="">Selecciona</option>
                        <option value="S" @selected(old('academic_context.cole_sede_principal') === 'S')>Sí</option>
                        <option value="N" @selected(old('academic_context.cole_sede_principal') === 'N')>No</option>
                    </select>
                    @error('academic_context.cole_sede_principal')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="student-department">Departamento de residencia</label>
                    <select id="student-department" name="academic_context[estu_depto_reside]" required>
                        <option value="">Selecciona un departamento</option>
                        @foreach ($departments as $code => $label)
                            <option value="{{ $code }}" @selected(old('academic_context.estu_depto_reside') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('academic_context.estu_depto_reside')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="student-nationality">Nacionalidad</label>
                    <select id="student-nationality" name="academic_context[estu_nacionalidad]" required>
                        <option value="COLOMBIA" @selected(old('academic_context.estu_nacionalidad', 'COLOMBIA') === 'COLOMBIA')>Colombia</option>
                    </select>
                    @error('academic_context.estu_nacionalidad')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>

        <section class="academic-inputs career-choice" aria-labelledby="career-interest-title">
            <div><span class="section-kicker">PARA PERSONALIZAR EL ANÁLISIS</span><h2 id="career-interest-title">¿Qué carrera te gustaría explorar?</h2><p>Esta respuesta sirve para comparar intereses y aspiraciones en los resultados agregados del proyecto.</p></div>
            <div class="field-group"><label for="career-interest">Carrera de interés</label><select id="career-interest" name="career_interest" required><option value="">Selecciona una carrera</option>@foreach ($careerChoices as $slug => $label)<option value="{{ $slug }}" @selected(old('career_interest') === $slug)>{{ $label }}</option>@endforeach</select>@error('career_interest')<span class="field-error">{{ $message }}</span>@enderror</div>
        </section>

        <section class="academic-inputs" aria-labelledby="academic-title">
            <div><span class="section-kicker">OPCIONAL</span><h2 id="academic-title">¿Tienes puntajes oficiales de Saber 11?</h2><p>Si los incluyes, se usarán en lugar de la estimación del modelo para Matemáticas o Ciencias Naturales y se compararán con el referente agregado.</p></div>
            <div class="academic-fields">
                <div class="field-group"><label for="mathematics">Matemáticas <span class="optional-label">0–100</span></label><input id="mathematics" name="academic[mathematics]" type="number" min="0" max="100" step="1" value="{{ old('academic.mathematics') }}">@error('academic.mathematics')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="field-group"><label for="natural-sciences">Ciencias naturales <span class="optional-label">0–100</span></label><input id="natural-sciences" name="academic[natural_sciences]" type="number" min="0" max="100" step="1" value="{{ old('academic.natural_sciences') }}">@error('academic.natural_sciences')<span class="field-error">{{ $message }}</span>@enderror</div>
            </div>
        </section>

        <div class="assessment-submit"><p>Tu resultado quedará visible solo para tu cuenta.</p><button class="button button-dark" type="submit">Ver mi perfil <span aria-hidden="true">↗</span></button></div>
    </form>
</main>
<script>
    const schoolDepartment = document.getElementById('school-department');
    const schoolMunicipality = document.getElementById('school-municipality');
    const municipalitiesByDepartment = @json($municipalitiesByDepartment);
    const initialMunicipality = @json(old('academic_context.cole_mcpio_ubicacion'));

    function updateSchoolMunicipalities(selectedMunicipality = '') {
        const municipalities = municipalitiesByDepartment[schoolDepartment.value] ?? {};
        schoolMunicipality.replaceChildren(new Option('Selecciona un municipio', ''));

        Object.entries(municipalities).forEach(([code, label]) => {
            schoolMunicipality.add(new Option(label, code, false, code === selectedMunicipality));
        });
    }

    schoolDepartment.addEventListener('change', () => updateSchoolMunicipalities());
    updateSchoolMunicipalities(initialMunicipality);
</script>
@endsection