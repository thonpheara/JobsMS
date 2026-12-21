<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\Interview;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\InterviewScheduledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyPortalUpdatesTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;
    private StudentProfile $student;
    private User $companyUser;
    private CompanyProfile $company;
    private InternshipPost $post;
    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->studentUser = User::factory()->create([
            'role'   => 'student',
            'status' => 'active',
            'name'   => 'Sokha Chan',
        ]);
        $this->student = StudentProfile::create([
            'user_id' => $this->studentUser->id,
            'major'   => 'Software Engineering',
            'gpa'     => 3.80,
            'skills'  => ['Laravel', 'Tailwind', 'Alpine.js'],
        ]);

        $this->companyUser = User::factory()->create([
            'role'   => 'company',
            'status' => 'active',
            'name'   => 'Angkor Technology',
        ]);
        $this->company = CompanyProfile::create([
            'user_id'             => $this->companyUser->id,
            'company_name'        => 'Angkor Technology',
            'industry'            => 'Software & Cloud Engineering',
            'location'            => 'Phnom Penh',
            'contact_person'      => 'Pheara Thon',
            'contact_phone'       => '+855 12 345 678',
            'verification_status' => 'verified',
        ]);

        $this->post = InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'Backend Laravel Intern',
            'slug'               => 'backend-laravel-intern-' . uniqid(),
            'category'           => 'IT / Software',
            'type'               => 'remote',
            'opportunity_type'   => 'internship',
            'location'           => 'Phnom Penh',
            'duration_weeks'     => 12,
            'slots'              => 3,
            'deadline'           => now()->addDays(20),
            'description'        => 'Build REST APIs and web portals using Laravel 12.',
            'requirements'       => 'PHP, Laravel, MySQL',
            'status'             => 'approved',
        ]);

        $this->application = Application::create([
            'student_profile_id' => $this->student->id,
            'internship_post_id' => $this->post->id,
            'cover_letter'       => 'I am excited to join Angkor Technology.',
            'status'             => 'shortlisted',
            'applied_at'         => now(),
        ]);
    }

    public function test_company_can_view_and_filter_interviews_page(): void
    {
        Interview::create([
            'application_id'   => $this->application->id,
            'scheduled_at'     => now()->addDays(2),
            'meeting_type'     => 'online',
            'location_or_link' => 'https://meet.google.com/abc-defg-hij',
            'status'           => 'scheduled',
        ]);

        $response = $this->actingAs($this->companyUser)
            ->get(route('company.interviews.index', ['meeting_type' => 'online']));

        $response->assertStatus(200);
        $response->assertSee('Backend Laravel Intern');
        $response->assertSee('Sokha Chan');
    }

    public function test_company_can_schedule_reschedule_and_complete_interview_on_web(): void
    {
        Notification::fake();

        // Schedule
        $storeResponse = $this->actingAs($this->companyUser)->post(route('company.interviews.store'), [
            'application_id'   => $this->application->id,
            'scheduled_at'     => now()->addDays(3)->format('Y-m-d H:i:s'),
            'meeting_type'     => 'online',
            'location_or_link' => 'https://meet.google.com/xyz-1234-abc',
            'notes'            => 'Prepare portfolio demo.',
        ]);
        $storeResponse->assertRedirect();

        $interview = Interview::first();
        $this->assertNotNull($interview);
        $this->assertEquals('scheduled', $interview->status);
        $this->assertEquals('interviewed', $this->application->fresh()->status);
        Notification::assertSentTo($this->studentUser, InterviewScheduledNotification::class);

        // Simulate student reschedule request
        $interview->update([
            'status'            => 'reschedule_requested',
            'reschedule_reason' => 'Have university exam at that hour',
        ]);

        // Company reschedules
        $updateResponse = $this->actingAs($this->companyUser)->put(route('company.interviews.update', $interview), [
            'scheduled_at'     => now()->addDays(5)->format('Y-m-d H:i:s'),
            'meeting_type'     => 'in_person',
            'location_or_link' => 'Room 302, Phnom Penh HQ',
            'notes'            => 'Updated time after exam.',
        ]);
        $updateResponse->assertRedirect();
        $this->assertEquals('scheduled', $interview->fresh()->status);
        $this->assertNull($interview->fresh()->reschedule_reason);

        // Mark completed
        $statusResponse = $this->actingAs($this->companyUser)->patch(route('company.interviews.status', $interview), [
            'status' => 'completed',
            'notes'  => 'Strong Laravel fundamentals.',
        ]);
        $statusResponse->assertRedirect();
        $this->assertEquals('completed', $interview->fresh()->status);
    }

    public function test_company_cannot_modify_another_companys_interview(): void
    {
        $otherCompanyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        CompanyProfile::create([
            'user_id'             => $otherCompanyUser->id,
            'company_name'        => 'Other Corp',
            'verification_status' => 'verified',
        ]);

        $interview = Interview::create([
            'application_id'   => $this->application->id,
            'scheduled_at'     => now()->addDays(2),
            'meeting_type'     => 'online',
            'location_or_link' => 'https://meet.google.com/test',
            'status'           => 'scheduled',
        ]);

        $this->actingAs($otherCompanyUser)
            ->patch(route('company.interviews.status', $interview), ['status' => 'cancelled'])
            ->assertStatus(403);
    }

    public function test_company_can_toggle_close_and_filter_posts(): void
    {
        $draftPost = InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'UI/UX Draft Role',
            'slug'               => 'ui-ux-draft-' . uniqid(),
            'category'           => 'Design',
            'type'               => 'on_site',
            'opportunity_type'   => 'internship',
            'location'           => 'Siem Reap',
            'duration_weeks'     => 8,
            'slots'              => 2,
            'deadline'           => now()->addDays(10),
            'description'        => 'Design mobile and web user interfaces.',
            'requirements'       => 'Figma',
            'status'             => 'draft',
        ]);

        // Toggle approved -> closed
        $this->actingAs($this->companyUser)
            ->post(route('company.posts.toggle-close', $this->post))
            ->assertRedirect();
        $this->assertEquals('closed', $this->post->fresh()->status);

        // Toggle closed -> pending_approval (reopened for admin approval)
        $this->actingAs($this->companyUser)
            ->post(route('company.posts.toggle-close', $this->post))
            ->assertRedirect();
        $this->assertEquals('pending_approval', $this->post->fresh()->status);

        // Cannot toggle draft post
        $this->actingAs($this->companyUser)
            ->post(route('company.posts.toggle-close', $draftPost))
            ->assertSessionHas('info');
        $this->assertEquals('draft', $draftPost->fresh()->status);

        // Work mode filter (re-approve post for clean state)
        $this->post->update(['status' => 'approved']);
        $filterResponse = $this->actingAs($this->companyUser)
            ->get(route('company.posts.index', ['work_mode' => 'remote', 'sort' => 'applicants_desc']));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('Backend Laravel Intern');
        $filterResponse->assertDontSee('UI/UX Draft Role');
    }

    public function test_company_profile_shows_real_verification_status_active_count_and_sidebar_label(): void
    {
        $response = $this->actingAs($this->companyUser)->get(route('company.profile'));
        $response->assertStatus(200);
        $response->assertSee('1 Active Listing');
        $response->assertSee('Profile Completeness');
        $response->assertSee('Preview Public Profile');
        $response->assertDontSee('Company Profile</span>', false);

        // Pending company sees pending banner instead of hardcoded Verified
        $this->company->update(['verification_status' => 'pending']);
        $this->companyUser->unsetRelation('companyProfile');
        $pendingResponse = $this->actingAs($this->companyUser)->get(route('company.profile'));
        $pendingResponse->assertStatus(200);
        $pendingResponse->assertSee('Account Pending University Verification');
        $pendingResponse->assertSee('Pending Review');
    }

    public function test_company_api_supports_interviews_toggle_close_and_bulk_status(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->companyUser);

        // Profile API includes active_posts_count & completeness_percent
        $this->getJson('/api/company/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.active_posts_count', 1);

        // Toggle close API
        $this->postJson("/api/company/posts/{$this->post->id}/toggle-close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'closed');

        $this->postJson("/api/company/posts/{$this->post->id}/toggle-close")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');

        // Store interview API
        $createRes = $this->postJson('/api/company/interviews', [
            'application_id'   => $this->application->id,
            'scheduled_at'     => now()->addDays(4)->format('Y-m-d H:i:s'),
            'meeting_type'     => 'online',
            'location_or_link' => 'https://meet.google.com/api-test',
        ]);
        $createRes->assertStatus(201);
        $interviewId = $createRes->json('data.interview.id');

        // List interviews API
        $this->getJson('/api/company/interviews')
            ->assertStatus(200)
            ->assertJsonPath('data.stats.total', 1);

        // Update interview status API
        $this->patchJson("/api/company/interviews/{$interviewId}/status", [
            'status' => 'completed',
        ])->assertStatus(200)->assertJsonPath('data.status', 'completed');

        // Bulk applicant status API
        $this->patchJson('/api/company/applicants/bulk-status', [
            'application_ids' => [$this->application->id],
            'status'          => 'accepted',
        ])->assertStatus(200)->assertJsonPath('data.updated_count', 1);

        $this->assertEquals('accepted', $this->application->fresh()->status);
        Notification::assertSentTo($this->studentUser, AppNotification::class);
    }

    public function test_company_can_view_student_profile_via_web_and_api_and_unauthorized_is_blocked(): void
    {
        $this->actingAs($this->companyUser)
            ->get(route('company.students.show', $this->student))
            ->assertStatus(200)
            ->assertSee('Sokha Chan')
            ->assertSee('Software Engineering');

        Sanctum::actingAs($this->companyUser);
        $this->getJson("/api/company/students/{$this->student->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.student.major', 'Software Engineering');

        // Another company that has no applications from this student gets 403
        $otherCompanyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        CompanyProfile::create([
            'user_id'             => $otherCompanyUser->id,
            'company_name'        => 'Other Corp',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($otherCompanyUser)
            ->get(route('company.students.show', $this->student))
            ->assertStatus(403);

        Sanctum::actingAs($otherCompanyUser);
        $this->getJson("/api/company/students/{$this->student->id}")
            ->assertStatus(403);
    }

    public function test_company_can_view_and_export_hiring_reports_via_web_and_api(): void
    {
        $this->actingAs($this->companyUser)
            ->get(route('company.reports.index'))
            ->assertStatus(200)
            ->assertSee('Hiring Reports')
            ->assertSee('Sokha Chan');

        $csvResponse = $this->actingAs($this->companyUser)
            ->get(route('company.reports.exportCsv', ['status' => 'shortlisted']));
        $csvResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));

        $this->actingAs($this->companyUser)
            ->get(route('company.reports.print'))
            ->assertStatus(200)
            ->assertSee('Hiring Report');

        Sanctum::actingAs($this->companyUser);
        $this->getJson('/api/company/reports?status=shortlisted')
            ->assertStatus(200)
            ->assertJsonPath('data.stats.total_applications', 1)
            ->assertJsonPath('data.stats.filtered_count', 1);
    }

    public function test_company_can_upload_cover_image_via_web_and_api(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $cover = \Illuminate\Http\UploadedFile::fake()->image('cover.jpg', 1200, 300);

        $this->actingAs($this->companyUser)
            ->post(route('company.profile.update'), [
                'company_name' => 'Angkor Technology',
                'cover'        => $cover,
            ])
            ->assertRedirect();

        $this->assertNotNull($this->company->fresh()->cover_path);

        Sanctum::actingAs($this->companyUser);
        $apiCover = \Illuminate\Http\UploadedFile::fake()->image('api-cover.png', 1200, 300);
        $this->postJson('/api/company/profile', [
            'company_name' => 'Angkor Technology',
            'cover'        => $apiCover,
        ])->assertStatus(200);

        $this->assertNotNull($this->company->fresh()->cover_url);
    }

    public function test_active_listings_counts_exclude_expired_posts_and_count_all_job_types(): void
    {
        // Active full_time & contract jobs (should be counted in active_posts and active_jobs)
        InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'Full-Time Laravel Developer',
            'slug'               => 'full-time-laravel-dev-' . uniqid(),
            'category'           => 'IT / Software',
            'type'               => 'on_site',
            'opportunity_type'   => 'full_time',
            'experience_level'   => 'entry_level',
            'location'           => 'Phnom Penh',
            'slots'              => 2,
            'deadline'           => now()->addDays(10),
            'description'        => 'Build scalable Laravel backends.',
            'requirements'       => 'PHP, Laravel',
            'status'             => 'approved',
        ]);

        InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'Contract UI/UX Designer',
            'slug'               => 'contract-uiux-designer-' . uniqid(),
            'category'           => 'Design',
            'type'               => 'remote',
            'opportunity_type'   => 'contract',
            'experience_level'   => 'junior',
            'location'           => 'Siem Reap',
            'slots'              => 1,
            'deadline'           => now()->addDays(15),
            'description'        => 'Design mobile and web experiences.',
            'requirements'       => 'Figma',
            'status'             => 'approved',
        ]);

        // Expired approved posts (must NOT be counted as active)
        InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'Expired Intern Role',
            'slug'               => 'expired-intern-role-' . uniqid(),
            'category'           => 'IT / Software',
            'type'               => 'on_site',
            'opportunity_type'   => 'internship',
            'location'           => 'Phnom Penh',
            'duration_weeks'     => 12,
            'slots'              => 1,
            'deadline'           => now()->subDays(3),
            'description'        => 'Expired internship post.',
            'requirements'       => 'None',
            'status'             => 'approved',
        ]);

        InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'Expired Full-Time Role',
            'slug'               => 'expired-full-time-role-' . uniqid(),
            'category'           => 'IT / Software',
            'type'               => 'on_site',
            'opportunity_type'   => 'full_time',
            'location'           => 'Phnom Penh',
            'slots'              => 1,
            'deadline'           => now()->subDay(),
            'description'        => 'Expired job post.',
            'requirements'       => 'None',
            'status'             => 'approved',
        ]);

        // Web dashboard: 3 active (1 internship + 2 jobs) out of 5 total
        $webDashboard = $this->actingAs($this->companyUser)->get(route('company.dashboard'));
        $webDashboard->assertStatus(200);
        $stats = $webDashboard->viewData('stats');
        $this->assertEquals(5, $stats['total_posts']);
        $this->assertEquals(3, $stats['active_posts']);
        $this->assertEquals(1, $stats['active_internships']);
        $this->assertEquals(2, $stats['active_jobs']);
        $webDashboard->assertSee('1 Interns');
        $webDashboard->assertSee('2 Jobs');

        // Web profile: 3 Active Listings
        $this->actingAs($this->companyUser)
            ->get(route('company.profile'))
            ->assertStatus(200)
            ->assertSee('3 Active Listings');

        // API dashboard & profile agree on 3 active_posts / 5 total_posts
        Sanctum::actingAs($this->companyUser);
        $this->getJson('/api/company/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.stats.total_posts', 5)
            ->assertJsonPath('data.stats.active_posts', 3);

        $this->getJson('/api/company/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.active_posts_count', 3);
    }

    public function test_company_reports_kpis_follow_filters_and_include_offer_statuses_across_web_api_and_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $secondPost = InternshipPost::create([
            'company_profile_id' => $this->company->id,
            'title'              => 'UI/UX Designer Role',
            'slug'               => 'ui-ux-designer-role-report',
            'description'        => 'Design UI',
            'location'           => 'Siem Reap',
            'type'               => 'on_site',
            'opportunity_type'   => 'contract',
            'status'             => 'approved',
            'deadline'           => now()->addDays(20),
        ]);

        $student2User = User::factory()->create(['role' => 'student', 'name' => 'Dara Offered', 'email' => 'dara.offer@test.com']);
        $student2 = StudentProfile::create(['user_id' => $student2User->id, 'major' => 'Design', 'gpa' => 3.70]);

        $student3User = User::factory()->create(['role' => 'student', 'name' => 'Vanna Hired', 'email' => 'vanna.hired@test.com']);
        $student3 = StudentProfile::create(['user_id' => $student3User->id, 'major' => 'Design', 'gpa' => 3.90]);

        Application::create([
            'internship_post_id' => $secondPost->id,
            'student_profile_id' => $student2->id,
            'status'             => 'offered',
            'offer_salary'       => 450,
            'offer_start_date'   => now()->addWeeks(2)->toDateString(),
            'applied_at'         => now(),
        ]);

        Application::create([
            'internship_post_id' => $secondPost->id,
            'student_profile_id' => $student3->id,
            'status'             => 'accepted',
            'applied_at'         => now(),
        ]);

        // Unfiltered Company Report: 3 total (1 shortlisted, 1 offered, 1 accepted) => 33.3%
        $unfiltered = $this->actingAs($this->companyUser)->get(route('company.reports.index'));
        $unfiltered->assertOk();
        $unfiltered->assertSee('Offer Sent');
        $unfiltered->assertSee('Offer Declined');
        $this->assertEquals(3, $unfiltered->viewData('stats')['total_applications']);

        // Filtered by secondPost with empty GET params (ConvertEmptyStringsToNull -> null): 2 total, 50% hire rate
        $filtered = $this->actingAs($this->companyUser)
            ->get(route('company.reports.index', [
                'post_id'   => $secondPost->id,
                'status'    => '',
                'date_from' => '',
                'date_to'   => '',
                'search'    => '',
            ]));
        $filtered->assertOk();
        $stats = $filtered->viewData('stats');
        $this->assertEquals(2, $stats['total_applications']);
        $this->assertEquals(0, $stats['total_shortlisted']);
        $this->assertEquals(1, $stats['total_accepted']);
        $this->assertEquals(50.0, $stats['hire_rate']);
        $filtered->assertSee('Export CSV (2)');

        // Filter by offered status on Company Report & Print
        $offeredPage = $this->actingAs($this->companyUser)
            ->get(route('company.reports.index', ['status' => 'offered']));
        $offeredPage->assertOk();
        $offeredPage->assertSee('Dara Offered');
        $offeredPage->assertDontSee('Vanna Hired');

        $printPage = $this->actingAs($this->companyUser)
            ->get(route('company.reports.print', ['post_id' => $secondPost->id]));
        $printPage->assertOk();
        $printPage->assertSee('Interview');
        $printPage->assertSee('Offer: $450/mo');

        // API /api/company/reports matches filtered stats and includes posts list
        Sanctum::actingAs($this->companyUser);
        $this->getJson("/api/company/reports?post_id={$secondPost->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.stats.total_applications', 2)
            ->assertJsonPath('data.stats.total_accepted', 1)
            ->assertJsonPath('data.stats.hire_rate', 50)
            ->assertJsonCount(2, 'data.posts');

        // Admin Reports includes Offer Sent / Offer Declined filter options and filters offered cleanly
        $adminRes = $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'offered']));
        $adminRes->assertOk();
        $adminRes->assertSee('Offer Sent');
        $adminRes->assertSee('Offer Declined');
        $adminRes->assertSee('Dara Offered');
        $adminRes->assertDontSee('Vanna Hired');
    }
}
