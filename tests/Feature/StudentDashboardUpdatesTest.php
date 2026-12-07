<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\Interview;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_excludes_past_interviews_and_renders_updated_ui(): void
    {
        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create([
            'user_id' => $studentUser->id,
            'major' => 'Software Engineering',
            'skills' => ['Laravel', 'JavaScript'],
        ]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Angkor Tech',
            'contact_person' => 'HR Manager',
            'verification_status' => 'verified',
        ]);

        $pastPost = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Old Past Interview Role',
            'slug' => 'old-past-interview-role',
            'description' => 'Past role description',
            'requirements' => 'Laravel',
            'location' => 'Phnom Penh',
            'type' => 'on_site',
            'opportunity_type' => 'internship',
            'status' => 'approved',
            'deadline' => now()->addDays(15),
        ]);

        $futurePost = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Upcoming Laravel Intern',
            'slug' => 'upcoming-laravel-intern',
            'description' => 'Future role description',
            'requirements' => 'Laravel',
            'location' => 'Siem Reap',
            'type' => 'on_site',
            'opportunity_type' => 'internship',
            'status' => 'approved',
            'deadline' => now()->addDays(15),
        ]);

        $recommendedPost = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Smart Match PHP Developer',
            'slug' => 'smart-match-php-developer',
            'description' => 'Build Laravel and JavaScript apps',
            'requirements' => 'Laravel, JavaScript',
            'location' => 'Phnom Penh',
            'type' => 'hybrid',
            'opportunity_type' => 'full_time',
            'status' => 'approved',
            'deadline' => now()->addDays(10),
        ]);

        $pastApp = Application::create([
            'internship_post_id' => $pastPost->id,
            'student_profile_id' => $student->id,
            'status' => 'interviewed',
            'applied_at' => now()->subDays(20),
        ]);

        $futureApp = Application::create([
            'internship_post_id' => $futurePost->id,
            'student_profile_id' => $student->id,
            'status' => 'shortlisted',
            'applied_at' => now()->subDays(2),
        ]);

        Interview::create([
            'application_id' => $pastApp->id,
            'scheduled_at' => now()->subDays(10),
            'meeting_type' => 'in_person',
            'location_or_link' => 'Old Office',
            'status' => 'confirmed',
            'confirmed_by_student' => true,
        ]);

        Interview::create([
            'application_id' => $futureApp->id,
            'scheduled_at' => now()->addDays(2),
            'meeting_type' => 'in_person',
            'location_or_link' => 'Angkor Tech HQ Room 3B',
            'status' => 'confirmed',
            'confirmed_by_student' => true,
        ]);

        $response = $this->actingAs($studentUser)->get(route('student.dashboard'));

        $response->assertOk();

        // 1. Only upcoming interview is shown in Upcoming Interview Invitations (count = 1)
        $response->assertSee('Upcoming Interview Invitations (1)');
        $response->assertSee('Angkor Tech HQ Room 3B');
        $response->assertDontSee('Old Office');

        // 2. Topbar renamed to Find Jobs and header has Saved Jobs instead of duplicate CTA
        $response->assertSee('Find Jobs');
        $response->assertDontSee('Find Internships');
        $response->assertSee('dashboard-saved-count');

        // 3. KPI cards link to filtered application tabs
        $response->assertSee(route('student.applications.index', ['tab' => 'in_review']), false);
        $response->assertSee(route('student.applications.index', ['tab' => 'interviews']), false);
        $response->assertSee(route('student.applications.index', ['tab' => 'accepted']), false);

        // 4. Progress bar displays stage label + step count
        $response->assertSee('Interview • 4/5');

        // 5. Recommended For You has corrected footer & bookmark endpoint
        $response->assertSee('Matches based on your profile major &amp; skills.', false);
        $response->assertSee('Update Skills');
        $response->assertSee(route('student.posts.bookmark', $recommendedPost), false);
    }
}
