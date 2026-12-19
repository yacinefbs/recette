@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Free online calculator</span>
            <h1>Car Ownership Cost Calculator</h1>
            <p class="tt-lead">Estimate how much your car costs over a chosen period, including operating expenses and resale value.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('car-ownership.landing') }}">Car Ownership Assistant</a></li>
                <li aria-current="page">Cost Calculator</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        <section class="co-panel" aria-labelledby="co-calculator-heading">
            <div class="co-section__heading">
                <span class="co-eyebrow">Enter your estimates</span>
                <h2 id="co-calculator-heading">What does your car <span>really cost?</span></h2>
                <p>Use your own figures. Loan principal is not added separately because the purchase price already includes it.</p>
            </div>

            <form method="post" action="{{ route('car-ownership.cost-calculator.calculate') }}">
                @csrf
                <div class="co-form-grid">
                    @foreach ([
                        'purchase_price' => ['Vehicle purchase price (USD)', 25000],
                        'financing_interest' => ['Total loan interest (USD)', 0],
                        'fuel_cost' => ['Fuel or charging costs (USD)', 0],
                        'maintenance_cost' => ['Maintenance (USD)', 0],
                        'insurance_cost' => ['Insurance (USD)', 0],
                        'repairs_cost' => ['Repairs and tires (USD)', 0],
                        'registration_cost' => ['Registration, taxes and fees (USD)', 0],
                        'other_cost' => ['Other costs (USD)', 0],
                        'resale_value' => ['Estimated resale value (USD)', 0],
                    ] as $name => [$label, $default])
                        <label class="co-field">
                            <span>{{ $label }}</span>
                            <input type="number" name="{{ $name }}" min="0" max="99999999" step="0.01" value="{{ old($name, $inputs[$name] ?? $default) }}" required="{{ $name === 'purchase_price' ? 'required' : null }}">
                            @error($name)<small class="co-error">{{ $message }}</small>@enderror
                        </label>
                    @endforeach
                    <label class="co-field">
                        <span>Miles driven during this period</span>
                        <input type="number" name="miles_driven" min="0" max="10000000" step="1" value="{{ old('miles_driven', $inputs['miles_driven'] ?? 12000) }}" required>
                        @error('miles_driven')<small class="co-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="co-field">
                        <span>Months owned</span>
                        <input type="number" name="months_owned" min="1" max="1200" step="1" value="{{ old('months_owned', $inputs['months_owned'] ?? 12) }}" required>
                        @error('months_owned')<small class="co-error">{{ $message }}</small>@enderror
                    </label>
                </div>
                @if ($errors->any())
                    <p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>
                @endif
                <button class="tt-btn tt-btn--primary co-primary" type="submit">Calculate ownership cost</button>
            </form>
        </section>

        @if ($result)
            <section class="co-panel co-result" aria-live="polite" aria-labelledby="co-result-heading">
                <div class="co-section__heading">
                    <span class="co-eyebrow">Your estimate</span>
                    <h2 id="co-result-heading">Estimated net ownership cost</h2>
                    <p>Based only on the figures you entered. This is not a market valuation or financial advice.</p>
                </div>
                <div class="co-grid co-grid--4">
                    <div class="co-stat"><span>Total cost</span><strong>${{ number_format($result['total_cost'], 2) }}</strong></div>
                    <div class="co-stat"><span>Monthly</span><strong>${{ number_format($result['monthly_cost'], 2) }}</strong></div>
                    <div class="co-stat"><span>Annual</span><strong>${{ number_format($result['annual_cost'], 2) }}</strong></div>
                    <div class="co-stat"><span>Cost per mile</span><strong>{{ $result['cost_per_mile'] === null ? 'Not available' : '$'.number_format($result['cost_per_mile'], 2) }}</strong></div>
                </div>
                <p class="co-disclaimer">Calculation: purchase price + loan interest + entered operating costs − your resale estimate. Loan principal is not counted twice.</p>
            </section>
        @endif
    </div>
@endsection
