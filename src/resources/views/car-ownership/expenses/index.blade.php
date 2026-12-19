@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=1') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Expense tracker</span>
            <h1>{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }} <span>expenses</span></h1>
            <p class="tt-lead">Record costs in USD and review the expenses associated with this vehicle.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('car-ownership.vehicles.show', $vehicle) }}">{{ $vehicle->make }} {{ $vehicle->model }}</a></li>
                <li aria-current="page">Expenses</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif

        <section class="co-panel">
            <div class="co-section__heading">
                <span class="co-eyebrow">Add a record</span>
                <h2>Record an <span>expense</span></h2>
                <p>Use the Fuel Tracker for fill-ups to save mileage and consumption details. Fuel Tracker entries are added to expense totals automatically.</p>
            </div>
            <form method="post" action="{{ route('car-ownership.vehicles.expenses.store', $vehicle) }}">
                @csrf
                <div class="co-form-grid">
                    <label class="co-field"><span>Category</span>
                        <select name="category" required>
                            @foreach (['fuel' => 'Fuel (manual entry)', 'maintenance' => 'Maintenance', 'repairs' => 'Repairs', 'insurance' => 'Insurance', 'registration' => 'Registration', 'tires' => 'Tires', 'parking' => 'Parking', 'tolls' => 'Tolls', 'cleaning' => 'Cleaning', 'financing' => 'Financing interest', 'other' => 'Other'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="co-field"><span>Amount (USD)</span><input name="amount" type="number" min="0.01" max="99999999" step="0.01" value="{{ old('amount') }}" required></label>
                    <label class="co-field"><span>Date</span><input name="occurred_on" type="date" max="{{ now()->toDateString() }}" value="{{ old('occurred_on', now()->toDateString()) }}" required></label>
                    <label class="co-field"><span>Mileage (miles, optional)</span><input name="mileage" type="number" min="0" max="2000000" value="{{ old('mileage') }}"></label>
                    <label class="co-field"><span>Description</span><input name="description" maxlength="255" value="{{ old('description') }}"></label>
                    <label class="co-field"><span>Service provider (optional)</span><input name="service_provider" maxlength="160" value="{{ old('service_provider') }}"></label>
                </div>
                <button class="tt-btn tt-btn--primary co-primary" type="submit">Save expense</button>
            </form>
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions">
                <div><h2>Expense history</h2><p class="co-muted">{{ $expenses->total() }} recorded expenses</p></div>
                <strong>Total: ${{ number_format((float) $expenses->sum('amount'), 2) }} on this page</strong>
            </div>
            @forelse ($expenses as $expense)
                <article class="co-expense-row">
                    <div class="co-list-row">
                        <div>
                            <strong>{{ ucfirst($expense->category) }} · ${{ number_format((float) $expense->amount, 2) }}</strong>
                            <span>{{ $expense->occurred_on->format('M j, Y') }}{{ $expense->mileage !== null ? ' · '.number_format($expense->mileage).' mi' : '' }}{{ $expense->description ? ' · '.$expense->description : '' }}</span>
                            @if ($expense->service_provider)<span>{{ $expense->service_provider }}</span>@endif
                        </div>
                        @if ($expense->source === 'manual')
                            <div class="co-actions">
                                <details><summary>Edit</summary>
                                    <form method="post" action="{{ route('car-ownership.vehicles.expenses.update', [$vehicle, $expense]) }}" class="co-edit-form">
                                        @csrf
                                        @method('PATCH')
                                        <label class="co-field"><span>Category</span><select name="category">@foreach (['fuel', 'maintenance', 'repairs', 'insurance', 'registration', 'tires', 'parking', 'tolls', 'cleaning', 'financing', 'other'] as $category)<option value="{{ $category }}" @selected($expense->category === $category)>{{ ucfirst($category) }}</option>@endforeach</select></label>
                                        <label class="co-field"><span>Amount (USD)</span><input name="amount" type="number" min="0.01" step="0.01" value="{{ $expense->amount }}" required></label>
                                        <label class="co-field"><span>Date</span><input name="occurred_on" type="date" max="{{ now()->toDateString() }}" value="{{ $expense->occurred_on->format('Y-m-d') }}" required></label>
                                        <label class="co-field"><span>Mileage (miles)</span><input name="mileage" type="number" min="0" value="{{ $expense->mileage }}"></label>
                                        <label class="co-field"><span>Description</span><input name="description" maxlength="255" value="{{ $expense->description }}"></label>
                                        <label class="co-field"><span>Service provider</span><input name="service_provider" maxlength="160" value="{{ $expense->service_provider }}"></label>
                                        <button class="tt-btn tt-btn--primary co-primary" type="submit">Save changes</button>
                                    </form>
                                </details>
                                <form method="post" action="{{ route('car-ownership.vehicles.expenses.destroy', [$vehicle, $expense]) }}" onsubmit="return confirm('Delete this expense?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="co-danger-button" type="submit">Delete</button>
                                </form>
                            </div>
                        @else
                            <span class="co-tag">Managed in tracker</span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="co-muted">No expenses recorded yet. Add your first expense above.</p>
            @endforelse
            {{ $expenses->links() }}
        </section>
    </div>
@endsection
