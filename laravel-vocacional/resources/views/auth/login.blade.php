@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
<main class="auth-shell">
    <aside class="auth-aside">
        <div class="auth-aside-content">
            <span class="auth-kicker">TU PROCESO DE ORIENTACIÓN</span>
            <h1>Retoma la<br><span>exploración.</span></h1>
            <p>Vuelve a tus resultados y sigue descubriendo caminos académicos que conecten con tus intereses.</p>
            <div class="auth-aside-decoration" aria-hidden="true"><span>R</span><i></i><b></b></div>
        </div>
        <span class="auth-aside-foot">TUS INTERESES TAMBIÉN CUENTAN</span>
    </aside>

    <section class="auth-panel">
        <div class="auth-form-wrap">
            <div class="mobile-brand brand">
                <img class="brand-logo" src="{{ asset('images/universidad-nacional-colombia.png') }}" alt="Universidad Nacional de Colombia">
            </div>
            <span class="section-kicker">PLATAFORMA DE ORIENTACIÓN VOCACIONAL</span>
            <h2>Inicia sesión</h2>
            <p class="auth-lead">Nos alegra verte de nuevo.</p>

            @if ($errors->any())
                <div class="form-alert" role="alert">Revisa los datos señalados y vuelve a intentarlo.</div>
            @endif

            <form class="auth-form" action="{{ route('login.store') }}" method="POST">
                @csrf
                <div class="field-group">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-error">
                    @error('email')<span class="field-error" id="email-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-error">
                    @error('password')<span class="field-error" id="password-error">{{ $message }}</span>@enderror
                </div>
                <label class="check-label"><input type="checkbox" name="remember" value="1"><span>Recordar mi sesión</span></label>
                <button class="button button-submit" type="submit">Entrar a mi espacio <span aria-hidden="true">↗</span></button>
            </form>

            <p class="auth-switch">¿Aún no tienes cuenta? <a href="{{ route('register') }}">Crea tu espacio</a></p>
        </div>
    </section>
</main>
@endsection