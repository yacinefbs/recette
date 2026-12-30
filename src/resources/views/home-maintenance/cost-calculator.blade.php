@extends('pages.layout', ['wide' => true])

@section('content')
    <div class="hm-content">
        @if ($errors->any())
            <div class="hm-alert hm-alert--error" role="alert">
                <strong>Please review the form:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($result)
            <section class="hm-panel" aria-live="polite">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h2>Your estimate</h2>
                        <p class="hm-muted">Based only on annual amounts you entered. All figures use your chosen currency and are not local price recommendations.</p>
                    </div>
                    <button type="button" class="hm-button hm-button--light hm-no-print" onclick="window.print()"><i class="fas fa-print"></i> Print estimate</button>
                </div>
                <div class="hm-grid hm-grid--three">
                    <div class="hm-result"><span class="hm-muted">Annual total</span><div class="hm-result__number">{{ number_format($result['annual_total'], 2) }}</div></div>
                    <div class="hm-result"><span class="hm-muted">Monthly average</span><div class="hm-result__number">{{ number_format($result['monthly_average'], 2) }}</div></div>
                    <div class="hm-result"><span class="hm-muted">Per {{ $inputs['home_size_unit'] }}</span><div class="hm-result__number">{{ number_format($result['per_square_foot'], 2) }}</div></div>
                </div>
                <p class="mt-3 mb-0"><strong>Optional reserve target:</strong> {{ number_format($result['reserve_amount'], 2) }} ({{ $inputs['reserve_months'] }} months of your calculated monthly average).</p>
                <h3 class="mt-4">Your entered annual amounts</h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th scope="col">Category</th><th scope="col">Annual amount</th><th scope="col">Share</th></tr></thead>
                        <tbody>
                            @foreach ($result['breakdown'] as $line)
                                <tr><th scope="row">{{ $line['label'] }}</th><td>{{ number_format($line['amount'], 2) }}</td><td>{{ number_format($line['share'], 1) }}%</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="hm-muted mb-0">Property profile: {{ str_replace('_', ' ', $inputs['property_type']) }}, {{ $inputs['property_age'] }} years old, {{ number_format($inputs['home_size']) }} {{ $inputs['home_size_unit'] }}, {{ str_replace('_', ' ', $inputs['condition']) }} condition, {{ str_replace('_', ' ', $inputs['roof_condition']) }} roof. {{ $inputs['heating_cooling'] ? 'System: '.$inputs['heating_cooling'].'.' : '' }} The profile does not change your cost total; only the amounts above determine the result.</p>
            </section>
        @endif

        <section class="hm-panel">
            <h2>Enter your property details</h2>
            <p class="hm-muted">Use your own annual costs, quotes or budget assumptions. Enter amounts in one currency; this calculator does not fetch local prices or convert currencies.</p>
            <form method="POST" action="{{ route('home-maintenance.cost-calculator.calculate') }}">
                @csrf
                <h3>Property profile</h3>
                <div class="hm-form-grid">
                    <div class="hm-field">
                        <label for="property_type">Property type</label>
                        <select id="property_type" name="property_type" required>
                            @foreach (['single_family' => 'Single-family home', 'apartment' => 'Apartment / condo', 'townhouse' => 'Townhouse', 'multi_family' => 'Multi-family', 'other' => 'Other'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('property_type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="property_age">Property age (years)</label>
                        <input id="property_age" name="property_age" type="number" min="0" max="500" required value="{{ old('property_age', 20) }}">
                    </div>
                    <div class="hm-field">
                        <label for="home_size">Floor area</label>
                        <input id="home_size" name="home_size" type="number" min="100" max="1000000" required value="{{ old('home_size', 1500) }}">
                    </div>
                    <div class="hm-field">
                        <label for="home_size_unit">Area unit</label>
                        <select id="home_size_unit" name="home_size_unit" required>
                            <option value="sq ft" @selected(old('home_size_unit', 'sq ft') === 'sq ft')>Square feet</option>
                            <option value="m²" @selected(old('home_size_unit') === 'm²')>Square metres</option>
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="condition">Overall condition</label>
                        <select id="condition" name="condition" required>
                            @foreach (['excellent' => 'Excellent', 'good' => 'Good', 'fair' => 'Fair', 'needs_attention' => 'Needs attention'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('condition', 'good') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="heating_cooling">Heating / cooling system (optional)</label>
                        <input id="heating_cooling" name="heating_cooling" maxlength="100" value="{{ old('heating_cooling') }}" placeholder="For example, heat pump">
                    </div>
                    <div class="hm-field">
                        <label for="roof_condition">Roof condition</label>
                        <select id="roof_condition" name="roof_condition" required>
                            @foreach (['good' => 'Good', 'fair' => 'Fair', 'needs_attention' => 'Needs attention', 'unknown' => 'Not sure'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('roof_condition', 'unknown') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="reserve_months">Optional reserve target (months)</label>
                        <input id="reserve_months" name="reserve_months" type="number" min="0" max="24" required value="{{ old('reserve_months', 3) }}">
                        <small class="hm-help">The result is your monthly average multiplied by this number, not a recommended amount.</small>
                    </div>
                </div>

                <h3 class="mt-3">Your annual cost assumptions</h3>
                <p class="hm-muted">Enter zero or leave a category blank if you do not have an estimate for it.</p>
                <div class="hm-form-grid">
                    @foreach ($categories as $key => $label)
                        <div class="hm-field">
                            <label for="annual_costs_{{ $key }}">{{ $label }}</label>
                            <input id="annual_costs_{{ $key }}" name="annual_costs[{{ $key }}]" type="number" min="0" max="10000000" step="0.01" value="{{ old('annual_costs.'.$key, 0) }}">
                        </div>
                    @endforeach
                </div>
                @error('annual_costs')<p class="hm-alert hm-alert--error">{{ $message }}</p>@enderror
                <button class="hm-button" type="submit"><i class="fas fa-calculator"></i> Calculate my estimate</button>
            </form>
        </section>
    </div>
@endsection
