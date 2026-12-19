@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=1') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Car Ownership Assistant</span>
            <h1>Your <span>dashboard</span></h1>
            <p class="tt-lead">Welcome, {{ $owner->name }}. Here is a summary of your saved vehicle records.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.landing') }}">Car Ownership Assistant</a></li>
                <li aria-current="page">Dashboard</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        <div class="co-page-actions">
            <h2>Ownership overview</h2>
            <div class="co-actions">
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.vehicles.index') }}">My vehicles</a>
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.create') }}">Add vehicle</a>
            </div>
        </div>

        <div class="co-grid co-grid--3">
            <div class="co-stat"><span>Vehicles</span><strong>{{ $vehicles->count() }}</strong></div>
            <div class="co-stat"><span>All recorded expenses</span><strong>${{ number_format($totalExpenses, 2) }}</strong></div>
            <div class="co-stat"><span>This month's expenses</span><strong>${{ number_format($monthlyExpenses, 2) }}</strong></div>
        </div>

        @if ($vehicles->isEmpty())
            <section class="co-panel co-empty mt-4">
                <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                <h2>Add your first vehicle</h2>
                <p>Your dashboard is private to your Car Ownership account. Add a vehicle to begin tracking costs and maintenance.</p>
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.create') }}">Add a vehicle</a>
            </section>
        @else
            <section class="co-panel mt-4">
                <div class="co-page-actions">
                    <div><h2>Your vehicles</h2><p class="co-muted">Each vehicle has separate expense, fuel and maintenance records.</p></div>
                </div>
                <div class="co-grid co-grid--2">
                    @foreach ($vehicles as $vehicle)
                        <a class="co-card co-card--link" href="{{ route('car-ownership.vehicles.show', $vehicle) }}">
                            <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                            <h3>{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}</h3>
                            <p>{{ number_format($vehicle->current_mileage) }} miles · {{ $vehicle->expenses_count }} expenses · {{ $vehicle->maintenance_schedules_count }} maintenance schedules</p>
                            <span class="co-link">View vehicle dashboard <span aria-hidden="true">&rarr;</span></span>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="co-panel mt-4">
                <div class="co-page-actions"><h2>Maintenance reminders</h2><span class="co-muted">Based on schedules you set</span></div>
                @forelse ($reminders as $item)
                    @php($schedule = $item['schedule'])
                    <a class="co-reminder {{ $item['overdue'] ? 'co-reminder--overdue' : '' }}" href="{{ route('car-ownership.vehicles.maintenance.index', $item['vehicle']) }}">
                        <div>
                            <strong>{{ $schedule->task_name }}</strong>
                            <span>{{ $item['vehicle']->year }} {{ $item['vehicle']->make }} {{ $item['vehicle']->model }}</span>
                        </div>
                        <span>{{ $item['overdue'] ? 'Overdue' : 'Upcoming' }}</span>
                    </a>
                @empty
                    <p class="co-muted">No maintenance is due soon. Add schedules using the recommendations in your owner's manual.</p>
                @endforelse
            </section>
        @endif

        <section class="co-panel mt-4">
            <div class="co-page-actions"><h2>Privacy &amp; account</h2></div>
            <div class="co-actions">
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.account.export') }}">Download my data</a>
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.account.index') }}">Account settings</a>
                <form method="post" action="{{ route('car-ownership.logout') }}">@csrf<button class="tt-btn tt-btn--ghost" type="submit">Sign out</button></form>
            </div>
            <p class="co-muted mt-3">Vehicle information and records are private to your account. You can export your records or delete your account at any time.</p>
        </section>
    </div>
@endsection
