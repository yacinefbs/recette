@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=1') }}">
@endpush

@section('content')
    <section class="co-panel" style="max-width:560px;margin:0 auto">
        <div class="co-section__heading">
            <span class="co-eyebrow">Account access</span>
            <h2>Reset your <span>password</span></h2>
            <p>Enter your account email. If it is registered, we'll send a reset link.</p>
        </div>
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('car-ownership.password.email') }}">
            @csrf
            <label class="co-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <button class="tt-btn tt-btn--primary co-primary" type="submit">Send reset link</button>
        </form>
        <p class="mt-3"><a href="{{ route('car-ownership.login') }}">Back to sign in</a></p>
    </section>
@endsection
