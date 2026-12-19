@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('content')
    <section class="co-panel" style="max-width:560px;margin:0 auto">
        <div class="co-section__heading">
            <span class="co-eyebrow">Welcome back</span>
            <h2>Sign in to your <span>vehicle account</span></h2>
        </div>
        @if (session('status'))<p class="co-alert" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('car-ownership.login.submit') }}">
            @csrf
            <label class="co-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
            <label class="co-field"><span>Password</span><input type="password" name="password" autocomplete="current-password" required></label>
            <label><input type="checkbox" name="remember" value="1"> Remember me</label>
            <p><button class="tt-btn tt-btn--primary co-primary" type="submit">Sign in</button></p>
        </form>
        <p><a href="{{ route('car-ownership.password.request') }}">Forgot your password?</a></p>
        <p>New to Car Ownership Assistant? <a href="{{ route('car-ownership.register') }}">Create an account</a>.</p>
    </section>
@endsection
