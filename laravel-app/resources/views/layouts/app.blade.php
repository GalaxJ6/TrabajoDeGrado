<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101c3a">
    <title>@yield('title', 'Nébula') | Nébula</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('nebula.css') }}">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="Nébula, página de inicio">
            <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
            <span>Nébula</span>
        </a>

        <nav class="main-nav" aria-label="Navegación principal">
            @auth
                <a class="nav-link {{ request()->routeIs('tasks.*') ? 'is-current' : '' }}" href="{{ route('tasks.index') }}">Mis tareas</a>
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
            <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
            <span>Nébula</span>
        </a>
        <span>Un poco más de calma para cada día.</span>
        <span>© {{ date('Y') }} Nébula</span>
    </footer>
</body>
</html>