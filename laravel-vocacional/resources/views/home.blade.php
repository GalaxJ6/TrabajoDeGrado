@extends('layouts.app')

@section('title', 'Orientación STEM')

@section('content')
<main class="orientation-home">
    <section class="home-intro">
        <div class="home-copy">
            <span class="section-kicker">ORIENTACIÓN VOCACIONAL · ENFOQUE STEM</span>
            <h1>Tu curiosidad también puede abrir camino.</h1>
            <p>Explora tus intereses, reconoce tus fortalezas y descubre rutas académicas posibles en ciencia, tecnología, ingeniería y matemáticas.</p>
            <div class="home-actions">
                <a class="button button-dark" href="{{ auth()->check() ? route('assessments.create') : route('register') }}">{{ auth()->check() ? 'Comenzar el test' : 'Crear mi cuenta' }} <span aria-hidden="true">↗</span></a>
                <a class="text-link home-secondary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Ir a mi panel' : 'Ya tengo una cuenta' }}</a>
            </div>
            <p class="home-note">Una herramienta para explorar posibilidades, no para limitar tu elección.</p>
        </div>
        <div class="profile-preview" aria-label="Seis dimensiones del perfil RIASEC">
            <div class="profile-preview-heading"><span>MODELO HOLLAND</span><span>RIASEC</span></div>
            <div class="profile-preview-letters" aria-hidden="true"><span>R</span><span>I</span><span>A</span><span>S</span><span>E</span><span>C</span></div>
            <div class="profile-preview-rule"></div>
            <p>Intereses personales<br><strong>+</strong> aptitudes académicas</p>
            <small>Una lectura más amplia de tus opciones.</small>
        </div>
    </section>

    <section class="home-method" aria-labelledby="method-title">
        <div>
            <span class="section-kicker">UNA DECISIÓN CON MÁS CONTEXTO</span>
            <h2 id="method-title">Intereses y habilidades pueden conversar.</h2>
        </div>
        <div class="method-columns">
            <article><span class="method-index">01</span><h3>Explora tu perfil</h3><p>24 afirmaciones organizadas en seis dimensiones vocacionales: Realista, Investigador, Artístico, Social, Emprendedor y Convencional.</p></article>
            <article><span class="method-index">02</span><h3>Contrasta tus fortalezas</h3><p>Si lo deseas, incorpora tus puntajes de matemáticas y ciencias para leerlos junto con un referente agregado de Saber 11.</p></article>
            <article><span class="method-index">03</span><h3>Abre rutas posibles</h3><p>Revisa afinidades explicadas y carreras relacionadas. Tu perfil es un punto de partida, no una recomendación definitiva.</p></article>
        </div>
    </section>
</main>
@endsection