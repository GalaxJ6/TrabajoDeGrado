@extends('layouts.app')

@section('title', 'Tu espacio para avanzar')

@section('content')
<main>
    <section class="hero-section">
        <div class="hero-copy">
            <div class="eyebrow"><span class="status-dot"></span> Un espacio para volver a enfocarte</div>
            <h1>Menos ruido.<br><span>Más camino.</span></h1>
            <p class="hero-description">Tus ideas, tus pendientes y tus próximos pasos, por fin en el mismo lugar. Haz espacio para lo que sí importa.</p>
            <div class="hero-actions">
                <a class="button button-light" href="{{ auth()->check() ? route('tasks.index') : route('register') }}">{{ auth()->check() ? 'Ir a mis tareas' : 'Empieza gratis' }} <span aria-hidden="true">↗</span></a>
                <a class="text-link" href="#ritmo">Conoce Nébula <span aria-hidden="true">↓</span></a>
            </div>
            <div class="hero-note"><span class="note-line"></span> Un día a la vez también es avanzar.</div>
        </div>

        <div class="hero-art" aria-label="Vista previa del espacio de tareas Nébula">
            <div class="orbit orbit-one"></div>
            <div class="orbit orbit-two"></div>
            <div class="preview-window">
                <div class="preview-topbar">
                    <span class="window-dots"><i></i><i></i><i></i></span>
                    <span class="preview-label">MI ESPACIO</span>
                    <span class="preview-date">LUN, 21 SEP</span>
                </div>
                <div class="preview-body">
                    <div class="preview-greeting"><span>BUENOS DÍAS, LUCÍA</span><span class="sun-icon">☼</span></div>
                    <h2>Un paso a la vez.</h2>
                    <p class="preview-subtitle">Tu día, con espacio para respirar.</p>
                    <div class="preview-progress"><span>Tu enfoque de hoy</span><span>2 de 4</span></div>
                    <div class="progress-track"><span></span></div>
                    <div class="preview-task is-done"><span class="check-mark">✓</span><span>Revisar notas del proyecto</span><small>09:30</small></div>
                    <div class="preview-task"><span class="empty-check"></span><span>Preparar la presentación</span><small>11:00</small></div>
                    <div class="preview-task"><span class="empty-check"></span><span>Tomar una pausa</span><small>12:30</small></div>
                    <div class="preview-task is-done"><span class="check-mark">✓</span><span>Responder mensajes</span><small>14:00</small></div>
                    <div class="preview-foot"><span class="tiny-spark">✳</span><span>Vas a tu propio ritmo.</span></div>
                </div>
            </div>
            <div class="floating-note"><span class="note-icon">✳</span><span><strong>Buen ritmo</strong><small>Un avance pequeño<br>también cuenta.</small></span></div>
            <span class="art-caption">TU ESPACIO, A TU RITMO</span>
        </div>
    </section>

    <section class="intro-section" id="ritmo">
        <div class="section-kicker">UN LUGAR PARA PENSAR</div>
        <div class="intro-grid">
            <h2>Tu día no necesita<br>ser perfecto.</h2>
            <p>Solo necesita un siguiente paso. Nébula convierte esa lista interminable en un espacio amable que puedes recorrer a tu manera.</p>
        </div>
        <div class="feature-row">
            <article class="feature-item">
                <span class="feature-number">01</span>
                <span class="feature-icon feature-icon-blue" aria-hidden="true">↗</span>
                <h3>Empieza por lo importante</h3>
                <p>Reúne tus pendientes y decide qué merece tu atención hoy.</p>
            </article>
            <article class="feature-item">
                <span class="feature-number">02</span>
                <span class="feature-icon feature-icon-lilac" aria-hidden="true">⌁</span>
                <h3>Avanza sin prisa</h3>
                <p>Marca cada pequeño logro. El progreso no tiene que hacer ruido.</p>
            </article>
            <article class="feature-item">
                <span class="feature-number">03</span>
                <span class="feature-icon feature-icon-mint" aria-hidden="true">✳</span>
                <h3>Hazlo a tu manera</h3>
                <p>Tu espacio es privado. Tus prioridades, también.</p>
            </article>
        </div>
    </section>

    <section class="closing-section">
        <div><span class="section-kicker">TU SIGUIENTE PASO EMPIEZA AQUÍ</span><h2>Haz espacio<br>para avanzar.</h2></div>
        <a class="button button-light" href="{{ auth()->check() ? route('tasks.index') : route('register') }}">{{ auth()->check() ? 'Abrir mi espacio' : 'Crear mi espacio' }} <span aria-hidden="true">↗</span></a>
    </section>
</main>
@endsection