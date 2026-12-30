@extends('pages.layout', ['wide' => true])

@section('hero')
    <section class="hm-hero">
        <div class="container hm-hero__inner">
            <div>
                <span class="hm-eyebrow"><i class="fas fa-home"></i> Practical home care</span>
                <h1>A calmer way to care for your home</h1>
                <p>Keep routine maintenance organized with clear checklists, seasonal guidance and estimates built only from your own numbers.</p>
                <div class="hm-actions">
                    <a class="hm-button" href="{{ route('home-maintenance.checklist') }}">Explore the checklist <i class="fas fa-arrow-right"></i></a>
                    <a class="hm-button hm-button--light" href="{{ route('home-maintenance.dashboard') }}">My home dashboard</a>
                </div>
            </div>
            <div class="hm-hero__art">
                <img src="{{ asset('assets/images/social/home-maintenance-og.jpg') }}" alt="Illustration of a home with a maintenance checklist" width="1200" height="630">
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="hm-content">
        <div class="mb-4">
            <h2 class="hm-section-heading">Tools to get started</h2>
            <p class="hm-muted">Start with a useful plan, then keep your own property and tasks in one private dashboard.</p>
        </div>
        <div class="hm-grid hm-grid--three">
            <article class="hm-card">
                <span class="hm-card__icon"><i class="fas fa-clipboard-check"></i></span>
                <h3>Home maintenance checklist</h3>
                <p>Review common home systems, tick off checks and print a copy for your records.</p>
                <a class="hm-text-link" href="{{ route('home-maintenance.checklist') }}">Open checklist <i class="fas fa-arrow-right"></i></a>
            </article>
            <article class="hm-card">
                <span class="hm-card__icon"><i class="fas fa-calendar-alt"></i></span>
                <h3>Seasonal planner</h3>
                <p>Choose a season and climate context to see relevant reminders and print your plan.</p>
                <a class="hm-text-link" href="{{ route('home-maintenance.seasonal') }}">Plan for a season <i class="fas fa-arrow-right"></i></a>
            </article>
            <article class="hm-card">
                <span class="hm-card__icon"><i class="fas fa-calculator"></i></span>
                <h3>Maintenance cost calculator</h3>
                <p>Build a simple annual estimate from costs and assumptions that you enter yourself.</p>
                <a class="hm-text-link" href="{{ route('home-maintenance.cost-calculator') }}">Estimate a budget <i class="fas fa-arrow-right"></i></a>
            </article>
        </div>

        <section class="hm-panel mt-4">
            <div class="hm-grid">
                <div>
                    <h2>Make a plan that fits your property</h2>
                    <p class="hm-muted mb-3">Sign in with your existing Car Ownership account to add a property and schedule maintenance tasks. Your property records are private to your account.</p>
                    @if (auth('car_ownership')->check())
                        <a class="hm-button" href="{{ route('home-maintenance.dashboard') }}">Open my dashboard</a>
                    @else
                        <a class="hm-button" href="{{ route('car-ownership.register') }}">Create a free account</a>
                    @endif
                </div>
                <div>
                    <h3>Estimates, not promises</h3>
                    <p class="hm-muted mb-0">The calculator does not use or invent local labor rates or market prices. It summarizes your own inputs, so use one currency consistently and confirm major work with a qualified professional.</p>
                </div>
            </div>
        </section>
    </div>
@endsection
