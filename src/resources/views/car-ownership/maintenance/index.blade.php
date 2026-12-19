@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=1') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Maintenance manager</span>
            <h1>{{ $vehicle->make }} {{ $vehicle->model }} <span>maintenance</span></h1>
            <p class="tt-lead">Create your own service schedules and record completed maintenance.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('car-ownership.vehicles.show', $vehicle) }}">{{ $vehicle->make }} {{ $vehicle->model }}</a></li>
                <li aria-current="page">Maintenance</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
        <p class="co-disclaimer">No universal service intervals are assumed. Use the schedule in your owner's manual or the manufacturer's guidance for this vehicle.</p>

        <section class="co-panel mt-4">
            <div class="co-section__heading">
                <span class="co-eyebrow">User-defined intervals</span>
                <h2>Add a maintenance <span>schedule</span></h2>
                <p>Set a date, mileage, or both. Intervals are optional and are only used when you provide the last service date or mileage.</p>
            </div>
            <form method="post" action="{{ route('car-ownership.vehicles.maintenance.schedules.store', $vehicle) }}">
                @csrf
                <div class="co-form-grid">
                    <label class="co-field"><span>Service</span><input name="task_name" maxlength="160" placeholder="Oil change, tire rotation..." value="{{ old('task_name') }}" required></label>
                    <label class="co-field"><span>Last service date</span><input type="date" name="last_service_date" max="{{ now()->toDateString() }}" value="{{ old('last_service_date') }}"></label>
                    <label class="co-field"><span>Last service mileage (miles)</span><input type="number" name="last_service_mileage" min="0" max="2000000" value="{{ old('last_service_mileage') }}"></label>
                    <label class="co-field"><span>Repeat every (days)</span><input type="number" name="interval_days" min="1" max="36500" value="{{ old('interval_days') }}"></label>
                    <label class="co-field"><span>Repeat every (miles)</span><input type="number" name="interval_miles" min="1" max="1000000" value="{{ old('interval_miles') }}"></label>
                    <label class="co-field"><span>Next due date</span><input type="date" name="next_due_date" value="{{ old('next_due_date') }}"></label>
                    <label class="co-field"><span>Next due mileage (miles)</span><input type="number" name="next_due_mileage" min="0" max="2000000" value="{{ old('next_due_mileage') }}"></label>
                    <label class="co-field"><span>Notes</span><input name="notes" maxlength="5000" value="{{ old('notes') }}"></label>
                </div>
                <button class="tt-btn tt-btn--primary co-primary" type="submit">Save schedule</button>
            </form>
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions"><h2>Scheduled maintenance</h2></div>
            @forelse ($schedules as $schedule)
                <article class="co-maintenance-item">
                    <div class="co-list-row">
                        <div>
                            <strong>{{ $schedule->task_name }}</strong>
                            <span>
                                @if ($schedule->next_due_date)Due {{ $schedule->next_due_date->format('M j, Y') }}@endif
                                @if ($schedule->next_due_date && $schedule->next_due_mileage) · @endif
                                @if ($schedule->next_due_mileage)At {{ number_format($schedule->next_due_mileage) }} miles@endif
                            </span>
                            @if ($schedule->notes)<span>{{ $schedule->notes }}</span>@endif
                        </div>
                        <div class="co-actions">
                            <details><summary>Edit schedule</summary>
                                <form method="post" action="{{ route('car-ownership.vehicles.maintenance.schedules.update', [$vehicle, $schedule]) }}" class="co-edit-form">
                                    @csrf
                                    @method('PATCH')
                                    <label class="co-field"><span>Service</span><input name="task_name" maxlength="160" value="{{ $schedule->task_name }}" required></label>
                                    <label class="co-field"><span>Last service date</span><input type="date" name="last_service_date" max="{{ now()->toDateString() }}" value="{{ $schedule->last_service_date?->format('Y-m-d') }}"></label>
                                    <label class="co-field"><span>Last service mileage</span><input type="number" name="last_service_mileage" min="0" value="{{ $schedule->last_service_mileage }}"></label>
                                    <label class="co-field"><span>Repeat every days</span><input type="number" name="interval_days" min="1" value="{{ $schedule->interval_days }}"></label>
                                    <label class="co-field"><span>Repeat every miles</span><input type="number" name="interval_miles" min="1" value="{{ $schedule->interval_miles }}"></label>
                                    <label class="co-field"><span>Next due date</span><input type="date" name="next_due_date" value="{{ $schedule->next_due_date?->format('Y-m-d') }}"></label>
                                    <label class="co-field"><span>Next due mileage</span><input type="number" name="next_due_mileage" min="0" value="{{ $schedule->next_due_mileage }}"></label>
                                    <label class="co-field"><span>Notes</span><input name="notes" maxlength="5000" value="{{ $schedule->notes }}"></label>
                                    <button class="tt-btn tt-btn--primary co-primary" type="submit">Save changes</button>
                                </form>
                            </details>
                            <form method="post" action="{{ route('car-ownership.vehicles.maintenance.schedules.destroy', [$vehicle, $schedule]) }}" onsubmit="return confirm('Delete this schedule? Service history will remain.');">
                                @csrf
                                @method('DELETE')
                                <button class="co-danger-button" type="submit">Delete schedule</button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <p class="co-muted">No schedules yet. Add one using your manufacturer's recommended interval.</p>
            @endforelse
        </section>

        <section class="co-panel mt-4">
            <div class="co-section__heading">
                <span class="co-eyebrow">Service history</span>
                <h2>Record completed <span>maintenance</span></h2>
                <p>Maintenance costs are also added to your expense history.</p>
            </div>
            <form method="post" action="{{ route('car-ownership.vehicles.maintenance.records.store', $vehicle) }}">
                @csrf
                <div class="co-form-grid">
                    <label class="co-field"><span>Scheduled item (optional)</span>
                        <select name="schedule_id">
                            <option value="">Record without a schedule</option>
                            @foreach ($schedules as $schedule)
                                <option value="{{ $schedule->id }}" @selected(old('schedule_id') == $schedule->id)>{{ $schedule->task_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="co-field"><span>Service name</span><input name="task_name" maxlength="160" value="{{ old('task_name') }}" required></label>
                    <label class="co-field"><span>Completion date</span><input type="date" name="service_date" max="{{ now()->toDateString() }}" value="{{ old('service_date', now()->toDateString()) }}" required></label>
                    <label class="co-field"><span>Mileage (miles)</span><input type="number" name="mileage" min="0" max="2000000" value="{{ old('mileage') }}"></label>
                    <label class="co-field"><span>Service cost (USD)</span><input type="number" name="cost" min="0" max="99999999" step="0.01" value="{{ old('cost', 0) }}"></label>
                    <label class="co-field"><span>Notes</span><input name="notes" maxlength="5000" value="{{ old('notes') }}"></label>
                </div>
                <button class="tt-btn tt-btn--primary co-primary" type="submit">Save service record</button>
            </form>
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions"><h2>Completed services</h2><span class="co-muted">{{ $records->total() }} records</span></div>
            @forelse ($records as $record)
                <div class="co-list-row">
                    <div><strong>{{ $record->task_name }}</strong><span>{{ $record->service_date->format('M j, Y') }}{{ $record->mileage !== null ? ' · '.number_format($record->mileage).' mi' : '' }}{{ $record->notes ? ' · '.$record->notes : '' }}</span></div>
                    <strong>${{ number_format((float) $record->cost, 2) }}</strong>
                </div>
            @empty
                <p class="co-muted">No service records yet.</p>
            @endforelse
            {{ $records->links() }}
        </section>
    </div>
@endsection
