<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_displays_email_label_remember_me_and_forgot_password(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('EMAIL ADDRESS');
        $response->assertSee('Sign In');
        $response->assertSee('Remember me');
        $response->assertSee('Forgot password?');
        $response->assertDontSee('Enter your username');
    }

    public function test_register_page_uses_icons_and_role_aware_fields(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('fa-graduation-cap');
        $response->assertSee('fa-building');
        $response->assertSee('CONTACT PERSON');
        $response->assertSee('Company accounts require admin verification before posting jobs.');
        $response->assertSee('At least 8 characters');
    }

    public function test_student_can_register_and_receives_consistent_branding_message(): void
    {
        $response = $this->post(route('register.submit'), [
            'role' => 'student',
            'name' => 'Sok Dara',
            'email' => 'dara@student.test',
            'password' => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ]);

        $response->assertRedirect(route('student.profile'));
        $response->assertSessionHas('success', 'Welcome to Job Management System, Sok Dara! Please complete your profile information below.');

        $user = User::where('email', 'dara@student.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('student', $user->role);
        $this->assertDatabaseHas('student_profiles', ['user_id' => $user->id]);
    }

    public function test_company_can_register_with_separate_company_name_and_contact_person(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $response = $this->post(route('register.submit'), [
            'role' => 'company',
            'name' => 'Angkor Tech Co.',
            'contact_person' => 'Chan Vanna',
            'email' => 'hr@angkortech.test',
            'password' => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ]);

        $response->assertRedirect(route('company.profile'));

        $user = User::where('email', 'hr@angkortech.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('company', $user->role);

        $profile = CompanyProfile::where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertSame('Angkor Tech Co.', $profile->company_name);
        $this->assertSame('Chan Vanna', $profile->contact_person);
        $this->assertSame('pending', $profile->verification_status);

        Notification::assertSentTo($admin, \App\Notifications\AppNotification::class);
    }

    public function test_login_supports_remember_me_and_redirects_by_role(): void
    {
        $student = User::factory()->create([
            'email' => 'student@example.test',
            'password' => Hash::make('Password123!'),
            'role' => 'student',
            'status' => 'active',
        ]);
        StudentProfile::create(['user_id' => $student->id]);

        $response = $this->post(route('login.submit'), [
            'email' => 'student@example.test',
            'password' => 'Password123!',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($student);
        $this->assertNotNull($student->fresh()->remember_token);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $email = 'locked@example.test';
        User::factory()->create([
            'email' => $email,
            'password' => Hash::make('CorrectPass123!'),
            'role' => 'student',
            'status' => 'active',
        ]);

        $throttleKey = Str::transliterate(Str::lower($email) . '|127.0.0.1');
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'email' => $email,
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post(route('login.submit'), [
            'email' => $email,
            'password' => 'CorrectPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email')
        );

        RateLimiter::clear($throttleKey);
    }

    public function test_forgot_and_reset_password_flow_works_end_to_end(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@example.test',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'student',
            'status' => 'active',
        ]);

        $this->get(route('password.request'))->assertOk()->assertSee('Forgot Password');

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertSessionHas('status');

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Reset Password');

        $resetResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $resetResponse->assertRedirect(route('login'));
        $resetResponse->assertSessionHas('status');
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }
}
