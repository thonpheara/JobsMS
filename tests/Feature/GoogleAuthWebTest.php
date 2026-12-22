<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthWebTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogleUser(string $id, string $email, string $name = 'Google Tester'): void
    {
        $socialiteUser = (new SocialiteUser())->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
        ]);

        Socialite::fake('google', $socialiteUser);
    }

    public function test_login_and_register_pages_show_google_sign_in_button(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee(route('auth.google.redirect'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee(route('auth.google.redirect'));
    }

    public function test_google_redirect_fails_gracefully_when_client_credentials_are_missing(): void
    {
        config([
            'services.google.client_id' => '',
            'services.google.client_secret' => '',
        ]);

        $response = $this->from(route('login'))->get(route('auth.google.redirect'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
    }

    public function test_google_redirect_remembers_intended_role_and_redirects_to_provider(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('auth.google.redirect', ['role' => 'company']));

        $response->assertRedirect('https://socialite.fake/google/authorize');
        $response->assertSessionHas('google_auth_intent_role', 'company');

        $caBundlePath = config('services.google.guzzle.verify');
        $this->assertIsString($caBundlePath);
        $this->assertFileExists($caBundlePath);
    }

    public function test_existing_active_student_can_login_with_google_and_links_google_id(): void
    {
        $student = User::factory()->create([
            'email' => 'student.google@usea.edu.kh',
            'role' => 'student',
            'status' => 'active',
            'google_id' => null,
            'email_verified_at' => null,
        ]);
        StudentProfile::create(['user_id' => $student->id]);

        $this->fakeGoogleUser('google-student-1', 'student.google@usea.edu.kh', 'Dara Student');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($student);

        $student->refresh();
        $this->assertSame('google-student-1', $student->google_id);
        $this->assertNotNull($student->email_verified_at);
    }

    public function test_existing_active_company_can_login_with_google(): void
    {
        $companyUser = User::factory()->create([
            'email' => 'hr@angkor.test',
            'role' => 'company',
            'status' => 'active',
            'google_id' => 'google-company-99',
        ]);
        CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Angkor Co.',
            'verification_status' => 'verified',
        ]);

        $this->fakeGoogleUser('google-company-99', 'hr@angkor.test', 'Angkor HR');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('company.dashboard'));
        $this->assertAuthenticatedAs($companyUser);
    }

    public function test_admin_account_cannot_login_with_google(): void
    {
        User::factory()->create([
            'email' => 'admin@jobms.test',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->fakeGoogleUser('google-admin-1', 'admin@jobms.test', 'System Admin');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login_with_google(): void
    {
        User::factory()->create([
            'email' => 'suspended@student.test',
            'role' => 'student',
            'status' => 'suspended',
        ]);

        $this->fakeGoogleUser('google-susp-1', 'suspended@student.test', 'Suspended Student');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_mismatched_google_id_for_existing_email_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'locked@student.test',
            'role' => 'student',
            'status' => 'active',
            'google_id' => 'google-original-id',
        ]);

        $this->fakeGoogleUser('google-different-id', 'locked@student.test', 'Imposter');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_new_google_user_with_student_intent_creates_student_account_immediately(): void
    {
        $this->fakeGoogleUser('google-new-student', 'new.student@gmail.com', 'Sophy Kim');

        $response = $this->withSession(['google_auth_intent_role' => 'student'])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(route('student.profile'));

        $user = User::where('email', 'new.student@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('student', $user->role);
        $this->assertSame('google-new-student', $user->google_id);
        $this->assertNull($user->password);
        $this->assertFalse($user->hasPassword());
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('student_profiles', ['user_id' => $user->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_new_google_user_from_login_completes_company_registration_and_notifies_admins(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->fakeGoogleUser('google-new-company', 'recruiter@company.com', 'Sokha HR');

        $callbackResponse = $this->get(route('auth.google.callback'));
        $callbackResponse->assertRedirect(route('auth.google.complete'));
        $this->assertGuest();

        $this->get(route('auth.google.complete'))
            ->assertOk()
            ->assertSee('recruiter@company.com')
            ->assertSee('Complete Your Account');

        $completeResponse = $this->post(route('auth.google.complete.submit'), [
            'role' => 'company',
            'name' => 'Bayon Digital Ltd.',
            'contact_person' => 'Sokha HR',
        ]);

        $completeResponse->assertRedirect(route('company.profile'));

        $companyUser = User::where('email', 'recruiter@company.com')->first();
        $this->assertNotNull($companyUser);
        $this->assertSame('company', $companyUser->role);
        $this->assertSame('Bayon Digital Ltd.', $companyUser->name);
        $this->assertSame('google-new-company', $companyUser->google_id);
        $this->assertNull($companyUser->password);
        $this->assertDatabaseHas('company_profiles', [
            'user_id' => $companyUser->id,
            'company_name' => 'Bayon Digital Ltd.',
            'contact_person' => 'Sokha HR',
            'verification_status' => 'pending',
        ]);
        Notification::assertSentTo($admin, AppNotification::class);
        $this->assertAuthenticatedAs($companyUser);
    }

    public function test_google_only_user_cannot_password_login_until_setting_password_on_profile(): void
    {
        $student = User::factory()->create([
            'email' => 'googleonly@student.test',
            'password' => null,
            'google_id' => 'google-only-123',
            'role' => 'student',
            'status' => 'active',
        ]);
        StudentProfile::create(['user_id' => $student->id]);

        $failedLogin = $this->post(route('login.submit'), [
            'email' => 'googleonly@student.test',
            'password' => 'anything123',
        ]);
        $failedLogin->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $this->actingAs($student)
            ->get(route('student.profile', ['tab' => 'security']))
            ->assertOk()
            ->assertSee('Set Account Password')
            ->assertDontSee('name="current_password"', false);

        $setPass = $this->actingAs($student)
            ->put(route('student.password.update'), [
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ]);
        $setPass->assertRedirect(route('student.profile', ['tab' => 'security']));

        $student->refresh();
        $this->assertTrue($student->hasPassword());
        $this->assertTrue(Hash::check('NewSecret123!', $student->password));
    }

    public function test_company_changing_login_email_unlinks_google_id(): void
    {
        $companyUser = User::factory()->create([
            'name' => 'Sala Co.',
            'email' => 'old@gmail.com',
            'google_id' => 'google-link-77',
            'role' => 'company',
            'status' => 'active',
        ]);
        CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Sala Co.',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($companyUser)
            ->post(route('company.profile.update'), [
                'company_name' => 'Sala Co.',
                'email' => 'new@sala.com',
            ]);

        $response->assertRedirect();
        $companyUser->refresh();
        $this->assertSame('new@sala.com', $companyUser->email);
        $this->assertNull($companyUser->google_id);
    }

    public function test_google_only_company_can_set_initial_password_without_current_password(): void
    {
        $companyUser = User::factory()->create([
            'name' => 'Google Corp',
            'email' => 'corp@gmail.com',
            'password' => null,
            'google_id' => 'google-corp-55',
            'role' => 'company',
            'status' => 'active',
        ]);
        CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Google Corp',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($companyUser)
            ->get(route('company.profile', ['tab' => 'security']))
            ->assertOk()
            ->assertSee('Set Account Password')
            ->assertDontSee('name="current_password"', false);

        $response = $this->actingAs($companyUser)
            ->put(route('company.password.update'), [
                'password' => 'CompanyPass123!',
                'password_confirmation' => 'CompanyPass123!',
            ]);

        $response->assertRedirect(route('company.profile', ['tab' => 'security']));
        $companyUser->refresh();
        $this->assertTrue($companyUser->hasPassword());
        $this->assertTrue(Hash::check('CompanyPass123!', $companyUser->password));
    }
}
