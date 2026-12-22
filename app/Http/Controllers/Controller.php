<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

abstract class Controller
{
    /**
     * Validate and update the authenticated user's password, supporting Google-only accounts without a password.
     */
    protected function updateAccountPassword(Request $request): void
    {
        $hasPassword = $request->user()->hasPassword();

        $rules = [
            'password' => $hasPassword
                ? ['required', 'string', 'min:8', 'confirmed', 'different:current_password']
                : ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($hasPassword) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validate($rules, [
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.different' => 'The new password must be different from your current password.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The new password must be at least 8 characters long.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);
    }
}
