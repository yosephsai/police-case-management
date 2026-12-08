<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => __('This account has been deactivated.'),
                ])->onlyInput('email');
            }

            if ($user->hasTwoFactorEnabled()) {
                Auth::logout();

                $request->session()->put('two_factor.user_id', $user->id);
                $request->session()->put('two_factor.remember', $remember);
                $request->session()->regenerate();

                return redirect()->route('two-factor.challenge');
            }

            $request->session()->regenerate();

            $this->audit($user->id, 'auth.login', 'Signed in.');

            return redirect()->intended(route('dashboard'));
        }

        $this->audit(
            User::where('email', $credentials['email'])->value('id'),
            'auth.login_failed',
            'Failed sign-in attempt.'
        );

        return back()->withErrors([
            'email' => __('The provided login details are incorrect.'),
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            $this->audit($request->user()->id, 'auth.logout', 'Signed out.');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function audit(?int $userId, string $action, string $details): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'table_name' => $userId ? 'users' : null,
            'record_id' => $userId,
            'details' => $details,
        ]);
    }
}
