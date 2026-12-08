<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternshipPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostApprovalController extends Controller
{
    /**
     * List all submitted/moderated job posts with filters, search, and pagination.
     */
    public function index(Request $request): View
    {
        $allowedStatuses = ['pending_approval', 'approved', 'rejected', 'closed', 'all'];
        $status = $request->input('status');
        $selectedStatus = in_array($status, $allowedStatuses, true) ? $status : 'pending_approval';
        $search = trim((string) $request->input('search', ''));

        $counts = [
            'pending_approval' => InternshipPost::where('status', 'pending_approval')->count(),
            'approved'         => InternshipPost::where('status', 'approved')->count(),
            'rejected'         => InternshipPost::where('status', 'rejected')->count(),
            'closed'           => InternshipPost::where('status', 'closed')->count(),
            'all'              => InternshipPost::where('status', '!=', 'draft')->count(),
        ];

        $query = InternshipPost::with(['companyProfile.user'])
            ->withCount('applications')
            ->where('status', '!=', 'draft');

        if ($selectedStatus !== 'all') {
            $query->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('companyProfile', function ($cq) use ($search) {
                      $cq->where('company_name', 'like', "%{$search}%")
                         ->orWhere('industry', 'like', "%{$search}%");
                  });
            });
        }

        $posts = $query->latest()->paginate(12)->withQueryString();

        return view('Admin.approvals.index', [
            'posts'          => $posts,
            'counts'         => $counts,
            'selectedStatus' => $selectedStatus,
            'search'         => $search,
        ]);
    }

    /**
     * Moderate a job posting (approve, reject, close, or reset to pending).
     */
    public function update(Request $request, InternshipPost $post): RedirectResponse
    {
        $validated = $request->validate([
            'status'           => ['required', 'in:approved,rejected,closed,pending_approval'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $validated['status'];

        // Guard: Do not allow approving a job post whose company is not verified
        if ($newStatus === 'approved' && $post->companyProfile && !$post->companyProfile->isVerified()) {
            return back()->withErrors([
                'status' => "Cannot approve '{$post->title}' because '{$post->companyProfile->company_name}' is not verified yet.",
            ]);
        }

        $post->update([
            'status'           => $newStatus,
            'rejection_reason' => $newStatus === 'rejected'
                ? ($validated['rejection_reason'] ?: 'Does not meet listing quality guidelines.')
                : null,
        ]);

        [$notifTitle, $notifMessage, $notifIcon, $notifColor, $statusLabel] = match ($newStatus) {
            'approved' => [
                'Job Post Approved',
                "Your listing '{$post->title}' has been approved and is now visible to students.",
                'fa-solid fa-circle-check',
                'emerald',
                'approved',
            ],
            'rejected' => [
                'Job Post Rejected',
                "Your listing '{$post->title}' was rejected. Reason: " . ($post->rejection_reason ?? 'Please review your listing.'),
                'fa-solid fa-circle-xmark',
                'rose',
                'rejected',
            ],
            'closed' => [
                'Job Post Closed by Admin',
                "Your listing '{$post->title}' has been closed and is no longer accepting applications.",
                'fa-solid fa-lock',
                'amber',
                'closed',
            ],
            default => [
                'Job Post Moved to Pending Review',
                "Your listing '{$post->title}' has been moved back to pending review.",
                'fa-solid fa-clock',
                'amber',
                'moved to pending review',
            ],
        };

        $post->companyProfile?->user?->notify(new \App\Notifications\AppNotification(
            title: $notifTitle,
            message: $notifMessage,
            actionUrl: route('company.posts.index'),
            icon: $notifIcon,
            color: $notifColor
        ));

        return back()->with('success', "Job post '{$post->title}' has been {$statusLabel}.");
    }
}
