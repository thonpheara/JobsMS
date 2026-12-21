<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OfferAcceptanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(int $slots = 1): array
    {
        $companyUser = User::factory()->create(['role' => 'company', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $companyUser->id,
            'company_name' => 'KampuTech Solutions',
            'industry' => 'Software',
            'verification_status' => 'verified',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $company->id,
            'title' => 'Junior Laravel Developer',
            'slug' => 'junior-laravel-developer-' . uniqid(),
            'description' => 'Build APIs and web dashboards.',
            'location' => 'Phnom Penh',
            'type' => 'hybrid',
            'opportunity_type' => 'full_time',
            'slots' => $slots,
            'stipend' => 450,
            'salary_max' => 650,
            'is_stipend_disclosed' => true,
            'status' => 'approved',
            'deadline' => now()->addDays(20),
        ]);

        $studentUser1 = User::factory()->create(['role' => 'student', 'status' => 'active', 'name' => 'Dara Sok']);
        $student1 = StudentProfile::create([
            'user_id' => $studentUser1->id,
            'major' => 'Computer Science',
        ]);

        $studentUser2 = User::factory()->create(['role' => 'student', 'status' => 'active', 'name' => 'Bopha Chan']);
        $student2 = StudentProfile::create([
            'user_id' => $studentUser2->id,
            'major' => 'Information Technology',
        ]);

        $app1 = Application::create([
            'internship_post_id' => $post->id,
            'student_profile_id' => $student1->id,
            'status' => 'interviewed',
        ]);

        $app2 = Application::create([
            'internship_post_id' => $post->id,
            'student_profile_id' => $student2->id,
            'status' => 'interviewed',
        ]);

        return compact('companyUser', 'company', 'post', 'studentUser1', 'studentUser2', 'app1', 'app2');
    }

    public function test_company_can_send_offer_and_student_can_accept_on_web(): void
    {
        Notification::fake();
        $data = $this->seedScenario(slots: 1);

        // 1. Company extends offer with salary, start date, expiry & notes
        $this->actingAs($data['companyUser'])
            ->put(route('company.applicants.update', $data['app1']), [
                'status' => 'offered',
                'offer_salary' => 550,
                'offer_start_date' => '2027-01-15',
                'offer_expires_at' => '2027-01-05',
                'offer_notes' => 'Includes health insurance and laptop.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh1 = $data['app1']->fresh();
        $this->assertSame('offered', $fresh1->status);
        $this->assertEquals(550.0, (float) $fresh1->offer_salary);
        $this->assertSame('2027-01-15', $fresh1->offer_start_date->format('Y-m-d'));
        $this->assertSame('2027-01-05', $fresh1->offer_expires_at->format('Y-m-d'));
        $this->assertSame('Includes health insurance and laptop.', $fresh1->offer_notes);
        $this->assertNotNull($fresh1->offer_sent_at);

        Notification::assertSentTo($data['studentUser1'], AppNotification::class, function ($n) use ($data) {
            return str_contains($n->toArray($data['studentUser1'])['title'], 'Job Offer Received');
        });

        // 2. Slot Cap prevents sending a second offer while slot 1/1 is reserved by active offer
        $this->actingAs($data['companyUser'])
            ->put(route('company.applicants.update', $data['app2']), [
                'status' => 'offered',
                'offer_salary' => 500,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('interviewed', $data['app2']->fresh()->status);

        // 3. Student sees offer on My Applications page and accepts it
        $page = $this->actingAs($data['studentUser1'])->get(route('student.applications.index', ['tab' => 'action_needed']));
        $page->assertOk();
        $page->assertSee('Official Job Offer');
        $page->assertSee('$550/mo');
        $page->assertSee('Accept Offer');

        $this->actingAs($data['studentUser1'])
            ->post(route('student.applications.offer.accept', $data['app1']))
            ->assertRedirect()
            ->assertSessionHas('success');

        $accepted = $data['app1']->fresh();
        $this->assertSame('accepted', $accepted->status);
        $this->assertNotNull($accepted->offer_responded_at);

        Notification::assertSentTo($data['companyUser'], AppNotification::class, function ($n) use ($data) {
            return $n->toArray($data['companyUser'])['title'] === 'Job Offer Accepted!';
        });
    }

    public function test_student_declining_offer_releases_slot_for_next_candidate(): void
    {
        Notification::fake();
        $data = $this->seedScenario(slots: 1);

        $this->actingAs($data['companyUser'])
            ->put(route('company.applicants.update', $data['app1']), [
                'status' => 'offered',
                'offer_salary' => 500,
                'offer_start_date' => '2027-01-20',
            ]);

        $this->actingAs($data['studentUser1'])
            ->post(route('student.applications.offer.decline', $data['app1']), [
                'offer_decline_reason' => 'Accepted another role closer to campus.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $declined = $data['app1']->fresh();
        $this->assertSame('declined', $declined->status);
        $this->assertSame('Accepted another role closer to campus.', $declined->offer_decline_reason);
        $this->assertNotNull($declined->offer_responded_at);

        // Slot is now free: Company can extend offer to candidate #2
        $this->actingAs($data['companyUser'])
            ->put(route('company.applicants.update', $data['app2']), [
                'status' => 'offered',
                'offer_salary' => 520,
                'offer_start_date' => '2027-01-22',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('offered', $data['app2']->fresh()->status);
    }

    public function test_api_offer_workflow_for_company_and_student(): void
    {
        Notification::fake();
        $data = $this->seedScenario(slots: 2);

        // Company sends offer via API
        Sanctum::actingAs($data['companyUser']);
        $this->putJson("/api/company/applicants/{$data['app1']->id}/status", [
            'status' => 'offered',
            'offer_salary' => 600,
            'offer_start_date' => '2027-02-01',
            'offer_notes' => 'Full-time onboarding',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'offered')
            ->assertJsonPath('data.offer_notes', 'Full-time onboarding');

        // Student cannot respond to another student's offer
        Sanctum::actingAs($data['studentUser2']);
        $this->postJson("/api/student/applications/{$data['app1']->id}/offer/accept")
            ->assertStatus(404);

        // Student #1 accepts via API
        Sanctum::actingAs($data['studentUser1']);
        $this->postJson("/api/student/applications/{$data['app1']->id}/offer/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        // Cannot decline after already accepted
        $this->postJson("/api/student/applications/{$data['app1']->id}/offer/decline")
            ->assertStatus(422);

        // Company sends offer to Student #2 and Student #2 declines via API
        Sanctum::actingAs($data['companyUser']);
        $this->putJson("/api/company/applicants/{$data['app2']->id}/status", [
            'status' => 'offered',
            'offer_salary' => 580,
            'offer_start_date' => '2027-02-01',
        ])->assertOk();

        Sanctum::actingAs($data['studentUser2']);
        $this->postJson("/api/student/applications/{$data['app2']->id}/offer/decline", [
            'offer_decline_reason' => 'Schedule conflict.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'declined')
            ->assertJsonPath('data.offer_decline_reason', 'Schedule conflict.');
    }
}
