@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=1') }}">
@endpush

@section('content')
    <section class="co-panel" style="max-width:640px;margin:0 auto">
        <div class="co-section__heading">
            <span class="co-eyebrow">One more step</span>
            <h2>Verify your <span>email address</span></h2>
            <p>Use the verification link we sent before managing saved vehicle information.</p>
        </div>
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        <form method="post" action="{{ route('verification.send') }}">
            @csrf
            <button class="tt-btn tt-btn--primary co-primary" type="submit">Send a new verification link</button>
        </form>
        <form method="post" action="{{ route('car-ownership.logout') }}" class="mt-3">
            @csrf
            <button class="tt-btn tt-btn--ghost" type="submit">Sign out</button>
        </form>
    </section>
@endsection
