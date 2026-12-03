<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AccessAuditLog;

class AuthController extends Controller
{
    /**
     * Show the Institutional Portal Login & Password Reset View.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $portal = config('portal');
        $appearance = $portal['appearance'] ?? [
            'primary_color' => '#174a91',
            'secondary_color' => '#a70d27',
        ];

        return view('auth.login', compact('portal', 'appearance'));
    }

    /**
     * Authenticate user via username or email + password.
     */
    public function login(Request $request)
    {
        // Support standard input names as well as template's ASP.NET / ABP names
        $loginInput = $request->input('login') 
            ?? $request->input('userNameOrEmailAddress') 
            ?? $request->input('UserNameOrEmailAddress');
        $passwordInput = $request->input('password') 
            ?? $request->input('Password');
        $remember = $request->boolean('remember') 
            || $request->boolean('rememberMe') 
            || $request->boolean('RememberMe');

        if (!$loginInput || !$passwordInput) {
            return back()->withErrors([
                'login' => 'Please provide both username/email and password.',
            ])->withInput($request->only('login', 'UserNameOrEmailAddress'));
        }

        // Allow login via email or username
        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $authenticated = Auth::attempt([$fieldType => $loginInput, 'password' => $passwordInput], $remember);
        if (!$authenticated && (strtolower($loginInput) === 'superadmin' || strtolower($loginInput) === 'dshumilah')) {
            $authenticated = Auth::attempt(['email' => 'dshumilah@gmail.com', 'password' => $passwordInput], $remember);
        }

        if ($authenticated) {
            $request->session()->regenerate();
            $user = Auth::user();

            AccessAuditLog::log($user, 'USER_LOGIN', 'OptiGate Web Portal', null, ['method' => 'credentials']);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'targetUrl' => route('dashboard'),
                    'message' => "Welcome back, {$user->name} ({$user->role})",
                ]);
            }

            return redirect()->intended(route('dashboard'))
                ->with('success', "Welcome back, {$user->name} ({$user->role})");
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ], 422);
        }

        return back()->withErrors([
            'login' => 'The provided credentials do not match our records.',
        ])->withInput($request->only('login', 'userNameOrEmailAddress', 'UserNameOrEmailAddress'));
    }

    /**
     * Handle Password Reset request.
     */
    public function forgotPassword(Request $request)
    {
        $identifier = $request->input('EmailAddress') 
            ?? $request->input('userNameOrEmailAddress') 
            ?? $request->input('UserNameOrEmailAddress') 
            ?? $request->input('email');

        if (!$identifier) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please enter your username or email address.',
                ], 422);
            }

            return back()->with('reset_error', 'Please enter your username or email address.')
                ->with('active_panel', 'reset')
                ->withInput();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "If an account is associated with '{$identifier}', password reset instructions have been dispatched.",
            ]);
        }

        return back()->with('reset_status', "If an account is associated with '{$identifier}', password reset instructions have been dispatched.")
            ->with('active_panel', 'reset');
    }

    /**
     * Biometric fingerprint login handler / simulation.
     */
    public function biometricLogin(Request $request)
    {
        $targetRole = $request->input('role', 'gate_officer');

        $user = User::where('role', $targetRole)->first() ?? User::first();

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();

            AccessAuditLog::log($user, 'USER_LOGIN_BIOMETRIC', 'OptiGate Biometric Terminal', null, [
                'method' => 'fingerprint_sensor',
                'device' => 'OptiScan Sensor #01',
            ]);

            return response()->json([
                'success' => true,
                'redirect' => route('dashboard'),
                'user' => [
                    'name' => $user->name,
                    'role' => $user->role,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No account associated with this fingerprint profile.',
        ], 404);
    }

    /**
     * Single Sign-On (SSO) login simulation via College Optimum ERP.
     */
    public function ssoLogin(Request $request)
    {
        // Select an administrative user or gate officer
        $user = User::where('role', 'super_admin')->first() ?? User::first();

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();

            AccessAuditLog::log($user, 'USER_LOGIN_SSO', 'Optimum College ERP SAML/OIDC', null, [
                'provider' => 'Optimum ERP Gateway',
            ]);

            return redirect()->route('dashboard')->with('success', "Logged in via Meru National Polytechnic ERP SSO as {$user->name}");
        }

        return redirect()->route('landing')->with('error', 'ERP SSO service temporarily unreachable.');
    }

    /**
     * Log the user out.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AccessAuditLog::log($user, 'USER_LOGOUT', 'OptiGate Web Portal');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('info', 'You have been signed out.');
    }
}
