<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserManagementController extends Controller
{
    /**
     * Display a listing of users with search and role/status filtering.
     */
    public function index(Request $request): View
    {
        $role = $request->query('role', 'all');
        $status = $request->query('status', 'all');
        $search = trim($request->query('search', ''));

        $query = User::with([
            'studentProfile' => function ($q) {
                $q->withCount('applications');
            },
            'companyProfile' => function ($q) {
                $q->withCount(['internshipPosts', 'applications']);
            }
        ])
        ->whereIn('role', ['student', 'company']);

        if ($role !== 'all') {
            $query->where('role', $role);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('studentProfile', function ($sq) use ($search) {
                      $sq->where('student_id_number', 'like', "%{$search}%")
                         ->orWhere('major', 'like', "%{$search}%")
                         ->orWhere('department', 'like', "%{$search}%");
                  })
                  ->orWhereHas('companyProfile', function ($cq) use ($search) {
                      $cq->where('company_name', 'like', "%{$search}%")
                         ->orWhere('industry', 'like', "%{$search}%")
                         ->orWhere('location', 'like', "%{$search}%");
                  });
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        // Metric counts for quick badges
        $counts = [
            'total' => User::whereIn('role', ['student', 'company'])->count(),
            'students' => User::where('role', 'student')->count(),
            'companies' => User::where('role', 'company')->count(),
            'active' => User::whereIn('role', ['student', 'company'])->where('status', 'active')->count(),
        ];

        return view('Admin.users.index', compact('users', 'counts', 'role', 'status', 'search'));
    }

    /**
     * Show the form for creating a new user (redirects to modal create on index).
     */
    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('admin.users.index', [
            'role' => $request->query('role', 'all'),
        ]);
    }

    /**
     * Store a newly created user along with role-specific profile in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $role = $request->input('role');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:student,company'],
            'status' => ['required', 'in:active,inactive'],
        ];

        if ($role === 'student') {
            $rules += [
                'student_id_number' => ['nullable', 'string', 'max:50', Rule::unique('student_profiles', 'student_id_number')],
                'department' => ['nullable', 'string', 'max:255'],
                'major' => ['nullable', 'string', 'max:255'],
                'cohort_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
                'gpa' => ['nullable', 'numeric', 'between:0.00,4.00'],
                'phone' => ['nullable', 'string', 'max:50'],
                'skills' => ['nullable', 'string', 'max:1000'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ];
        } elseif ($role === 'company') {
            $rules += [
                'company_name' => ['required', 'string', 'max:255'],
                'industry' => ['nullable', 'string', 'max:255'],
                'website' => ['nullable', 'url', 'max:255'],
                'location' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string', 'max:500'],
                'contact_person' => ['nullable', 'string', 'max:255'],
                'contact_phone' => ['nullable', 'string', 'max:50'],
                'description' => ['nullable', 'string', 'max:3000'],
                'verification_status' => ['nullable', 'in:verified,pending,rejected'],
            ];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $role) {
            $userName = ($role === 'company' && !empty($validated['company_name'])) ? $validated['company_name'] : $validated['name'];
            $user = User::create([
                'name' => $userName,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $role,
                'status' => $validated['status'] ?? 'active',
            ]);

            if ($role === 'student') {
                $skillsArray = null;
                if (!empty($validated['skills'])) {
                    $skillsArray = array_values(array_filter(array_map('trim', explode(',', $validated['skills']))));
                }

                StudentProfile::create([
                    'user_id' => $user->id,
                    'student_id_number' => $validated['student_id_number'] ?? null,
                    'department' => $validated['department'] ?? null,
                    'major' => $validated['major'] ?? null,
                    'cohort_year' => $validated['cohort_year'] ?? null,
                    'gpa' => $validated['gpa'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'skills' => $skillsArray,
                    'bio' => $validated['bio'] ?? null,
                ]);
            } elseif ($role === 'company') {
                CompanyProfile::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'],
                    'industry' => $validated['industry'] ?? null,
                    'website' => $validated['website'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'contact_person' => $validated['contact_person'] ?? $validated['name'],
                    'contact_phone' => $validated['contact_phone'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'verification_status' => $validated['verification_status'] ?? 'verified',
                ]);
            }
        });

        return redirect()->route('admin.users.index', ['role' => $role])
            ->with('success', "New {$role} user '{$validated['name']}' has been created successfully.");
    }

    /**
     * Display the specified user (redirects to modal view on index).
     */
    public function show(User $user): RedirectResponse
    {
        return redirect()->route('admin.users.index');
    }

    /**
     * Show the form for editing the specified user (redirects to modal edit on index).
     */
    public function edit(User $user): RedirectResponse
    {
        return redirect()->route('admin.users.index');
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Administrator accounts cannot be modified from User Management.');
        }

        $role = $user->role;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'status' => ['required', 'in:active,inactive'],
        ];

        if ($role === 'student') {
            $rules += [
                'student_id_number' => ['nullable', 'string', 'max:50', Rule::unique('student_profiles', 'student_id_number')->ignore($user->studentProfile?->id)],
                'department' => ['nullable', 'string', 'max:255'],
                'major' => ['nullable', 'string', 'max:255'],
                'cohort_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
                'gpa' => ['nullable', 'numeric', 'between:0.00,4.00'],
                'phone' => ['nullable', 'string', 'max:50'],
                'skills' => ['nullable', 'string', 'max:1000'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ];
        } elseif ($role === 'company') {
            $rules += [
                'company_name' => ['required', 'string', 'max:255'],
                'industry' => ['nullable', 'string', 'max:255'],
                'website' => ['nullable', 'url', 'max:255'],
                'location' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string', 'max:500'],
                'contact_person' => ['nullable', 'string', 'max:255'],
                'contact_phone' => ['nullable', 'string', 'max:50'],
                'description' => ['nullable', 'string', 'max:3000'],
                'verification_status' => ['nullable', 'in:verified,pending,rejected'],
            ];
        }

        $validated = $request->validate($rules);

        $oldVerificationStatus = $user->companyProfile?->verification_status;

        DB::transaction(function () use ($user, $validated, $role) {
            $userPayload = [
                'name' => ($role === 'company' && !empty($validated['company_name'])) ? $validated['company_name'] : $validated['name'],
                'email' => $validated['email'],
                'status' => $validated['status'],
            ];

            $passwordChanged = !empty($validated['password']);
            if ($passwordChanged) {
                $userPayload['password'] = Hash::make($validated['password']);
            }

            $user->update($userPayload);

            // Revoke active API tokens immediately if account is deactivated or password was reset
            if ($validated['status'] !== 'active' || $passwordChanged) {
                $user->tokens()->delete();
            }

            if ($role === 'student') {
                $skillsArray = null;
                if (!empty($validated['skills'])) {
                    $skillsArray = array_values(array_filter(array_map('trim', explode(',', $validated['skills']))));
                }

                $user->studentProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'student_id_number' => $validated['student_id_number'] ?? null,
                        'department' => $validated['department'] ?? null,
                        'major' => $validated['major'] ?? null,
                        'cohort_year' => $validated['cohort_year'] ?? null,
                        'gpa' => $validated['gpa'] ?? null,
                        'phone' => $validated['phone'] ?? null,
                        'skills' => $skillsArray,
                        'bio' => $validated['bio'] ?? null,
                    ]
                );
            } elseif ($role === 'company') {
                $user->companyProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'company_name' => $validated['company_name'],
                        'industry' => $validated['industry'] ?? null,
                        'website' => $validated['website'] ?? null,
                        'location' => $validated['location'] ?? null,
                        'address' => $validated['address'] ?? null,
                        'contact_person' => $validated['contact_person'] ?? $validated['name'],
                        'contact_phone' => $validated['contact_phone'] ?? null,
                        'description' => $validated['description'] ?? null,
                        'verification_status' => $validated['verification_status'] ?? 'verified',
                    ]
                );
            }
        });

        // Notify company if verification status changed via Edit User modal
        if ($role === 'company' && !empty($validated['verification_status']) && $validated['verification_status'] !== $oldVerificationStatus) {
            $newVerification = $validated['verification_status'];
            [$notifTitle, $notifMessage, $notifIcon, $notifColor] = match ($newVerification) {
                'verified' => [
                    'Company Profile Verified',
                    'Your company profile has been verified! You can now publish job & internship vacancies.',
                    'fa-solid fa-circle-check',
                    'emerald',
                ],
                'rejected' => [
                    'Verification Rejected',
                    'Your company verification status was updated to rejected. Please contact administration for details.',
                    'fa-solid fa-circle-xmark',
                    'rose',
                ],
                default => [
                    'Verification Status Updated',
                    'Your company profile has been moved back to pending review.',
                    'fa-solid fa-clock',
                    'amber',
                ],
            };

            $user->notify(new \App\Notifications\AppNotification(
                title: $notifTitle,
                message: $notifMessage,
                actionUrl: route('company.profile'),
                icon: $notifIcon,
                color: $notifColor
            ));
        }

        return redirect()->route('admin.users.index', ['role' => $role])
            ->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Securely preview or download a student's private resume (Admin only).
     */
    public function downloadResume(Request $request, User $user): BinaryFileResponse
    {
        $path = $user->studentProfile?->resume_path;

        if (!$path) {
            abort(404, 'Resume not found.');
        }

        $fullPath = null;
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                $fullPath = Storage::disk($disk)->path($path);
                break;
            }
        }

        if (!$fullPath || !is_file($fullPath)) {
            abort(404, 'Resume file does not exist on disk.');
        }

        $filename = basename($fullPath);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($request->boolean('download') || !in_array($extension, ['pdf', 'png', 'jpg', 'jpeg', 'webp'], true)) {
            return response()->download($fullPath, $filename);
        }

        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addcslashes($filename, '"\\') . '"',
        ]);
    }

    /**
     * Quick toggle user status between active and inactive.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === Auth::id() || $user->isAdmin()) {
            return back()->with('error', 'Administrator account status cannot be changed here.');
        }

        $newStatus = $user->isActive() ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        if ($newStatus !== 'active') {
            $user->tokens()->delete();
        }

        return back()->with('success', "User '{$user->name}' is now {$newStatus}.");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own administrator account.');
        }

        if ($user->isAdmin()) {
            return back()->with('error', 'Administrator accounts cannot be deleted.');
        }

        $userName = $user->name;
        $userRole = $user->role;

        DB::transaction(function () use ($user) {
            // Revoke all Sanctum API tokens
            $user->tokens()->delete();

            if ($user->studentProfile) {
                $user->studentProfile->delete();
            }
            if ($user->companyProfile) {
                // Close any live approved job posts before removing the company
                $user->companyProfile->internshipPosts()
                    ->where('status', 'approved')
                    ->update(['status' => 'closed']);

                $user->companyProfile->delete();
            }
            $user->delete();
        });

        return redirect()->route('admin.users.index')
            ->with('success', "The {$userRole} account '{$userName}' has been deleted successfully.");
    }
}
