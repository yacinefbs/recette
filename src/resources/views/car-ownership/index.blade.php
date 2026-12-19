@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('hero')
    <section class="tt-hero co-hero">
        <div class="container">
            <span class="tt-eyebrow">Car Ownership Assistant</span>
            <h1>Take control of your <span>car ownership costs</span></h1>
            <p class="tt-lead">Your car. Your costs. Your control. Track expenses, plan maintenance and understand the real cost of owning your vehicle.</p>
            <div class="tt-hero-actions">
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.register') }}">Create a free account</a>
                <a class="tt-btn tt-btn--ghost" href="{{ route('car-ownership.cost-calculator') }}">Try the free cost calculator</a>
            </div>
            <ul class="tt-crumbs">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-current="page">Car Ownership Assistant</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        <section class="co-section" aria-labelledby="co-features-heading">
            <div class="co-section__heading">
                <span class="co-eyebrow">Built for everyday drivers</span>
                <h2 id="co-features-heading">One place for your car's <span>ownership history</span></h2>
                <p>Save your vehicles and keep their records private in a separate customer account.</p>
            </div>
            <div class="co-grid co-grid--3">
                <article class="co-card">
                    <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                    <h3>Manage vehicles</h3>
                    <p>Record vehicle details, mileage, purchase information and available VIN specifications.</p>
                </article>
                <article class="co-card">
                    <span class="co-card__icon"><i class="fas fa-receipt" aria-hidden="true"></i></span>
                    <h3>Track real expenses</h3>
                    <p>Keep fuel, maintenance, repairs, insurance and other vehicle costs together.</p>
                </article>
                <article class="co-card">
                    <span class="co-card__icon"><i class="fas fa-tools" aria-hidden="true"></i></span>
                    <h3>Plan maintenance</h3>
                    <p>Set service intervals from your owner's manual and see user-defined due reminders.</p>
                </article>
            </div>
        </section>

        <section class="co-section co-section--tinted" aria-labelledby="co-how-heading">
            <div class="co-section__heading">
                <span class="co-eyebrow">How it works</span>
                <h2 id="co-how-heading">Start with your car, then <span>build its history</span></h2>
            </div>
            <ol class="co-steps">
                <li><strong>Add a vehicle</strong><span>Enter details manually or use the free NHTSA decoder to fill available specifications.</span></li>
                <li><strong>Log costs and services</strong><span>Record expenses, fill-ups and maintenance as they happen.</span></li>
                <li><strong>Review your ownership cost</strong><span>Use your records to understand expenses over time and the cost per mile.</span></li>
            </ol>
            <p class="co-disclaimer">VIN decoding provides available specifications only. It is not a vehicle history report and does not provide accident, title or ownership history.</p>
        </section>

        <section class="co-section" aria-labelledby="co-tools-heading">
            <div class="co-section__heading">
                <span class="co-eyebrow">Free tools</span>
                <h2 id="co-tools-heading">Useful car <span>calculators</span></h2>
                <p>Try a calculator without creating an account. Sign in only when you want to save vehicle records.</p>
            </div>
            <div class="co-grid co-grid--2">
                <a class="co-card co-card--link" href="{{ route('car-ownership.cost-calculator') }}">
                    <span class="co-card__icon"><i class="fas fa-calculator" aria-hidden="true"></i></span>
                    <h3>Car Ownership Cost Calculator</h3>
                    <p>Estimate total, monthly, annual and per-mile costs using your own figures.</p>
                    <span class="co-link">Calculate your cost <span aria-hidden="true">&rarr;</span></span>
                </a>
                <a class="co-card co-card--link" href="{{ route('tools.fuel.calculator') }}">
                    <span class="co-card__icon"><i class="fas fa-gas-pump" aria-hidden="true"></i></span>
                    <h3>Fuel Cost Calculator</h3>
                    <p>Estimate fuel or charging costs for a trip using your vehicle and local rates.</p>
                    <span class="co-link">Open Fuel Cost Calculator <span aria-hidden="true">&rarr;</span></span>
                </a>
            </div>
        </section>

        <section class="co-section co-section--tinted" aria-labelledby="co-faq-heading">
            <div class="co-section__heading">
                <span class="co-eyebrow">Frequently asked questions</span>
                <h2 id="co-faq-heading">About the <span>Car Ownership Assistant</span></h2>
            </div>
            <div class="co-faq">
                <details>
                    <summary>Do I need an account to use the cost calculator?</summary>
                    <p>No. The public calculator is free to use without registration. An account is only needed to save vehicles and their records.</p>
                </details>
                <details>
                    <summary>Does a VIN lookup show accident or title history?</summary>
                    <p>No. The free NHTSA decoder returns available manufacturer specifications only. It does not provide a vehicle history report.</p>
                </details>
                <details>
                    <summary>Are maintenance intervals set by the app?</summary>
                    <p>No universal interval is assumed. Set dates and mileage from your vehicle manufacturer's recommendations or owner's manual.</p>
                </details>
                <details>
                    <summary>Does the assistant estimate my car's market value?</summary>
                    <p>Not in this release. No market value is shown unless you enter a resale estimate in the cost calculator.</p>
                </details>
            </div>
        </section>

        <section class="co-cta">
            <div>
                <h2>Start your vehicle's cost history</h2>
                <p>Create an account to keep your vehicle records private and organized.</p>
            </div>
            <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.register') }}">Create a free account</a>
        </section>
    </div>
@endsection
