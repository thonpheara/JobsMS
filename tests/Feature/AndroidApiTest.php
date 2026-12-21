<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\Conversation;
use App\Models\Interview;
use App\Models\InternshipPost;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AndroidApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_returns_token_on_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'student@usea.edu.kh',
            'password' => Hash::make('password123'),
            'role'     => 'student',
            'status'   => 'active',
        ]);
        StudentProfile::create(['user_id' => $user->id]);

        $response = $this->postJson('/api/auth/login', [
            'email'       => 'student@usea.edu.kh',
            'password'    => 'password123',
            'device_name' => 'Android Samsung A54',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                        'avatar_url',
                        'display_name',
                    ],
                ],
            ]);
    }

    public function test_api_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'student@usea.edu.kh',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'student@usea.edu.kh',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_api_registration_for_student(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Sok Chantha',
            'email'                 => 'chantha@student.usea.edu.kh',
            'password'              => 'securePass123',
            'password_confirmation' => 'securePass123',
            'role'                  => 'student',
            'student_id_number'     => 'STU-9921',
            'major'                 => 'Computer Science',
            'phone'                 => '012345678',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'chantha@student.usea.edu.kh',
            'role'  => 'student',
        ]);

        $this->assertDatabaseHas('student_profiles', [
            'student_id_number' => 'STU-9921',
            'major'             => 'Computer Science',
        ]);
    }

    public function test_api_me_endpoint_requires_auth(): void
    {
        $response = $this->getJson('/api/auth/me');
        $response->assertStatus(401);
    }

    public function test_api_student_can_fetch_dashboard_and_posts(): void
    {
        $studentUser = User::factory()->create([
            'role'   => 'student',
            'status' => 'active',
        ]);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id'             => $companyUser->id,
            'company_name'        => 'Smart Axiata Co.',
            'verification_status' => 'verified',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title'              => 'Android Developer Intern',
            'slug'               => 'android-developer-intern-test',
            'category'           => 'Technology',
            'type'               => 'on_site',
            'location'           => 'Phnom Penh',
            'duration_weeks'     => 12,
            'slots'              => 2,
            'deadline'           => now()->addMonths(1),
            'description'        => 'Develop native Android apps with Java/Kotlin.',
            'requirements'       => 'Basic Java knowledge.',
            'status'             => 'approved',
        ]);

        $token = $studentUser->createToken('test-token')->plainTextToken;

        // Test Dashboard
        $dashboardResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/student/dashboard');

        $dashboardResponse->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['stats', 'featured_posts']]);

        // Test Browse Posts
        $postsResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/student/posts?search=Android');

        $postsResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertCount(1, $postsResponse->json('data.data'));
        $this->assertEquals('Android Developer Intern', $postsResponse->json('data.data.0.title'));
    }

    public function test_api_student_can_apply_for_internship(): void
    {
        Storage::fake('local');

        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id'             => $companyUser->id,
            'company_name'        => 'Cellcard Telecommunications',
            'verification_status' => 'verified',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title'              => 'Mobile App QA Intern',
            'slug'               => 'mobile-app-qa-intern-test',
            'category'           => 'Technology',
            'type'               => 'remote',
            'location'           => 'Siem Reap',
            'duration_weeks'     => 16,
            'slots'              => 1,
            'deadline'           => now()->addWeeks(4),
            'description'        => 'Perform testing on Android devices.',
            'requirements'       => 'Android phone.',
            'status'             => 'approved',
        ]);

        $token = $studentUser->createToken('test-token')->plainTextToken;

        $pdfResume = UploadedFile::fake()->create('chantha_cv.pdf', 300, 'application/pdf');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/student/posts/{$post->id}/apply", [
                'cover_letter' => 'I am very enthusiastic about this Android QA position and eager to learn.',
                'resume'       => $pdfResume,
            ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('applications', [
            'internship_post_id' => $post->id,
            'student_profile_id' => $student->id,
            'status'             => 'pending',
        ]);
    }

    public function test_api_company_cannot_access_student_endpoints(): void
    {
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        CompanyProfile::create(['user_id' => $companyUser->id]);

        $token = $companyUser->createToken('company-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/student/dashboard');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_api_chat_and_notifications(): void
    {
        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create(['user_id' => $companyUser->id, 'company_name' => 'Tech Corp']);

        $conversation = Conversation::create([
            'student_profile_id' => $student->id,
            'company_profile_id' => $company->id,
            'subject'            => 'Interview Invitation',
        ]);

        $token = $studentUser->createToken('student-token')->plainTextToken;

        // Send a message
        $msgResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'body' => 'Hello, thank you for considering my application!',
            ]);

        $msgResponse->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'body'            => 'Hello, thank you for considering my application!',
            'sender_id'       => $studentUser->id,
        ]);

        // Company should have received notification
        $this->assertEquals(1, $companyUser->notifications()->count());
    }

    public function test_student_can_reschedule_and_confirm_scheduled_interview(): void
    {
        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create(['user_id' => $companyUser->id, 'company_name' => 'Sala AAA']);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title'              => 'Laravel Developer Intern',
            'slug'               => 'laravel-developer-intern-101',
            'category'           => 'Web Development',
            'location'           => 'Siem Reap, Cambodia',
            'type'               => 'on_site',
            'duration_weeks'     => 12,
            'slots'              => 2,
            'deadline'           => now()->addWeeks(3),
            'description'        => 'Build Laravel apps.',
            'requirements'       => 'PHP basics.',
            'status'             => 'approved',
        ]);

        $application = Application::create([
            'internship_post_id' => $post->id,
            'student_profile_id' => $student->id,
            'cover_letter'       => 'Ready to learn Laravel.',
            'custom_resume_path' => 'resumes/cv.pdf',
            'status'             => 'interviewed',
            'applied_at'         => now()->subDay(),
            'reviewed_at'        => now(),
        ]);

        $interview = Interview::create([
            'application_id'       => $application->id,
            'scheduled_at'         => now()->addDays(2),
            'meeting_type'         => 'in_person',
            'location_or_link'     => 'Siem Reap Office',
            'status'               => 'scheduled',
            'confirmed_by_student' => false,
        ]);

        $token = $studentUser->createToken('student-token')->plainTextToken;

        $listResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/student/applications');
        $listResponse->assertStatus(200)
            ->assertJsonPath('data.data.0.interview.id', $interview->id);

        $detailResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/student/applications/{$application->id}");
        $detailResponse->assertStatus(200)
            ->assertJsonPath('data.interview.id', $interview->id);

        $rescheduleResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/student/interviews/{$interview->id}/reschedule", [
                'reschedule_reason' => 'Class / Exam Conflict | Preferred: Mon, Dec 21, 2026 at 10:00 AM',
            ]);
        $rescheduleResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'     => $interview->id,
                    'status' => 'reschedule_requested',
                ],
            ]);

        $this->assertDatabaseHas('interviews', [
            'id'                => $interview->id,
            'status'            => 'reschedule_requested',
            'reschedule_reason' => 'Class / Exam Conflict | Preferred: Mon, Dec 21, 2026 at 10:00 AM',
        ]);
        $this->assertEquals(1, $companyUser->notifications()->count());
    }

    public function test_student_can_reschedule_and_confirm_interviewed_application_without_interview_row(): void
    {
        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create(['user_id' => $companyUser->id, 'company_name' => 'Sala AAA']);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title'              => 'Full-Stack Laravel & Tailwind Developer Intern',
            'slug'               => 'full-stack-laravel-tailwind-developer-intern-102',
            'category'           => 'Web Development',
            'location'           => 'Siem Reap, Cambodia',
            'type'               => 'on_site',
            'duration_weeks'     => 12,
            'slots'              => 2,
            'deadline'           => now()->addWeeks(3),
            'description'        => 'Build dashboards.',
            'requirements'       => 'PHP basics.',
            'status'             => 'approved',
        ]);

        $application = Application::create([
            'internship_post_id' => $post->id,
            'student_profile_id' => $student->id,
            'cover_letter'       => 'Excited to contribute.',
            'custom_resume_path' => 'resumes/cv.docx',
            'status'             => 'interviewed',
            'applied_at'         => now()->subHours(11),
            'reviewed_at'        => now(),
        ]);

        $token = $studentUser->createToken('student-token')->plainTextToken;

        $rescheduleResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/student/applications/{$application->id}/interview/reschedule", [
                'reschedule_reason' => 'Schedule Overlap | Preferred: Tue, Dec 22, 2026 at 2:00 PM',
            ]);

        $rescheduleResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'application_id'    => $application->id,
                    'status'            => 'reschedule_requested',
                    'reschedule_reason' => 'Schedule Overlap | Preferred: Tue, Dec 22, 2026 at 2:00 PM',
                ],
            ]);

        $confirmResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/student/applications/{$application->id}/interview/confirm");

        $confirmResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'application_id'       => $application->id,
                    'status'               => 'confirmed',
                    'confirmed_by_student' => true,
                ],
            ]);

        $this->assertEquals(1, Interview::where('application_id', $application->id)->count());
        $this->assertEquals(2, $companyUser->notifications()->count());
    }

    public function test_student_dashboard_returns_only_two_soonest_active_upcoming_interviews(): void
    {
        $studentUser = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $student = StudentProfile::create(['user_id' => $studentUser->id]);

        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create(['user_id' => $companyUser->id, 'company_name' => 'Sala AAA']);

        $makeInterview = function (string $title, string $slug, string $appStatus, string $intStatus, $scheduledAt) use ($company, $student) {
            $post = InternshipPost::create([
                'company_profile_id' => $company->id,
                'title'              => $title,
                'slug'               => $slug,
                'category'           => 'Web Development',
                'location'           => 'Siem Reap',
                'type'               => 'on_site',
                'duration_weeks'     => 12,
                'slots'              => 1,
                'deadline'           => now()->addWeeks(4),
                'description'        => 'Intern role.',
                'requirements'       => 'Basic skills.',
                'status'             => 'approved',
            ]);
            $app = Application::create([
                'internship_post_id' => $post->id,
                'student_profile_id' => $student->id,
                'cover_letter'       => 'Interested.',
                'custom_resume_path' => 'resumes/cv.pdf',
                'status'             => $appStatus,
                'applied_at'         => now()->subDay(),
            ]);

            return Interview::create([
                'application_id'       => $app->id,
                'scheduled_at'         => $scheduledAt,
                'meeting_type'         => 'in_person',
                'location_or_link'     => 'Siem Reap Office',
                'status'               => $intStatus,
                'confirmed_by_student' => $intStatus === 'confirmed',
            ]);
        };

        // Expired past interview (should NOT show)
        $makeInterview('Expired Role', 'expired-role', 'interviewed', 'confirmed', now()->subDays(5));
        // Completed interview in future (should NOT show)
        $makeInterview('Completed Role', 'completed-role', 'interviewed', 'completed', now()->addDay());
        // Terminal application status (accepted) (should NOT show)
        $makeInterview('Accepted Role', 'accepted-role', 'accepted', 'confirmed', now()->addDays(2));

        // 3 active upcoming interviews (should return total=3, ordered soonest first, max 2)
        $third = $makeInterview('Third Interview', 'third-interview', 'interviewed', 'scheduled', now()->addDays(6));
        $first = $makeInterview('Soonest Interview', 'soonest-interview', 'interviewed', 'scheduled', now()->addHours(5));
        $second = $makeInterview('Second Interview', 'second-interview', 'interviewed', 'confirmed', now()->addDays(2));

        $token = $studentUser->createToken('student-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/student/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('data.upcoming_interviews_count', 3)
            ->assertJsonCount(2, 'data.upcoming_interviews')
            ->assertJsonPath('data.upcoming_interviews.0.id', $first->id)
            ->assertJsonPath('data.upcoming_interviews.1.id', $second->id);

        $returnedIds = collect($response->json('data.upcoming_interviews'))->pluck('id')->all();
        $this->assertNotContains($third->id, $returnedIds);
    }

    public function test_company_can_update_login_email_via_api_and_web(): void
    {
        $otherUser = User::factory()->create(['email' => 'taken@gmail.com', 'role' => 'student', 'status' => 'active']);
        $companyUser = User::factory()->create([
            'name'   => 'Sala AAA',
            'email'  => 'sala@gmail.com',
            'role'   => 'company',
            'status' => 'active',
        ]);
        $company = CompanyProfile::create([
            'user_id'      => $companyUser->id,
            'company_name' => 'Sala AAA',
        ]);

        $token = $companyUser->createToken('company-token')->plainTextToken;

        // Duplicate email must fail validation (422)
        $dupRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/company/profile', [
                'company_name' => 'Sala AAA',
                'email'        => $otherUser->email,
            ]);
        $dupRes->assertStatus(422);

        // API update succeeds and updates users.email
        $apiRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/company/profile', [
                'company_name' => 'Sala AAA Updated',
                'email'        => 'SalaNew@gmail.com',
            ]);
        $apiRes->assertStatus(200)
            ->assertJsonPath('data.user.email', 'salanew@gmail.com');

        $this->assertDatabaseHas('users', [
            'id'    => $companyUser->id,
            'name'  => 'Sala AAA Updated',
            'email' => 'salanew@gmail.com',
        ]);

        // Web profile update also unlocks and updates email
        $webRes = $this->actingAs($companyUser->fresh())
            ->post(route('company.profile.update'), [
                'company_name' => 'Sala AAA Web',
                'email'        => 'sala.web@gmail.com',
            ]);
        $webRes->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id'    => $companyUser->id,
            'name'  => 'Sala AAA Web',
            'email' => 'sala.web@gmail.com',
        ]);
    }
}
