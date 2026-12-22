<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190', 'password' => 'required|string']);
        $key = 'login|' . Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in ' . ceil(RateLimiter::availableIn($key) / 60) . ' minutes.']);
        }

        $ok = Auth::attempt($data + ['is_active' => true], $request->boolean('remember'));
        LoginHistory::create([
            'user_id' => Auth::id(), 'email' => $data['email'], 'successful' => $ok,
            'ip_address' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 490),
        ]);
        if (!$ok) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['email' => 'The email or password is not correct.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgot()
    {
        return view('admin.auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink(['email' => $request->input('email'), 'is_active' => true]);

        // The same answer either way, so the form does not reveal who has an account.
        return back()->with('success', 'If this email has an account, a link to set a new password is on its way.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:10|confirmed']);
        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This link is no longer valid. Ask for a new one.']);
        }

        return redirect()->route('login')->with('success', 'Password changed. Sign in with the new one.');
    }

    public function profile()
    {
        return view('admin.auth.profile');
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|password', 'password' => 'required|string|min:10|confirmed'], ['current_password.password' => 'The current password is not correct.']);
        Auth::logoutOtherDevices($data['current_password']);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        // Keeps this session; AuthenticateSession ends the others.
        $request->session()->put('password_hash_' . Auth::getDefaultDriver(), $request->user()->getAuthPassword());

        return back()->with('success', 'Password changed.');
    }
}
