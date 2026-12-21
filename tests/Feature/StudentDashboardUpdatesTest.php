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

    public function test_web_student_dashboard_and_applications_support_reschedule_and_two_card_cap(): void
    {
        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'Sala AAA',
            'verification_status' => 'verified',
        ]);

        $makeAppAndInterview = function (string $title, string $slug, string $appStatus, ?string $intStatus, $scheduledAt) use ($company, $student) {
            $post = InternshipPost::create([
                'company_profile_id' => $company->id,
                'title' => $title,
                'slug' => $slug,
                'description' => 'Role description',
                'requirements' => 'PHP',
                'location' => 'Siem Reap',
                'type' => 'on_site',
                'opportunity_type' => 'internship',
                'status' => 'approved',
                'deadline' => now()->addDays(20),
            ]);

            $app = Application::create([
                'internship_post_id' => $post->id,
                'student_profile_id' => $student->id,
                'status' => $appStatus,
                'applied_at' => now()->subDay(),
                'reviewed_at' => now(),
            ]);

            $interview = null;
            if ($intStatus !== null) {
                $interview = Interview::create([
                    'application_id' => $app->id,
                    'scheduled_at' => $scheduledAt,
                    'meeting_type' => 'in_person',
                    'location_or_link' => 'Sala AAA Office',
                    'status' => $intStatus,
                    'confirmed_by_student' => false,
                ]);
            }

            return [$app, $interview];
        };

        [$app1, $iv1] = $makeAppAndInterview('Soonest Pending Role', 'soonest-pending', 'interviewed', 'scheduled', now()->addHours(6));
        [$app2, $iv2] = $makeAppAndInterview('Second Pending Role', 'second-pending', 'interviewed', 'scheduled', now()->addDays(2));
        [$app3, $iv3] = $makeAppAndInterview('Third Pending Role', 'third-pending', 'interviewed', 'scheduled', now()->addDays(5));
        [$appAccepted, $ivAccepted] = $makeAppAndInterview('Accepted Role Should Hide', 'accepted-role-hide', 'accepted', 'scheduled', now()->addDays(1));
        [$appNoRow] = $makeAppAndInterview('Interviewed Without Row Role', 'interviewed-no-row', 'interviewed', null, null);

        // 1. Web Dashboard shows count (3), caps visible cards at 2, includes Reschedule button, hides accepted role
        $dashRes = $this->actingAs($studentUser)->get(route('student.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Upcoming Interview Invitations (3)');
        $dashRes->assertViewHas('upcomingInterviewsCount', 3);
        $dashRes->assertViewHas('upcomingInterviews', function ($interviews) use ($iv1, $iv2, $iv3, $ivAccepted) {
            $ids = $interviews->pluck('id')->all();
            return $ids === [$iv1->id, $iv2->id]
                && !in_array($iv3->id, $ids, true)
                && !in_array($ivAccepted->id, $ids, true);
        });
        $dashRes->assertSee(route('student.interviews.reschedule', $iv1), false);
        $dashRes->assertSee(route('student.interviews.reschedule', $iv2), false);
        $dashRes->assertDontSee(route('student.interviews.reschedule', $iv3), false);
        $dashRes->assertDontSee(route('student.interviews.reschedule', $ivAccepted), false);
        $dashRes->assertSee('Reschedule');

        // 2. My Applications renders fallback interview card + reschedule route even without interview row
        $appsRes = $this->actingAs($studentUser)->get(route('student.applications.index', ['tab' => 'interviews']));
        $appsRes->assertOk();
        $appsRes->assertSee('Interviewed Without Row Role');
        $appsRes->assertSee(route('student.applications.interview.reschedule', $appNoRow), false);

        // 3. Submitting web reschedule fallback creates interview row and sets reschedule_requested
        $postRes = $this->actingAs($studentUser)->post(route('student.applications.interview.reschedule', $appNoRow), [
            'reschedule_reason' => 'I have a university exam conflict, could we move to Monday afternoon?',
        ]);
        $postRes->assertRedirect();

        $this->assertDatabaseHas('interviews', [
            'application_id' => $appNoRow->id,
            'status' => 'reschedule_requested',
            'reschedule_reason' => 'I have a university exam conflict, could we move to Monday afternoon?',
        ]);
    }
}
