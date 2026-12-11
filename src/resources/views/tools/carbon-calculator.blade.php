@extends('pages.layout')

@section('hero')
    <section class="tt-hero tt-hero--page">
        <div class="container">
            <span class="tt-eyebrow">Free carbon estimate · No registration</span>
            <h1>{{ $pageTitle }}</h1>
            <p class="tt-lead">{{ $seo['description'] }}</p>
            <ul class="tt-crumbs">
                <li><a href="/">Home</a></li>
                <li><a href="{{ route('tools.converter') }}">Tools</a></li>
                <li aria-current="page">{{ $pageTitle }}</li>
            </ul>
        </div>
    </section>
@endsection

@push('head')
<style>
.tt-carbon{--carbon-ink:#17392f;--carbon-green:#2d7657;--carbon-mint:#eaf4ed;color:var(--carbon-ink)}
.tt-carbon__panel,.tt-carbon__result,.tt-carbon__note{background:#fff;border:1px solid #dce8df;border-radius:20px;box-shadow:0 12px 36px rgba(27,65,49,.07);padding:clamp(20px,4vw,36px);margin:24px 0}
.tt-carbon__panel h2,.tt-carbon__result h2{color:var(--carbon-ink);margin:0 0 8px}
.tt-carbon__intro{color:#587166;margin:0 0 24px}
.tt-carbon__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.tt-carbon__field{display:flex;flex-direction:column;gap:7px;font-weight:600;color:#294a3d}
.tt-carbon__field input,.tt-carbon__field select{width:100%;min-height:48px;border:1px solid #cadbd0;border-radius:10px;padding:10px 12px;background:#fff;color:#17392f}
.tt-carbon__field small{font-weight:400;color:#64796e}
.tt-carbon__actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}
.tt-carbon__button{border:0;border-radius:999px;background:var(--carbon-green);color:#fff;padding:13px 22px;font-weight:700;cursor:pointer}
.tt-carbon__button--secondary{background:var(--carbon-mint);color:var(--carbon-ink)}
.tt-carbon__error{margin:18px 0 0;color:#982e2e;font-weight:600}
.tt-carbon__result[hidden],.tt-carbon__error[hidden]{display:none}
.tt-carbon__total{font-size:clamp(2rem,7vw,3.8rem);font-weight:800;letter-spacing:-.04em;color:var(--carbon-green);margin:10px 0}
.tt-carbon__meta{color:#587166}
.tt-carbon__bars{display:grid;gap:12px;margin:22px 0}
.tt-carbon__bar-row{display:grid;grid-template-columns:minmax(100px,1fr) 2fr auto;align-items:center;gap:12px}
.tt-carbon__bar{height:12px;background:#edf3ee;border-radius:20px;overflow:hidden}
.tt-carbon__bar span{display:block;height:100%;background:#56a878;border-radius:20px}
.tt-carbon__factor-list{padding-left:20px;color:#51695d}
.tt-carbon__nav{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:28px 0}
.tt-carbon__nav a{display:block;padding:18px;border:1px solid #dce8df;border-radius:14px;color:var(--carbon-ink);text-decoration:none;font-weight:700;background:#fff}
.tt-carbon__nav a:hover{border-color:var(--carbon-green);background:var(--carbon-mint)}
.tt-carbon__note{background:#f5f8f5;box-shadow:none}
.tt-carbon__note a{color:var(--carbon-green)}
@media(max-width:640px){.tt-carbon__grid{grid-template-columns:1fr}.tt-carbon__bar-row{grid-template-columns:1fr auto}.tt-carbon__bar{grid-column:1/-1;grid-row:2}.tt-carbon__actions .tt-carbon__button{width:100%}}
@media print{header,.tt-hero,.tt-carbon__panel,.tt-carbon__nav,.tt-carbon__note,.tt-carbon__actions,.tt-carbon__error{display:none!important}.tt-carbon__result{display:block!important;box-shadow:none;border:0}}
</style>
@endpush

@section('content')
<div class="tt-carbon">
    @if ($module === 'overview')
        <p>Start with your annual activity and see an estimate with its source and reference year. The current verified dataset covers the United Kingdom only.</p>
    @endif

    <section class="tt-carbon__panel" aria-labelledby="carbon-form-heading">
        <h2 id="carbon-form-heading">
            @switch($formModule)
                @case('car') Estimate vehicle emissions @break
                @case('flight') Estimate flight emissions @break
                @case('electricity') Estimate electricity emissions @break
                @case('household') Estimate your household footprint @break
                @default Estimate your annual footprint
            @endswitch
        </h2>
        <p class="tt-carbon__intro">Results are estimates, not a complete lifecycle assessment. Only the United Kingdom has verified factors in the current dataset.</p>

        <form id="carbon-calculator-form" data-endpoint="{{ $apiUrl }}">
            @csrf
            @if ($formModule === 'car')
                <div class="tt-carbon__grid">
                    <label class="tt-carbon__field">Distance
                        <input name="distance" type="number" min="0" max="100000000" step="any" value="100" required>
                    </label>
                    <label class="tt-carbon__field">Distance unit
                        <select name="distance_unit"><option value="km">Kilometres (km)</option><option value="mi">Miles (mi)</option></select>
                    </label>
                    <label class="tt-carbon__field">Vehicle size
                        <select name="vehicle_type"><option value="small">Small car</option><option value="medium" selected>Medium car</option><option value="large">Large car</option><option value="4x4">4×4 / SUV</option></select>
                    </label>
                    <label class="tt-carbon__field">Fuel type
                        <select name="fuel_type"><option value="petrol">Petrol</option><option value="diesel">Diesel</option><option value="hybrid">Hybrid</option><option value="plug-in-hybrid">Plug-in hybrid</option><option value="electric">Electric</option><option value="cng">CNG</option><option value="lpg">LPG</option><option value="unknown">Unknown</option></select>
                    </label>
                    <label class="tt-carbon__field">Measured consumption <span>(optional; required for electric vehicles)</span>
                        <input name="consumption" type="number" min="0" max="100000" step="any" placeholder="Leave blank to use a vehicle average">
                    </label>
                    <label class="tt-carbon__field">Consumption unit
                        <select name="consumption_unit"><option value="l_per_100km">L/100 km</option><option value="us_mpg">US MPG</option><option value="uk_mpg">UK MPG</option><option value="kwh_per_100km">kWh/100 km (electric / plug-in hybrid)</option></select>
                    </label>
                    <label class="tt-carbon__field">Calculation period
                        <select name="period"><option value="trip">One trip</option><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select>
                    </label>
                </div>
            @elseif ($formModule === 'flight')
                <div class="tt-carbon__grid">
                    <label class="tt-carbon__field">One-way route distance <span>(enter the distance in km or miles)</span>
                        <input name="distance" type="number" min="0" max="100000000" step="any" value="500" required>
                    </label>
                    <label class="tt-carbon__field">Distance unit
                        <select name="distance_unit"><option value="km">Kilometres (km)</option><option value="mi">Miles (mi)</option></select>
                    </label>
                    <label class="tt-carbon__field">Flight haul
                        <select name="haul"><option value="domestic">Domestic to/from UK</option><option value="short-haul">Short-haul to/from UK</option><option value="long-haul">Long-haul to/from UK</option><option value="international">International, non-UK to non-UK</option></select>
                    </label>
                    <label class="tt-carbon__field">Travel class
                        <select name="travel_class"><option value="average">Average passenger</option><option value="economy">Economy</option><option value="premium-economy">Premium economy</option><option value="business">Business</option><option value="first">First</option></select>
                    </label>
                    <label class="tt-carbon__field">Trip type
                        <select name="trip_type"><option value="one_way">One way</option><option value="round_trip">Round trip</option></select>
                    </label>
                    <label class="tt-carbon__field">Passengers
                        <input name="passengers" type="number" min="1" max="1000" step="1" value="1" required>
                    </label>
                    <label class="tt-carbon__field">Number of matching trips
                        <input name="flight_count" type="number" min="1" max="1000" step="1" value="1" required>
                    </label>
                </div>
                <p class="tt-carbon__intro">Airport lookup is not enabled because a reliable airport-distance provider has not been validated. Enter a one-way route distance; the selected factor includes radiative forcing.</p>
            @elseif ($formModule === 'electricity')
                <div class="tt-carbon__grid">
                    <label class="tt-carbon__field">Electricity use
                        <input name="consumption" type="number" min="0" max="100000000" step="any" value="100" required>
                    </label>
                    <label class="tt-carbon__field">Unit
                        <select name="unit"><option value="kWh">kWh</option><option value="MWh">MWh</option></select>
                    </label>
                    <label class="tt-carbon__field">Period
                        <select name="period"><option value="monthly">Monthly</option><option value="daily">Daily</option><option value="yearly">Yearly</option></select>
                    </label>
                </div>
            @else
                @if ($formModule === 'household')
                    <label class="tt-carbon__field" style="max-width:320px;margin-bottom:18px">Household members
                        <input name="household_members" type="number" min="1" max="100" step="1" value="2" required>
                    </label>
                @endif
                <div class="tt-carbon__grid">
                    <label class="tt-carbon__field">Annual electricity use (kWh)
                        <input name="electricity_kwh" type="number" min="0" max="100000000" step="any" placeholder="Optional">
                    </label>
                    <label class="tt-carbon__field">Annual natural gas use (kWh)
                        <input name="natural_gas_kwh" type="number" min="0" max="100000000" step="any" placeholder="Optional">
                    </label>
                    <label class="tt-carbon__field">Annual car distance (km)
                        <input name="car_distance_km" type="number" min="0" max="100000000" step="any" placeholder="Optional">
                    </label>
                    <label class="tt-carbon__field">Car size
                        <select name="car_vehicle_type"><option value="medium">Medium car</option><option value="small">Small car</option><option value="large">Large car</option><option value="4x4">4×4 / SUV</option></select>
                    </label>
                    <label class="tt-carbon__field">Car fuel
                        <select name="car_fuel_type"><option value="petrol">Petrol</option><option value="diesel">Diesel</option><option value="hybrid">Hybrid</option><option value="plug-in-hybrid">Plug-in hybrid</option><option value="electric">Electric</option><option value="cng">CNG</option><option value="lpg">LPG</option><option value="unknown">Unknown</option></select>
                    </label>
                    <label class="tt-carbon__field">Electric car use (kWh/100 km) <span>(required for electric and plug-in hybrid)</span>
                        <input name="car_consumption" type="number" min="0" max="100000" step="any" placeholder="Optional">
                        <input name="car_consumption_unit" type="hidden" value="kwh_per_100km">
                    </label>
                    <label class="tt-carbon__field">Annual flight distance (passenger-km)
                        <input name="flight_distance_km" type="number" min="0" max="100000000" step="any" placeholder="Optional">
                    </label>
                    <label class="tt-carbon__field">Flight haul
                        <select name="flight_haul"><option value="short-haul">Short-haul</option><option value="domestic">Domestic to/from UK</option><option value="long-haul">Long-haul</option><option value="international">International</option></select>
                    </label>
                    <label class="tt-carbon__field">Flight class
                        <select name="flight_class"><option value="economy">Economy</option><option value="average">Average passenger</option><option value="premium-economy">Premium economy</option><option value="business">Business</option><option value="first">First</option></select>
                    </label>
                    @if ($formModule === 'personal')
                        <label class="tt-carbon__field">What-if scenario: reduce your largest category by (%)
                            <input name="scenario_reduction_percent" type="number" min="0" max="100" step="any" value="0">
                            <small>This is a user-selected scenario, not a forecast or a guaranteed saving.</small>
                        </label>
                    @endif
                </div>
            @endif

            <div class="tt-carbon__actions">
                <button class="tt-carbon__button" type="submit">Calculate emissions</button>
                <button class="tt-carbon__button tt-carbon__button--secondary" type="button" id="carbon-print" hidden>Print / Save as PDF</button>
            </div>
            <p class="tt-carbon__error" id="carbon-error" role="alert" hidden></p>
        </form>

        <section class="tt-carbon__result" id="carbon-result" aria-live="polite" hidden>
            <p class="tt-carbon__meta" id="carbon-result-label">Estimated emissions</p>
            <div class="tt-carbon__total" id="carbon-total"></div>
            <p class="tt-carbon__meta" id="carbon-subtotal"></p>
            <p class="tt-carbon__meta" id="carbon-suggestion"></p>
            <p class="tt-carbon__meta" id="carbon-scenario"></p>
            <div class="tt-carbon__bars" id="carbon-breakdown"></div>
            <h3>Factors and sources</h3>
            <ul class="tt-carbon__factor-list" id="carbon-factors"></ul>
            <p class="tt-carbon__meta" id="carbon-methodology"></p>
        </section>
    </section>

    <nav class="tt-carbon__nav" aria-label="Carbon calculators">
        @foreach (array_slice($pages, 1, null, true) as $page)
            <a href="{{ route($page['route']) }}">{{ $page['title'] }} →</a>
        @endforeach
    </nav>

    <section class="tt-carbon__note">
        <h2>Methodology and data coverage</h2>
        <p>Factors are stored with their source and reporting year and are not mixed between countries, sources or years. This release uses the UK Government GHG Conversion Factors for Company Reporting 2026. Unsupported countries or factor combinations do not produce a result.</p>
        <p>These are partial estimates based on published activity-specific accounting boundaries, not a complete or fully aligned lifecycle footprint. Fuel-combustion estimates do not include upstream emissions unless the selected factor explicitly does so.</p>
        <p>Flight emissions use the published factor that includes radiative forcing and a one-way distance entered by the user. Household and personal results include only the data entered for electricity, natural gas, car travel and flights; diet, purchases, public transport and other categories are excluded until a matching validated factor set is available.</p>
        <p>Source: <a href="https://assets.publishing.service.gov.uk/media/6a29392bade52dc0882218a8/ghg-conversion-factors-2026-full-set.xlsx" rel="noopener noreferrer">UK Government GHG Conversion Factors 2026 (DESNZ)</a>.</p>
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('carbon-calculator-form');
    if (!form) return;
    const error = document.getElementById('carbon-error');
    const result = document.getElementById('carbon-result');
    const printButton = document.getElementById('carbon-print');
    const format = (value) => new Intl.NumberFormat(undefined, {maximumFractionDigits: 2}).format(value);
    const flightClasses = {
        domestic: ['average'],
        'short-haul': ['average', 'economy', 'business'],
        'long-haul': ['average', 'economy', 'premium-economy', 'business', 'first'],
        international: ['average', 'economy', 'premium-economy', 'business', 'first'],
    };
    const flightLabels = {
        average: 'Average passenger',
        economy: 'Economy',
        'premium-economy': 'Premium economy',
        business: 'Business',
        first: 'First',
    };
    form.querySelectorAll('[name="haul"],[name="flight_haul"]').forEach((haulSelect) => {
        const className = haulSelect.name === 'haul' ? 'travel_class' : 'flight_class';
        const classSelect = form.querySelector(`[name="${className}"]`);
        if (!classSelect) return;
        const syncClasses = () => {
            const allowed = flightClasses[haulSelect.value] || [];
            const current = classSelect.value;
            classSelect.replaceChildren(...allowed.map((value) => new Option(flightLabels[value], value)));
            classSelect.value = allowed.includes(current) ? current : allowed[0];
        };
        haulSelect.addEventListener('change', syncClasses);
        syncClasses();
    });
    const fuelTypesByVehicle = {
        small: ['petrol', 'diesel', 'hybrid', 'plug-in-hybrid', 'electric', 'unknown'],
        medium: ['petrol', 'diesel', 'hybrid', 'plug-in-hybrid', 'electric', 'cng', 'lpg', 'unknown'],
        large: ['petrol', 'diesel', 'hybrid', 'plug-in-hybrid', 'electric', 'cng', 'lpg', 'unknown'],
        '4x4': ['petrol', 'diesel', 'electric', 'unknown'],
    };
    const fuelLabels = {
        petrol: 'Petrol', diesel: 'Diesel', hybrid: 'Hybrid', 'plug-in-hybrid': 'Plug-in hybrid',
        electric: 'Electric', cng: 'CNG', lpg: 'LPG', unknown: 'Unknown',
    };
    form.querySelectorAll('[name="vehicle_type"],[name="car_vehicle_type"]').forEach((vehicleSelect) => {
        const fuelName = vehicleSelect.name === 'vehicle_type' ? 'fuel_type' : 'car_fuel_type';
        const fuelSelect = form.querySelector(`[name="${fuelName}"]`);
        if (!fuelSelect) return;
        const syncFuels = () => {
            const current = fuelSelect.value;
            const allowed = fuelTypesByVehicle[vehicleSelect.value] || [];
            fuelSelect.replaceChildren(...allowed.map((value) => new Option(fuelLabels[value], value)));
            fuelSelect.value = allowed.includes(current) ? current : allowed[0];
        };
        vehicleSelect.addEventListener('change', syncFuels);
        syncFuels();
    });
    form.querySelectorAll('[name="fuel_type"],[name="car_fuel_type"]').forEach((fuelSelect) => {
        const consumptionName = fuelSelect.name === 'fuel_type' ? 'consumption' : 'car_consumption';
        const consumption = form.querySelector(`[name="${consumptionName}"]`);
        const unit = form.querySelector('[name="consumption_unit"]');
        if (!consumption) return;
        const syncConsumption = () => {
            const electric = ['electric', 'plug-in-hybrid'].includes(fuelSelect.value);
            const measuredFuel = consumption.name === 'consumption' && ['petrol', 'diesel'].includes(fuelSelect.value);
            consumption.disabled = !electric && !measuredFuel;
            consumption.placeholder = electric
                ? 'Required: kWh per 100 km'
                : measuredFuel ? 'Optional: measured fuel use' : 'Not available for this factor';
            if (unit && electric) unit.value = 'kwh_per_100km';
            if (unit && !electric && unit.value === 'kwh_per_100km') unit.value = 'l_per_100km';
        };
        fuelSelect.addEventListener('change', syncConsumption);
        syncConsumption();
    });
    const showError = (message) => {
        error.textContent = message;
        error.hidden = false;
        result.hidden = true;
    };
    const addBreakdown = (data) => {
        const container = document.getElementById('carbon-breakdown');
        container.replaceChildren();
        const parts = data.breakdown || {};
        const maximum = Math.max(...Object.values(parts), 0);
        Object.entries(parts).forEach(([name, value]) => {
            const row = document.createElement('div');
            row.className = 'tt-carbon__bar-row';
            const label = document.createElement('span');
            label.textContent = name.replaceAll('_', ' ');
            const bar = document.createElement('div');
            bar.className = 'tt-carbon__bar';
            const fill = document.createElement('span');
            fill.style.width = maximum > 0 ? `${value / maximum * 100}%` : '0%';
            bar.append(fill);
            const amount = document.createElement('strong');
            amount.textContent = `${format(value)} kg`;
            row.append(label, bar, amount);
            container.append(row);
        });
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.hidden = true;
        result.hidden = true;
        const submit = form.querySelector('[type="submit"]');
        submit.disabled = true;
        submit.textContent = 'Calculating…';
        try {
            const response = await fetch(form.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const payload = await response.json().catch(() => null);
            if (!payload) {
                throw new Error(response.status === 503
                    ? 'Carbon calculator data is temporarily unavailable.'
                    : 'The calculation could not be completed.');
            }
            if (!response.ok || !payload.success) {
                const firstValidationError = payload.errors ? Object.values(payload.errors)[0][0] : null;
                throw new Error(firstValidationError || payload.message || 'The calculation could not be completed.');
            }
            const data = payload.data;
            document.getElementById('carbon-total').textContent = `${format(data.emissions_kg_co2e)} kg CO₂e`;
            const annual = data.estimated_annual_kg_co2e;
            const perPerson = data.emissions_kg_co2e_per_person;
            const perPassenger = data.emissions_kg_co2e_per_passenger;
            const summary = perPerson !== undefined
                ? `${data.household_members ? 'Estimated annual household total' : 'Estimated annual total'}: ${format(data.emissions_kg_co2e)} kg CO₂e · ${format(perPerson)} kg per person`
                : annual !== null && annual !== undefined
                    ? `Estimated annual total: ${format(annual)} kg CO₂e`
                    : perPassenger !== undefined
                        ? `${format(perPassenger)} kg CO₂e per passenger`
                        : `${format(data.emissions_tonnes_co2e || data.emissions_kg_co2e / 1000)} tonnes CO₂e`;
            document.getElementById('carbon-subtotal').textContent = summary;
            document.getElementById('carbon-suggestion').textContent = data.largest_category_suggestion
                ? `Largest entered category: ${data.largest_category}. ${data.largest_category_suggestion}`
                : '';
            document.getElementById('carbon-scenario').textContent = data.scenario_total_kg_co2e === null || data.scenario_total_kg_co2e === undefined
                ? ''
                : `What-if only: reducing ${data.largest_category} by ${format(data.scenario_reduction_percent)}% gives ${format(data.scenario_total_kg_co2e)} kg CO₂e (${format(data.scenario_savings_kg_co2e)} kg lower).`;
            addBreakdown(data);
            const list = document.getElementById('carbon-factors');
            list.replaceChildren();
            (data.factors || []).forEach((factor) => {
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = factor.source_url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.textContent = factor.source;
                item.textContent = `${factor.factor_value} ${factor.factor_unit} · ${factor.reference_year} · `;
                item.append(link);
                list.append(item);
            });
            document.getElementById('carbon-methodology').textContent = data.methodology;
            result.hidden = false;
            printButton.hidden = false;
            result.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        } catch (exception) {
            showError(exception.message);
        } finally {
            submit.disabled = false;
            submit.textContent = 'Calculate emissions';
        }
    });

    printButton.addEventListener('click', () => window.print());
})();
</script>
@endpush
