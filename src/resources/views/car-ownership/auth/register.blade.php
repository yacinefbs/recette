@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('content')
    <section class="co-panel" style="max-width:620px;margin:0 auto">
        <div class="co-section__heading">
            <span class="co-eyebrow">Private vehicle records</span>
            <h2>Create your <span>account</span></h2>
            <p>Your Car Ownership account is separate from Social Admin.</p>
        </div>
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('car-ownership.register.submit') }}">
            @csrf
            <label class="co-field"><span>Name</span><input type="text" name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></label>
            <label class="co-field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
            <label class="co-field"><span>Password</span><input type="password" name="password" minlength="12" autocomplete="new-password" required><small>Use at least 12 characters.</small></label>
            <label class="co-field"><span>Confirm password</span><input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label>
            <button class="tt-btn tt-btn--primary co-primary" type="submit">Create account</button>
        </form>
        <p class="mt-3">Already registered? <a href="{{ route('car-ownership.login') }}">Sign in</a>.</p>
    </section>
@endsection
