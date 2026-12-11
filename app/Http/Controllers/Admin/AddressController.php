<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Adderss\StoreAddressRequest;
use App\Http\Requests\Adderss\UpdateAddressRequest;
use App\Models\Address;
use App\Models\User;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AddressController extends Controller
{
    #[OA\Get(
        path: '/api/shAddressAdmin',
        description: 'List all addresses',
        summary: 'List all addresses',
        security: [['Bearer' => []]],
        tags: ['Admin - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminAddressIndex'))]
    public function index()
    {
        $address = QueryBuilder::for(Address::class)
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                AllowedFilter::exact('city'),
                AllowedFilter::exact('country'),
                'address_line',
                AllowedFilter::exact('postal_code'),

                AllowedFilter::callback(
                    'search',
                    function ($query, $value) {
                        $query->where(function ($query) use ($value) {
                            $query->Where('city', 'ILIKE', "%{$value}%")
                                ->orWhere('country', 'ILIKE', "%{$value}%")
                                ->orWhere('postal_code', 'ILIKE', "%{$value}%")
                                ->orWhere('address_line', 'ILIKE', "%{$value}%")
                                ->orWhereHas('user', function ($userQuery) use ($value) {
                                    $userQuery->whereLike('f_name', "%{$value}%")
                                        ->orWhereLike('l_name', "%{$value}%")
                                        ->orWhereLike('email', "%{$value}%");
                                });
                        });
                    }
                ),

            )
            ->allowedSorts(
                'created_at',
                'city',
                'country',
                'postal_code',
                'user_id'
            )->defaultSort('-created_at')
            ->with('user')
            ->paginate(10)
            ->appends(request()->query());

        return response()->json($address, 200);
    }

    #[OA\Get(
        path: '/api/{id}/shAddressAdmin',
        description: 'Get address',
        summary: 'Get address',
        security: [['Bearer' => []]],
        tags: ['Admin - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminAddressShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $address = Address::with('user')->findOrFail($id);

        return response()->json($address, 200);
    }

    #[OA\Post(
        path: '/api/storeAddressAdmin/{id}/address',
        description: 'Create address for user',
        summary: 'Create address for user',
        security: [['Bearer' => []]],
        tags: ['Admin - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['address_line', 'city', 'country', 'postal_code'],
                properties: [
                    new OA\Property(property: 'address_line', type: 'string', example: 'Main St 1'),
                    new OA\Property(property: 'city', type: 'string', example: 'Damascus'),
                    new OA\Property(property: 'country', type: 'string', example: 'Syria'),
                    new OA\Property(property: 'postal_code', type: 'string', example: '0000'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreAddressRequest $request, int $id)
    {
        $user = User::findOrFail($id);
        $validated = $request->validated();
        $user->address()->create($validated);

        return response()->json(['message' => 'The address create successfully'], 201);
    }

    #[OA\Put(
        path: '/api/updateAdressByAdmin/{id}/admin',
        description: 'Update address',
        summary: 'Update address',
        security: [['Bearer' => []]],
        tags: ['Admin - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminAddressUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateAddressRequest $request, int $id)
    {
        $address = Address::findOrFail($id);
        $validated = $request->validated();
        $address->update($validated);

        return response()->json(['message' => 'update has been successfully', 'address' => $address], 200);
    }

    #[OA\Delete(
        path: '/api/delAdressByAdmin/{id}/admin',
        description: 'Delete address',
        summary: 'Delete address',
        security: [['Bearer' => []]],
        tags: ['Admin - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function delete(int $id)
    {
        $address = Address::findOrFail($id);
        $address->delete();

        return response()->json(['message' => 'address delete successfully'], 200);
    }
}
