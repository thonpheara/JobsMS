<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_kpi_stats_update_dynamically_with_company_and_status_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $student1User = User::factory()->create(['role' => 'student', 'name' => 'Wang Lin', 'email' => 'wanglin@test.com']);
        $student1 = StudentProfile::create(['user_id' => $student1User->id, 'student_id_number' => 'ST-01', 'department' => 'Computer Science', 'major' => 'SE', 'gpa' => 3.80]);

        $student2User = User::factory()->create(['role' => 'student', 'name' => 'Dara Sok', 'email' => 'dara@test.com']);
        $student2 = StudentProfile::create(['user_id' => $student2User->id, 'student_id_number' => 'ST-02', 'department' => 'Business', 'major' => 'Finance', 'gpa' => 3.50]);

        $comp1User = User::factory()->create(['role' => 'company']);
        $comp1 = CompanyProfile::create(['user_id' => $comp1User->id, 'company_name' => 'Angkor Tech', 'industry' => 'IT', 'location' => 'Siem Reap', 'verification_status' => 'verified']);

        $comp2User = User::factory()->create(['role' => 'company']);
        $comp2 = CompanyProfile::create(['user_id' => $comp2User->id, 'company_name' => 'Bayon Bank', 'industry' => 'Finance', 'location' => 'Phnom Penh', 'verification_status' => 'verified']);

        $post1 = InternshipPost::create([
            'company_profile_id' => $comp1->id,
            'title' => 'Laravel Developer',
            'slug' => 'laravel-developer-1',
            'description' => 'Backend dev',
            'location' => 'Siem Reap',
            'type' => 'on_site',
            'opportunity_type' => 'full_time',
            'status' => 'approved',
            'deadline' => now()->addDays(15),
        ]);

        $post2 = InternshipPost::create([
            'company_profile_id' => $comp2->id,
            'title' => 'Finance Intern',
            'slug' => 'finance-intern-2',
            'description' => 'Finance',
            'location' => 'Phnom Penh',
            'type' => 'on_site',
            'opportunity_type' => 'internship',
            'status' => 'approved',
            'deadline' => now()->addDays(15),
        ]);

        Application::create([
            'internship_post_id' => $post1->id,
            'student_profile_id' => $student1->id,
            'status' => 'accepted',
            'applied_at' => now(),
        ]);

        Application::create([
            'internship_post_id' => $post2->id,
            'student_profile_id' => $student2->id,
            'status' => 'withdrawn',
            'applied_at' => now(),
        ]);

        // Filter by company = Angkor Tech -> stats must reflect 1 total, 1 accepted, 100% rate
        $compFiltered = $this->actingAs($admin)->get(route('admin.reports.index', ['company' => $comp1->id]));
        $compFiltered->assertOk();
        $compFiltered->assertSee('Wang Lin');
        $compFiltered->assertDontSee('Dara Sok');
        $stats = $compFiltered->viewData('stats');
        $this->assertSame(1, $stats['total_applications']);
        $this->assertSame(1, $stats['total_accepted']);
        $this->assertEquals(100.0, $stats['placement_rate']);

        // Filter by withdrawn status
        $withdrawn = $this->actingAs($admin)->get(route('admin.reports.index', ['status' => 'withdrawn']));
        $withdrawn->assertOk();
        $withdrawn->assertSee('Dara Sok');
        $withdrawn->assertDontSee('Wang Lin');

        // Search by student email
        $emailSearch = $this->actingAs($admin)->get(route('admin.reports.index', ['search' => 'wanglin@test.com']));
        $emailSearch->assertOk();
        $emailSearch->assertSee('Wang Lin');
        $emailSearch->assertDontSee('Dara Sok');

        // CSV export includes Opportunity Type and respects company filter
        $csv = $this->actingAs($admin)->get(route('admin.reports.exportCsv', ['company' => $comp1->id]));
        $csv->assertOk();
        $this->assertStringContainsString('jobms_placement_report_angkor_tech_', $csv->headers->get('Content-Disposition'));
        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('Opportunity Type', $csvContent);
        $this->assertStringContainsString('Experience Level', $csvContent);
        $this->assertStringContainsString('Duration (Weeks)', $csvContent);
        $this->assertStringContainsString('Salary Max ($)', $csvContent);
        $this->assertStringContainsString('Full-Time', $csvContent);
        $this->assertStringContainsString('Wang Lin', $csvContent);
        $this->assertStringNotContainsString('Dara Sok', $csvContent);
    }

    public function test_csv_export_sanitizes_formula_injection_and_preserves_phone_leading_zeros(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $studentUser = User::factory()->create([
            'role' => 'student',
            'name' => '=CMD("calc")',
            'email' => 'safe@test.com',
        ]);
        $student = StudentProfile::create([
            'user_id' => $studentUser->id,
            'student_id_number' => 'ST-99',
            'department' => 'IT',
            'major' => 'CS',
            'phone' => '012345678',
            'gpa' => 3.90,
        ]);

        $compUser = User::factory()->create(['role' => 'company']);
        $comp = CompanyProfile::create([
            'user_id' => $compUser->id,
            'company_name' => 'Safe Corp',
            'industry' => 'Tech',
            'location' => 'Phnom Penh',
            'verification_status' => 'verified',
        ]);

        $post = InternshipPost::create([
            'company_profile_id' => $comp->id,
            'title' => 'Backend Engineer',
            'slug' => 'backend-engineer-safe',
            'description' => 'Role',
            'location' => 'Phnom Penh',
            'type' => 'hybrid',
            'opportunity_type' => 'full_time',
            'experience_level' => 'entry_level',
            'stipend' => 400,
            'salary_max' => 600,
            'status' => 'approved',
            'deadline' => now()->addDays(15),
        ]);

        Application::create([
            'internship_post_id' => $post->id,
            'student_profile_id' => $student->id,
            'status' => 'accepted',
            'applied_at' => now(),
        ]);

        $csv = $this->actingAs($admin)->get(route('admin.reports.exportCsv', ['status' => 'accepted']));
        $csv->assertOk();
        $this->assertStringContainsString('jobms_placement_report_accepted_', $csv->headers->get('Content-Disposition'));

        $content = $csv->streamedContent();
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $content);
        $this->assertStringContainsString('=""012345678""', $content);
        $this->assertStringContainsString('Entry Level', $content);
        $this->assertStringContainsString('600.00', $content);
    }
}
