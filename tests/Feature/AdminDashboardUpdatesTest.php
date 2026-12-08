<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardUpdatesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_dashboard_groups_monthly_chart_by_applied_at_and_shows_pending_moderation_queue(): void
    {
        $admin = $this->createAdmin();

        $pendingCompanyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $pendingCompany = CompanyProfile::create([
            'user_id' => $pendingCompanyUser->id,
            'company_name' => 'Bayon Digital Studio',
            'industry' => 'Software',
            'location' => 'Siem Reap',
            'verification_status' => 'pending',
        ]);

        $verifiedCompanyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $verifiedCompany = CompanyProfile::create([
            'user_id' => $verifiedCompanyUser->id,
            'company_name' => 'Angkor Cloud Tech',
            'industry' => 'Technology',
            'location' => 'Phnom Penh',
            'verification_status' => 'verified',
        ]);

        $pendingPost = InternshipPost::create([
            'company_profile_id' => $verifiedCompany->id,
            'title' => 'Junior Laravel Developer Intern',
            'slug' => 'junior-laravel-developer-intern',
            'opportunity_type' => 'Internship',
            'description' => 'Build web applications.',
            'requirements' => 'PHP & Laravel basics.',
            'location' => 'Phnom Penh',
            'work_mode' => 'On-site',
            'deadline' => now()->addMonth(),
            'status' => 'pending_approval',
        ]);

        $activePost = InternshipPost::create([
            'company_profile_id' => $verifiedCompany->id,
            'title' => 'Mobile App Intern',
            'slug' => 'mobile-app-intern',
            'opportunity_type' => 'Internship',
            'description' => 'Android development.',
            'requirements' => 'Kotlin basics.',
            'location' => 'Siem Reap',
            'work_mode' => 'Hybrid',
            'deadline' => now()->addMonth(),
            'status' => 'active',
        ]);

        $student1 = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $profile1 = StudentProfile::create([
            'user_id' => $student1->id,
            'student_id_number' => 'ST-2026-101',
            'major' => 'Software Engineering',
            'year_of_study' => 3,
        ]);

        $student2 = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $profile2 = StudentProfile::create([
            'user_id' => $student2->id,
            'student_id_number' => 'ST-2026-102',
            'major' => 'Computer Science',
            'year_of_study' => 4,
        ]);

        $currentYear = (int) now()->format('Y');

        // Applied in March via applied_at (even though created_at is today)
        Application::create([
            'internship_post_id' => $activePost->id,
            'student_profile_id' => $profile1->id,
            'status' => 'accepted',
            'applied_at' => Carbon::create($currentYear, 3, 15, 10, 0, 0),
        ]);

        // Withdrawn application in April
        Application::create([
            'internship_post_id' => $activePost->id,
            'student_profile_id' => $profile2->id,
            'status' => 'withdrawn',
            'applied_at' => Carbon::create($currentYear, 4, 10, 9, 0, 0),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Bayon Digital Studio');
        $response->assertSee('Junior Laravel Developer Intern');
        $response->assertSee('Pending Companies');
        $response->assertSee('Pending Job Posts');
        $response->assertSee('Rejected / Withdrawn');
        $response->assertSee('Students placed in jobs &amp; internships', false);
        $response->assertDontSee('Host Companies');

        $chartData = $response->viewData('chartData');
        $this->assertSame(1, $chartData['thisYear']['applied'][2]); // March (index 2)
        $this->assertSame(1, $chartData['thisYear']['accepted'][2]);
        $this->assertSame(1, $chartData['thisYear']['applied'][3]); // April (index 3)
        $this->assertSame(0, $chartData['thisYear']['accepted'][3]);

        $donutData = $response->viewData('donutData');
        $this->assertSame(1, $donutData['counts']['accepted']);
        $this->assertSame(1, $donutData['counts']['rejected']);
        $this->assertSame('Rejected / Withdrawn', $donutData['labels'][3]);
    }

    public function test_dashboard_hides_moderation_queue_when_nothing_is_pending(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Pending Companies');
        $response->assertDontSee('Pending Job Posts');
    }
}
