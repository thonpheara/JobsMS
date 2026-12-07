<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthApiFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_company_register_stores_separate_contact_person(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register', [
            'role' => 'company',
            'name' => 'Mekong Soft Co.',
            'contact_person' => 'Dara Sok',
            'email' => 'hr@mekongsoft.test',
            'password' => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
            'device_name' => 'Pixel 9',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.company_profile.company_name', 'Mekong Soft Co.')
            ->assertJsonPath('data.user.company_profile.contact_person', 'Dara Sok');

        $this->assertDatabaseHas('company_profiles', [
            'company_name' => 'Mekong Soft Co.',
            'contact_person' => 'Dara Sok',
            'verification_status' => 'pending',
        ]);
    }

    public function test_api_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $email = 'api-lock@example.test';
        User::factory()->create([
            'email' => $email,
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'student',
            'status' => 'active',
        ]);

        $throttleKey = 'api-login:' . Str::transliterate(Str::lower($email) . '|127.0.0.1');
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => $email,
                'password' => 'WrongPass!',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'CorrectPass123!',
        ])->assertStatus(429)
            ->assertJsonPath('success', false);

        RateLimiter::clear($throttleKey);
    }

    public function test_api_forgot_and_reset_password_revokes_old_tokens(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'api-reset@example.test',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'student',
            'status' => 'active',
        ]);

        $user->createToken('Old Device');
        $this->assertCount(1, $user->tokens);

        $this->postJson('/api/auth/forgot-password', [
            'email' => $user->email,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $token = Password::broker()->createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        $this->assertCount(0, $user->fresh()->tokens);
    }
}
