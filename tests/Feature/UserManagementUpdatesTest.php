<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserManagementUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_page_renders_unified_tabs_and_quick_toggle_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'active', 'name' => 'Sok Dara']);
        StudentProfile::create(['user_id' => $student->id, 'student_id_number' => 'ST-001', 'major' => 'CS']);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active', 'name' => 'Angkor Tech']);
        CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Angkor Tech',
            'industry' => 'Software',
            'location' => 'Siem Reap',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('Manage and monitor registered students and company accounts.');
        $response->assertSee(route('admin.users.toggle-status', $student), false);
        $response->assertSee('Verified');
    }

    public function test_quick_status_toggle_deactivates_user_and_revokes_sanctum_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student->createToken('Android Phone');

        $this->assertCount(1, $student->tokens);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $student))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('inactive', $student->fresh()->status);
        $this->assertCount(0, $student->fresh()->tokens);

        // Toggle back to active
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $student))
            ->assertRedirect();

        $this->assertSame('active', $student->fresh()->status);
    }

    public function test_deleting_company_revokes_tokens_and_closes_active_job_posts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $companyUser->createToken('Company Android');

        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Bayon Tech',
            'verification_status' => 'verified',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Backend Engineer',
            'slug' => 'backend-engineer-bayon',
            'description' => 'Work on Laravel APIs',
            'location' => 'Phnom Penh',
            'type' => 'on_site',
            'opportunity_type' => 'full_time',
            'status' => 'approved',
            'deadline' => now()->addDays(20),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $companyUser))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $companyUser->id]);
        $this->assertCount(0, $companyUser->tokens()->get());
        $this->assertSame('closed', $post->fresh()->status);
    }

    public function test_cannot_modify_or_delete_other_admin_and_validates_unique_student_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $otherAdmin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'deleted_at' => null]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $otherAdmin))
            ->assertSessionHas('error');
        $this->assertSame('active', $otherAdmin->fresh()->status);

        // Unique student_id_number check on store
        $existingStudent = User::factory()->create(['role' => 'student']);
        StudentProfile::create(['user_id' => $existingStudent->id, 'student_id_number' => 'DUP-100']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'role' => 'student',
                'name' => 'New Student',
                'email' => 'newstudent@example.test',
                'password' => 'Password123!',
                'status' => 'active',
                'student_id_number' => 'DUP-100',
            ])
            ->assertSessionHasErrors('student_id_number');
    }

    public function test_admin_can_download_student_private_resume_and_view_modal_is_clean(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'active', 'name' => 'Pheara Thon']);
        $resumePath = UploadedFile::fake()->create('CV.pdf', 100, 'application/pdf')->store('resumes', 'local');

        StudentProfile::create([
            'user_id' => $student->id,
            'student_id_number' => 'ST-2024-001',
            'skills' => ['Laravel', 'MySQL'],
            'resume_path' => $resumePath,
        ]);

        // Page renders clean modal markup (no "Verified: " duplication, no "Host Company")
        $page = $this->actingAs($admin)->get(route('admin.users.index'));
        $page->assertOk();
        $page->assertDontSee('Verified: ');
        $page->assertDontSee('Host Company');
        $page->assertDontSee('Student Candidate');
        $page->assertSee('resume_download_url', false);
        $page->assertDontSee('/storage/resumes/', false);

        // Admin can securely download the private resume (no 403!)
        $download = $this->actingAs($admin)->get(route('admin.users.resume', ['user' => $student, 'download' => 1]));
        $download->assertOk();

        // Another student cannot access admin resume download route (blocked by role:admin middleware)
        $otherStudent = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $this->actingAs($otherStudent)
            ->get(route('admin.users.resume', $student))
            ->assertRedirect();
    }

    public function test_create_modal_has_no_hardcoded_fake_values_and_edit_revokes_tokens_and_notifies_company(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active', 'name' => 'Phone Shop']);
        $companyUser->createToken('Old Mobile Session');

        CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Phone Shop',
            'verification_status' => 'pending',
        ]);

        // Ensure create modal has no hardcoded default values like 3.50 or PHP, Laravel
        $page = $this->actingAs($admin)->get(route('admin.users.index'));
        $page->assertOk();
        $page->assertDontSee('value="3.50"', false);
        $page->assertDontSee('value="Faculty of Computer Science"', false);
        $page->assertDontSee('value="PHP, Laravel, Tailwind CSS, JavaScript"', false);

        // Reset password + change verification_status to verified in Edit User
        $this->actingAs($admin)
            ->put(route('admin.users.update', $companyUser), [
                'name' => 'Phone Shop Cambodia',
                'company_name' => 'Phone Shop Cambodia',
                'email' => $companyUser->email,
                'password' => 'NewSecurePass9!',
                'status' => 'active',
                'verification_status' => 'verified',
            ])
            ->assertRedirect();

        // Tokens revoked on password reset
        $this->assertCount(0, $companyUser->fresh()->tokens);
        // Company notified on verification status change
        Notification::assertSentTo($companyUser, AppNotification::class, function (AppNotification $n) use ($companyUser) {
            return $n->toArray($companyUser)['title'] === 'Company Profile Verified';
        });
    }
}
