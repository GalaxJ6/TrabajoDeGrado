@extends('layouts.app')

@section('title', 'Administrar estudiantes')

@section('content')
<main class="research-page">
    <header class="research-heading">
        <div><span class="section-kicker">ADMINISTRACIÓN · INFORMACIÓN CONFIDENCIAL</span><h1>Estudiantes</h1><p>Consulta la información de las cuentas y sus evaluaciones. Acceso exclusivo para administradores.</p></div>
        <span class="research-lock">ACCESO RESTRINGIDO</span>
    </header>

    <section class="research-table-panel">
        <form class="research-filters students-search" action="{{ route('admin.students.index') }}" method="GET">
            <div class="field-group">
                <label for="student-search">Buscar estudiante</label>
                <input id="student-search" name="search" type="search" value="{{ $search }}" placeholder="Nombre, correo o documento" autocomplete="off">
            </div>
            <div class="research-filter-actions">
                <button class="button button-submit" type="submit">Buscar</button>
                @if ($search !== '')
                    <a class="text-link" href="{{ route('admin.students.index') }}">Limpiar</a>
                @endif
            </div>
        </form>
        <div class="research-overflow"><table class="research-data-table">
            <thead><tr><th>Nombre</th><th>Documento</th><th>Correo</th><th>Género</th><th>Evaluaciones</th><th>Detalle</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    <tr>
                        <th>{{ $student->name }}</th>
                        <td>{{ $student->id }}</td>
                        <td>{{ $student->email }}</td>
                        <td>{{ ['mujer' => 'Mujer', 'hombre' => 'Hombre', 'prefiero_no_decir' => 'Prefiere no responder'][$student->gender] ?? 'Sin especificar' }}</td>
                        <td>{{ $student->assessments_count }}</td>
                        <td><a class="text-link" href="{{ route('admin.students.show', $student) }}">Ver resultados</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><p class="research-empty">{{ $search !== '' ? 'No se encontraron estudiantes con esa búsqueda.' : 'No hay estudiantes registrados.' }}</p></td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $students->links() }}
    </section>
</main>
@endsection
