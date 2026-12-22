<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CompanyVerificationController;
use App\Http\Controllers\Admin\PostApprovalController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Company\ApplicantReviewController;
use App\Http\Controllers\Company\CompanyDashboardController;
use App\Http\Controllers\Company\CompanyProfileController;
use App\Http\Controllers\Company\InternshipPostController;
use App\Http\Controllers\Company\InterviewManagementController;
use App\Http\Controllers\Company\MessageController as CompanyMessageController;
use App\Http\Controllers\Student\BookmarkController;
use App\Http\Controllers\Student\CompanyPublicController;
use App\Http\Controllers\Student\InternshipBrowseController;
use App\Http\Controllers\Student\MessageController as StudentMessageController;
use App\Http\Controllers\Student\StudentDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    if (Auth::check()) {
        return match (Auth::user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'company' => redirect()->route('company.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default => redirect()->route('login'),
        };
    }
    return redirect()->route('login');
});

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/auth/google/complete', [AuthController::class, 'showGoogleComplete'])->name('auth.google.complete');
Route::post('/auth/google/complete', [AuthController::class, 'completeGoogleRegistration'])->name('auth.google.complete.submit');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// In-App Notifications (All authenticated users)
Route::middleware('auth')->prefix('notifications')->as('notifications.')->group(function () {
    Route::get('/{id}/read', [NotificationController::class, 'read'])->name('read');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('markAllRead');
    Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
    Route::delete('/', [NotificationController::class, 'clearAll'])->name('clearAll');
});

// ==========================================
// STUDENT PORTAL ROUTES
// ==========================================
Route::prefix('student')->as('student.')->middleware(['auth', 'role:student'])->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [StudentDashboardController::class, 'profile'])->name('profile');
    Route::post('/profile', [StudentDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [StudentDashboardController::class, 'updatePassword'])->name('password.update');

    // Job browsing & applications
    Route::get('/posts', [InternshipBrowseController::class, 'index'])->name('posts.index');
    Route::get('/posts/{post}', [InternshipBrowseController::class, 'show'])->name('posts.show');
    Route::post('/posts/{post}/apply', [InternshipBrowseController::class, 'apply'])->name('posts.apply');
    Route::get('/applications', [InternshipBrowseController::class, 'applications'])->name('applications.index');
    Route::post('/applications/{application}/withdraw', [InternshipBrowseController::class, 'withdraw'])->name('applications.withdraw');
    Route::post('/applications/{application}/offer/accept', [InternshipBrowseController::class, 'acceptOffer'])->name('applications.offer.accept');
    Route::post('/applications/{application}/offer/decline', [InternshipBrowseController::class, 'declineOffer'])->name('applications.offer.decline');

    // Company Public Profile (Feature 1.6)
    Route::get('/companies/{company}', [CompanyPublicController::class, 'show'])->name('companies.show');

    // Bookmarks (Saved Jobs)
    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/posts/{post}/bookmark', [BookmarkController::class, 'toggle'])->name('posts.bookmark');

    // Direct messaging
    Route::get('/messages', [StudentMessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/{conversation}', [StudentMessageController::class, 'store'])->name('messages.store');
    Route::get('/messages/start/{application}', [StudentMessageController::class, 'startFromApplication'])->name('messages.start');

    // Resume preview / download / delete
    Route::get('/resume/preview', [StudentDashboardController::class, 'previewResume'])->name('resume.preview');
    Route::delete('/resume', [StudentDashboardController::class, 'deleteResume'])->name('resume.delete');

    // Interviews (Feature 2.4 - Confirm / Reschedule)
    Route::post('/interviews/{interview}/confirm', [\App\Http\Controllers\Student\InterviewResponseController::class, 'confirm'])->name('interviews.confirm');
    Route::post('/interviews/{interview}/reschedule', [\App\Http\Controllers\Student\InterviewResponseController::class, 'reschedule'])->name('interviews.reschedule');
    Route::post('/applications/{application}/interview/confirm', [\App\Http\Controllers\Student\InterviewResponseController::class, 'confirmApplication'])->name('applications.interview.confirm');
    Route::post('/applications/{application}/interview/reschedule', [\App\Http\Controllers\Student\InterviewResponseController::class, 'rescheduleApplication'])->name('applications.interview.reschedule');
});

// ==========================================
// COMPANY PORTAL ROUTES
// ==========================================
Route::prefix('company')->as('company.')->middleware(['auth', 'role:company'])->group(function () {
    Route::get('/dashboard', [CompanyDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [CompanyProfileController::class, 'profile'])->name('profile');
    Route::post('/profile', [CompanyProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [CompanyProfileController::class, 'updatePassword'])->name('password.update');

    // Manage internship posts
    Route::post('/posts/{post}/duplicate', [InternshipPostController::class, 'duplicate'])->name('posts.duplicate');
    Route::post('/posts/{post}/submit', [InternshipPostController::class, 'submitForApproval'])->name('posts.submit');
    Route::post('/posts/{post}/toggle-close', [InternshipPostController::class, 'toggleClose'])->name('posts.toggle-close');
    Route::resource('posts', InternshipPostController::class)->except(['show']);

    // Review applicants
    Route::get('/applicants', [ApplicantReviewController::class, 'index'])->name('applicants.index');
    Route::patch('/applicants/bulk-status', [ApplicantReviewController::class, 'bulkUpdateStatus'])->name('applicants.bulk-status');
    Route::match(['put', 'patch'], '/applicants/{application}', [ApplicantReviewController::class, 'updateStatus'])->name('applicants.update');
    Route::patch('/applicants/{application}/status', [ApplicantReviewController::class, 'updateStatus'])->name('applicants.status.patch');
    Route::post('/applicants/{application}/interview', [ApplicantReviewController::class, 'scheduleInterview'])->name('applicants.interview.store');
    Route::get('/applicants/{application}/resume', [ApplicantReviewController::class, 'resume'])->name('applicants.resume');
    Route::get('/students/{student}', [ApplicantReviewController::class, 'showStudentProfile'])->name('students.show');

    // Interview Management
    Route::get('/interviews', [InterviewManagementController::class, 'index'])->name('interviews.index');
    Route::post('/interviews', [InterviewManagementController::class, 'store'])->name('interviews.store');
    Route::put('/interviews/{interview}', [InterviewManagementController::class, 'update'])->name('interviews.update');
    Route::patch('/interviews/{interview}/status', [InterviewManagementController::class, 'updateStatus'])->name('interviews.status');

    // Direct messaging
    Route::get('/messages', [CompanyMessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/{conversation}', [CompanyMessageController::class, 'store'])->name('messages.store');
    Route::get('/messages/start/{application}', [CompanyMessageController::class, 'startFromApplication'])->name('messages.start');

    // Hiring Reports (CSV & Print)
    Route::get('/reports', [\App\Http\Controllers\Company\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-csv', [\App\Http\Controllers\Company\ReportController::class, 'exportCsv'])->name('reports.exportCsv');
    Route::get('/reports/print', [\App\Http\Controllers\Company\ReportController::class, 'print'])->name('reports.print');
});

// ==========================================
// ADMIN PORTAL ROUTES
// ==========================================
Route::prefix('admin')->as('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Company verification queue
    Route::get('/companies', [CompanyVerificationController::class, 'index'])->name('companies.index');
    Route::put('/companies/{company}', [CompanyVerificationController::class, 'update'])->name('companies.update');

    // Job post moderation queue
    Route::get('/approvals', [PostApprovalController::class, 'index'])->name('approvals.index');
    Route::put('/approvals/{post}', [PostApprovalController::class, 'update'])->name('approvals.update');

    // User Management (CRUD for Students & Companies)
    Route::get('users/{user}/resume', [UserManagementController::class, 'downloadResume'])->name('users.resume');
    Route::patch('users/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::resource('users', UserManagementController::class);

    // Placement & Outcome Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.exportCsv');
    Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');

    // Job Posts Reports
    Route::get('/reports/jobs', [ReportController::class, 'jobs'])->name('reports.jobs');
    Route::get('/reports/jobs/export-csv', [ReportController::class, 'exportJobsCsv'])->name('reports.jobs.exportCsv');
    Route::get('/reports/jobs/print', [ReportController::class, 'printJobs'])->name('reports.jobs.print');

    // Users Reports
    Route::get('/reports/users', [ReportController::class, 'users'])->name('reports.users');
    Route::get('/reports/users/export-csv', [ReportController::class, 'exportUsersCsv'])->name('reports.users.exportCsv');
    Route::get('/reports/users/print', [ReportController::class, 'printUsers'])->name('reports.users.print');

    // System Backups & Recovery
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/backups/download', [BackupController::class, 'download'])->name('backups.download');
    Route::post('/backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
    Route::post('/backups/cleanup', [BackupController::class, 'cleanup'])->name('backups.cleanup');
    Route::delete('/backups', [BackupController::class, 'destroy'])->name('backups.destroy');

    // Admin Profile & Avatar Management
    Route::get('/profile', [AdminProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [AdminProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
});

// Public storage route fallback (ensures public assets like logos work safely without symlinks)
Route::get('/storage/{path}', function (\Illuminate\Http\Request $request, string $path) {
    $publicDir = realpath(storage_path('app/public'));
    $targetPath = storage_path('app/public/' . str_replace('/', DIRECTORY_SEPARATOR, $path));
    $fullPath = realpath($targetPath);

    // Security: Prevent path traversal - file must be located strictly within storage/app/public
    if (!$publicDir || !$fullPath || !str_starts_with($fullPath, $publicDir) || !is_file($fullPath)) {
        abort(404, 'File not found.');
    }

    // Security: Confidential student resumes must NEVER be accessible via this public route
    $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', substr($fullPath, strlen($publicDir)));
    if (str_starts_with(ltrim($relativePath, '/'), 'resumes/')) {
        abort(403, 'Unauthorized. Student resumes are private and can only be accessed through authenticated portal routes.');
    }

    $filename = basename($fullPath);
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    // If requested as download or non-previewable format (e.g. docx), download with exact original filename
    if ($request->has('download') || !in_array($extension, ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'svg'])) {
        return response()->download($fullPath, $filename, [
            'Content-Disposition' => 'attachment; filename="' . addcslashes($filename, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
        ]);
    }

    $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Content-Disposition' => 'inline; filename="' . addcslashes($filename, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename),
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*');
