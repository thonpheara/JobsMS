<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PostApprovalUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_approvals_page_renders_modern_ui_counts_search_and_hides_empty_duration(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Angkor Tech',
            'industry' => 'Software',
            'verification_status' => 'verified',
        ]);

        InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Full-Stack Web Developer',
            'slug' => 'full-stack-web-developer',
            'description' => 'Build modern web applications.',
            'responsibilities' => 'Design APIs and maintain frontend components.',
            'requirements' => 'Laravel, Tailwind',
            'category' => 'Web Development',
            'location' => 'Siem Reap',
            'type' => 'hybrid',
            'opportunity_type' => 'full_time',
            'experience_level' => 'junior',
            'duration_weeks' => null,
            'slots' => 2,
            'stipend' => 400,
            'salary_max' => 650,
            'is_stipend_disclosed' => true,
            'status' => 'pending_approval',
            'deadline' => now()->addDays(10),
        ]);

        InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Private Draft Role',
            'slug' => 'private-draft-role',
            'description' => 'Should never show in admin moderation.',
            'location' => 'Siem Reap',
            'type' => 'on_site',
            'opportunity_type' => 'internship',
            'status' => 'draft',
            'deadline' => now()->addDays(10),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.approvals.index'));

        $response->assertOk();
        $response->assertSee('Job Posts Moderation');
        $response->assertSee('Full-Stack Web Developer');
        $response->assertSee('Full-Time');
        $response->assertSee('Hybrid');
        $response->assertSee('$400 - $650/mo');
        $response->assertSee('Design APIs and maintain frontend components.');
        $response->assertSee('Junior (1-2 yrs)');
        $response->assertSee('Key Responsibilities');
        $response->assertSee('Quick Presets');
        $response->assertDontSee('Duration:  weeks');
        $response->assertDontSee('Private Draft Role');

        // Search filter works
        $searchRes = $this->actingAs($admin)->get(route('admin.approvals.index', [
            'status' => 'all',
            'search' => 'Full-Stack',
        ]));
        $searchRes->assertOk();
        $searchRes->assertSee('Full-Stack Web Developer');
        $searchRes->assertDontSee('Private Draft Role');
    }

    public function test_admin_cannot_approve_post_from_unverified_company(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Unverified Startup',
            'verification_status' => 'pending',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Unverified Role',
            'slug' => 'unverified-role',
            'description' => 'Test',
            'location' => 'Phnom Penh',
            'type' => 'on_site',
            'opportunity_type' => 'internship',
            'status' => 'pending_approval',
            'deadline' => now()->addDays(10),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.approvals.update', $post), [
                'status' => 'approved',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending_approval', $post->fresh()->status);
    }

    public function test_admin_can_close_approved_post_and_move_to_pending(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Bayon Digital',
            'verification_status' => 'verified',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Duplicate Intern Copy',
            'slug' => 'duplicate-intern-copy',
            'description' => 'Duplicate listing',
            'location' => 'Phnom Penh',
            'type' => 'remote',
            'opportunity_type' => 'internship',
            'status' => 'approved',
            'deadline' => now()->addDays(10),
        ]);

        // Close an already-approved post
        $this->actingAs($admin)
            ->put(route('admin.approvals.update', $post), [
                'status' => 'closed',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('closed', $post->fresh()->status);

        Notification::assertSentTo($companyUser, AppNotification::class, function (AppNotification $notification) use ($companyUser) {
            return $notification->toArray($companyUser)['title'] === 'Job Post Closed by Admin';
        });

        // Re-approve from closed
        $this->actingAs($admin)
            ->put(route('admin.approvals.update', $post), [
                'status' => 'approved',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $post->fresh()->status);
    }
}
