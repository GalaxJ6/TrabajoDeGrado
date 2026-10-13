<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#142b4b">
    <title>@yield('title', 'Orientación STEM') | Orientación STEM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('nebula.css') }}?v=3">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="Orientación STEM, página de inicio">
            <img class="brand-logo" src="{{ asset('images/universidad-nacional-colombia.png') }}" alt="Universidad Nacional de Colombia">
        </a>

        <nav class="main-nav" aria-label="Navegación principal">
            @auth
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-current' : '' }}" href="{{ route('dashboard') }}">Mi panel</a>
                <a class="nav-link {{ request()->routeIs('assessments.*') ? 'is-current' : '' }}" href="{{ route('assessments.create') }}">Test vocacional</a>
                <a class="nav-link {{ request()->routeIs('research.*') ? 'is-current' : '' }}" href="{{ route('research.index') }}">Datos recopilados</a>
                @if (auth()->user()->is_admin)
                    <a class="nav-link {{ request()->routeIs('admin.students.*') ? 'is-current' : '' }}" href="{{ route('admin.students.index') }}">Administrar estudiantes</a>
                @endif
                <span class="user-chip"><span class="user-initial">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>{{ auth()->user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="nav-link nav-button" type="submit">Cerrar sesión</button>
                </form>
            @else
                <a class="nav-link" href="{{ route('login') }}">Iniciar sesión</a>
                <a class="button button-small button-dark" href="{{ route('register') }}">Crear cuenta <span aria-hidden="true">↗</span></a>
            @endauth
        </nav>
    </header>

    @if (session('status'))
        <div class="flash-message" role="status">{{ session('status') }}</div>
    @endif

    @yield('content')

    <footer class="site-footer">
        <a class="brand brand-footer" href="{{ route('home') }}">
            <img class="brand-logo" src="{{ asset('images/universidad-nacional-colombia.png') }}" alt="Universidad Nacional de Colombia">
        </a>
        <span>Explora tus intereses. Decide con más contexto.</span>
        <span>© {{ date('Y') }} Ruta STEM</span>
    </footer>
</body>
</html>