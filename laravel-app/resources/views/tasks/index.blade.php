@extends('layouts.app')

@section('title', 'Mis tareas')

@section('content')
<main class="tasks-page">
    <section class="tasks-heading">
        <div>
            <span class="section-kicker">TU ESPACIO PERSONAL</span>
            <h1>Hola, {{ str($user->name)->before(' ') }}<span class="wave-mark">✳</span></h1>
            <p>Un paso a la vez. ¿Qué te gustaría sacar adelante?</p>
        </div>
        <div class="date-stamp"><span>HOY</span><strong>{{ now()->translatedFormat('d') }}</strong><small>{{ now()->translatedFormat('F Y') }}</small></div>
    </section>

    <section class="task-overview" aria-label="Resumen de tareas">
        <div class="overview-item"><span class="overview-icon overview-blue">↗</span><span class="overview-label">Por hacer</span><strong>{{ $pendingCount }}</strong></div>
        <div class="overview-item"><span class="overview-icon overview-lilac">✓</span><span class="overview-label">Completadas</span><strong>{{ $completedCount }}</strong></div>
        <div class="overview-note"><span class="note-icon">✳</span><span><strong>Tu propio ritmo</strong><small>Un avance pequeño también cuenta.</small></span></div>
    </section>

    <div class="task-workspace">
        <section class="task-create-panel">
            <div class="panel-heading">
                <div><span class="section-kicker">UNA COSA A LA VEZ</span><h2>Nueva tarea</h2></div>
                <span class="plus-mark" aria-hidden="true">+</span>
            </div>
            <form class="task-create-form" action="{{ route('tasks.store') }}" method="POST">
                @csrf
                <div class="field-group">
                    <label for="new-title">¿Qué tienes en mente?</label>
                    <input id="new-title" name="title" type="text" value="{{ old('title') }}" maxlength="160" placeholder="Escribe una tarea" required>
                    @error('title')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="new-description">Un detalle más <span class="optional-label">OPCIONAL</span></label>
                    <textarea id="new-description" name="description" rows="3" maxlength="2000" placeholder="Añade una nota si te ayuda">{{ old('description') }}</textarea>
                    @error('description')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="new-due-date">Fecha límite <span class="optional-label">OPCIONAL</span></label>
                    <input id="new-due-date" name="due_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('due_date') }}">
                    @error('due_date')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <button class="button button-dark button-full" type="submit">Añadir tarea <span aria-hidden="true">↗</span></button>
            </form>
        </section>

        <section class="task-list-panel">
            <div class="task-list-heading">
                <div><span class="section-kicker">TU LISTA</span><h2>Mis tareas <span class="count-badge">{{ $tasks->count() }}</span></h2></div>
                <span class="list-date">{{ now()->translatedFormat('l, d F') }}</span>
            </div>

            @if ($tasks->isEmpty())
                <div class="empty-state">
                    <span class="empty-orbit" aria-hidden="true"><span>✳</span></span>
                    <h3>Todo empieza con una idea.</h3>
                    <p>Añade tu primera tarea y dale un lugar en tu día.</p>
                </div>
            @else
                <div class="task-list">
                    @foreach ($tasks as $task)
                        <article class="task-row {{ $task->completed ? 'task-is-complete' : '' }}">
                            <form class="task-edit-form" action="{{ route('tasks.update', $task) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="completed" value="0">
                                <label class="task-check" aria-label="Marcar {{ $task->title }} como {{ $task->completed ? 'pendiente' : 'completada' }}">
                                    <input type="checkbox" name="completed" value="1" {{ $task->completed ? 'checked' : '' }} onchange="this.form.requestSubmit()">
                                    <span aria-hidden="true"></span>
                                </label>
                                <div class="task-fields">
                                    <label class="visually-hidden" for="task-title-{{ $task->id }}">Título</label>
                                    <input class="task-title-input" id="task-title-{{ $task->id }}" name="title" type="text" value="{{ $task->title }}" maxlength="160" required>
                                    <label class="visually-hidden" for="task-description-{{ $task->id }}">Detalle</label>
                                    <input class="task-description-input" id="task-description-{{ $task->id }}" name="description" type="text" value="{{ $task->description }}" maxlength="2000" placeholder="Añade un detalle">
                                    @if ($task->due_date)
                                        <span class="task-due-date">{{ $task->due_date->translatedFormat('d M') }}</span>
                                    @endif
                                </div>
                                <input type="hidden" name="due_date" value="{{ $task->due_date?->toDateString() }}">
                                <button class="icon-button task-save-button" type="submit" aria-label="Guardar cambios de {{ $task->title }}" title="Guardar cambios">↵</button>
                            </form>
                            <form class="task-delete-form" action="{{ route('tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('¿Eliminar esta tarea?')">
                                @csrf
                                @method('DELETE')
                                <button class="icon-button delete-button" type="submit" aria-label="Eliminar {{ $task->title }}" title="Eliminar tarea">×</button>
                            </form>
                        </article>
                    @endforeach
                </div>
                <p class="list-footnote"><span class="note-icon">✳</span> Tu progreso es tuyo. Sigue a tu ritmo.</p>
            @endif
        </section>
    </div>
</main>
@endsection