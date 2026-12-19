<?php

namespace App\Http\Controllers;

use App\Models\CarOwnershipUser;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarOwnershipAuthController extends Controller
{
    public function registerForm()
    {
        return view('car-ownership.auth.register', [
            'pageTitle' => 'Create your Car Ownership account',
            'seo' => $this->authSeo('Create your account'),
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:car_ownership_users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $owner = CarOwnershipUser::create($data);
        event(new Registered($owner));
        Auth::guard('car_ownership')->login($owner);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }

    public function loginForm()
    {
        return view('car-ownership.auth.login', [
            'pageTitle' => 'Sign in to Car Ownership Assistant',
            'seo' => $this->authSeo('Sign in'),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('car_ownership')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('car-ownership.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('car_ownership')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('car-ownership.landing');
    }

    public function verificationNotice()
    {
        return view('car-ownership.auth.verify-email', [
            'pageTitle' => 'Verify your email address',
            'seo' => $this->authSeo('Verify your email'),
        ]);
    }

    public function verifyEmail(EmailVerificationRequest $request)
    {
        if (! $request->user('car_ownership')->hasVerifiedEmail()) {
            $request->fulfill();
        }

        return redirect()->route('car-ownership.dashboard')->with('status', 'Your email address has been verified.');
    }

    public function resendVerification(Request $request)
    {
        $owner = $request->user('car_ownership');
        if ($owner->hasVerifiedEmail()) {
            return back()->with('status', 'Your email address is already verified.');
        }

        $owner->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent.');
    }

    public function forgotPasswordForm()
    {
        return view('car-ownership.auth.forgot-password', [
            'pageTitle' => 'Reset your Car Ownership password',
            'seo' => $this->authSeo('Reset your password'),
        ]);
    }

    public function sendPasswordResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::broker('car_ownership_users')->sendResetLink($request->only('email'));

        return back()->with('status', 'If an account exists for this email, a password reset link has been sent.');
    }

    public function resetPasswordForm(Request $request, string $token)
    {
        return view('car-ownership.auth.reset-password', [
            'pageTitle' => 'Choose a new password',
            'seo' => $this->authSeo('Choose a new password'),
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $status = Password::broker('car_ownership_users')->reset($data, function (CarOwnershipUser $owner, string $password): void {
            $owner->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($owner));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)]);
        }

        return redirect()->route('car-ownership.login')->with('status', 'Your password has been reset. You can now sign in.');
    }

    private function authSeo(string $title): array
    {
        return [
            'title' => $title.' | Car Ownership Assistant | '.config('app.name'),
            'description' => 'Manage your vehicle ownership account securely.',
            'canonical' => url()->current(),
            'robots' => 'noindex,nofollow',
        ];
    }
}
