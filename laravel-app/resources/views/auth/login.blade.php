@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
<main class="auth-shell">
    <aside class="auth-aside">
        <div class="auth-aside-content">
            <span class="auth-kicker">QUÉ BUENO TENERTE DE VUELTA</span>
            <h1>Retoma tu<br><span>propio ritmo.</span></h1>
            <p>Tu espacio te espera. Vuelve a tus ideas y sigue desde donde lo dejaste.</p>
            <div class="auth-aside-decoration" aria-hidden="true"><span>✳</span><i></i><b></b></div>
        </div>
        <span class="auth-aside-foot">UN DÍA A LA VEZ TAMBIÉN ES AVANZAR</span>
    </aside>

    <section class="auth-panel">
        <div class="auth-form-wrap">
            <div class="mobile-brand brand">
                <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span>Nébula</span>
            </div>
            <span class="section-kicker">TU ESPACIO PERSONAL</span>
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
                    <div class="field-label-row"><label for="password">Contraseña</label><a class="subtle-link" href="mailto:hola@nebula.local?subject=Ayuda%20con%20mi%20cuenta">¿Necesitas ayuda?</a></div>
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