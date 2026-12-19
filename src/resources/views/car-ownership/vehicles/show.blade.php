@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Vehicle dashboard</span>
            <h1>{{ $vehicle->year }} {{ $vehicle->make }} <span>{{ $vehicle->model }}</span></h1>
            <p class="tt-lead">{{ $vehicle->trim ?: ucfirst(str_replace('_', ' ', $vehicle->fuel_type)) }} · {{ number_format($vehicle->current_mileage) }} miles</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('car-ownership.vehicles.index') }}">My Vehicles</a></li>
                <li aria-current="page">{{ $vehicle->make }} {{ $vehicle->model }}</li>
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
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.vehicles.edit', $vehicle) }}">Edit vehicle</a>
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.expenses.index', $vehicle) }}">Add expense</a>
            </div>
        </div>
        <div class="co-grid co-grid--4">
            <div class="co-stat"><span>Current mileage</span><strong>{{ number_format($vehicle->current_mileage) }} mi</strong></div>
            <div class="co-stat"><span>Recorded expenses</span><strong>${{ number_format($totalExpenses, 2) }}</strong></div>
            <div class="co-stat"><span>Fuel entries</span><strong>{{ $vehicle->fuelRecords->count() }}</strong></div>
            <div class="co-stat"><span>Maintenance reminders</span><strong>{{ $upcomingMaintenance->count() }}</strong></div>
        </div>

        <section class="co-panel mt-4">
            <div class="co-page-actions"><h2>Vehicle details</h2><span class="co-tag">Private to your account</span></div>
            <div class="co-details-grid">
                <p><strong>Year / make / model</strong><span>{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}</span></p>
                <p><strong>Fuel type</strong><span>{{ ucfirst(str_replace('_', ' ', $vehicle->fuel_type)) }}</span></p>
                <p><strong>Purchased</strong><span>{{ $vehicle->purchase_date?->format('M j, Y') ?? 'Not recorded' }}</span></p>
                <p><strong>Purchase price</strong><span>{{ $vehicle->purchase_price === null ? 'Not recorded' : '$'.number_format((float) $vehicle->purchase_price, 2) }}</span></p>
                <p><strong>VIN</strong><span>{{ $vehicle->vin ? substr($vehicle->vin, 0, 3).'••••••••••'.substr($vehicle->vin, -4) : 'Not recorded' }}</span></p>
                <p><strong>Estimated market value</strong><span>Not available — no valuation provider is connected.</span></p>
            </div>
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions">
                <div><h2>Maintenance reminders</h2><p class="co-muted">Schedules are based on dates and mileage you enter, not universal intervals.</p></div>
                <a class="co-link" href="{{ route('car-ownership.vehicles.maintenance.index', $vehicle) }}">Manage maintenance</a>
            </div>
            @forelse ($upcomingMaintenance as $schedule)
                @php
                    $overdue = ($schedule->next_due_date && $schedule->next_due_date->lt(today()))
                        || ($schedule->next_due_mileage !== null && $schedule->next_due_mileage < $vehicle->current_mileage);
                @endphp
                <div class="co-reminder {{ $overdue ? 'co-reminder--overdue' : '' }}">
                    <strong>{{ $schedule->task_name }}</strong>
                    <span>
                        @if ($schedule->next_due_date)Due {{ $schedule->next_due_date->format('M j, Y') }}@endif
                        @if ($schedule->next_due_date && $schedule->next_due_mileage) · @endif
                        @if ($schedule->next_due_mileage)
                            At {{ number_format($schedule->next_due_mileage) }} miles
                        @endif
                    </span>
                    <span class="co-tag {{ $overdue ? 'co-tag--overdue' : '' }}">{{ $overdue ? 'Overdue' : 'Upcoming' }}</span>
                </div>
            @empty
                <p class="co-muted">No upcoming reminders. Add maintenance schedules based on your owner's manual.</p>
            @endforelse
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions">
                <div><h2>Recent expenses</h2><p class="co-muted">Fuel-tracker purchases are included in these totals.</p></div>
                <a class="co-link" href="{{ route('car-ownership.vehicles.expenses.index', $vehicle) }}">View all expenses</a>
            </div>
            @forelse ($vehicle->expenses as $expense)
                <div class="co-list-row">
                    <div><strong>{{ ucfirst($expense->category) }}</strong><span>{{ $expense->description ?: 'No description' }} · {{ $expense->occurred_on->format('M j, Y') }}</span></div>
                    <strong>${{ number_format((float) $expense->amount, 2) }}</strong>
                </div>
            @empty
                <p class="co-muted">No expenses recorded yet.</p>
            @endforelse
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions">
                <div><h2>Fuel history</h2><p class="co-muted">US gallons and miles are used by default. Electric vehicles can record kWh.</p></div>
                <a class="co-link" href="{{ route('car-ownership.vehicles.fuel.index', $vehicle) }}">Open fuel tracker</a>
            </div>
            @forelse ($vehicle->fuelRecords->sortByDesc('filled_on')->take(5) as $record)
                <div class="co-list-row">
                    <div><strong>{{ $record->filled_on->format('M j, Y') }} · {{ number_format($record->mileage) }} mi</strong><span>{{ number_format((float) $record->quantity, 2) }} {{ $record->quantity_unit }} at ${{ number_format((float) $record->price_per_unit, 3) }} per {{ $record->quantity_unit }}</span></div>
                    <strong>${{ number_format((float) $record->total_cost, 2) }}</strong>
                </div>
            @empty
                <p class="co-muted">No fuel or charging records yet.</p>
            @endforelse
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions">
                <div><h2>Total Cost of Ownership</h2><p class="co-muted">Your dashboard estimate uses recorded expenses and purchase details.</p></div>
                <a class="co-link" href="{{ route('car-ownership.cost-calculator') }}">Open cost calculator</a>
            </div>
            <div class="co-grid co-grid--3">
                <div class="co-stat"><span>Recorded ownership cost</span><strong>${{ number_format($totalOwnershipCost, 2) }}</strong></div>
                <div class="co-stat"><span>Monthly / annualized ownership cost</span><strong>{{ $monthlyOwnershipCost === null ? 'Add purchase date' : '$'.number_format($monthlyOwnershipCost, 2).' / $'.number_format($annualOwnershipCost, 2) }}</strong></div>
                <div class="co-stat"><span>Recorded cost per mile</span><strong>{{ $costPerMile === null ? 'Add purchase mileage' : '$'.number_format($costPerMile, 2) }}</strong></div>
            </div>
            <p class="co-muted mt-3">
                Expenses this month: ${{ number_format($monthlyExpenses, 2) }} · Expenses this year: ${{ number_format($annualExpenses, 2) }}
                @if ($milesDriven !== null)
                    · Miles since purchase: {{ number_format($milesDriven) }}
                @endif
            </p>
            <p class="co-disclaimer">Loan principal is not added separately. Add only loan interest under Financing to avoid counting the purchase price twice. No resale value is assumed.</p>
        </section>

        <form method="post" action="{{ route('car-ownership.vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Delete this vehicle and all its recorded data? This cannot be undone.');" class="co-delete-form">
            @csrf
            @method('DELETE')
            <button type="submit" class="co-danger-button">Delete vehicle and records</button>
        </form>
    </div>
@endsection
