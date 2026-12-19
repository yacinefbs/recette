@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Fuel consumption tracker</span>
            <h1>{{ $vehicle->make }} {{ $vehicle->model }} <span>fuel tracker</span></h1>
            <p class="tt-lead">Record fill-ups and charges in US gallons or kWh, then review cost and consumption.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('car-ownership.vehicles.show', $vehicle) }}">{{ $vehicle->make }} {{ $vehicle->model }}</a></li>
                <li aria-current="page">Fuel Tracker</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif

        <div class="co-grid co-grid--3">
            <div class="co-stat"><span>Fuel / charging total</span><strong>${{ number_format($totalFuelCost, 2) }}</strong></div>
            <div class="co-stat"><span>This month's fuel costs</span><strong>${{ number_format($monthlyFuelCost, 2) }}</strong></div>
            <div class="co-stat"><span>Average gasoline economy</span><strong>{{ $averages['gallons'] === null ? 'Not enough full fill-ups' : number_format($averages['gallons'], 1).' MPG' }}</strong></div>
        </div>
        @if ($averages['kwh'] !== null)
            <p class="co-muted mt-3">Average electric efficiency between recorded full charges: {{ number_format($averages['kwh'], 2) }} miles/kWh.</p>
        @endif

        <section class="co-panel mt-4">
            <div class="co-section__heading">
                <span class="co-eyebrow">Add a transaction</span>
                <h2>Record fuel or <span>charging</span></h2>
                <p>These transactions are also added to your expense history. Do not enter the same fill-up as a manual expense.</p>
            </div>
            <form method="post" action="{{ route('car-ownership.vehicles.fuel.store', $vehicle) }}">
                @csrf
                <div class="co-form-grid">
                    <label class="co-field"><span>Energy type</span>
                        <select name="fuel_type" id="fuel-type" required>
                            <option value="gasoline" @selected(old('fuel_type', 'gasoline') === 'gasoline')>Gasoline</option>
                            <option value="diesel" @selected(old('fuel_type') === 'diesel')>Diesel</option>
                            <option value="electricity" @selected(old('fuel_type') === 'electricity')>Electricity</option>
                            <option value="other" @selected(old('fuel_type') === 'other')>Other liquid fuel</option>
                        </select>
                    </label>
                    <label class="co-field"><span>Date</span><input type="date" name="filled_on" max="{{ now()->toDateString() }}" value="{{ old('filled_on', now()->toDateString()) }}" required></label>
                    <label class="co-field"><span>Odometer (miles)</span><input type="number" name="mileage" min="0" max="2000000" value="{{ old('mileage', $vehicle->current_mileage) }}" required></label>
                    <label class="co-field"><span>Quantity</span><input type="number" name="quantity" min="0.001" max="1000" step="0.001" value="{{ old('quantity') }}" required></label>
                    <label class="co-field"><span>Unit</span>
                        <select name="quantity_unit" id="quantity-unit" required>
                            <option value="gallons" @selected(old('quantity_unit', 'gallons') === 'gallons')>US gallons</option>
                            <option value="kwh" @selected(old('quantity_unit') === 'kwh')>kWh</option>
                        </select>
                    </label>
                    <label class="co-field"><span>Price per unit (USD)</span><input type="number" name="price_per_unit" min="0" max="10000" step="0.0001" value="{{ old('price_per_unit') }}" required></label>
                    <label class="co-field"><span>Station (optional)</span><input name="station" maxlength="160" value="{{ old('station') }}"></label>
                    <label class="co-field co-checkbox"><span>Fill-up or charge to full</span><input type="checkbox" name="full_tank" value="1"></label>
                </div>
                <button class="tt-btn tt-btn--primary co-primary" type="submit">Save transaction</button>
            </form>
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions"><h2>Fuel and charging history</h2><span class="co-muted">{{ $records->total() }} transactions</span></div>
            @forelse ($records as $record)
                @php($efficiency = $intervalsByRecord->get($record->id))
                <div class="co-list-row">
                    <div>
                        <strong>{{ ucfirst($record->fuel_type) }} · {{ $record->filled_on->format('M j, Y') }}</strong>
                        <span>{{ number_format($record->mileage) }} mi · {{ number_format((float) $record->quantity, 2) }} {{ $record->quantity_unit }} at ${{ number_format((float) $record->price_per_unit, 3) }}/{{ $record->quantity_unit }}</span>
                        @if ($record->station)<span>{{ $record->station }}</span>@endif
                        @if ($efficiency)<span>{{ number_format($efficiency['efficiency'], 2) }} {{ $record->quantity_unit === 'gallons' ? 'MPG' : 'miles/kWh' }} since previous full {{ $record->quantity_unit === 'gallons' ? 'tank' : 'charge' }}</span>@endif
                    </div>
                    <div class="co-actions">
                        <strong>${{ number_format((float) $record->total_cost, 2) }}</strong>
                        <form method="post" action="{{ route('car-ownership.vehicles.fuel.destroy', [$vehicle, $record]) }}" onsubmit="return confirm('Delete this transaction and its linked expense?');">
                            @csrf
                            @method('DELETE')
                            <button class="co-danger-button" type="submit">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="co-muted">No fuel or charging transactions yet.</p>
            @endforelse
            {{ $records->links() }}
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var type = document.getElementById('fuel-type');
            var unit = document.getElementById('quantity-unit');
            if (!type || !unit) return;
            function updateUnit() {
                unit.value = type.value === 'electricity' ? 'kwh' : 'gallons';
            }
            type.addEventListener('change', updateUnit);
            if (!@json(old('fuel_type'))) updateUnit();
        })();
    </script>
@endpush
