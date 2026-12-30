@extends('pages.layout', ['wide' => true])

@section('content')
    <div class="hm-content">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h2 class="hm-section-heading">Plan maintenance by season</h2>
                <p class="hm-muted mb-0">Suggestions are general. Adjust them for local weather, building type, equipment manuals and safety requirements.</p>
            </div>
            <button type="button" class="hm-button hm-button--light hm-no-print" onclick="window.print()"><i class="fas fa-print"></i> Print plan</button>
        </div>

        <section class="hm-panel hm-no-print">
            <form method="GET" action="{{ route('home-maintenance.seasonal') }}">
                <div class="hm-form-grid">
                    <div class="hm-field">
                        <label for="season">Season</label>
                        <select id="season" name="season">
                            @foreach (['spring' => 'Spring', 'summer' => 'Summer', 'fall' => 'Fall', 'winter' => 'Winter'] as $key => $label)
                                <option value="{{ $key }}" @selected($season === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="hm-field">
                        <label for="climate">Climate context</label>
                        <select id="climate" name="climate">
                            @foreach ($climateRegions as $key => $label)
                                <option value="{{ $key }}" @selected($climate === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <small class="hm-help">Choose the closest description; this is not a location-specific forecast.</small>
                    </div>
                </div>
                <button class="hm-button" type="submit">Update my plan</button>
            </form>
        </section>

        <p class="hm-print-only"><strong>{{ ucfirst($season) }} home maintenance plan</strong> · Climate: {{ $climateRegions[$climate] }} · Printed {{ now()->format('F j, Y') }}</p>
        <section class="hm-panel">
            <h2>{{ ucfirst($season) }} checklist</h2>
            <ul class="hm-list">
                @foreach ($tasks as $task)
                    <li class="hm-list-item">
                        <input class="hm-check" type="checkbox" id="hm-season-{{ $loop->iteration }}">
                        <label for="hm-season-{{ $loop->iteration }}">{{ $task }}</label>
                    </li>
                @endforeach
            </ul>
            <p class="hm-muted mt-3 mb-0">Climate guidance is intentionally broad. Follow local restrictions and consult a qualified professional for specialized work.</p>
        </section>
        <a class="hm-text-link" href="{{ route('home-maintenance.checklist') }}">See the complete home maintenance checklist <i class="fas fa-arrow-right"></i></a>
    </div>
@endsection
