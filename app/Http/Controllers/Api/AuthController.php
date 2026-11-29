<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Domains\RegisterUser\RegisterUser;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $registration)
    {
        // The role is assigned by the domain service, never taken from input.
        $user = $registration->storeuser($request->validated());

        $data['token'] = $user->createToken('auth_token')->plainTextToken;
        $data['name'] = $user->name;
        $data['email'] = $user->email;
        $data['user_type_id'] = $user->user_type_id;
        return response()->json([
            'status' => true,
            'message' => 'User registered successfully',
            'data' => $data
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $user = $request->user();
            $data['token'] = $user->createToken('auth_token')->plainTextToken;
            $data['name'] = $user->name;
            $data['email'] = $user->email;
            $data['user_type_id'] = $user->user_type_id;

            return response()->json([
                'status' => true,
                'message' => 'Login successful',
                'data' => $data
            ], 200);
        }

        return response()->json([
            'status' => false,
            'message' => 'Invalid credentials',
            'data' => null
        ], 401);
    }
}
