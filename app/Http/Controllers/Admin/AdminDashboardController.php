<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CompanyProfile;
use App\Models\InternshipPost;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display institutional overview metrics and pending moderation queues.
     */
    public function index(): View
    {
        $stats = [
            'total_accounts'    => User::whereIn('role', ['student', 'company'])->count(),
            'total_students'    => User::where('role', 'student')->count(),
            'total_companies'   => User::where('role', 'company')->count(),
            'pending_companies' => CompanyProfile::where('verification_status', 'pending')->count(),
            'active_accounts'   => User::whereIn('role', ['student', 'company'])->where('status', 'active')->count(),
            'pending_posts'     => InternshipPost::where('status', 'pending_approval')->count(),
            'total_placements'  => Application::where('status', 'accepted')->count(),
        ];

        // Companies needing admin verification
        $pendingCompanies = CompanyProfile::with('user')
            ->where('verification_status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        // Posts needing admin review
        $pendingPosts = InternshipPost::with('companyProfile')
            ->where('status', 'pending_approval')
            ->latest()
            ->take(5)
            ->get();

        // Monthly applications and accepted placements for the chart
        $currentYear = (int) now()->format('Y');
        $lastYear = $currentYear - 1;

        $chartData = [
            'thisYear' => [
                'year' => $currentYear,
                'applied' => array_fill(0, 12, 0),
                'accepted' => array_fill(0, 12, 0),
            ],
            'lastYear' => [
                'year' => $lastYear,
                'applied' => array_fill(0, 12, 0),
                'accepted' => array_fill(0, 12, 0),
            ],
        ];

        $applications = Application::select(['id', 'status', 'applied_at', 'created_at'])
            ->where(function ($query) use ($lastYear) {
                $query->whereYear('applied_at', '>=', $lastYear)
                    ->orWhere(function ($fallback) use ($lastYear) {
                        $fallback->whereNull('applied_at')
                            ->whereYear('created_at', '>=', $lastYear);
                    });
            })
            ->get();

        foreach ($applications as $app) {
            $date = $app->applied_at ?? $app->created_at;
            if (!$date) {
                continue;
            }

            $appYear = (int) $date->format('Y');
            $monthIndex = ((int) $date->format('n')) - 1;

            if ($appYear === $currentYear && $monthIndex >= 0 && $monthIndex < 12) {
                $chartData['thisYear']['applied'][$monthIndex]++;
                if ($app->status === 'accepted') {
                    $chartData['thisYear']['accepted'][$monthIndex]++;
                }
            } elseif ($appYear === $lastYear && $monthIndex >= 0 && $monthIndex < 12) {
                $chartData['lastYear']['applied'][$monthIndex]++;
                if ($app->status === 'accepted') {
                    $chartData['lastYear']['accepted'][$monthIndex]++;
                }
            }
        }

        // Donut Chart: Application Status Distribution
        $statusCounts = Application::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $acceptedCount    = $statusCounts['accepted'] ?? 0;
        $pendingCount     = ($statusCounts['pending'] ?? 0) + ($statusCounts['under_review'] ?? 0);
        $interviewedCount = ($statusCounts['interviewed'] ?? 0) + ($statusCounts['shortlisted'] ?? 0);
        $rejectedCount    = ($statusCounts['rejected'] ?? 0) + ($statusCounts['withdrawn'] ?? 0);
        $totalApplications = $acceptedCount + $pendingCount + $interviewedCount + $rejectedCount;

        $placementRate = $totalApplications > 0 ? round(($acceptedCount / $totalApplications) * 100, 1) : 0;

        $donutData = [
            'labels' => ['Accepted', 'In Review', 'Interviewed', 'Rejected / Withdrawn'],
            'data'   => [$acceptedCount, $pendingCount, $interviewedCount, $rejectedCount],
            'colors' => ['#10B981', '#F59E0B', '#3B82F6', '#EF4444'],
            'total'  => $totalApplications,
            'placementRate' => $placementRate,
            'counts' => [
                'accepted'    => $acceptedCount,
                'pending'     => $pendingCount,
                'interviewed' => $interviewedCount,
                'rejected'    => $rejectedCount,
            ],
            'percentages' => [
                'accepted'    => $totalApplications > 0 ? round(($acceptedCount / $totalApplications) * 100, 1) : 0,
                'pending'     => $totalApplications > 0 ? round(($pendingCount / $totalApplications) * 100, 1) : 0,
                'interviewed' => $totalApplications > 0 ? round(($interviewedCount / $totalApplications) * 100, 1) : 0,
                'rejected'    => $totalApplications > 0 ? round(($rejectedCount / $totalApplications) * 100, 1) : 0,
            ],
        ];

        return view('admin.dashboard', compact('stats', 'pendingCompanies', 'pendingPosts', 'chartData', 'donutData'));
    }
}
