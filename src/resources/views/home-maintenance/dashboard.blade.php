@extends('pages.layout', ['wide' => true])

@section('content')
    <div class="hm-content">
        @if (session('status'))
            <div class="hm-alert" role="status">{{ session('status') }}</div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h2 class="hm-section-heading">Your home overview</h2>
                <p class="hm-muted mb-0">Your properties and task details are visible only to your signed-in account.</p>
            </div>
            <div class="hm-actions">
                <a class="hm-button hm-button--light" href="{{ route('home-maintenance.properties.create') }}"><i class="fas fa-plus"></i> Add property</a>
                @if ($properties->isNotEmpty())
                    <a class="hm-button" href="{{ route('home-maintenance.tasks.create') }}"><i class="fas fa-plus"></i> Add task</a>
                @endif
            </div>
        </div>

        <div class="hm-stats" aria-label="Maintenance summary">
            <div class="hm-stat"><span>Properties</span><strong>{{ $stats['properties'] }}</strong></div>
            <div class="hm-stat"><span>Open tasks</span><strong>{{ $stats['pending'] }}</strong></div>
            <div class="hm-stat"><span>Overdue tasks</span><strong>{{ $stats['overdue'] }}</strong></div>
            <div class="hm-stat"><span>Due in 30 days</span><strong>{{ $stats['due_soon'] }}</strong></div>
        </div>

        <section class="hm-panel">
            <h2>Your properties</h2>
            @if ($properties->isEmpty())
                <p class="hm-muted">Add your first property to start organizing its maintenance.</p>
                <a class="hm-button" href="{{ route('home-maintenance.properties.create') }}">Add a property</a>
            @else
                <div class="hm-grid">
                    @foreach ($properties as $property)
                        <article class="hm-card">
                            <span class="hm-card__icon"><i class="fas fa-home"></i></span>
                            <h3>{{ $property->name }}</h3>
                            <p>
                                {{ str_replace('_', ' ', $property->property_type) }}
                                @if ($property->year_built) · Built {{ $property->year_built }} @endif
                                @if ($property->square_feet) · {{ number_format($property->square_feet) }} sq ft @endif
                                <br>{{ $property->tasks_count }} {{ \Illuminate\Support\Str::plural('task', $property->tasks_count) }}
                            </p>
                            <div class="hm-property-actions">
                                <a class="hm-text-link" href="{{ route('home-maintenance.properties.edit', $property) }}">Edit property</a>
                                <form class="hm-inline-form" method="POST" action="{{ route('home-maintenance.properties.destroy', $property) }}" onsubmit="return confirm('Delete this property and all of its maintenance tasks?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="hm-delete-button" type="submit">Delete</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="hm-panel">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h2>Maintenance tasks</h2>
                    <p class="hm-muted">Showing up to 30 most recently scheduled tasks. Set a due date to include a task in overdue and due-soon counts.</p>
                </div>
                @if ($properties->isNotEmpty())
                    <a class="hm-text-link" href="{{ route('home-maintenance.tasks.create') }}">Add a task <i class="fas fa-arrow-right"></i></a>
                @endif
            </div>
            @if ($tasks->isEmpty())
                <p class="hm-muted mb-0">No tasks yet. Create a task when you are ready to plan a repair, inspection or routine check.</p>
            @else
                <ul class="hm-list">
                    @foreach ($tasks as $task)
                        @php
                            $isOverdue = !$task->completed_at && $task->due_date && $task->due_date->lt(today());
                            $isDueSoon = !$task->completed_at && $task->due_date && !$isOverdue && $task->due_date->lte(today()->addDays(30));
                        @endphp
                        <li class="hm-list-item">
                            <span class="hm-badge {{ $task->completed_at ? 'hm-badge--success' : ($isOverdue ? 'hm-badge--danger' : '') }}">
                                {{ $task->completed_at ? 'Complete' : ($isOverdue ? 'Overdue' : ($isDueSoon ? 'Due soon' : 'Open')) }}
                            </span>
                            <div>
                                <strong>{{ $task->title }}</strong>
                                <div class="hm-muted">
                                    {{ $task->property->name }} · {{ \App\Support\HomeMaintenanceContent::CATEGORIES[$task->category] ?? 'General' }}
                                    @if ($task->due_date) · Due {{ $task->due_date->format('M j, Y') }} @endif
                                    @if ($task->completed_at) · Completed {{ $task->completed_at->format('M j, Y') }} @endif
                                </div>
                                @if ($task->description)<p class="mb-1 mt-2">{{ $task->description }}</p>@endif
                                @if ($task->estimated_cost !== null)<small class="hm-muted">Your estimate: {{ number_format((float) $task->estimated_cost, 2) }}</small>@endif
                            </div>
                            <div class="hm-task-actions">
                                <a class="hm-text-link" href="{{ route('home-maintenance.tasks.edit', $task) }}">Edit</a>
                                <form class="hm-inline-form" method="POST" action="{{ route('home-maintenance.tasks.destroy', $task) }}" onsubmit="return confirm('Delete this maintenance task?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="hm-delete-button" type="submit">Delete</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
