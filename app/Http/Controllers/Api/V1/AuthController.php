<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CompanyRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @group Authentication
 */
class AuthController extends Controller
{
    /**
     * Register
     *
     * Create a user and their company (as owner), returning a Sanctum API token.
     *
     * @unauthenticated
     */
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => Str::slug($data['company_name']).'-'.Str::random(6),
            ]);

            $company->users()->attach($user->id, ['role' => CompanyRole::Owner->value]);

            return $user;
        });

        $token = $user->createToken($data['name'])->plainTextToken;

        return response()->json([
            'user' => new UserResource($user->load('companies')),
            'token' => $token,
        ], 201);
    }

    /**
     * Login
     *
     * Exchange credentials for a Sanctum API token.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request)
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken($data['device_name'] ?? 'api-token')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user->load('companies')),
            'token' => $token,
        ]);
    }

    /**
     * Logout
     *
     * Revoke the current API token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * Current user
     *
     * Return the authenticated user and their companies.
     */
    public function me(Request $request)
    {
        return new UserResource($request->user()->load('companies'));
    }
}
