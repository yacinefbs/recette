@extends('pages.layout', ['wide' => true])

@section('content')
    <div class="hm-content">
        @if (session('status'))
            <div class="hm-alert" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="hm-alert hm-alert--error" role="alert">
                <strong>Please review the form:</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <section class="hm-panel">
            <h2>{{ $pageTitle }}</h2>
            <p class="hm-muted">Only fields you provide are stored. Do not enter sensitive information that is not needed to manage maintenance.</p>
            <form method="POST" action="{{ $formAction }}">
                @csrf
                @if ($method !== 'POST') @method($method) @endif
                <div class="hm-form-grid">
                    <div class="hm-field">
                        <label for="name">Property name</label>
                        <input id="name" name="name" maxlength="120" required value="{{ old('name', $property->name) }}" placeholder="For example, Main home">
                    </div>
                    <div class="hm-field">
                        <label for="property_type">Property type</label>
                        <select id="property_type" name="property_type" required>
                            @foreach ($propertyTypes as $key => $label)
                                <option value="{{ $key }}" @selected(old('property_type', $property->property_type) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="address">Address (optional)</label>
                        <input id="address" name="address" maxlength="255" autocomplete="street-address" value="{{ old('address', $property->address) }}">
                    </div>
                    <div class="hm-field">
                        <label for="zip_code">Postal / ZIP code (optional)</label>
                        <input id="zip_code" name="zip_code" maxlength="20" autocomplete="postal-code" value="{{ old('zip_code', $property->zip_code) }}">
                    </div>
                    <div class="hm-field">
                        <label for="year_built">Year built</label>
                        <input id="year_built" name="year_built" type="number" min="1600" max="{{ now()->year + 1 }}" value="{{ old('year_built', $property->year_built) }}">
                    </div>
                    <div class="hm-field">
                        <label for="square_feet">Floor area (square feet)</label>
                        <input id="square_feet" name="square_feet" type="number" min="1" max="1000000" value="{{ old('square_feet', $property->square_feet) }}">
                    </div>
                    <div class="hm-field">
                        <label for="floors">Floors</label>
                        <input id="floors" name="floors" type="number" min="1" max="100" value="{{ old('floors', $property->floors) }}">
                    </div>
                    <div class="hm-field">
                        <label for="bedrooms">Bedrooms</label>
                        <input id="bedrooms" name="bedrooms" type="number" min="0" max="50" value="{{ old('bedrooms', $property->bedrooms) }}">
                    </div>
                    <div class="hm-field">
                        <label for="bathrooms">Bathrooms</label>
                        <input id="bathrooms" name="bathrooms" type="number" min="0" max="100" step="0.5" value="{{ old('bathrooms', $property->bathrooms) }}">
                    </div>
                    <div class="hm-field">
                        <label for="heating_type">Heating type</label>
                        <input id="heating_type" name="heating_type" maxlength="60" value="{{ old('heating_type', $property->heating_type) }}" placeholder="Optional">
                    </div>
                    <div class="hm-field">
                        <label for="cooling_type">Cooling type</label>
                        <input id="cooling_type" name="cooling_type" maxlength="60" value="{{ old('cooling_type', $property->cooling_type) }}" placeholder="Optional">
                    </div>
                    <div class="hm-field">
                        <label for="roof_type">Roof type</label>
                        <input id="roof_type" name="roof_type" maxlength="60" value="{{ old('roof_type', $property->roof_type) }}" placeholder="Optional">
                    </div>
                    <div class="hm-field">
                        <label for="ownership_type">Your relationship to the property</label>
                        <select id="ownership_type" name="ownership_type" required>
                            @foreach (['owner' => 'Owner', 'tenant' => 'Tenant', 'landlord' => 'Landlord'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('ownership_type', $property->ownership_type ?? 'owner') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label class="d-flex align-items-center gap-2" for="garage_available">
                            <input id="garage_available" name="garage_available" type="checkbox" value="1" @checked(old('garage_available', $property->garage_available))>
                            Property has a garage
                        </label>
                    </div>
                </div>
                <div class="hm-actions">
                    <button class="hm-button" type="submit">Save property</button>
                    <a class="hm-button hm-button--light" href="{{ route('home-maintenance.dashboard') }}">Cancel</a>
                </div>
            </form>
        </section>
    </div>
@endsection
