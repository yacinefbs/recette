@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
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
            <div><h2>Ownership overview</h2><p class="co-muted">Your vehicles, costs and maintenance in one place.</p></div>
            <form method="post" action="{{ route('car-ownership.logout') }}">@csrf<button class="tt-btn tt-btn--ghost" type="submit">Sign out</button></form>
        </div>

        <section class="co-panel co-quick-actions" aria-labelledby="quick-actions-title">
            <div class="co-page-actions"><h2 id="quick-actions-title">Quick actions</h2></div>
            <div class="co-actions">
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.create') }}">Add a vehicle</a>
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.vehicles.index') }}">My vehicles</a>
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.account.index') }}">Account settings</a>
            </div>
        </section>

        <div class="co-grid co-grid--4 co-dashboard-stats">
            <div class="co-stat"><span>Vehicles</span><strong>{{ $vehicles->count() }}</strong><small>In your account</small></div>
            <div class="co-stat"><span>Recorded ownership cost</span><strong>${{ number_format($totalOwnershipCost, 2) }}</strong><small>Purchase prices + recorded expenses</small></div>
            <div class="co-stat"><span>Expenses this month</span><strong>${{ number_format($monthlyExpenses, 2) }}</strong><small>For all your vehicles</small></div>
            <div class="co-stat"><span>Recorded cost per mile</span><strong>{{ $costPerMile === null ? 'Not available' : '$'.number_format($costPerMile, 2) }}</strong><small>{{ $costPerMile === null ? 'Add purchase mileage to calculate' : 'Based on vehicles with mileage data' }}</small></div>
        </div>

        @if ($vehicles->isEmpty())
            <section class="co-panel co-empty mt-4" aria-labelledby="empty-vehicles-title">
                <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                <h2 id="empty-vehicles-title">Add your first vehicle</h2>
                <p>Your dashboard is private to your Car Ownership account. Add a vehicle to begin tracking costs and maintenance.</p>
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.create') }}">Add a vehicle</a>
            </section>
        @else
            <section class="co-panel mt-4" aria-labelledby="vehicles-title">
                <div class="co-page-actions"><div><h2 id="vehicles-title">Your vehicles</h2><p class="co-muted">Open a vehicle to manage its costs and records.</p></div></div>
                <div class="co-grid co-grid--2">
                    @foreach ($vehicles as $vehicle)
                        <article class="co-card co-card--vehicle">
                            <div class="co-vehicle-heading">
                                <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                                <div><h3>{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}</h3><p>{{ number_format($vehicle->current_mileage) }} miles</p></div>
                            </div>
                            <p>{{ $vehicle->expenses_count }} expenses · {{ $vehicle->fuel_records_count }} fuel records · {{ $vehicle->maintenance_schedules_count }} schedules</p>
                            <div class="co-actions">
                                <a class="co-link" href="{{ route('car-ownership.vehicles.show', $vehicle) }}">Overview</a>
                                <a class="co-link" href="{{ route('car-ownership.vehicles.expenses.index', $vehicle) }}">Expenses</a>
                                <a class="co-link" href="{{ route('car-ownership.vehicles.fuel.index', $vehicle) }}">Fuel</a>
                                <a class="co-link" href="{{ route('car-ownership.vehicles.maintenance.index', $vehicle) }}">Maintenance</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <div class="co-grid co-grid--2 mt-4">
                <section class="co-panel" aria-labelledby="maintenance-reminders-title">
                    <div class="co-page-actions"><div><h2 id="maintenance-reminders-title">Upcoming maintenance</h2><p class="co-muted">Due within 30 days or 500 miles</p></div></div>
                    @forelse ($reminders as $item)
                        @php($schedule = $item['schedule'])
                        <a class="co-reminder {{ $item['overdue'] ? 'co-reminder--overdue' : '' }}" href="{{ route('car-ownership.vehicles.maintenance.index', $item['vehicle']) }}">
                            <div><strong>{{ $schedule->task_name }}</strong><span>{{ $item['vehicle']->year }} {{ $item['vehicle']->make }} {{ $item['vehicle']->model }}</span></div>
                            <span>{{ $item['overdue'] ? 'Overdue' : 'Upcoming' }}</span>
                        </a>
                    @empty
                        <p class="co-muted">No maintenance is due soon. Add schedules using your owner's manual.</p>
                    @endforelse
                </section>

                <section class="co-panel" aria-labelledby="recent-transactions-title">
                    <div class="co-page-actions"><div><h2 id="recent-transactions-title">Recent transactions</h2><p class="co-muted">Latest recorded vehicle expenses</p></div></div>
                    @forelse ($recentTransactions as $transaction)
                        <a class="co-list-row" href="{{ route('car-ownership.vehicles.expenses.index', $transaction->vehicle) }}">
                            <div><strong>{{ ucfirst(str_replace('_', ' ', $transaction->category)) }}</strong><span>{{ $transaction->vehicle->year }} {{ $transaction->vehicle->make }} {{ $transaction->vehicle->model }} · {{ $transaction->occurred_on->format('M j, Y') }}</span></div>
                            <strong>${{ number_format($transaction->amount, 2) }}</strong>
                        </a>
                    @empty
                        <p class="co-muted">Expenses you add will appear here.</p>
                    @endforelse
                </section>
            </div>

            <section class="co-panel mt-4" aria-labelledby="maintenance-history-title">
                <div class="co-page-actions"><div><h2 id="maintenance-history-title">Maintenance history</h2><p class="co-muted">Most recent completed service records</p></div></div>
                @forelse ($maintenanceHistory as $record)
                    <a class="co-list-row" href="{{ route('car-ownership.vehicles.maintenance.index', $record->vehicle) }}">
                        <div><strong>{{ $record->task_name }}</strong><span>{{ $record->vehicle->year }} {{ $record->vehicle->make }} {{ $record->vehicle->model }} · {{ $record->service_date->format('M j, Y') }}</span></div>
                        <strong>${{ number_format($record->cost, 2) }}</strong>
                    </a>
                @empty
                    <p class="co-muted">Completed maintenance records will appear here.</p>
                @endforelse
            </section>
        @endif

        <section class="co-panel mt-4" aria-labelledby="account-panel-title">
            <div class="co-page-actions"><h2 id="account-panel-title">Privacy &amp; account</h2></div>
            <div class="co-actions">
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.account.export') }}">Download my data</a>
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.account.index') }}">Account settings</a>
            </div>
            <p class="co-muted mt-3">Vehicle information and records are private to your account. You can export your records or delete your account at any time.</p>
        </section>
    </div>
@endsection
