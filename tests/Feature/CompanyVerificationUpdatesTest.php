<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CompanyVerificationUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_verification_page_shows_topbar_title_completeness_and_presets(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active', 'email' => 'dgphone@gmail.com']);

        CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Digital Phone',
            'contact_person' => 'Digital Phone',
            'verification_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.companies.index'));

        $response->assertOk();
        $response->assertSee('Company Verification');
        $response->assertSee('Review and verify company profiles before they publish job &amp; internship listings.', false);
        $response->assertSee('17% Incomplete');
        $response->assertSee('Joined ');
        $response->assertSee('Quick Presets');
        $response->assertSee('Verify Company');
        $response->assertSee('Verify anyway?');

        // Verified tab should show Revoke instead of Reject and hide Reset when search is empty
        $verifiedCompanyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        CompanyProfile::create([
            'user_id' => $verifiedCompanyUser->id,
            'company_name' => 'Angkor Tech',
            'contact_person' => 'Pheara',
            'contact_phone' => '012345678',
            'industry' => 'IT',
            'location' => 'Siem Reap',
            'address' => 'Street 6',
            'description' => 'Tech company',
            'verification_status' => 'verified',
        ]);

        $verifiedResponse = $this->actingAs($admin)->get(route('admin.companies.index', ['status' => 'verified']));
        $verifiedResponse->assertOk();
        $verifiedResponse->assertSee('Revoke');
        $verifiedResponse->assertSee('Profile complete');
        $verifiedResponse->assertDontSee('>Reset<', false);
    }

    public function test_resetting_company_to_pending_sends_pending_notification_not_rejected(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Bayon Labs',
            'contact_person' => 'Sokha',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.companies.update', $company), [
                'verification_status' => 'pending',
            ])
            ->assertRedirect();

        $this->assertSame('pending', $company->fresh()->verification_status);

        Notification::assertSentTo($companyUser, AppNotification::class, function (AppNotification $notification) use ($companyUser) {
            $data = $notification->toArray($companyUser);

            return $data['title'] === 'Verification Status Updated'
                && $data['color'] === 'amber';
        });
    }

    public function test_verifying_company_sends_updated_job_and_internship_notification(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Kulen Tech',
            'contact_person' => 'Dara',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.companies.update', $company), [
                'verification_status' => 'verified',
            ])
            ->assertRedirect();

        $this->assertSame('verified', $company->fresh()->verification_status);

        Notification::assertSentTo($companyUser, AppNotification::class, function (AppNotification $notification) use ($companyUser) {
            $data = $notification->toArray($companyUser);

            return $data['title'] === 'Company Profile Verified'
                && str_contains($data['message'], 'job & internship vacancies');
        });
    }

    public function test_revoking_company_with_close_active_posts_closes_approved_posts(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Angkor Tech',
            'contact_person' => 'Pheara',
            'website' => 'javascript:alert(1)',
            'verification_status' => 'verified',
        ]);

        $approvedPost = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Active Backend Dev',
            'slug' => 'active-backend-dev',
            'description' => 'Build APIs',
            'location' => 'Siem Reap',
            'type' => 'on_site',
            'opportunity_type' => 'full_time',
            'status' => 'approved',
            'deadline' => now()->addDays(15),
        ]);

        $draftPost = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Draft Dev Role',
            'slug' => 'draft-dev-role',
            'description' => 'Draft',
            'location' => 'Siem Reap',
            'type' => 'on_site',
            'opportunity_type' => 'internship',
            'status' => 'draft',
            'deadline' => now()->addDays(15),
        ]);

        // Ensure javascript: protocol is stripped from safe website output and Move to Pending exists
        $page = $this->actingAs($admin)->get(route('admin.companies.index', ['status' => 'verified']));
        $page->assertOk();
        $page->assertDontSee('javascript:alert(1)');
        $page->assertSee('Move to Pending');
        $page->assertSee('close_active_posts');

        // Revoke with close_active_posts = 1
        $this->actingAs($admin)
            ->put(route('admin.companies.update', $company), [
                'verification_status' => 'rejected',
                'rejection_reason' => 'Unable to verify business details.',
                'close_active_posts' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', "Company 'Angkor Tech' has been marked as rejected and 1 active job post(s) were closed.");

        $this->assertSame('rejected', $company->fresh()->verification_status);
        $this->assertSame('closed', $approvedPost->fresh()->status);
        $this->assertSame('draft', $draftPost->fresh()->status);
    }
}
