@extends('layouts.app')

@section('title', 'Crear una cuenta')

@section('content')
<main class="auth-shell">
    <aside class="auth-aside auth-aside-register">
        <div class="auth-aside-content">
            <span class="auth-kicker">UN COMIENZO CON MÁS PERSPECTIVA</span>
            <h1>Explora lo que<br><span>te mueve.</span></h1>
            <p>Reconoce tus intereses, conecta fortalezas y encuentra nuevas preguntas para tu futuro académico.</p>
            <div class="auth-aside-decoration" aria-hidden="true"><span>I</span><i></i><b></b></div>
        </div>
        <span class="auth-aside-foot">MÁS RUTAS, MENOS ESTEREOTIPOS</span>
    </aside>

    <section class="auth-panel">
        <div class="auth-form-wrap">
            <div class="mobile-brand brand">
                <img class="brand-logo" src="{{ asset('images/universidad-nacional-colombia.png') }}" alt="Universidad Nacional de Colombia">
            </div>
            <span class="section-kicker">PLATAFORMA DE ORIENTACIÓN VOCACIONAL</span>
            <h2>Crear cuenta</h2>
            <p class="auth-lead">Crea una cuenta para guardar y consultar tus resultados.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">Revisa los datos señalados y vuelve a intentarlo.</div>
            @endif

            <form class="auth-form" action="{{ route('register.store') }}" method="POST">
                @csrf
                <div class="field-group">
                    <label for="document_type">Tipo de documento</label>
                    <select id="document_type" name="document_type" required aria-invalid="{{ $errors->has('document_type') ? 'true' : 'false' }}" aria-describedby="document-type-error">
                        <option value="">Selecciona una opción</option>
                        <option value="cedula_ciudadania" @selected(old('document_type') === 'cedula_ciudadania')>Cédula de ciudadanía</option>
                        <option value="tarjeta_identidad" @selected(old('document_type') === 'tarjeta_identidad')>Tarjeta de identidad</option>
                        <option value="cedula_extranjeria" @selected(old('document_type') === 'cedula_extranjeria')>Cédula de extranjería</option>
                    </select>
                    @error('document_type')<span class="field-error" id="document-type-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="document_number">Número de documento</label>
                    <input id="document_number" name="document_number" type="text" value="{{ old('document_number') }}" inputmode="numeric" pattern="[0-9]*" maxlength="30" autocomplete="off" required aria-invalid="{{ $errors->has('document_number') ? 'true' : 'false' }}" aria-describedby="document-number-error">
                    @error('document_number')<span class="field-error" id="document-number-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="name">¿Cómo te llamas?</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="name-error">
                    @error('name')<span class="field-error" id="name-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-error">
                    @error('email')<span class="field-error" id="email-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="gender">¿Cómo describes tu género?</label>
                    <select id="gender" name="gender" required aria-invalid="{{ $errors->has('gender') ? 'true' : 'false' }}" aria-describedby="gender-error">
                        <option value="">Selecciona una opción</option>
                        <option value="mujer" @selected(old('gender') === 'mujer')>Mujer</option>
                        <option value="hombre" @selected(old('gender') === 'hombre')>Hombre</option>
                        <option value="prefiero_no_decir" @selected(old('gender') === 'prefiero_no_decir')>Prefiero no responder</option>
                    </select>
                    @error('gender')<span class="field-error" id="gender-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="password-hint password-error">
                    <span class="field-hint" id="password-hint">Al menos 8 caracteres.</span>
                    @error('password')<span class="field-error" id="password-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="password_confirmation">Confirma tu contraseña</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
                <button class="button button-submit" type="submit">Crear mi espacio <span aria-hidden="true">↗</span></button>
            </form>

            <p class="auth-switch">¿Ya tienes una cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
        </div>
    </section>
</main>
@endsection