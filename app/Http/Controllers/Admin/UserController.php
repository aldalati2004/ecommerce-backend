<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\Admin\UserResource ;
use App\Models\User;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserController extends Controller
{

    public function index()
    {
        $users = QueryBuilder::for(User::query())->with('roles')
            ->allowedFilters(
                AllowedFilter::partial('f_name'),
                AllowedFilter::partial('l_name'),
                AllowedFilter::partial('email'),
                AllowedFilter::partial('phone'),
                AllowedFilter::callback('role', function ($query, $value) {
                    $query->whereHas('roles', function ($query) use ($value) {
                        $query->where('name', $value);
                    });
                }),
                AllowedFilter::callback(
                    'search',
                    function ($query, $value) {
                        $query->where(function ($query) use ($value) {
                            $query->where('f_name', 'ILIKE', "%{$value}%")
                                ->orWhere('l_name', 'ILIKE', "%{$value}%")
                                ->orWhere('email', 'ILIKE', "%{$value}%")
                                ->orWhere('phone', 'ILIKE', "%{$value}%");
                        });
                    }
                ),
            )
            ->allowedSorts('f_name', 'l_name', 'email', 'created_at')
            ->paginate(25)->appends(request()->query());
        return UserResource::collection($users);
    }

    public function show(int $id){
        $user =User::with('roles')->findOrFail($id);
        return new UserResource($user);
    }
    public function store(StoreUserRequest $request)
    {

        $validate = $request->validated();
        $user = User::create($validate);
        return response()->json(['massage' => 'تم انشاء مستخدم جديد بنجاح'], 201);
    }

    public function update(UpdateUserRequest $request, int $id)
    {
        $user = User::findOrFail($id);
        $validate = $request->validated();
        $user->update($validate);
        return response()->json(['message' => 'تم تحديث المستخدم بنجاح', 'user' => $user], 200);
    }
    public function delete(int $id)
    {


        $user = User::findOrFail($id);
        if ($user->hasRole('admin')) {
            return response()->json(['message' => 'The admin account cannot be deleted'], 200);
        }
        $user->delete();
        return response()->json(['message' => 'تم حذف المستخدم بنجاح'], 200);
    }
}
