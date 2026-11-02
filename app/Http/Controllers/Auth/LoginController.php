<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function login(LoginRequest $request)
    {
        $validate = $request->validated();
        $user = User::where('email', $request->email)->first();
        if (!$user || !Hash::check($validate['password'], $user->password)) {
            return response()->json(['message' => 'E-mail or password is incorrect '], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json(['message' => 'Login successful', 'Token' => $token], 200);
    }
}
