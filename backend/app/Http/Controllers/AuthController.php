<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $adminEmails = config('cms.admin_emails', []);

        if (! in_array($request->email, $adminEmails)) {
            throw ValidationException::withMessages([
                'email' => ['Access denied. This email is not authorised.'],
            ]);
        }

        $user = User::where('email', $request->email)->first();

        // Self-registration: the first sign-in with an ADMIN_EMAILS address creates the
        // account with the password typed. The address is not verified, so whoever signs
        // in first owns it; `php artisan admin:set-password` resets a claimed account.
        if (! $user) {
            if (mb_strlen($request->password) < 12) {
                throw ValidationException::withMessages([
                    'password' => ['Choose a password of at least 12 characters to create your account.'],
                ]);
            }

            $user = User::create([
                'name'     => explode('@', $request->email)[0],
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);
        } elseif (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('api-token')->accessToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Password changed successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'id'    => $request->user()->id,
            'name'  => $request->user()->name,
            'email' => $request->user()->email,
        ]);
    }
}