@extends('pages.layout')

@section('hero')
    <section class="tt-hero tt-hero--page">
        <div class="container">
            <span class="tt-eyebrow">Public holiday calendar</span>
            <h1>Public Holidays in {{ $country['name'] }} {{ $year }}</h1>
            <p class="tt-lead">Browse national public holidays in {{ $country['name'] }} for {{ $year }}, with weekdays and working-day planning details.</p>
            <ul class="tt-crumbs">
                <li><a href="/">Home</a></li>
                <li><a href="{{ route('tools.working-days-calculator') }}">Working Days Calculator</a></li>
                <li aria-current="page">{{ $country['name'] }} {{ $year }}</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <article class="tt-prose">
        @if ($stale)
            <p role="status"><strong>Calendar update notice:</strong> the holiday provider is unavailable, so this page is using cached data. Verify dates with an official source.</p>
        @endif
        <p>This calendar lists {{ count($holidays) }} national public or bank holidays for {{ $country['name'] }} in {{ $year }}. Regional observances may vary and are not included in this national list.</p>
        <p><a class="btn btn-primary" href="{{ route('tools.working-days-calculator', ['country' => $country['code']]) }}">Calculate working days in {{ $country['name'] }}</a></p>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr><th scope="col">Date</th><th scope="col">Day</th><th scope="col">Holiday</th><th scope="col">Working days after</th><th scope="col">Note</th></tr>
                </thead>
                <tbody>
                    @foreach ($holidays as $holiday)
                        <tr>
                            <td><time datetime="{{ $holiday['date'] }}">{{ \Carbon\CarbonImmutable::parse($holiday['date'])->format('F j, Y') }}</time></td>
                            <td>{{ $holiday['weekday'] }}</td>
                            <td>{{ $holiday['name'] }}</td>
                            <td>{{ $holiday['working_days_remaining'] }}</td>
                            <td>
                                @if ($holiday['estimated'])
                                    Date may be provisional
                                @elseif ($holiday['long_weekend'])
                                    Adjacent to the regular weekend
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2>Plan working days around {{ $year }} holidays</h2>
        <p>Use the <a href="{{ route('tools.working-days-calculator', ['country' => $country['code']]) }}">Working Days Calculator</a> to count business days between dates or find a date by adding or subtracting working days. The default workweek excludes Saturday and Sunday; you can customize weekends and add one-off holidays.</p>
        <h2>About this holiday calendar</h2>
        <p>Holiday dates are supplied by <a href="https://date.nager.at/" target="_blank" rel="noopener noreferrer">Nager.Date</a>. National listings may not include every regional, religious, employer-specific or optional observance. Islamic holiday dates and other dates based on local announcements may change. Confirm important dates with an official government source.</p>
        <p>Explore the <a href="{{ route('tools.working-days-calculator') }}">free working days calculator</a> for custom date ranges and country-specific holiday exclusions.</p>
    </article>
@endsection
