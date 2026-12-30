@extends('pages.layout', ['wide' => true])

@section('content')
    <div class="hm-content">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h2 class="hm-section-heading">A practical home checkup</h2>
                <p class="hm-muted mb-0">Use manufacturer guidance and hire qualified professionals for work that needs expertise. Checked items are temporary and are not saved to an account.</p>
            </div>
            <button type="button" class="hm-button hm-button--light hm-no-print" onclick="window.print()"><i class="fas fa-print"></i> Print checklist</button>
        </div>

        <div class="hm-progress hm-no-print" aria-label="Checklist progress">
            <strong id="hm-progress-label" aria-live="polite">0 of 0 complete</strong>
            <div class="hm-progress__track" aria-hidden="true"><div class="hm-progress__bar" id="hm-progress-bar"></div></div>
            <label class="sr-only" for="hm-category-filter">Filter checklist by category</label>
            <select id="hm-category-filter" class="form-control" style="width:auto;min-width:160px">
                <option value="all">All categories</option>
                @foreach ($groups as $slug => $group)
                    <option value="{{ $slug }}">{{ $group['label'] }}</option>
                @endforeach
            </select>
        </div>

        <p class="hm-print-only"><strong>Home maintenance checklist</strong> · Printed {{ now()->format('F j, Y') }}</p>
        @foreach ($groups as $slug => $group)
            <section class="hm-panel hm-checklist-group" data-checklist-group="{{ $slug }}">
                <h2><i class="fas {{ $group['icon'] }} mr-2" aria-hidden="true"></i>{{ $group['label'] }}</h2>
                <ul class="hm-list">
                    @foreach ($group['tasks'] as $task)
                        <li class="hm-list-item">
                            <input class="hm-check" type="checkbox" id="hm-check-{{ $slug }}-{{ $loop->iteration }}" data-check-item>
                            <label for="hm-check-{{ $slug }}-{{ $loop->iteration }}">{{ $task }}</label>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <section class="hm-panel">
            <h2>Keep track of work for your home</h2>
            <p class="hm-muted">This checklist is a general starting point, not a substitute for equipment instructions, local rules or professional inspections.</p>
            <a class="hm-text-link" href="{{ route('home-maintenance.dashboard') }}">Add tasks to your private dashboard <i class="fas fa-arrow-right"></i></a>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var checks = Array.prototype.slice.call(document.querySelectorAll('[data-check-item]'));
            var label = document.getElementById('hm-progress-label');
            var bar = document.getElementById('hm-progress-bar');
            var filter = document.getElementById('hm-category-filter');
            function updateProgress() {
                var complete = checks.filter(function (check) { return check.checked; }).length;
                label.textContent = complete + ' of ' + checks.length + ' complete';
                bar.style.width = (checks.length ? complete / checks.length * 100 : 0) + '%';
            }
            checks.forEach(function (check) { check.addEventListener('change', updateProgress); });
            filter.addEventListener('change', function () {
                document.querySelectorAll('[data-checklist-group]').forEach(function (group) {
                    group.hidden = filter.value !== 'all' && group.getAttribute('data-checklist-group') !== filter.value;
                });
            });
            updateProgress();
        }());
    </script>
@endpush
