<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Customers\UpdateAccount;
use App\Domain\Customers\AccountIdentity;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserController extends Controller
{
    #[OA\Get(
        path: '/api/userAdmin',
        description: 'List users',
        summary: 'List users',
        security: [['Bearer' => []]],
        tags: ['Admin - Users'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminUserIndex'))]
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

    #[OA\Get(
        path: '/api/userAdmin/{id}',
        description: 'Get user',
        summary: 'Get user',
        security: [['Bearer' => []]],
        tags: ['Admin - Users'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminUserShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $user = User::with('roles')->findOrFail($id);

        return new UserResource($user);
    }

    #[OA\Post(
        path: '/api/userAdmin',
        description: 'Create user',
        summary: 'Create user',
        operationId: 'createAdminManagedUser',
        security: [['Bearer' => []]],
        tags: ['Admin - Users'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['f_name', 'l_name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'f_name', type: 'string', example: 'Moh'),
                    new OA\Property(property: 'l_name', type: 'string', example: 'Ali'),
                    new OA\Property(property: 'email', description: 'Trimmed and lowercased before checking uniqueness.', type: 'string', example: 'user@example.com'),
                    new OA\Property(property: 'phone', description: 'Optional valid Syrian local or international number with country code. Stored in E.164 and must be unique.', type: 'string', nullable: true, example: '+963944567890'),
                    new OA\Property(property: 'password', type: 'string', example: 'secret123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', example: 'secret123'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminUserStore'))]
    #[OA\Response(response: 422, description: 'Invalid fields or an email or phone already reserved by an account')]
    public function store(StoreUserRequest $request)
    {

        $validate = $request->validated();
        $user = AccountIdentity::write(fn () => User::create($validate));

        return response()->json(['massage' => 'تم انشاء مستخدم جديد بنجاح', 'id' => $user->id], 201);
    }

    #[OA\Put(
        path: '/api/userAdmin/{id}',
        description: 'Update user',
        summary: 'Update user',
        security: [['Bearer' => []]],
        tags: ['Admin - Users'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object', properties: [
                new OA\Property(property: 'f_name', type: 'string', maxLength: 50),
                new OA\Property(property: 'l_name', type: 'string', maxLength: 50),
                new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255),
                new OA\Property(property: 'phone', description: 'Optional. A valid Syrian local or international number, unique except for the target account.', type: 'string', example: '0944 123 456'),
                new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
                new OA\Property(property: 'current_password', description: 'Required only when changing your own password. The change invalidates the affected account’s tokens and sessions.', type: 'string', format: 'password'),
            ])
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminUserUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateUserRequest $request, int $id, UpdateAccount $account)
    {
        $user = User::findOrFail($id);
        $user = $account->update($user, $request->validated(), $request->user());

        return response()->json(['message' => 'تم تحديث المستخدم بنجاح', 'user' => $user], 200);
    }

    #[OA\Delete(
        path: '/api/userAdmin/{id}',
        description: 'Delete user',
        summary: 'Delete user',
        security: [['Bearer' => []]],
        tags: ['Admin - Users'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function delete(int $id)
    {

        $user = User::findOrFail($id);
        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return response()->json(['message' => 'The admin account cannot be deleted'], 200);
        }
        $user->delete();

        return response()->json(['message' => 'تم حذف المستخدم بنجاح'], 200);
    }
}
