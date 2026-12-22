<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $filters = $this->extractFilters($request);
        $query = $this->buildReportQuery($filters);

        // Dynamic KPI stats matching the active filters
        $totalApplications = (clone $query)->count();
        $totalAccepted = (clone $query)->where('status', 'accepted')->count();
        $totalShortlisted = (clone $query)->where('status', 'shortlisted')->count();

        $uniqueStudentsPlaced = (clone $query)
            ->where('status', 'accepted')
            ->distinct('student_profile_id')
            ->count('student_profile_id');

        // Exclude withdrawn applications from denominator when viewing All Statuses
        $denominator = $filters['status'] === 'all'
            ? (clone $query)->where('status', '!=', 'withdrawn')->count()
            : $totalApplications;

        $acceptedPostIds = (clone $query)
            ->where('status', 'accepted')
            ->pluck('internship_post_id')
            ->unique();

        $totalCompaniesHiring = $acceptedPostIds->isNotEmpty()
            ? CompanyProfile::whereHas('internshipPosts', fn ($q) => $q->whereIn('id', $acceptedPostIds))->count()
            : 0;

        $placementRate = $denominator > 0 ? round(($totalAccepted / $denominator) * 100, 1) : 0;

        $stats = [
            'total_applications'     => $totalApplications,
            'total_accepted'         => $totalAccepted,
            'unique_students_placed' => $uniqueStudentsPlaced,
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

        $majors = StudentProfile::whereNotNull('major')
            ->where('major', '!=', '')
            ->distinct()
            ->orderBy('major')
            ->pluck('major');

        $cohorts = StudentProfile::whereNotNull('cohort_year')
            ->distinct()
            ->orderByDesc('cohort_year')
            ->pluck('cohort_year');

        $companies = CompanyProfile::whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->orderBy('company_name')
            ->get(['id', 'company_name']);

        $yearExpr = $this->yearExpression('COALESCE(applied_at, created_at)');
        $years = Application::query()
            ->selectRaw("{$yearExpr} as yr")
            ->distinct()
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->map(fn ($yr) => (string) $yr)
            ->values();

        $applications = $query
            ->orderByRaw('COALESCE(applied_at, created_at) DESC')
            ->paginate(15)
            ->withQueryString();

        return view('Admin.reports.index', array_merge($filters, compact(
            'applications',
            'stats',
            'departments',
            'majors',
            'cohorts',
            'companies',
            'years'
        )));
    }

    /**
     * Export Placement Report as CSV (compatible with Excel & supports Khmer UTF-8 BOM).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildReportQuery($filters);

        // Build descriptive, filter-aware filename
        $filenameParts = ['jobms_placement_report'];
        if ($filters['status'] !== 'all') {
            $filenameParts[] = Str::slug($filters['status'], '_');
        }
        if ($filters['opportunityType'] !== 'all') {
            $filenameParts[] = Str::slug($filters['opportunityType'], '_');
        }
        if ($filters['company'] !== 'all' && is_numeric($filters['company'])) {
            $companyName = CompanyProfile::whereKey((int) $filters['company'])->value('company_name');
            if ($companyName) {
                $filenameParts[] = Str::limit(Str::slug($companyName, '_'), 24, '');
            }
        }
        if ($filters['department'] !== 'all') {
            $filenameParts[] = Str::limit(Str::slug($filters['department'], '_'), 20, '');
        }
        if ($filters['major'] !== 'all') {
            $filenameParts[] = Str::limit(Str::slug($filters['major'], '_'), 20, '');
        }
        if ($filters['cohort'] !== 'all' && is_numeric($filters['cohort'])) {
            $filenameParts[] = 'cohort_' . $filters['cohort'];
        }
        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $filenameParts[] = (string) $filters['year'];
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
                'Cohort Year',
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
            $query->orderByRaw('COALESCE(applied_at, created_at) DESC')->chunk(500, function ($chunk) use ($handle, &$index) {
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
                        $student?->cohort_year ?? 'N/A',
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
                        $post?->salary_max ? number_format($post->salary_max, 2) : '-',
                        ucfirst(str_replace('_', ' ', $app->status)),
                        $app->applied_at ? $app->applied_at->format('Y-m-d H:i') : ($app->created_at ? $app->created_at->format('Y-m-d H:i') : 'N/A'),
                        $app->reviewed_at ? $app->reviewed_at->format('Y-m-d H:i') : 'N/A',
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
        $filters = $this->extractFilters($request);
        $query = $this->buildReportQuery($filters);
        $applications = $query->orderByRaw('COALESCE(applied_at, created_at) DESC')->get();

        $totalApplications = $applications->count();
        $totalAccepted = $applications->where('status', 'accepted')->count();
        $uniqueStudentsPlaced = $applications
            ->where('status', 'accepted')
            ->pluck('student_profile_id')
            ->unique()
            ->count();

        $denominator = $filters['status'] === 'all'
            ? $applications->where('status', '!=', 'withdrawn')->count()
            : $totalApplications;

        $placementRate = $denominator > 0 ? round(($totalAccepted / $denominator) * 100, 1) : 0;

        $selectedCompanyName = 'All Companies';
        if ($filters['company'] !== 'all' && is_numeric($filters['company'])) {
            $selectedCompanyName = CompanyProfile::whereKey((int) $filters['company'])->value('company_name') ?: 'Selected Company';
        }

        return view('Admin.reports.print', array_merge($filters, compact(
            'applications',
            'totalApplications',
            'totalAccepted',
            'uniqueStudentsPlaced',
            'placementRate',
            'selectedCompanyName'
        )));
    }

    /**
     * Extract normalized report filters from the incoming request.
     *
     * @return array<string, string>
     */
    protected function extractFilters(Request $request): array
    {
        return [
            'status'          => (string) ($request->input('status') ?: 'all'),
            'opportunityType' => (string) ($request->input('opportunity_type') ?: 'all'),
            'department'      => (string) ($request->input('department') ?: 'all'),
            'major'           => (string) ($request->input('major') ?: 'all'),
            'cohort'          => (string) ($request->input('cohort') ?: 'all'),
            'company'         => (string) ($request->input('company') ?: 'all'),
            'year'            => (string) ($request->input('year') ?: 'all'),
            'dateFrom'        => trim((string) ($request->input('date_from') ?? '')),
            'dateTo'          => trim((string) ($request->input('date_to') ?? '')),
            'search'          => trim((string) ($request->input('search') ?? '')),
        ];
    }

    /**
     * Helper to build filtered query consistently for table, CSV, and print views.
     *
     * @param array<string, string> $filters
     */
    protected function buildReportQuery(array $filters)
    {
        $query = Application::with([
            'studentProfile.user',
            'internshipPost.companyProfile.user',
        ]);

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if ($filters['opportunityType'] === 'job') {
            $query->whereHas('internshipPost', function ($q) {
                $q->where('opportunity_type', '!=', 'internship');
            });
        } elseif ($filters['opportunityType'] !== 'all') {
            $query->whereHas('internshipPost', function ($q) use ($filters) {
                $q->where('opportunity_type', $filters['opportunityType']);
            });
        }

        if ($filters['department'] !== 'all') {
            $query->whereHas('studentProfile', function ($q) use ($filters) {
                $q->where('department', $filters['department']);
            });
        }

        if ($filters['major'] !== 'all') {
            $query->whereHas('studentProfile', function ($q) use ($filters) {
                $q->where('major', $filters['major']);
            });
        }

        if ($filters['cohort'] !== 'all' && is_numeric($filters['cohort'])) {
            $query->whereHas('studentProfile', function ($q) use ($filters) {
                $q->where('cohort_year', (int) $filters['cohort']);
            });
        }

        if ($filters['company'] !== 'all' && is_numeric($filters['company'])) {
            $query->whereHas('internshipPost', function ($q) use ($filters) {
                $q->where('company_profile_id', (int) $filters['company']);
            });
        }

        if ($filters['year'] !== 'all' && is_numeric($filters['year'])) {
            $yearExpr = $this->yearExpression('COALESCE(applied_at, created_at)');
            $query->whereRaw("{$yearExpr} = ?", [(int) $filters['year']]);
        }

        if ($filters['dateFrom'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['dateFrom'])) {
            $query->whereRaw('DATE(COALESCE(applied_at, created_at)) >= ?', [$filters['dateFrom']]);
        }

        if ($filters['dateTo'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['dateTo'])) {
            $query->whereRaw('DATE(COALESCE(applied_at, created_at)) <= ?', [$filters['dateTo']]);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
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

    // ═══════════════════════════════════════════════════════════════════════════
    // JOB POSTS REPORT
    // ═══════════════════════════════════════════════════════════════════════════

    public function jobs(Request $request): View
    {
        $filters = $this->extractJobFilters($request);
        $query = $this->buildJobReportQuery($filters);

        $totalPosts = (clone $query)->count();
        $approvedPosts = (clone $query)->where('status', 'approved')->count();
        $pendingPosts = (clone $query)->where('status', 'pending_approval')->count();
        $totalSlots = (int) (clone $query)->sum('slots');

        $postIds = (clone $query)->pluck('id');
        $totalApplicants = $postIds->isNotEmpty()
            ? Application::whereIn('internship_post_id', $postIds)->count()
            : 0;

        $stats = [
            'total_posts'      => $totalPosts,
            'approved_posts'   => $approvedPosts,
            'pending_posts'    => $pendingPosts,
            'total_slots'      => $totalSlots,
            'total_applicants' => $totalApplicants,
        ];

        $companies = CompanyProfile::whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->orderBy('company_name')
            ->get(['id', 'company_name']);

        $categories = InternshipPost::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $posts = $query->latest()->paginate(15)->withQueryString();

        return view('Admin.reports.jobs', array_merge($filters, compact(
            'posts',
            'stats',
            'companies',
            'categories'
        )));
    }

    public function exportJobsCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractJobFilters($request);
        $query = $this->buildJobReportQuery($filters);
        $filename = 'jobms_jobs_report_' . now()->format('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No.',
                'Job Title',
                'Company Name',
                'Opportunity Type',
                'Category',
                'Work Mode',
                'Experience Level',
                'Location',
                'Slots',
                'Total Applicants',
                'Accepted',
                'Compensation',
                'Deadline',
                'Status',
                'Posted Date',
            ]);

            $index = 1;
            $query->latest()->chunk(500, function ($chunk) use ($handle, &$index) {
                foreach ($chunk as $post) {
                    fputcsv($handle, [
                        $index++,
                        $this->sanitizeCsvCell($post->title),
                        $this->sanitizeCsvCell($post->companyProfile?->company_name ?? 'N/A'),
                        $this->sanitizeCsvCell($post->opportunity_type_label),
                        $this->sanitizeCsvCell($post->category ?? 'General IT'),
                        $this->sanitizeCsvCell(ucfirst(str_replace('_', '-', $post->type ?? 'on_site'))),
                        $this->sanitizeCsvCell($post->experience_level_label ?? 'N/A'),
                        $this->sanitizeCsvCell($post->location ?? 'N/A'),
                        $post->slots ?? 1,
                        $post->applications_count ?? 0,
                        $post->accepted_count ?? 0,
                        $this->sanitizeCsvCell($post->compensation_display),
                        $post->deadline ? $post->deadline->format('Y-m-d') : 'N/A',
                        $this->sanitizeCsvCell(ucfirst(str_replace('_', ' ', $post->status ?? 'pending'))),
                        $post->created_at ? $post->created_at->format('Y-m-d') : 'N/A',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function printJobs(Request $request): View
    {
        $filters = $this->extractJobFilters($request);
        $posts = $this->buildJobReportQuery($filters)->latest()->get();

        $totalPosts = $posts->count();
        $approvedPosts = $posts->where('status', 'approved')->count();
        $totalApplicants = $posts->sum('applications_count');
        $totalAccepted = $posts->sum('accepted_count');

        $selectedCompanyName = 'All Companies';
        if ($filters['company'] !== 'all' && is_numeric($filters['company'])) {
            $selectedCompanyName = CompanyProfile::whereKey((int) $filters['company'])->value('company_name') ?: 'Selected Company';
        }

        return view('Admin.reports.jobs-print', array_merge($filters, compact(
            'posts',
            'totalPosts',
            'approvedPosts',
            'totalApplicants',
            'totalAccepted',
            'selectedCompanyName'
        )));
    }

    /**
     * @return array<string, string>
     */
    protected function extractJobFilters(Request $request): array
    {
        return [
            'status'          => (string) ($request->input('status') ?: 'all'),
            'opportunityType' => (string) ($request->input('opportunity_type') ?: 'all'),
            'workType'        => (string) ($request->input('type') ?: 'all'),
            'category'        => (string) ($request->input('category') ?: 'all'),
            'company'         => (string) ($request->input('company') ?: 'all'),
            'dateFrom'        => trim((string) ($request->input('date_from') ?? '')),
            'dateTo'          => trim((string) ($request->input('date_to') ?? '')),
            'search'          => trim((string) ($request->input('search') ?? '')),
        ];
    }

    protected function buildJobReportQuery(array $filters)
    {
        $query = InternshipPost::with('companyProfile')
            ->withCount([
                'applications',
                'applications as accepted_count' => fn ($q) => $q->where('status', 'accepted'),
            ]);

        if ($filters['status'] === 'expired') {
            $query->where('status', 'approved')->whereDate('deadline', '<', now()->toDateString());
        } elseif ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if ($filters['opportunityType'] === 'job') {
            $query->where('opportunity_type', '!=', 'internship');
        } elseif ($filters['opportunityType'] !== 'all') {
            $query->where('opportunity_type', $filters['opportunityType']);
        }

        if ($filters['workType'] !== 'all') {
            $query->where('type', $filters['workType']);
        }

        if ($filters['category'] !== 'all') {
            $query->where('category', $filters['category']);
        }

        if ($filters['company'] !== 'all' && is_numeric($filters['company'])) {
            $query->where('company_profile_id', (int) $filters['company']);
        }

        if ($filters['dateFrom'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['dateFrom'])) {
            $query->whereDate('created_at', '>=', $filters['dateFrom']);
        }

        if ($filters['dateTo'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['dateTo'])) {
            $query->whereDate('created_at', '<=', $filters['dateTo']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhereHas('companyProfile', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    // ═══════════════════════════════════════════════════════════════════════════
    // USERS REPORT
    // ═══════════════════════════════════════════════════════════════════════════

    public function users(Request $request): View
    {
        $filters = $this->extractUserFilters($request);
        $query = $this->buildUserReportQuery($filters);

        $totalUsers = (clone $query)->count();
        $totalStudents = (clone $query)->where('role', 'student')->count();
        $totalCompanies = (clone $query)->where('role', 'company')->count();
        $activeUsers = (clone $query)->where('status', 'active')->count();

        $stats = [
            'total_users'     => $totalUsers,
            'total_students'  => $totalStudents,
            'total_companies' => $totalCompanies,
            'active_users'    => $activeUsers,
        ];

        $departments = StudentProfile::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('Admin.reports.users', array_merge($filters, compact(
            'users',
            'stats',
            'departments'
        )));
    }

    public function exportUsersCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractUserFilters($request);
        $query = $this->buildUserReportQuery($filters);
        $filename = 'jobms_users_report_' . now()->format('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No.',
                'Name',
                'Email',
                'Role',
                'Account Status',
                'Department / Industry',
                'Major / Location',
                'Student ID / Verification',
                'Activity Count',
                'Joined Date',
            ]);

            $index = 1;
            $query->latest()->chunk(500, function ($chunk) use ($handle, &$index) {
                foreach ($chunk as $u) {
                    $detail1 = 'N/A';
                    $detail2 = 'N/A';
                    $detail3 = 'N/A';
                    $activity = '0';

                    if ($u->role === 'student' && $u->studentProfile) {
                        $detail1 = $u->studentProfile->department ?? 'N/A';
                        $detail2 = $u->studentProfile->major ?? 'N/A';
                        $detail3 = $u->studentProfile->student_id_number ?? 'N/A';
                        $appCnt = $u->studentProfile->applications_count ?? 0;
                        $activity = $appCnt . ' ' . Str::plural('application', $appCnt);
                    } elseif ($u->role === 'company' && $u->companyProfile) {
                        $detail1 = $u->companyProfile->industry ?? 'N/A';
                        $detail2 = $u->companyProfile->location ?? 'N/A';
                        $detail3 = ucfirst($u->companyProfile->verification_status ?? 'pending');
                        $postCnt = $u->companyProfile->internship_posts_count ?? 0;
                        $activity = $postCnt . ' ' . Str::plural('post', $postCnt);
                    }

                    fputcsv($handle, [
                        $index++,
                        $this->sanitizeCsvCell($u->display_name),
                        $this->sanitizeCsvCell($u->email),
                        $this->sanitizeCsvCell($u->role_label),
                        $this->sanitizeCsvCell(ucfirst($u->status ?? 'active')),
                        $this->sanitizeCsvCell($detail1),
                        $this->sanitizeCsvCell($detail2),
                        $this->sanitizeCsvCell($detail3),
                        $activity,
                        $u->created_at ? $u->created_at->format('Y-m-d') : 'N/A',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function printUsers(Request $request): View
    {
        $filters = $this->extractUserFilters($request);
        $users = $this->buildUserReportQuery($filters)->latest()->get();

        $totalUsers = $users->count();
        $totalStudents = $users->where('role', 'student')->count();
        $totalCompanies = $users->where('role', 'company')->count();
        $activeUsers = $users->where('status', 'active')->count();

        return view('Admin.reports.users-print', array_merge($filters, compact(
            'users',
            'totalUsers',
            'totalStudents',
            'totalCompanies',
            'activeUsers'
        )));
    }

    /**
     * @return array<string, string>
     */
    protected function extractUserFilters(Request $request): array
    {
        return [
            'role'         => (string) ($request->input('role') ?: 'all'),
            'status'       => (string) ($request->input('status') ?: 'all'),
            'department'   => (string) ($request->input('department') ?: 'all'),
            'verification' => (string) ($request->input('verification') ?: 'all'),
            'dateFrom'     => trim((string) ($request->input('date_from') ?? '')),
            'dateTo'       => trim((string) ($request->input('date_to') ?? '')),
            'search'       => trim((string) ($request->input('search') ?? '')),
        ];
    }

    protected function buildUserReportQuery(array $filters)
    {
        $query = User::where('role', '!=', 'admin')
            ->with([
                'studentProfile' => fn ($q) => $q->withCount('applications'),
                'companyProfile' => fn ($q) => $q->withCount('internshipPosts'),
            ]);

        if ($filters['role'] !== 'all') {
            $query->where('role', $filters['role']);
        }

        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if ($filters['department'] !== 'all') {
            $query->whereHas('studentProfile', fn ($q) => $q->where('department', $filters['department']));
        }

        if ($filters['verification'] !== 'all') {
            $query->whereHas('companyProfile', fn ($q) => $q->where('verification_status', $filters['verification']));
        }

        if ($filters['dateFrom'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['dateFrom'])) {
            $query->whereDate('created_at', '>=', $filters['dateFrom']);
        }

        if ($filters['dateTo'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['dateTo'])) {
            $query->whereDate('created_at', '<=', $filters['dateTo']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('studentProfile', fn ($sq) =>
                      $sq->where('student_id_number', 'like', "%{$search}%")
                         ->orWhere('major', 'like', "%{$search}%")
                  )
                  ->orWhereHas('companyProfile', fn ($cq) =>
                      $cq->where('company_name', 'like', "%{$search}%")
                  );
            });
        }

        return $query;
    }

    /**
     * Build a driver-compatible SQL expression for extracting the 4-digit year across MySQL and SQLite.
     */
    protected function yearExpression(string $columnExpression): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', {$columnExpression}) AS INTEGER)"
            : "YEAR({$columnExpression})";
    }
}
