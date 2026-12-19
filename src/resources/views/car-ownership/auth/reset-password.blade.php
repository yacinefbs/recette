@extends('pages.layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/car-ownership.css?v=2') }}">
@endpush

@section('content')
    <section class="co-panel" style="max-width:560px;margin:0 auto">
        <div class="co-section__heading">
            <span class="co-eyebrow">Account access</span>
            <h2>Choose a new <span>password</span></h2>
        </div>
        @if ($errors->any())<p class="co-alert co-alert--error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('car-ownership.password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="co-field"><span>Email</span><input type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required></label>
            <label class="co-field"><span>New password</span><input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
            <label class="co-field"><span>Confirm new password</span><input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label>
            <button class="tt-btn tt-btn--primary co-primary" type="submit">Reset password</button>
        </form>
    </section>
@endsection
