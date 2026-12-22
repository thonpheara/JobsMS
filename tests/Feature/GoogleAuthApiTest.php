<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GoogleAuthApiTest extends TestCase
{
    use RefreshDatabase;

    private string $webClientId = 'test-web-client-id.apps.googleusercontent.com';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => $this->webClientId]);
    }

    private function fakeGoogleTokenInfo(array $overrides = []): void
    {
        $payload = array_merge([
            'aud' => $this->webClientId,
            'iss' => 'https://accounts.google.com',
            'sub' => 'google-sub-1001',
            'email' => 'mobile.student@gmail.com',
            'email_verified' => 'true',
            'name' => 'Mobile Student',
            'exp' => (string) (time() + 3600),
        ], $overrides);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response($payload, 200),
        ]);
    }

    public function test_existing_active_student_can_login_with_google_id_token_and_receives_token(): void
    {
        $student = User::factory()->create([
            'email' => 'mobile.student@gmail.com',
            'role' => 'student',
            'status' => 'active',
            'google_id' => null,
            'email_verified_at' => null,
        ]);
        StudentProfile::create(['user_id' => $student->id]);

        $this->fakeGoogleTokenInfo();

        $response = $this->postJson('/api/auth/google', [
            'id_token' => 'fake-valid-id-token',
            'device_name' => 'Pixel 9',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.needs_registration', false)
            ->assertJsonPath('data.user.email', 'mobile.student@gmail.com')
            ->assertJsonPath('data.user.has_password', true)
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);

        $student->refresh();
        $this->assertSame('google-sub-1001', $student->google_id);
        $this->assertNotNull($student->email_verified_at);
    }

    public function test_new_google_user_without_role_receives_needs_registration_prompt(): void
    {
        $this->fakeGoogleTokenInfo([
            'sub' => 'google-new-2002',
            'email' => 'brandnew@gmail.com',
            'name' => 'Sophea Chan',
        ]);

        $response = $this->postJson('/api/auth/google', [
            'id_token' => 'fake-valid-id-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.needs_registration', true)
            ->assertJsonPath('data.google_profile.email', 'brandnew@gmail.com')
            ->assertJsonPath('data.google_profile.name', 'Sophea Chan')
            ->assertJsonPath('data.token', null);

        $this->assertDatabaseMissing('users', ['email' => 'brandnew@gmail.com']);
    }

    public function test_new_google_user_with_student_role_registers_and_receives_token(): void
    {
        $this->fakeGoogleTokenInfo([
            'sub' => 'google-stu-3003',
            'email' => 'newstu@gmail.com',
            'name' => 'Kosal Nhem',
        ]);

        $response = $this->postJson('/api/auth/google', [
            'id_token' => 'fake-valid-id-token',
            'role' => 'student',
            'device_name' => 'Samsung S24',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.needs_registration', false)
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.has_password', false);

        $user = User::where('email', 'newstu@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->password);
        $this->assertSame('google-stu-3003', $user->google_id);
        $this->assertDatabaseHas('student_profiles', ['user_id' => $user->id]);
    }

    public function test_new_google_company_registration_creates_pending_company_and_notifies_admin(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->fakeGoogleTokenInfo([
            'sub' => 'google-comp-4004',
            'email' => 'hr@bayontech.com',
            'name' => 'Vanna Sok',
        ]);

        $response = $this->postJson('/api/auth/google', [
            'id_token' => 'fake-valid-id-token',
            'role' => 'company',
            'company_name' => 'Bayon Tech Co.',
            'contact_person' => 'Vanna Sok',
            'device_name' => 'Pixel 8',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'company')
            ->assertJsonPath('data.user.name', 'Bayon Tech Co.')
            ->assertJsonPath('data.user.company_profile.verification_status', 'pending');

        $this->assertDatabaseHas('company_profiles', [
            'company_name' => 'Bayon Tech Co.',
            'contact_person' => 'Vanna Sok',
            'verification_status' => 'pending',
        ]);
        Notification::assertSentTo($admin, AppNotification::class);
    }

    public function test_google_token_with_wrong_audience_or_unverified_email_is_rejected(): void
    {
        $this->fakeGoogleTokenInfo(['aud' => 'someone-elses-client-id']);
        $this->postJson('/api/auth/google', ['id_token' => 'wrong-aud'])
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->fakeGoogleTokenInfo(['email_verified' => 'false']);
        $this->postJson('/api/auth/google', ['id_token' => 'unverified'])
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_admin_and_suspended_accounts_are_blocked_from_google_api_login(): void
    {
        User::factory()->create(['email' => 'admin@jobms.test', 'role' => 'admin', 'status' => 'active']);
        User::factory()->create(['email' => 'blocked@jobms.test', 'role' => 'student', 'status' => 'suspended']);

        $this->fakeGoogleTokenInfo(['email' => 'admin@jobms.test', 'sub' => 'sub-admin']);
        $this->postJson('/api/auth/google', ['id_token' => 'tok'])->assertStatus(403);

        $this->fakeGoogleTokenInfo(['email' => 'blocked@jobms.test', 'sub' => 'sub-blocked']);
        $this->postJson('/api/auth/google', ['id_token' => 'tok'])->assertStatus(403);
    }

    public function test_google_only_user_password_login_message_and_setting_initial_password_via_api(): void
    {
        $user = User::factory()->create([
            'email' => 'nopass@gmail.com',
            'password' => null,
            'google_id' => 'google-nopass',
            'role' => 'student',
            'status' => 'active',
        ]);
        StudentProfile::create(['user_id' => $user->id]);

        $this->postJson('/api/auth/login', [
            'email' => 'nopass@gmail.com',
            'password' => 'anything123',
        ])->assertStatus(401)
            ->assertJsonPath('message', 'This account uses Google Sign-In. Please tap "Continue with Google" or reset your password.');

        Sanctum::actingAs($user);

        $this->putJson('/api/auth/password', [
            'password' => 'BrandNewPass1!',
            'password_confirmation' => 'BrandNewPass1!',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $user->refresh();
        $this->assertTrue($user->hasPassword());
        $this->assertTrue(Hash::check('BrandNewPass1!', $user->password));
    }
}
