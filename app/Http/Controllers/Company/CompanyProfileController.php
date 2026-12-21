<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    /**
     * Display the company profile edit form.
     */
    public function profile(): View
    {
        $user = Auth::user();
        $company = $user->companyProfile;
        $activePostsCount = $company
            ? $company->internshipPosts()->active()->count()
            : 0;

        return view('company.profile', compact('user', 'company', 'activePostsCount'));
    }

    /**
     * Update the company profile information.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $company = $user->companyProfile;

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'industry' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ]);

        $updateData = [
            'company_name' => $validated['company_name'],
            'industry' => $validated['industry'] ?? null,
            'location' => $validated['location'] ?? null,
            'contact_person' => $validated['contact_person'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'website' => $validated['website'] ?? null,
            'address' => $validated['address'] ?? null,
            'description' => $validated['description'] ?? null,
        ];

        // Process logo upload
        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                if (Storage::disk('public')->exists($company->logo_path)) {
                    Storage::disk('public')->delete($company->logo_path);
                }
                $oldPublicFile = public_path('storage/' . $company->logo_path);
                if (file_exists($oldPublicFile)) {
                    @unlink($oldPublicFile);
                }
            }
            $updateData['logo_path'] = $request->file('logo')->store('company-logos', 'public');

            // Mirror to public/storage for instant static web server compatibility
            try {
                $targetDir = public_path('storage/company-logos');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0755, true);
                }
                @copy(storage_path('app/public/' . $updateData['logo_path']), public_path('storage/' . $updateData['logo_path']));
            } catch (\Throwable $e) {
                // Ignore mirror failure; fallback route in web.php handles it
            }
        }

        // Process cover banner removal or upload
        if ($request->boolean('delete_cover') && $company->cover_path) {
            if (Storage::disk('public')->exists($company->cover_path)) {
                Storage::disk('public')->delete($company->cover_path);
            }
            $oldCoverPublic = public_path('storage/' . $company->cover_path);
            if (file_exists($oldCoverPublic)) {
                @unlink($oldCoverPublic);
            }
            $updateData['cover_path'] = null;
        } elseif ($request->hasFile('cover')) {
            if ($company->cover_path) {
                if (Storage::disk('public')->exists($company->cover_path)) {
                    Storage::disk('public')->delete($company->cover_path);
                }
                $oldCoverPublic = public_path('storage/' . $company->cover_path);
                if (file_exists($oldCoverPublic)) {
                    @unlink($oldCoverPublic);
                }
            }
            $updateData['cover_path'] = $request->file('cover')->store('company-covers', 'public');

            try {
                $targetDir = public_path('storage/company-covers');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0755, true);
                }
                @copy(storage_path('app/public/' . $updateData['cover_path']), public_path('storage/' . $updateData['cover_path']));
            } catch (\Throwable $e) {
                // Ignore mirror failure; fallback route in web.php handles it
            }
        }

        $company->update($updateData);

        // Keep User account name & login email in sync
        $userUpdates = [
            'name' => $validated['company_name'],
        ];
        if (!empty($validated['email'])) {
            $userUpdates['email'] = strtolower(trim($validated['email']));
        }
        $user->update($userUpdates);

        return back()->with('success', 'Company profile updated successfully.');
    }

    /**
     * Update the company user password.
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

        return redirect()->route('company.profile', ['tab' => 'security'])
            ->with('success', 'Your password has been changed successfully.');
    }
}
