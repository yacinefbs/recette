@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=1') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Car Ownership Assistant</span>
            <h1>My <span>vehicles</span></h1>
            <p class="tt-lead">Keep each vehicle's costs, maintenance and fuel records private to your account.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li aria-current="page">My Vehicles</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        <div class="co-page-actions">
            <h2>Vehicles</h2>
            <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.create') }}">Add a vehicle</a>
        </div>

        @if ($vehicles->isEmpty())
            <section class="co-panel co-empty">
                <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                <h3>No vehicles yet</h3>
                <p>Add your first car to start tracking mileage, costs and maintenance.</p>
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.vehicles.create') }}">Add your first vehicle</a>
            </section>
        @else
            <div class="co-grid co-grid--2">
                @foreach ($vehicles as $vehicle)
                    <a class="co-card co-card--link" href="{{ route('car-ownership.vehicles.show', $vehicle) }}">
                        <span class="co-card__icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                        <h3>{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}</h3>
                        <p>{{ $vehicle->trim ?: $vehicle->fuel_type }} · {{ number_format($vehicle->current_mileage) }} miles</p>
                        <span class="co-link">View vehicle <span aria-hidden="true">&rarr;</span></span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
