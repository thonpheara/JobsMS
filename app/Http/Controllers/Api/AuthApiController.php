<?php

namespace App\Http\Controllers\Api;

use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\GoogleIdTokenVerifier;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthApiController extends BaseApiController
{
    /**
     * Authenticate user from Android App and generate a Sanctum Bearer token.
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email'       => ['required', 'email'],
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation failed', $validator->errors(), 422);
        }

        $throttleKey = 'api-login:' . Str::transliterate(Str::lower($request->email) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->sendError(
                "Too many login attempts. Please try again in {$seconds} seconds.",
                ['retry_after' => $seconds],
                429
            );
        }

        $user = User::where('email', $request->email)->first();

        if ($user && ! $user->hasPassword()) {
            RateLimiter::hit($throttleKey, 60);

            return $this->sendError(
                'This account uses Google Sign-In. Please tap "Continue with Google" or reset your password.',
                [],
                401
            );
        }

        if (!$user || !Hash::check($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return $this->sendError('Invalid email or password credentials.', [], 401);
        }

        RateLimiter::clear($throttleKey);

        if ($user->status !== 'active') {
            return $this->sendError('Your account is currently inactive or pending approval. Please contact administration.', [], 403);
        }

        return $this->issueTokenResponse($user, $request->device_name, 'Logged in successfully.');
    }

    /**
     * Authenticate or register a student/company user from Android using a Google ID token.
     */
    public function googleLogin(Request $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_token'          => ['required', 'string'],
            'role'              => ['nullable', 'in:student,company'],
            'name'              => ['nullable', 'string', 'max:255'],
            'contact_person'    => ['nullable', 'string', 'max:255'],
            'device_name'       => ['nullable', 'string', 'max:100'],
            'phone'             => ['nullable', 'string', 'max:50'],
            'company_name'      => ['nullable', 'string', 'max:255'],
            'industry'          => ['nullable', 'string', 'max:255'],
            'student_id_number' => ['nullable', 'string', 'max:50'],
            'major'             => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation failed', $validator->errors(), 422);
        }

        if (! filled(config('services.google.client_id'))) {
            return $this->sendError('Google Sign-In is not configured on the server.', [], 503);
        }

        try {
            $claims = $verifier->verify((string) $request->id_token);
        } catch (\Throwable $e) {
            report($e);

            return $this->sendError('Unable to verify Google account right now. Please try again.', [], 502);
        }

        if ($claims === null) {
            return $this->sendError('Invalid or expired Google account token.', [], 401);
        }

        $googleId = $claims['sub'];
        $email = $claims['email'];
        $googleName = $claims['name'];

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            if ($user->role === 'admin') {
                return $this->sendError('Administrator accounts cannot sign in with Google.', [], 403);
            }

            if ($user->status !== 'active') {
                return $this->sendError('Your account is currently inactive or pending approval. Please contact administration.', [], 403);
            }

            if ($user->google_id && $user->google_id !== $googleId) {
                return $this->sendError('This email is already linked to another Google account.', [], 409);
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

            return $this->issueTokenResponse($user, $request->device_name, 'Logged in successfully.');
        }

        $role = $request->input('role');
        if (! in_array($role, ['student', 'company'], true)) {
            return $this->sendResponse([
                'needs_registration' => true,
                'google_profile'     => [
                    'email' => $email,
                    'name'  => $googleName,
                ],
                'token'              => null,
                'token_type'         => 'Bearer',
                'user'               => null,
            ], 'Please choose your role to complete Google registration.');
        }

        $displayName = trim((string) ($request->input('company_name') ?: $request->input('name') ?: $googleName));
        if ($role === 'company' && ! filled($request->input('company_name')) && ! filled($request->input('name'))) {
            return $this->sendError('Company name is required.', [
                'name' => ['Company name is required.'],
            ], 422);
        }

        $newUser = $this->createApiRoleUserAndProfile([
            'role'              => $role,
            'name'              => $displayName,
            'contact_person'    => $request->input('contact_person') ?: $googleName,
            'email'             => $email,
            'password'          => null,
            'google_id'         => $googleId,
            'email_verified_at' => now(),
            'phone'             => $request->input('phone'),
            'company_name'      => $request->input('company_name') ?: $displayName,
            'industry'          => $request->input('industry'),
            'student_id_number' => $request->input('student_id_number'),
            'major'             => $request->input('major'),
        ]);

        return $this->issueTokenResponse($newUser, $request->device_name, 'Account registered successfully.', 201);
    }

    /**
     * Register a new user account (student or company) and return a Sanctum token.
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'                  => ['required', 'string', 'max:255'],
            'contact_person'        => ['nullable', 'string', 'max:255'],
            'email'                 => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'role'                  => ['required', 'in:student,company'],
            'device_name'           => ['nullable', 'string', 'max:100'],
            // Optional registration extras
            'phone'                 => ['nullable', 'string', 'max:50'],
            'company_name'          => ['nullable', 'string', 'max:255'],
            'industry'              => ['nullable', 'string', 'max:255'],
            'student_id_number'     => ['nullable', 'string', 'max:50'],
            'major'                 => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Registration validation failed', $validator->errors(), 422);
        }

        $user = $this->createApiRoleUserAndProfile([
            'role'              => $request->role,
            'name'              => $request->name,
            'contact_person'    => $request->contact_person,
            'email'             => $request->email,
            'password'          => Hash::make($request->password),
            'phone'             => $request->phone,
            'company_name'      => $request->company_name,
            'industry'          => $request->industry,
            'student_id_number' => $request->student_id_number,
            'major'             => $request->major,
        ]);

        return $this->issueTokenResponse($user, $request->device_name, 'Account registered successfully.', 201);
    }

    /**
     * Provision a student/company user with its role profile and admin notification.
     */
    protected function createApiRoleUserAndProfile(array $attributes): User
    {
        $role = $attributes['role'];
        $name = trim((string) $attributes['name']);
        $contactPerson = filled($attributes['contact_person'] ?? null)
            ? trim((string) $attributes['contact_person'])
            : $name;

        return DB::transaction(function () use ($attributes, $role, $name, $contactPerson) {
            $newUser = User::create([
                'name'              => $name,
                'email'             => strtolower(trim((string) $attributes['email'])),
                'password'          => $attributes['password'] ?? null,
                'google_id'         => $attributes['google_id'] ?? null,
                'email_verified_at' => $attributes['email_verified_at'] ?? null,
                'role'              => $role,
                'status'            => 'active',
            ]);

            if ($role === 'student') {
                StudentProfile::create([
                    'user_id'           => $newUser->id,
                    'student_id_number' => $attributes['student_id_number'] ?? null,
                    'major'             => $attributes['major'] ?? null,
                    'phone'             => $attributes['phone'] ?? null,
                ]);
            } else {
                CompanyProfile::create([
                    'user_id'             => $newUser->id,
                    'company_name'        => $attributes['company_name'] ?: $name,
                    'contact_person'      => $contactPerson,
                    'contact_phone'       => $attributes['phone'] ?? null,
                    'industry'            => $attributes['industry'] ?? null,
                    'verification_status' => 'pending',
                ]);

                // Notify administrators
                $admins = User::where('role', 'admin')->get();
                foreach ($admins as $admin) {
                    $admin->notify(new \App\Notifications\AppNotification(
                        title: 'New Company Pending Verification',
                        message: "{$newUser->name} registered via mobile app and requested company verification.",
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
     * Issue a Sanctum Bearer token response with role profile loaded.
     */
    protected function issueTokenResponse(User $user, ?string $deviceName, string $message, int $status = 200): JsonResponse
    {
        $token = $user->createToken($deviceName ?: 'Android Device')->plainTextToken;

        if ($user->isStudent()) {
            $user->load('studentProfile');
        } elseif ($user->isCompany()) {
            $user->load('companyProfile');
        }

        return $this->sendResponse([
            'needs_registration' => false,
            'token'              => $token,
            'token_type'         => 'Bearer',
            'user'               => $user,
        ], $message, $status);
    }

    /**
     * Send a password reset link email to the user.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation failed', $validator->errors(), 422);
        }

        $throttleKey = 'api-forgot:' . Str::transliterate(Str::lower($request->email) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->sendError(
                "Too many reset requests. Please try again in {$seconds} seconds.",
                ['retry_after' => $seconds],
                429
            );
        }

        RateLimiter::hit($throttleKey, 60);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return $this->sendResponse(null, __($status));
        }

        return $this->sendError(__($status), ['email' => [__($status)]], 422);
    }

    /**
     * Reset the user's password using a valid reset token.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation failed', $validator->errors(), 422);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                // Revoke existing API tokens after password reset for security
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->sendResponse(null, __($status));
        }

        return $this->sendError(__($status), ['email' => [__($status)]], 422);
    }

    /**
     * Get the authenticated user's current profile and unread statistics.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isStudent()) {
            $user->load('studentProfile');
        } elseif ($user->isCompany()) {
            $user->load('companyProfile');
        }

        return $this->sendResponse([
            'user'                  => $user,
            'unread_notifications' => $user->unreadNotifications()->count(),
            'unread_messages'      => $user->unreadMessagesCount(),
        ], 'Profile retrieved successfully.');
    }

    /**
     * Update the authenticated user's password (supporting Google-only accounts without a local password).
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasPassword = $user->hasPassword();

        $validator = Validator::make($request->all(), [
            'current_password' => $hasPassword ? ['required', 'string'] : ['nullable', 'string'],
            'password'         => $hasPassword
                ? ['required', 'string', 'min:8', 'confirmed', 'different:current_password']
                : ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Password validation failed', $validator->errors(), 422);
        }

        if ($hasPassword && ! Hash::check($request->current_password, $user->password)) {
            return $this->sendError('Current password does not match our records.', [
                'current_password' => ['Current password is incorrect.']
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return $this->sendResponse(null, 'Password updated successfully.');
    }

    /**
     * Upload or update the user's avatar image via multipart form.
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ]);

        if ($validator->fails()) {
            return $this->sendError('Avatar validation failed', $validator->errors(), 422);
        }

        $user = $request->user();

        // Delete old avatar if present
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store("avatars/{$user->id}", 'public');
        $user->update(['avatar_path' => $path]);

        if ($user->isStudent()) {
            $user->load('studentProfile');
        } elseif ($user->isCompany()) {
            $user->load('companyProfile');
        }

        return $this->sendResponse([
            'avatar_url' => $user->avatar_url,
            'user'       => $user,
        ], 'Avatar updated successfully.');
    }

    /**
     * Remove the user's avatar image.
     */
    public function removeAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->update(['avatar_path' => null]);

        return $this->sendResponse([
            'user' => $user,
        ], 'Avatar removed successfully.');
    }

    /**
     * Revoke the user's current access token (Logout).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->sendResponse(null, 'Logged out successfully.');
    }
}
