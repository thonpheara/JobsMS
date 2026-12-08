<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyVerificationController extends Controller
{
    /**
     * Display the company verification queue.
     */
    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending');
        $search = trim($request->input('search', ''));

        $counts = [
            'pending'  => CompanyProfile::where('verification_status', 'pending')->count(),
            'verified' => CompanyProfile::where('verification_status', 'verified')->count(),
            'rejected' => CompanyProfile::where('verification_status', 'rejected')->count(),
            'all'      => CompanyProfile::count(),
        ];

        $query = CompanyProfile::with(['user'])->withCount([
            'internshipPosts',
            'internshipPosts as active_posts_count' => fn ($q) => $q->where('status', 'approved'),
            'applications',
        ]);

        if ($status !== 'all') {
            $query->where('verification_status', $status);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('industry', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('email', 'like', "%{$search}%");
                  });
            });
        }

        $companies = $query->latest()->paginate(15)->withQueryString();

        return view('Admin.companies.index', compact('companies', 'counts', 'status', 'search'));
    }

    /**
     * Update the verification status of a company profile.
     */
    public function update(Request $request, CompanyProfile $company): RedirectResponse
    {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:verified,rejected,pending'],
            'rejection_reason'    => ['nullable', 'string', 'max:1000'],
            'close_active_posts'  => ['nullable', 'boolean'],
        ]);

        $newStatus = $validated['verification_status'];

        $company->update([
            'verification_status' => $newStatus,
            'rejection_reason'    => $newStatus === 'rejected'
                ? ($validated['rejection_reason'] ?: 'Does not meet verification criteria.')
                : null,
        ]);

        $closedPostsCount = 0;
        if ($newStatus === 'rejected' && $request->boolean('close_active_posts')) {
            $closedPostsCount = $company->internshipPosts()
                ->where('status', 'approved')
                ->update(['status' => 'closed']);
        }

        $statusText = match ($newStatus) {
            'verified' => 'successfully verified',
            'rejected' => 'marked as rejected',
            default    => 'reset to pending review',
        };

        // Notify company user with accurate status-specific details
        [$notifTitle, $notifMessage, $notifIcon, $notifColor] = match ($newStatus) {
            'verified' => [
                'Company Profile Verified',
                'Your company profile has been verified! You can now publish job & internship vacancies.',
                'fa-solid fa-circle-check',
                'emerald',
            ],
            'rejected' => [
                'Verification Rejected',
                'Your verification request was rejected. Reason: ' . ($company->rejection_reason ?? 'Please contact administration.'),
                'fa-solid fa-circle-xmark',
                'rose',
            ],
            default => [
                'Verification Status Updated',
                'Your company profile has been moved back to pending review. Please make sure your profile details are complete.',
                'fa-solid fa-clock',
                'amber',
            ],
        };

        $company->user?->notify(new \App\Notifications\AppNotification(
            title: $notifTitle,
            message: $notifMessage,
            actionUrl: route('company.profile'),
            icon: $notifIcon,
            color: $notifColor
        ));

        $closedSuffix = $closedPostsCount > 0
            ? " and {$closedPostsCount} active job post(s) were closed"
            : '';

        return back()->with('success', "Company '{$company->company_name}' has been {$statusText}{$closedSuffix}.");
    }
}
