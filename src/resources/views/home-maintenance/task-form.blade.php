@extends('pages.layout', ['wide' => true])

@section('content')
    <div class="hm-content">
        @if ($errors->any())
            <div class="hm-alert hm-alert--error" role="alert">
                <strong>Please review the form:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <section class="hm-panel">
            <h2>{{ $pageTitle }}</h2>
            <form method="POST" action="{{ $formAction }}">
                @csrf
                @if ($method !== 'POST') @method($method) @endif
                <div class="hm-form-grid">
                    <div class="hm-field">
                        <label for="property_id">Property</label>
                        <select id="property_id" name="property_id" required>
                            @foreach ($properties as $property)
                                <option value="{{ $property->id }}" @selected((string) old('property_id', $task->property_id) === (string) $property->id)>{{ $property->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="title">Task</label>
                        <input id="title" name="title" maxlength="160" required value="{{ old('title', $task->title) }}" placeholder="For example, inspect the water heater">
                    </div>
                    <div class="hm-field">
                        <label for="category">Category</label>
                        <select id="category" name="category" required>
                            @foreach ($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', $task->category ?? 'general') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="due_date">Due date</label>
                        <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $task->due_date ? $task->due_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="hm-field">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority" required>
                            @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('priority', $task->priority ?? 'normal') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="estimated_cost">Your estimated cost</label>
                        <input id="estimated_cost" name="estimated_cost" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('estimated_cost', $task->estimated_cost) }}">
                        <small class="hm-help">Optional. No currency conversion is applied.</small>
                    </div>
                    @if ($method !== 'POST')
                        <div class="hm-field">
                            <label for="completed_date">Completed on</label>
                            <input id="completed_date" name="completed_date" type="date" max="{{ today()->format('Y-m-d') }}" value="{{ old('completed_date', $task->completed_at ? $task->completed_at->format('Y-m-d') : '') }}">
                            <small class="hm-help">Leave blank to mark the task as open.</small>
                        </div>
                    @endif
                    <div class="hm-field" style="grid-column:1/-1">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" maxlength="2000">{{ old('description', $task->description) }}</textarea>
                    </div>
                    <div class="hm-field" style="grid-column:1/-1">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" maxlength="4000">{{ old('notes', $task->notes) }}</textarea>
                    </div>
                </div>
                <div class="hm-actions">
                    <button class="hm-button" type="submit">Save task</button>
                    <a class="hm-button hm-button--light" href="{{ route('home-maintenance.dashboard') }}">Cancel</a>
                </div>
            </form>
        </section>
    </div>
@endsection
