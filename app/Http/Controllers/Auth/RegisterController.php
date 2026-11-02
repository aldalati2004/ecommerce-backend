<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();
        unset($validated['role']);
        try {
            $user = User::create($validated);
            $user->assignRole('user');
            return response()->json(['message' => 'تم إنشاء الحساب بنجاح'], 201);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'حدث خطأ أثناء إنشاء الحساب',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
