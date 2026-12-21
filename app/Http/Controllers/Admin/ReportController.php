<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Placement and Application Reports overview.
     */
    public function index(Request $request): View
    {
        $status = (string) ($request->input('status') ?: 'all');
        $department = (string) ($request->input('department') ?: 'all');
        $company = (string) ($request->input('company') ?: 'all');
        $year = (string) ($request->input('year') ?: 'all');
        $search = trim((string) ($request->input('search') ?? ''));

        $query = $this->buildReportQuery($status, $department, $company, $year, $search);

        // Dynamic KPI stats matching the active filters
        $totalApplications = (clone $query)->count();
        $totalAccepted = (clone $query)->where('status', 'accepted')->count();
        $totalShortlisted = (clone $query)->where('status', 'shortlisted')->count();

        $acceptedPostIds = (clone $query)
            ->where('status', 'accepted')
            ->pluck('internship_post_id')
            ->unique();

        $totalCompaniesHiring = $acceptedPostIds->isNotEmpty()
            ? CompanyProfile::whereHas('internshipPosts', fn ($q) => $q->whereIn('id', $acceptedPostIds))->count()
            : 0;

        $placementRate = $totalApplications > 0 ? round(($totalAccepted / $totalApplications) * 100, 1) : 0;

        $stats = [
            'total_applications'     => $totalApplications,
            'total_accepted'         => $totalAccepted,
            'total_shortlisted'      => $totalShortlisted,
            'total_companies_hiring' => $totalCompaniesHiring,
            'placement_rate'         => $placementRate,
        ];

        // Filter dropdown options (all from Database)
        $departments = StudentProfile::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $companies = CompanyProfile::whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->orderBy('company_name')
            ->get(['id', 'company_name']);

        $years = Application::whereNotNull('created_at')
            ->pluck('created_at')
            ->map(fn ($date) => (string) $date->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        $applications = $query->latest('applied_at')->paginate(15)->withQueryString();

        return view('Admin.reports.index', compact(
            'applications',
            'stats',
            'departments',
            'companies',
            'years',
            'status',
            'department',
            'company',
            'year',
            'search'
        ));
    }

    /**
     * Export Placement Report as CSV (compatible with Excel & supports Khmer UTF-8 BOM).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $status = (string) ($request->input('status') ?: 'all');
        $department = (string) ($request->input('department') ?: 'all');
        $company = (string) ($request->input('company') ?: 'all');
        $year = (string) ($request->input('year') ?: 'all');
        $search = trim((string) ($request->input('search') ?? ''));

        $query = $this->buildReportQuery($status, $department, $company, $year, $search);

        // Build descriptive, filter-aware filename
        $filenameParts = ['jobms_placement_report'];
        if ($status !== 'all') {
            $filenameParts[] = Str::slug($status, '_');
        }
        if ($company !== 'all' && is_numeric($company)) {
            $companyName = CompanyProfile::whereKey((int) $company)->value('company_name');
            if ($companyName) {
                $filenameParts[] = Str::limit(Str::slug($companyName, '_'), 24, '');
            }
        }
        if ($department !== 'all') {
            $filenameParts[] = Str::limit(Str::slug($department, '_'), 20, '');
        }
        if ($year !== 'all' && is_numeric($year)) {
            $filenameParts[] = (string) $year;
        }
        $filenameParts[] = now()->format('Y_m_d_His');
        $filename = implode('_', array_filter($filenameParts)) . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // Insert UTF-8 BOM so Microsoft Excel correctly displays UTF-8 and Khmer scripts
            fputs($handle, "\xEF\xBB\xBF");

            // CSV Header Row
            fputcsv($handle, [
                'No.',
                'Student Name',
                'Student ID',
                'Department',
                'Major',
                'GPA',
                'Phone',
                'Email',
                'Company Name',
                'Industry',
                'Location',
                'Job Title',
                'Opportunity Type',
                'Experience Level',
                'Category',
                'Workplace Type',
                'Duration (Weeks)',
                'Stipend / Salary Min ($)',
                'Salary Max ($)',
                'Application Status',
                'Applied Date',
                'Reviewed Date',
            ]);

            $index = 1;

            // Stream in memory-safe chunks with eager-loaded relationships
            $query->latest('applied_at')->chunk(500, function ($chunk) use ($handle, &$index) {
                foreach ($chunk as $app) {
                    $student = $app->studentProfile;
                    $user = $student?->user;
                    $post = $app->internshipPost;
                    $comp = $post?->companyProfile;

                    $oppType = match ($post?->opportunity_type ?? 'internship') {
                        'full_time' => 'Full-Time',
                        'part_time' => 'Part-Time',
                        'contract'  => 'Contract',
                        default     => 'Internship',
                    };

                    $expLevel = $post?->experience_level
                        ? ucwords(str_replace('_', ' ', $post->experience_level))
                        : 'N/A';

                    fputcsv($handle, [
                        $index++,
                        $this->sanitizeCsvCell($user?->name ?? 'N/A'),
                        $this->sanitizeCsvCell($student?->student_id_number ?? 'N/A'),
                        $this->sanitizeCsvCell($student?->department ?? 'N/A'),
                        $this->sanitizeCsvCell($student?->major ?? 'N/A'),
                        $student?->gpa !== null ? number_format($student->gpa, 2) : 'N/A',
                        $this->formatCsvPhone($student?->phone),
                        $this->sanitizeCsvCell($user?->email ?? 'N/A'),
                        $this->sanitizeCsvCell($comp?->company_name ?? 'N/A'),
                        $this->sanitizeCsvCell($comp?->industry ?? 'N/A'),
                        $this->sanitizeCsvCell($post?->location ?? $comp?->location ?? 'N/A'),
                        $this->sanitizeCsvCell($post?->title ?? 'N/A'),
                        $oppType,
                        $expLevel,
                        $this->sanitizeCsvCell($post?->category ?? 'General'),
                        ucfirst(str_replace('_', '-', $post?->type ?? 'N/A')),
                        $post?->duration_weeks !== null ? (string) $post->duration_weeks : 'N/A',
                        $post?->stipend ? number_format($post->stipend, 2) : '0.00',
                        $post?->salary_max ? number_format($post->salary_max, 2) : 'N/A',
                        ucfirst(str_replace('_', ' ', $app->status)),
                        $app->applied_at ? $app->applied_at->format('Y-m-d H:i') : ($app->created_at ? $app->created_at->format('Y-m-d H:i') : 'N/A'),
                        $app->reviewed_at ? $app->reviewed_at->format('Y-m-d H:i') : 'Pending',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Prevent CSV/Excel formula injection on user-supplied text values.
     */
    protected function sanitizeCsvCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return 'N/A';
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Format phone numbers safely so Excel preserves leading zeros without formula risk.
     */
    protected function formatCsvPhone(?string $phone): string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return 'N/A';
        }

        if (preg_match('/^[0-9\s\-\(\)\+]+$/', $phone) === 1) {
            return '="' . $phone . '"';
        }

        return $this->sanitizeCsvCell($phone);
    }

    /**
     * Formal printable PDF report view.
     */
    public function print(Request $request): View
    {
        $status = (string) ($request->input('status') ?: 'all');
        $department = (string) ($request->input('department') ?: 'all');
        $company = (string) ($request->input('company') ?: 'all');
        $year = (string) ($request->input('year') ?: 'all');
        $search = trim((string) ($request->input('search') ?? ''));

        $query = $this->buildReportQuery($status, $department, $company, $year, $search);
        $applications = $query->latest('applied_at')->get();

        $totalApplications = $applications->count();
        $totalAccepted = $applications->where('status', 'accepted')->count();
        $placementRate = $totalApplications > 0 ? round(($totalAccepted / $totalApplications) * 100, 1) : 0;

        $selectedCompanyName = 'All Companies';
        if ($company !== 'all' && is_numeric($company)) {
            $selectedCompanyName = CompanyProfile::whereKey((int) $company)->value('company_name') ?: 'Selected Company';
        }

        return view('Admin.reports.print', compact(
            'applications',
            'totalApplications',
            'totalAccepted',
            'placementRate',
            'status',
            'department',
            'company',
            'selectedCompanyName',
            'year',
            'search'
        ));
    }

    /**
     * Helper to build filtered query.
     */
    protected function buildReportQuery(string $status, string $department, string $company, string $year, string $search)
    {
        $query = Application::with([
            'studentProfile.user',
            'internshipPost.companyProfile.user',
        ]);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($department !== 'all') {
            $query->whereHas('studentProfile', function ($q) use ($department) {
                $q->where('department', $department);
            });
        }

        if ($company !== 'all' && is_numeric($company)) {
            $query->whereHas('internshipPost', function ($q) use ($company) {
                $q->where('company_profile_id', (int) $company);
            });
        }

        if ($year !== 'all' && is_numeric($year)) {
            $query->whereBetween('created_at', [
                "{$year}-01-01 00:00:00",
                "{$year}-12-31 23:59:59",
            ]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('studentProfile.user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('studentProfile', function ($sq) use ($search) {
                    $sq->where('student_id_number', 'like', "%{$search}%")
                       ->orWhere('major', 'like', "%{$search}%");
                })->orWhereHas('internshipPost', function ($pq) use ($search) {
                    $pq->where('title', 'like', "%{$search}%")
                       ->orWhereHas('companyProfile', function ($cq) use ($search) {
                           $cq->where('company_name', 'like', "%{$search}%");
                       });
                });
            });
        }

        return $query;
    }
}
