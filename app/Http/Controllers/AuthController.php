<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Composer\CaBundle\CaBundle;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Testing\FakeProvider;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Handle an authentication attempt.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = Auth::user();

            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Your account is currently inactive or pending approval. Please contact the administrator.',
                ])->onlyInput('email');
            }

            return $this->redirectByRole($user)->with('success', "Welcome back, {$user->name}!");
        }

        RateLimiter::hit($throttleKey, 60);

        $existingUser = User::where('email', strtolower(trim((string) $credentials['email'])))->first();
        if ($existingUser && ! $existingUser->hasPassword()) {
            return back()->withErrors([
                'email' => 'This account uses Google Sign-In. Click "Continue with Google" or use "Forgot password?" to set a password.',
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Show the registration form.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.register');
    }

    /**
     * Handle registration for new users (Default role: student).
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:student,company'],
        ]);

        $role = $validated['role'];
        $user = $this->createRoleUserAndProfile([
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
        ]);

        // Automatically log the new user in
        Auth::login($user);
        $request->session()->regenerate();

        $targetRoute = $role === 'student' ? route('student.profile') : route('company.profile');

        return redirect($targetRoute)->with('success', "Welcome to Job Management System, {$user->name}! Please complete your profile information below.");
    }

    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $this->configureGoogleSocialite($request);
        $driver = Socialite::driver('google');

        if (! $driver instanceof FakeProvider && (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret')))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.',
            ]);
        }

        $requestedRole = $request->query('role');
        if (in_array($requestedRole, ['student', 'company'], true)) {
            $request->session()->put('google_auth_intent_role', $requestedRole);
        } else {
            $request->session()->forget('google_auth_intent_role');
        }

        return $driver->redirect();
    }

    /**
     * Handle the OAuth callback from Google.
     */
    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        if ($request->filled('error')) {
            $request->session()->forget(['google_auth_intent_role', 'google_pending_registration']);

            return redirect()->route('login')->withErrors([
                'email' => 'Google authentication was cancelled.',
            ]);
        }

        $this->configureGoogleSocialite($request);

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);
            $request->session()->forget('google_auth_intent_role');

            return redirect()->route('login')->withErrors([
                'email' => 'Unable to authenticate with Google right now. Please try again.',
            ]);
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: Str::before($email, '@')));

        if (! filled($googleId) || ! filled($email)) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google did not provide a valid email address for your account.',
            ]);
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            $request->session()->forget(['google_auth_intent_role', 'google_pending_registration']);

            if ($user->role === 'admin') {
                return redirect()->route('login')->withErrors([
                    'email' => 'Administrator accounts cannot sign in with Google.',
                ]);
            }

            if ($user->status !== 'active') {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your account is currently inactive or pending approval. Please contact the administrator.',
                ]);
            }

            if ($user->google_id && $user->google_id !== $googleId) {
                return redirect()->route('login')->withErrors([
                    'email' => 'This email is already linked to another Google account.',
                ]);
            }

            $updates = [];
            if (! $user->google_id) {
                $updates['google_id'] = $googleId;
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if ($updates !== []) {
                $user->update($updates);
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return $this->redirectByRole($user)->with('success', "Welcome back, {$user->name}!");
        }

        $intentRole = $request->session()->pull('google_auth_intent_role');

        if ($intentRole === 'student') {
            $newUser = $this->createRoleUserAndProfile([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId,
                'email_verified_at' => now(),
                'role' => 'student',
            ]);

            Auth::login($newUser, true);
            $request->session()->regenerate();

            return redirect()->route('student.profile')
                ->with('success', "Welcome to Job Management System, {$newUser->name}! Please complete your profile information below.");
        }

        $request->session()->put('google_pending_registration', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
            'suggested_role' => $intentRole === 'company' ? 'company' : 'student',
        ]);

        return redirect()->route('auth.google.complete');
    }

    /**
     * Show the role/organization completion step for first-time Google sign-ups.
     */
    public function showGoogleComplete(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $pending = $request->session()->get('google_pending_registration');
        if (! is_array($pending) || empty($pending['google_id']) || empty($pending['email'])) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your Google sign-in session has expired. Please try again.',
            ]);
        }

        return view('auth.google-complete', compact('pending'));
    }

    /**
     * Complete account creation after selecting Student or Company role from Google OAuth.
     */
    public function completeGoogleRegistration(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $pending = $request->session()->get('google_pending_registration');
        if (! is_array($pending) || empty($pending['google_id']) || empty($pending['email'])) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your Google sign-in session has expired. Please try again.',
            ]);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:student,company'],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
        ]);

        if (User::where('email', $pending['email'])->orWhere('google_id', $pending['google_id'])->exists()) {
            $request->session()->forget('google_pending_registration');

            return redirect()->route('login')->withErrors([
                'email' => 'An account with this Google email already exists. Please sign in.',
            ]);
        }

        $role = $validated['role'];
        $user = $this->createRoleUserAndProfile([
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? $pending['name'],
            'email' => $pending['email'],
            'google_id' => $pending['google_id'],
            'email_verified_at' => now(),
            'role' => $role,
        ]);

        $request->session()->forget('google_pending_registration');

        Auth::login($user, true);
        $request->session()->regenerate();

        $targetRoute = $role === 'student' ? route('student.profile') : route('company.profile');

        return redirect($targetRoute)
            ->with('success', "Welcome to Job Management System, {$user->name}! Please complete your profile information below.");
    }

    /**
     * Align local redirect URL with the browser host and supply a CA bundle for Windows SSL verification.
     */
    protected function configureGoogleSocialite(Request $request): void
    {
        if (app()->environment('local') && in_array($request->getHost(), ['127.0.0.1', 'localhost'], true)) {
            config([
                'services.google.redirect' => $request->getSchemeAndHttpHost() . '/auth/google/callback',
            ]);
        }

        if (class_exists(CaBundle::class)) {
            $caPath = CaBundle::getSystemCaRootBundlePath();
            if (is_string($caPath) && $caPath !== '' && file_exists($caPath)) {
                config([
                    'services.google.guzzle' => array_merge(
                        (array) config('services.google.guzzle', []),
                        ['verify' => $caPath]
                    ),
                ]);
            }
        }
    }

    /**
     * Create a new student or company user along with its role profile and admin notifications.
     */
    protected function createRoleUserAndProfile(array $attributes): User
    {
        $role = $attributes['role'];
        $name = trim((string) $attributes['name']);
        $contactPerson = filled($attributes['contact_person'] ?? null)
            ? trim((string) $attributes['contact_person'])
            : $name;

        return DB::transaction(function () use ($attributes, $role, $name, $contactPerson) {
            $newUser = User::create([
                'name' => $name,
                'email' => strtolower(trim((string) $attributes['email'])),
                'password' => $attributes['password'] ?? null,
                'google_id' => $attributes['google_id'] ?? null,
                'email_verified_at' => $attributes['email_verified_at'] ?? null,
                'role' => $role,
                'status' => 'active',
            ]);

            if ($role === 'student') {
                StudentProfile::create([
                    'user_id' => $newUser->id,
                ]);
            } else {
                CompanyProfile::create([
                    'user_id' => $newUser->id,
                    'company_name' => $name,
                    'contact_person' => $contactPerson,
                    'verification_status' => 'pending',
                ]);

                // Notify all administrators about new company registration
                $admins = User::where('role', 'admin')->get();
                foreach ($admins as $admin) {
                    $admin->notify(new \App\Notifications\AppNotification(
                        title: 'New Company Pending Verification',
                        message: "{$newUser->name} registered and requested institutional partnership.",
                        actionUrl: route('admin.companies.index', ['status' => 'pending']),
                        icon: 'fa-solid fa-building-circle-check',
                        color: 'amber'
                    ));
                }
            }

            return $newUser;
        });
    }

    /**
     * Show the forgot password form.
     */
    public function showForgotPassword(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.forgot-password');
    }

    /**
     * Send a password reset link to the user's email address.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)])->onlyInput('email');
    }

    /**
     * Show the reset password form.
     */
    public function showResetPassword(Request $request, string $token): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Reset the user's password.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)])->onlyInput('email');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been successfully logged out.');
    }

    /**
     * Route user to their corresponding role portal.
     */
    protected function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'company' => redirect()->intended(route('company.dashboard')),
            'student' => redirect()->intended(route('student.dashboard')),
            default => redirect()->route('login'),
        };
    }
}
