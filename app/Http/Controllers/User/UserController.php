<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateUserRequest;
use Illuminate\Http\Request;

class UserController extends Controller
{
     public function show(Request $request)
    {

        $user = $request->user();
        return response()->json($user, 200);
    }

    public function update(UpdateUserRequest $request)
    {
        $user = $request->user();
        $validate = $request->validated();
        $user->update($validate);
        return response()->json(['message' => 'تم تحديث المستخدم بنجاح', 'user' => $user], 200);
    }
    public function destroy(Request $request)
    {
        $user = $request->user();
        $user->delete();
        return response()->json(['message' => 'تم حذف المستخدم بنجاح'], 200);
    }
}
