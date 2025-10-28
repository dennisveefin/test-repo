<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Display the user edit form
     */
    public function edit(int $id)
    {
        // Fetch the user from the database
        $user = \App\Models\User::findOrFail($id);

        // Add a default role if it doesn't exist
        if (!isset($user->role)) {
            $user->role = 'user';
        }

        // Add a default bio if it doesn't exist
        if (!isset($user->bio)) {
            $user->bio = 'No bio available.';
        }

        return view('user-edit', compact('user'));
    }

    /**
     * Update the user profile
     *
     * The ValidateReadonlyFields middleware automatically validates
     * readonly fields before this method is called
     */
    public function update(Request $request, int $id)
    {
        // Validate editable fields only
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        // At this point, readonly fields have already been validated by middleware
        // You can safely trust that user_id, email, role, and created_at
        // have not been tampered with

        // Update the user in the database
        $user = \App\Models\User::findOrFail($id);
        $user->update($validated);

        return redirect()
            ->route('user.edit', $id)
            ->with('success', 'Profile updated successfully! All readonly fields were validated and protected.');
    }

    /**
     * Example: API endpoint with readonly validation
     */
    public function apiUpdate(Request $request, int $id)
    {
        // The middleware handles validation for API requests too
        // It will return JSON errors if validation fails

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'bio' => 'nullable|string|max:1000',
        ]);

        // Process the update
        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $validated,
        ]);
    }

    /**
     * Example: Demonstrating manual validation using the service
     */
    public function manualValidation(Request $request)
    {
        // If you want to manually validate in a controller instead of using middleware
        $validator = app(\App\Services\ReadonlyFieldValidator::class);

        $token = $request->input('_readonly_token');
        $result = $validator->validate($token, $request->all());

        if (!$result['valid']) {
            return redirect()
                ->back()
                ->withErrors($result['errors'])
                ->with('error', 'Readonly field validation failed');
        }

        // Continue with normal processing
        return redirect()->back()->with('success', 'Validation passed');
    }

    /**
     * Example: Using hash-based validation (alternative stateless approach)
     */
    public function hashBasedExample(Request $request)
    {
        $validator = app(\App\Services\ReadonlyFieldValidator::class);

        // On form load, generate hash
        $readonlyFields = [
            'user_id' => 123,
            'email' => 'test@example.com',
        ];
        $hash = $validator->generateHash($readonlyFields);

        // Store hash in form as hidden field
        // On submission, verify hash
        $submittedHash = $request->input('_readonly_hash');
        $submittedFields = $request->only(array_keys($readonlyFields));

        if (!$validator->verifyHash($submittedFields, $submittedHash)) {
            return redirect()->back()->withErrors(['security' => 'Readonly fields tampered']);
        }

        return redirect()->back()->with('success', 'Hash validation passed');
    }
}
