<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('tasks.index', [
            'user' => $user,
            'tasks' => $user->tasks()
                ->orderBy('completed')
                ->orderByRaw('due_date IS NULL')
                ->orderBy('due_date')
                ->latest()
                ->get(),
            'pendingCount' => $user->tasks()->where('completed', false)->count(),
            'completedCount' => $user->tasks()->where('completed', true)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'title.required' => 'Escribe un título para la tarea.',
            'title.max' => 'El título no puede superar los 160 caracteres.',
            'description.max' => 'La descripción no puede superar los 2.000 caracteres.',
            'due_date.date' => 'Selecciona una fecha válida.',
            'due_date.after_or_equal' => 'La fecha debe ser hoy o posterior.',
        ]);

        $request->user()->tasks()->create($validated);

        return redirect()->route('tasks.index')->with('status', 'La tarea quedó guardada.');
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $ownedTask = $request->user()->tasks()->findOrFail($task->getKey());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
            'completed' => ['sometimes', 'boolean'],
        ], [
            'title.required' => 'Escribe un título para la tarea.',
            'title.max' => 'El título no puede superar los 160 caracteres.',
            'description.max' => 'La descripción no puede superar los 2.000 caracteres.',
            'due_date.date' => 'Selecciona una fecha válida.',
        ]);

        $validated['completed'] = $request->boolean('completed');
        $ownedTask->update($validated);

        return redirect()->route('tasks.index')->with('status', 'Los cambios se guardaron.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $request->user()->tasks()->findOrFail($task->getKey())->delete();

        return redirect()->route('tasks.index')->with('status', 'La tarea se eliminó.');
    }
}
