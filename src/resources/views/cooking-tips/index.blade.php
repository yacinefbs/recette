@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/cooking-tips.css?v=2') }}">
@endpush

@section('hero')
<section class="tt-hero tt-hero--page tt-tips-hero">
    <div class="container">
        <div class="tt-tips-hero__intro">
            <span class="tt-eyebrow"><i class="fas fa-lightbulb" aria-hidden="true"></i> Kitchen knowledge base</span>
            <h1>Cooking Tips &amp; Guides</h1>
            <p class="tt-lead">
                Master culinary techniques, understand your ingredients, and make everyday cooking easier.
            </p>
        </div>

        <form class="tt-tips-search" role="search" onsubmit="triggerProblemSearch(); return false;">
            <label for="problem-search-input">What cooking problem can we help you solve?</label>
            <div class="tt-tips-search__control">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="problem-search-input" placeholder="Try “my chicken is too dry” or “sticky rice”" autocomplete="off" aria-controls="problem-search-results" aria-expanded="false">
                <button class="tt-btn tt-btn--primary" type="submit">Find a guide</button>
            </div>
            <div id="problem-search-results" class="tt-tips-search__results d-none" role="region" aria-label="Suggested cooking guides" aria-live="polite"></div>
        </form>

        <div class="tt-tips-shortcuts" aria-label="Common cooking questions">
            <span>Try a common issue</span>
            <button type="button" onclick="quickFillSearch('My chicken is too dry')">Dry chicken</button>
            <button type="button" onclick="quickFillSearch('My rice is sticky')">Sticky rice</button>
            <button type="button" onclick="quickFillSearch('My soup is too salty')">Too-salty soup</button>
            <button type="button" onclick="quickFillSearch('My cake did not rise')">Cake did not rise</button>
            <button type="button" onclick="quickFillSearch('How long does cooked chicken last')">Chicken storage</button>
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="tt-tips-hub">
    <section class="tt-tips-section" aria-labelledby="tips-categories-title">
        <div class="tt-tips-section__header">
            <div>
                <span class="tt-tips-kicker">Browse by topic</span>
                <h2 id="tips-categories-title">Explore cooking categories</h2>
                <p>Find practical advice for the ingredients and techniques you use every day.</p>
            </div>
            <span class="tt-tips-count">{{ $categories->count() }} topics</span>
        </div>

        <div class="tt-tips-category-grid">
            @foreach ($categories as $cat)
                <a href="{{ route('cooking-tips.category', $cat->slug) }}" class="tt-tips-category-card">
                    <span class="tt-tips-icon"><i class="fas {{ $cat->icon }}" aria-hidden="true"></i></span>
                    <span class="tt-tips-category-card__body">
                        <strong>{{ $cat->name }}</strong>
                        <span>{{ $cat->description }}</span>
                    </span>
                    <span class="tt-tips-category-card__footer">
                        {{ $cat->published_guides_count }} {{ Str::plural('guide', $cat->published_guides_count) }}
                        <span aria-hidden="true">&rarr;</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($featuredGuides->isNotEmpty())
        <section class="tt-tips-section" aria-labelledby="featured-guides-title">
            <div class="tt-tips-section__header">
                <div>
                    <span class="tt-tips-kicker"><i class="fas fa-star" aria-hidden="true"></i> Editor picks</span>
                    <h2 id="featured-guides-title">A good place to start</h2>
                </div>
            </div>

            <div class="tt-tips-guide-grid tt-tips-guide-grid--featured">
                @foreach ($featuredGuides as $guide)
                    @php($guideUrl = route('cooking-tips.show', ['category' => $guide->category?->slug ?? 'general', 'guide' => $guide->slug]))
                    <article class="tt-tips-guide-card tt-tips-guide-card--featured">
                        <div class="tt-tips-guide-card__meta">
                            <span class="tt-tips-tag">{{ $guide->category?->name }}</span>
                            <span><i class="far fa-clock" aria-hidden="true"></i> {{ $guide->reading_time_minutes }} min read</span>
                        </div>
                        <h3><a href="{{ $guideUrl }}">{{ $guide->title }}</a></h3>
                        <p>{{ $guide->excerpt }}</p>
                        @if (!empty($guide->quick_answer))
                            <div class="tt-tips-takeaway"><strong>Quick takeaway</strong><span>{{ Str::limit($guide->quick_answer, 110) }}</span></div>
                        @endif
                        <div class="tt-tips-guide-card__footer">
                            <span>By {{ $guide->author_name }}</span>
                            <a href="{{ $guideUrl }}">Read guide <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="tt-tips-section" aria-labelledby="latest-guides-title">
        <div class="tt-tips-section__header">
            <div>
                <span class="tt-tips-kicker">Fresh advice</span>
                <h2 id="latest-guides-title">Latest cooking guides</h2>
                <p>Clear answers and useful techniques from the TopicTrail kitchen.</p>
            </div>
        </div>

        <div class="tt-tips-guide-grid">
            @foreach ($latestGuides as $guide)
                @php($guideUrl = route('cooking-tips.show', ['category' => $guide->category?->slug ?? 'general', 'guide' => $guide->slug]))
                <article class="tt-tips-guide-card">
                    <div class="tt-tips-guide-card__meta">
                        <span class="tt-tips-tag">{{ $guide->category?->name }}</span>
                        <span><i class="far fa-clock" aria-hidden="true"></i> {{ $guide->reading_time_minutes }} min</span>
                    </div>
                    <h3><a href="{{ $guideUrl }}">{{ $guide->title }}</a></h3>
                    <p>{{ Str::limit($guide->excerpt, 140) }}</p>
                    <div class="tt-tips-guide-card__footer">
                        <span>{{ $guide->published_at ? $guide->published_at->format('M d, Y') : '' }}</span>
                        <a href="{{ $guideUrl }}">Read <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($latestGuides->hasPages())
            <nav class="tt-tips-pagination" aria-label="Cooking guide pages">
                {{ $latestGuides->links() }}
            </nav>
        @endif
    </section>

    <section class="tt-tips-tools" aria-labelledby="tips-tools-title">
        <div class="tt-tips-section__header">
            <div>
                <span class="tt-tips-kicker">Put knowledge into practice</span>
                <h2 id="tips-tools-title">Free tools for your kitchen</h2>
                <p>Continue from helpful advice to a practical calculation or plan.</p>
            </div>
        </div>
        <div class="tt-tips-tool-grid">
            <a class="tt-tips-tool-card" href="{{ route('tools.converter') }}">
                <span class="tt-tips-icon"><i class="fas fa-balance-scale" aria-hidden="true"></i></span>
                <strong>Cooking Converter</strong>
                <span>Convert measurements and oven temperatures.</span>
                <span class="tt-tips-tool-card__link">Open tool <span aria-hidden="true">&rarr;</span></span>
            </a>
            <a class="tt-tips-tool-card" href="{{ route('tools.ingredient-substitution') }}">
                <span class="tt-tips-icon"><i class="fas fa-exchange-alt" aria-hidden="true"></i></span>
                <strong>Ingredient Substitutions</strong>
                <span>Find practical alternatives and scaled ratios.</span>
                <span class="tt-tips-tool-card__link">Open tool <span aria-hidden="true">&rarr;</span></span>
            </a>
            <a class="tt-tips-tool-card" href="{{ route('tools.nutrition-calculator') }}">
                <span class="tt-tips-icon"><i class="fas fa-calculator" aria-hidden="true"></i></span>
                <strong>Nutrition Calculator</strong>
                <span>Estimate nutrition from verified food databases.</span>
                <span class="tt-tips-tool-card__link">Open tool <span aria-hidden="true">&rarr;</span></span>
            </a>
        </div>
    </section>
</div>

@push('scripts')
<script>
let searchTimer = null;

document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('problem-search-input');
    const searchForm = document.querySelector('.tt-tips-search');
    const searchShortcuts = document.querySelector('.tt-tips-shortcuts');
    const resultsBox = document.getElementById('problem-search-results');
    const setSearchExpanded = expanded => searchInput.setAttribute('aria-expanded', String(expanded));

    searchInput.addEventListener('input', function (e) {
        clearTimeout(searchTimer);
        const q = e.target.value.trim();
        if (q.length < 2) {
            resultsBox.classList.add('d-none');
            resultsBox.innerHTML = '';
            resultsBox.setAttribute('aria-busy', 'false');
            setSearchExpanded(false);
            return;
        }

        searchTimer = setTimeout(() => {
            fetchProblemGuides(q);
        }, 220);
    });

    document.addEventListener('click', function (e) {
        if (!searchForm.contains(e.target) && !searchShortcuts.contains(e.target)) {
            resultsBox.classList.add('d-none');
            setSearchExpanded(false);
        }
    });
});

function quickFillSearch(term) {
    const input = document.getElementById('problem-search-input');
    input.value = term;
    input.focus();
    fetchProblemGuides(term);
}

function triggerProblemSearch() {
    const input = document.getElementById('problem-search-input');
    const term = input.value.trim();
    if (term.length >= 2) {
        fetchProblemGuides(term);
    }
}

function fetchProblemGuides(query) {
    const resultsBox = document.getElementById('problem-search-results');
    resultsBox.innerHTML = '<div class="p-3 text-center text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Finding the best cooking guide...</div>';
    resultsBox.classList.remove('d-none');
    resultsBox.setAttribute('aria-busy', 'true');
    document.getElementById('problem-search-input').setAttribute('aria-expanded', 'true');

    fetch(`{{ route('cooking-tips.search') }}?q=${encodeURIComponent(query)}`)
        .then(res => {
            if (!res.ok) {
                throw new Error('Cooking guide search failed.');
            }

            return res.json();
        })
        .then(data => {
            resultsBox.setAttribute('aria-busy', 'false');
            if (!data.results || data.results.length === 0) {
                resultsBox.innerHTML = `
                    <div class="p-4 text-center">
                        <i class="fas fa-search fa-2x text-muted mb-2"></i>
                        <p class="mb-1 text-dark fw-bold">No direct guide found for "${escapeHtml(query)}"</p>
                        <p class="small text-muted mb-0">Browse our 6 categories above or search for a general technique like "chicken", "rice", "salt" or "bake".</p>
                    </div>
                `;
                return;
            }

            let html = '<div class="p-2 border-bottom bg-light small fw-bold text-uppercase text-secondary"><i class="fas fa-check-circle text-success mr-1"></i> Recommended Cooking Guides:</div>';
            data.results.forEach((g, i) => {
                const isTopMatch = (i === 0);
                const badge = isTopMatch ? '<span class="badge bg-warning text-dark me-2">Suggested Guide</span>' : '';
                html += `
                    <a href="${g.url}" class="tt-problem-result-item d-block p-3 border-bottom text-decoration-none text-dark">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-light text-primary border">${escapeHtml(g.category)}</span>
                            <span class="small text-muted"><i class="far fa-clock mr-1"></i>${g.reading_time} min read</span>
                        </div>
                        <div class="fw-bold mb-1">${badge}${escapeHtml(g.title)}</div>
                        <p class="small text-muted mb-0">${escapeHtml(g.quick_answer || g.excerpt)}</p>
                    </a>
                `;
            });
            resultsBox.innerHTML = html;
        })
        .catch(() => {
            resultsBox.setAttribute('aria-busy', 'false');
            resultsBox.innerHTML = '<div class="p-3 text-danger text-center">Failed to load suggestions. Please try again.</div>';
        });
}

function escapeHtml(string) {
    const str = String(string || '');
    return str.replace(/[&<>"']/g, function (m) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
    });
}
</script>
@endpush
@endsection
