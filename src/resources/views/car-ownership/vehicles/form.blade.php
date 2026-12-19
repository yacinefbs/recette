@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Vehicle details</span>
            <h1>{{ $vehicle ? 'Edit your vehicle' : 'Add a vehicle' }}</h1>
            <p class="tt-lead">Add details manually or decode the VIN to fill specifications returned by NHTSA.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li><a href="{{ route('car-ownership.vehicles.index') }}">My Vehicles</a></li>
                <li aria-current="page">{{ $vehicle ? 'Edit' : 'Add' }}</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        <section class="co-panel">
            @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
            <form method="post" action="{{ $vehicle ? route('car-ownership.vehicles.update', $vehicle) : route('car-ownership.vehicles.store') }}">
                @csrf
                @if ($vehicle) @method('PATCH') @endif
                <div class="co-vin-lookup" data-vin-decode-url="{{ route('car-ownership.vehicles.decode-vin') }}">
                    <label class="co-field" for="vin"><span>VIN (optional)</span><input id="vin" name="vin" type="text" value="{{ old('vin', $vehicle?->vin) }}" maxlength="17" minlength="17" autocomplete="off" autocapitalize="characters"></label>
                    <button class="tt-btn tt-btn--ghost" type="button" id="decode-vin-button">Decode VIN</button>
                    <p class="co-disclaimer">The free NHTSA decoder provides available vehicle specifications only. It is not a vehicle history report.</p>
                    <p id="vin-lookup-message" class="co-status" role="status" aria-live="polite"></p>
                </div>
                <div class="co-form-grid">
                    <label class="co-field"><span>Make</span><input id="make" name="make" value="{{ old('make', $vehicle?->make) }}" maxlength="100" required>@error('make')<small class="co-error">{{ $message }}</small>@enderror</label>
                    <label class="co-field"><span>Model</span><input id="model" name="model" value="{{ old('model', $vehicle?->model) }}" maxlength="100" required>@error('model')<small class="co-error">{{ $message }}</small>@enderror</label>
                    <label class="co-field"><span>Year</span><input id="year" name="year" type="number" min="1900" max="{{ now()->year + 1 }}" value="{{ old('year', $vehicle?->year) }}" required>@error('year')<small class="co-error">{{ $message }}</small>@enderror</label>
                    <label class="co-field"><span>Trim / version</span><input id="trim" name="trim" value="{{ old('trim', $vehicle?->trim) }}" maxlength="100"></label>
                    <label class="co-field"><span>Engine type</span><input id="engine_type" name="engine_type" value="{{ old('engine_type', $vehicle?->engine_type) }}" maxlength="100"></label>
                    <label class="co-field"><span>Fuel type</span>
                        <select id="fuel_type" name="fuel_type" required>
                            @foreach (['gasoline' => 'Gasoline', 'diesel' => 'Diesel', 'hybrid' => 'Hybrid', 'electric' => 'Electric', 'plug_in_hybrid' => 'Plug-in hybrid', 'other' => 'Other'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('fuel_type', $vehicle?->fuel_type ?? 'gasoline') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('fuel_type')<small class="co-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="co-field"><span>Transmission</span><input id="transmission" name="transmission" value="{{ old('transmission', $vehicle?->transmission) }}" maxlength="50"></label>
                    <label class="co-field"><span>License plate (optional)</span><input name="license_plate" value="{{ old('license_plate', $vehicle?->license_plate) }}" maxlength="20" autocomplete="off"></label>
                    <label class="co-field"><span>Current mileage (miles)</span><input name="current_mileage" type="number" min="0" max="2000000" value="{{ old('current_mileage', $vehicle?->current_mileage ?? 0) }}" required>@error('current_mileage')<small class="co-error">{{ $message }}</small>@enderror</label>
                    <label class="co-field"><span>Purchase date</span><input name="purchase_date" type="date" value="{{ old('purchase_date', $vehicle?->purchase_date?->format('Y-m-d')) }}" max="{{ now()->toDateString() }}"></label>
                    <label class="co-field"><span>Purchase price (USD)</span><input name="purchase_price" type="number" min="0" max="99999999" step="0.01" value="{{ old('purchase_price', $vehicle?->purchase_price) }}"></label>
                    <label class="co-field"><span>Mileage at purchase (miles)</span><input name="purchase_mileage" type="number" min="0" max="2000000" value="{{ old('purchase_mileage', $vehicle?->purchase_mileage) }}"></label>
                    <label class="co-field"><span>Condition</span>
                        <select name="condition">
                            <option value="">Not specified</option>
                            @foreach (['excellent' => 'Excellent', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('condition', $vehicle?->condition) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <button class="tt-btn tt-btn--primary co-primary" type="submit">{{ $vehicle ? 'Save vehicle' : 'Add vehicle' }}</button>
                <a class="tt-btn tt-btn--ghost" href="{{ $vehicle ? route('car-ownership.vehicles.show', $vehicle) : route('car-ownership.vehicles.index') }}">Cancel</a>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var lookup = document.querySelector('.co-vin-lookup');
            var button = document.getElementById('decode-vin-button');
            if (!lookup || !button) return;
            button.addEventListener('click', async function () {
                var vin = document.getElementById('vin').value.trim().toUpperCase();
                var message = document.getElementById('vin-lookup-message');
                if (!vin) {
                    message.textContent = 'Enter a 17-character VIN first.';
                    return;
                }
                button.disabled = true;
                message.textContent = 'Looking up available specifications...';
                try {
                    var response = await fetch(lookup.dataset.vinDecodeUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: JSON.stringify({ vin: vin })
                    });
                    var data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'VIN lookup failed.');
                    ['make', 'model', 'year', 'trim', 'engine_type', 'fuel_type', 'transmission'].forEach(function (field) {
                        if (data.vehicle[field]) document.getElementById(field).value = data.vehicle[field];
                    });
                    message.textContent = data.message;
                } catch (error) {
                    message.textContent = error.message || 'VIN lookup failed. Enter the details manually.';
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
@endpush
