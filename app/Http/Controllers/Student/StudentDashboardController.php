<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\InternshipPost;
use App\Models\Interview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    /**
     * Display student dashboard with stats and recommendations.
     */
    public function index(): View
    {
        $user = Auth::user();
        $student = $user->studentProfile ?? $user->studentProfile()->create();

        // Recent applications (show 6)
        $recentApplications = Application::with(['internshipPost.companyProfile'])
            ->where('student_profile_id', $student?->id)
            ->latest()
            ->take(6)
            ->get();

        // Stats (4 comprehensive metrics)
        $stats = [
            'total_applications' => Application::where('student_profile_id', $student?->id)->count(),
            'pending'            => Application::where('student_profile_id', $student?->id)
                ->whereIn('status', ['pending', 'under_review'])
                ->count(),
            'shortlisted'        => Application::where('student_profile_id', $student?->id)
                ->whereIn('status', ['shortlisted', 'interviewed'])
                ->count(),
            'accepted'           => Application::where('student_profile_id', $student?->id)
                ->where('status', 'accepted')
                ->count(),
        ];

        // Recommended / Available internship posts (Smart Recommendations via Feature 1.7)
        $matchingQuery = InternshipPost::with('companyProfile')
            ->recommendedFor($student);

        $matchedPosts = $matchingQuery->get();

        // Calculate relevance match score (Skills + Major) and sort highest to lowest
        $rankedPosts = $matchedPosts->map(function ($post) use ($student) {
            $postText = strtolower($post->title . ' ' . $post->category . ' ' . $post->requirements . ' ' . $post->description);

            $matchedSkills = [];
            if ($student && is_array($student->skills)) {
                foreach ($student->skills as $skill) {
                    $skillStr = trim((string) $skill);
                    if ($skillStr !== '' && str_contains($postText, strtolower($skillStr))) {
                        $matchedSkills[] = $skillStr;
                    }
                }
            }

            $isMajorMatch = false;
            if ($student && !empty($student->major)) {
                $isMajorMatch = str_contains($postText, strtolower(trim($student->major)));
            }

            $post->matched_skills   = array_slice(array_unique($matchedSkills), 0, 3);
            $post->is_major_match   = $isMajorMatch;
            $post->has_smart_match  = !empty($matchedSkills) || $isMajorMatch;
            $post->match_score      = (count($matchedSkills) * 2) + ($isMajorMatch ? 3 : 0);

            return $post;
        })
        ->sortByDesc('match_score')
        ->values();

        $recommendedPosts = $rankedPosts->take(4);

        // If fewer than 4 matched, backfill with general open approved posts (excluding already applied)
        if ($recommendedPosts->count() < 4) {
            $existingIds = $recommendedPosts->pluck('id')->toArray();

            $fallbackPosts = InternshipPost::with('companyProfile')
                ->approved()
                ->whereDate('deadline', '>=', now()->toDateString())
                ->whereDoesntHave('applications', function ($q) use ($student) {
                    $q->where('student_profile_id', $student?->id);
                })
                ->whereNotIn('id', $existingIds)
                ->latest()
                ->take(4 - $recommendedPosts->count())
                ->get()
                ->map(function ($post) {
                    $post->matched_skills  = [];
                    $post->is_major_match  = false;
                    $post->has_smart_match = false;
                    $post->match_score     = 0;
                    return $post;
                });

            $recommendedPosts = $recommendedPosts->concat($fallbackPosts);
        }

        $bookmarkedPostIds = $student
            ? $student->bookmarks()->pluck('internship_post_id')->all()
            : [];
        $savedJobsCount = count($bookmarkedPostIds);

        $upcomingInterviewsCount = 0;
        if ($student) {
            $upcomingQuery = Interview::with(['application.internshipPost.companyProfile'])
                ->whereHas('application', fn ($q) => $q
                    ->where('student_profile_id', $student->id)
                    ->whereNotIn('status', ['offered', 'accepted', 'declined', 'rejected', 'withdrawn'])
                )
                ->whereIn('status', ['scheduled', 'confirmed', 'reschedule_requested'])
                ->where('scheduled_at', '>=', now()->subHours(2))
                ->orderBy('scheduled_at', 'asc');

            $upcomingInterviewsCount = (clone $upcomingQuery)->count();
            $upcomingInterviews = $upcomingQuery->take(2)->get();
        } else {
            $upcomingInterviews = collect();
        }

        $readinessChecks = [
            ['label' => 'Major', 'done' => !empty($student?->major)],
            ['label' => 'GPA', 'done' => !empty($student?->gpa)],
            ['label' => 'Skills', 'done' => !empty($student?->skills) && count((array) $student->skills) > 0],
            ['label' => 'Resume PDF', 'done' => !empty($student?->resume_path)],
        ];
        $readinessDone = collect($readinessChecks)->where('done', true)->count();
        $readiness = [
            'percent' => (int) round(($readinessDone / count($readinessChecks)) * 100),
            'missing' => collect($readinessChecks)->where('done', false)->pluck('label')->values()->all(),
        ];

        return view('student.dashboard', compact(
            'student',
            'recentApplications',
            'stats',
            'recommendedPosts',
            'upcomingInterviews',
            'upcomingInterviewsCount',
            'savedJobsCount',
            'bookmarkedPostIds',
            'readiness'
        ));
    }

    /**
     * Show profile edit form.
     */
    public function profile(): View
    {
        $user = Auth::user();
        $student = $user->studentProfile ?? $user->studentProfile()->create();

        return view('student.profile', compact('user', 'student'));
    }

    /**
     * Update student profile.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user->studentProfile ?? $user->studentProfile()->create();

        $validated = $request->validate([
            'student_id_number' => ['nullable', 'string', 'max:50', Rule::unique('student_profiles', 'student_id_number')->ignore($student->id)],
            'department' => ['nullable', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'cohort_year' => ['nullable', 'integer', 'min:2020', 'max:2035'],
            'gpa' => ['nullable', 'numeric', 'min:0.00', 'max:4.00'],
            'phone' => ['nullable', 'string', 'max:25'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'skills_input' => ['nullable', 'string', 'max:500'], // comma-separated
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'], // max 5MB
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'], // max 2MB
        ]);

        // Process avatar removal
        if ($request->input('delete_avatar') == '1' && $user->avatar_path) {
            if (Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $oldPublic = public_path('storage/' . $user->avatar_path);
            if (file_exists($oldPublic)) {
                @unlink($oldPublic);
            }
            $user->update(['avatar_path' => null]);
        }

        // Process avatar upload
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            if ($file->isValid()) {
                if ($user->avatar_path) {
                    if (Storage::disk('public')->exists($user->avatar_path)) {
                        Storage::disk('public')->delete($user->avatar_path);
                    }
                    $oldPublic = public_path('storage/' . $user->avatar_path);
                    if (file_exists($oldPublic)) {
                        @unlink($oldPublic);
                    }
                }

                $avatarPath = $file->store('student-avatars', 'public');
                $user->update(['avatar_path' => $avatarPath]);

                // Sync directly to public_path for Windows symlink compatibility
                try {
                    $targetDir = public_path('storage/student-avatars');
                    if (!file_exists($targetDir)) {
                        @mkdir($targetDir, 0755, true);
                    }
                    @copy(storage_path('app/public/' . $avatarPath), public_path('storage/' . $avatarPath));
                } catch (\Exception $e) {
                    // Silently ignore
                }
            }
        }

        $updateData = [
            'student_id_number' => $validated['student_id_number'] ?? null,
            'department' => $validated['department'] ?? null,
            'major' => $validated['major'] ?? null,
            'cohort_year' => $validated['cohort_year'] ?? null,
            'gpa' => $validated['gpa'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        // Process skills as array
        if (array_key_exists('skills_input', $validated)) {
            $skillsArray = !empty($validated['skills_input'])
                ? array_values(array_filter(array_map('trim', explode(',', $validated['skills_input']))))
                : null;
            $updateData['skills'] = $skillsArray;
        }

        // Process resume upload (isolated per student to avoid overwrites in private local storage)
        if ($request->hasFile('resume')) {
            $file = $request->file('resume');
            if ($file->isValid()) {
                if ($student->resume_path && Storage::disk('local')->exists($student->resume_path)) {
                    Storage::disk('local')->delete($student->resume_path);
                }
                if ($student->resume_path && Storage::disk('public')->exists($student->resume_path)) {
                    Storage::disk('public')->delete($student->resume_path);
                }

                $originalName = $file->getClientOriginalName();
                $storedPath = $file->storeAs('resumes/' . $student->id, $originalName, 'local');
                if ($storedPath) {
                    $updateData['resume_path'] = $storedPath;
                }
            }
        }

        $student->update($updateData);

        $activeTab = $request->input('active_tab');
        if ($request->hasFile('resume')) {
            $activeTab = 'resume';
        } elseif ($request->hasFile('avatar') || $request->input('delete_avatar') == '1') {
            $activeTab = 'personal';
        }

        $message = 'Profile updated successfully.';
        if ($request->hasFile('avatar')) {
            $message = 'Profile picture updated successfully.';
        } elseif ($request->input('delete_avatar') == '1') {
            $message = 'Profile picture removed successfully.';
        } elseif ($request->hasFile('resume')) {
            $message = 'Resume uploaded and profile updated successfully.';
        }

        return redirect()->route('student.profile', $activeTab ? ['tab' => $activeTab] : [])
            ->with('success', $message);
    }

    /**
     * Preview or download student's own resume.
     */
    public function previewResume(Request $request)
    {
        $student = Auth::user()->studentProfile;
        abort_if(!$student, 403, 'Student profile not found.');

        $resumePath = null;
        if ($appId = $request->query('application_id')) {
            $app = $student->applications()->find($appId);
            $resumePath = $app?->getEffectiveResumePath();
        }

        if (!$resumePath) {
            $resumePath = $student->resume_path;
        }

        if (!$resumePath) {
            return redirect()->route('student.profile', ['tab' => 'resume'])->with('error', 'Resume document not found.');
        }

        // Check private local disk first, fallback to public for legacy files
        $disk = Storage::disk('local')->exists($resumePath) ? 'local' : (Storage::disk('public')->exists($resumePath) ? 'public' : null);

        if (!$disk) {
            return redirect()->route('student.profile', ['tab' => 'resume'])->with('error', 'Resume document not found.');
        }

        $fullPath = Storage::disk($disk)->path($resumePath);
        if (!file_exists($fullPath)) {
            return redirect()->route('student.profile', ['tab' => 'resume'])->with('error', 'Resume file not found on disk. Please re-upload your resume.');
        }

        $filename = basename($resumePath);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // For non-previewable files (docx, doc, etc.) or when download parameter is present, download with exact filename
        if ($request->has('download') || !in_array($extension, ['pdf', 'png', 'jpg', 'jpeg'])) {
            return response()->download($fullPath, $filename, [
                'Content-Disposition' => 'attachment; filename="' . addcslashes($filename, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
            ]);
        }

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . addcslashes($filename, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
        ]);
    }

    /**
     * Delete the student's uploaded resume file.
     */
    public function deleteResume(): RedirectResponse
    {
        $student = Auth::user()->studentProfile;
        abort_if(!$student, 403);

        if ($student->resume_path) {
            if (Storage::disk('local')->exists($student->resume_path)) {
                Storage::disk('local')->delete($student->resume_path);
            }
            if (Storage::disk('public')->exists($student->resume_path)) {
                Storage::disk('public')->delete($student->resume_path);
            }
            $student->update(['resume_path' => null]);
        }

        return redirect()->route('student.profile', ['tab' => 'resume'])->with('success', 'Resume document removed successfully.');
    }

    /**
     * Update the student user password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.different' => 'The new password must be different from your current password.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The new password must be at least 8 characters long.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('student.profile', ['tab' => 'security'])
            ->with('success', 'Your password has been changed successfully.');
    }
}
