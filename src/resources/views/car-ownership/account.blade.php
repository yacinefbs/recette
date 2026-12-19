@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('hero')
    <section class="tt-hero tt-hero--page co-hero">
        <div class="container">
            <span class="tt-eyebrow">Privacy &amp; account</span>
            <h1>Account <span>settings</span></h1>
            <p class="tt-lead">Review your account details, export your data or permanently delete your account.</p>
            <ul class="tt-crumbs">
                <li><a href="{{ route('car-ownership.dashboard') }}">Dashboard</a></li>
                <li aria-current="page">Account</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
    <div class="co-content">
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
        <section class="co-panel">
            <div class="co-page-actions"><h2>Account details</h2></div>
            <div class="co-details-grid">
                <p><strong>Name</strong><span>{{ $owner->name }}</span></p>
                <p><strong>Email</strong><span>{{ $owner->email }}</span></p>
                <p><strong>Account created</strong><span>{{ $owner->created_at->format('M j, Y') }}</span></p>
            </div>
            <div class="co-actions mt-3">
                <a class="tt-btn tt-btn--primary co-primary" href="{{ route('car-ownership.account.export') }}">Download my data (JSON)</a>
                <form method="post" action="{{ route('car-ownership.logout') }}">@csrf<button class="tt-btn tt-btn--ghost" type="submit">Sign out</button></form>
            </div>
        </section>

        <section class="co-panel mt-4">
            <div class="co-page-actions"><h2>Delete account</h2></div>
            <p class="co-disclaimer">Deleting your account permanently removes your vehicles, expenses, maintenance schedules and fuel records. This cannot be undone.</p>
            <form method="post" action="{{ route('car-ownership.account.destroy') }}" onsubmit="return confirm('Permanently delete your account and all saved vehicle data? This cannot be undone.');" class="co-delete-form">
                @csrf
                @method('DELETE')
                <label class="co-field"><span>Confirm with your password</span><input type="password" name="password" autocomplete="current-password" required></label>
                <button type="submit" class="co-danger-button mt-3">Permanently delete account</button>
            </form>
        </section>
    </div>
@endsection
