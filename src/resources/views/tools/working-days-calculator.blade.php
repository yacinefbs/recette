@extends('pages.layout')

@section('hero')
    <section class="tt-hero tt-hero--page">
        <div class="container">
            <span class="tt-eyebrow">Free date tool · No registration</span>
            <h1>Working Days Calculator – Calculate Business Days Between Dates</h1>
            <p class="tt-lead">Calculate working days between two dates, excluding weekends and public holidays. Add or subtract business days with our free online tool.</p>
            <ul class="tt-crumbs">
                <li><a href="/">Home</a></li>
                <li><a href="{{ route('tools.converter') }}">Tools</a></li>
                <li aria-current="page">Working Days Calculator</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="tt-working-days" id="working-days-calculator"
        data-countries-url="{{ route('working-days.countries') }}"
        data-regions-url-template="{{ url('/api/countries/__COUNTRY__/regions') }}"
        data-default-country="{{ $defaultCountry }}"
        data-calculate-url="{{ route('working-days.calculate') }}"
        data-add-url="{{ route('working-days.add') }}"
        data-subtract-url="{{ route('working-days.subtract') }}">
        <section class="tt-working-days__panel" aria-labelledby="working-days-form-heading">
            <div class="tt-working-days__intro">
                <span class="tt-working-days__eyebrow">Plan your dates</span>
                <h2 id="working-days-form-heading">Calculate business days</h2>
                <p>Choose a date range or find a date by adding or subtracting working days. The calculation runs on our server; your dates are not saved.</p>
            </div>

            <form id="working-days-form" novalidate>
                @csrf
                <div class="tt-working-days__fields">
                    <label class="tt-working-days__field">
                        <span>Calculation</span>
                        <select name="operation" id="working-days-operation" class="form-control">
                            <option value="between">Working days between dates</option>
                            <option value="add">Add working days</option>
                            <option value="subtract">Subtract working days</option>
                        </select>
                    </label>
                    <label class="tt-working-days__field">
                        <span>Start date</span>
                        <input type="date" name="start_date" id="working-days-start" required value="{{ now()->toDateString() }}">
                    </label>
                    <label class="tt-working-days__field" id="working-days-end-field">
                        <span>End date</span>
                        <input type="date" name="end_date" id="working-days-end" required value="{{ now()->addDays(30)->toDateString() }}">
                    </label>
                    <label class="tt-working-days__field" id="working-days-count-field" hidden>
                        <span>Number of working days</span>
                        <input type="number" name="days" id="working-days-count" min="0" max="1000" step="1" value="10" inputmode="numeric">
                    </label>
                    <label class="tt-working-days__field">
                        <span>Country</span>
                        <select name="country" id="working-days-country" class="form-control" required>
                            @foreach ($holidayCountries as $country)
                                <option value="{{ $country['code'] }}" @selected($defaultCountry === $country['code'])>{{ $country['name'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="tt-working-days__field">
                        <span>Region / state <small>(when available)</small></span>
                        <select name="region" id="working-days-region" class="form-control" disabled>
                            <option value="">All regions / national holidays</option>
                        </select>
                    </label>
                </div>

                <fieldset class="tt-working-days__fieldset">
                    <legend>Non-working days</legend>
                    <div class="tt-working-days__weekends">
                        @foreach (['1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday', '7' => 'Sunday'] as $day => $name)
                            <label><input type="checkbox" name="weekends[]" value="{{ $day }}" @checked(in_array((int) $day, [6, 7], true))> {{ $name }}</label>
                        @endforeach
                    </div>
                    <small>Select the days your workweek does not include. Saturday and Sunday are selected by default.</small>
                </fieldset>

                <div class="tt-working-days__options">
                    <label id="working-days-include-start"><input type="checkbox" name="include_start_date" value="1" checked> Include start date in the range</label>
                    <label id="working-days-include-end"><input type="checkbox" name="include_end_date" value="1" checked> Include end date in the range</label>
                    <label><input type="checkbox" name="exclude_public_holidays" value="1" checked> Exclude public holidays</label>
                </div>

                <label class="tt-working-days__field tt-working-days__custom">
                    <span>Custom holidays <small>(optional, one YYYY-MM-DD date per line)</small></span>
                    <textarea name="custom_holidays" rows="2" maxlength="2000" placeholder="2027-05-14"></textarea>
                </label>

                <p class="tt-working-days__error" id="working-days-error" role="alert" tabindex="-1" hidden></p>
                <button class="tt-working-days__button" type="submit" id="working-days-submit">
                    <span class="tt-working-days__spinner" hidden aria-hidden="true"></span>
                    <span id="working-days-submit-label">Calculate working days</span>
                </button>
                <p class="tt-working-days__provider-note" id="working-days-country-warning" role="status" hidden></p>
            </form>
        </section>

        <section class="tt-working-days__result" id="working-days-result" aria-labelledby="working-days-result-heading" aria-live="polite" hidden>
            <div class="tt-working-days__result-head">
                <div>
                    <span class="tt-working-days__eyebrow">Calculation breakdown</span>
                    <h2 id="working-days-result-heading">Working days result</h2>
                    <p id="working-days-result-period"></p>
                </div>
                <div class="tt-working-days__actions">
                    <button class="tt-working-days__button tt-working-days__button--secondary" type="button" id="working-days-copy">Copy</button>
                    <button class="tt-working-days__button tt-working-days__button--secondary" type="button" id="working-days-share">Share</button>
                    <button class="tt-working-days__button tt-working-days__button--secondary" type="button" id="working-days-print">Print</button>
                </div>
            </div>
            <p class="tt-working-days__warning" id="working-days-warning" role="status" hidden></p>
            <div class="tt-working-days__metrics">
                <div class="tt-working-days__metric"><span>Working days</span><strong id="working-days-total"></strong></div>
                <div class="tt-working-days__metric"><span>Calendar days</span><strong id="working-calendar-total"></strong></div>
                <div class="tt-working-days__metric"><span>Weekend days</span><strong id="working-weekend-total"></strong></div>
                <div class="tt-working-days__metric"><span>Public holidays excluded</span><strong id="working-holiday-total"></strong></div>
            </div>
            <h3>Calendar</h3>
            <div class="tt-working-days__calendar" id="working-days-calendar-grid"></div>
            <section class="tt-working-days__holiday-list" id="working-days-holiday-list" hidden>
                <h3>Public holidays excluded</h3>
                <ul id="working-days-holidays"></ul>
            </section>
            <p class="tt-working-days__disclaimer">Holiday information is supplied by Nager.Date and may not include every local observance. Always confirm important dates with an official source. Custom holidays are used only for this calculation.</p>
        </section>

        <article class="tt-working-days__article">
            <h2>How working days are calculated</h2>
            <p>For a date range, the calculator counts the selected dates, removes your chosen weekend days, then removes public or bank holidays that fall on the remaining workdays. A holiday on a weekend is counted only once. Start and end dates are included by default; change the checkboxes to use exclusive boundaries.</p>
            <h2>Add or subtract business days</h2>
            <p>When adding or subtracting, the start date is not counted by default. The calculator moves forward or backward and counts only days that are not selected weekends or holidays. A zero-day shift returns the start date.</p>
            <h2>Public holidays by country</h2>
            <p>National and region-specific public holiday data comes from <a href="https://date.nager.at/" target="_blank" rel="noopener noreferrer">Nager.Date</a>. Data is cached for 30 days. If the provider is unavailable, previously cached data may be used; when no holiday data is available, the result clearly warns that holidays were not excluded.</p>
            <h2>Frequently asked questions</h2>
            <h3>Can I use a Friday–Saturday weekend?</h3>
            <p>Yes. Select any non-working days in the weekend options. For example, choose Friday and Saturday for a workweek that runs Sunday through Thursday.</p>
            <h3>Can I add a one-off holiday?</h3>
            <p>Yes. Enter one or more valid dates in YYYY-MM-DD format in the custom holidays field. These dates are not stored after your request.</p>
            <h3>Does this tool save my dates?</h3>
            <p>No. The calculator processes your selections to return the result and does not store personal date ranges.</p>
            <h2>More free tools</h2>
            <ul>
                <li><a href="{{ route('tools.fuel.calculator') }}">Fuel Cost Calculator</a></li>
                <li><a href="{{ route('tools.electricity.calculator') }}">Electricity Cost Calculator</a></li>
                <li><a href="{{ route('tools.recipe-cost-calculator') }}">Recipe Cost Calculator</a></li>
            </ul>
            <h2>Public holidays by country in {{ $holidayYear }}</h2>
            <ul>
                @foreach ($holidayCountries as $slug => $country)
                    <li><a href="{{ route('holidays.show', ['country' => $slug, 'year' => $holidayYear]) }}">Public holidays in {{ $country['name'] }} {{ $holidayYear }}</a></li>
                @endforeach
            </ul>
        </article>
    </div>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/working-days-calculator.css?v=2') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/working-days-calculator.js?v=2') }}" defer></script>
@endpush
