<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Adderss\StoreAddressRequest;
use App\Http\Requests\Adderss\UpdateAddressRequest;
use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use OpenApi\Attributes as OA;

class AddressController extends Controller
{
    #[OA\Get(
        path: '/api/addressuser',
        description: 'List my addresses',
        summary: 'List my addresses',
        security: [['Bearer' => []]],
        tags: ['User - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/authorization')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserAddressShowAdByUser'))]
    public function showAdByUser()
    {

        $address = Address::where('user_id', Auth::id())->get();

        return response()->json(['address' => $address], 200);
    }

    #[OA\Post(
        path: '/api/addressuser',
        description: 'Add address',
        summary: 'Add address',
        security: [['Bearer' => []]],
        tags: ['User - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/authorization')]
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
    public function storeByUser(StoreAddressRequest $request)
    {

        $validated = $request->validated();
        /** @var User $user */
        $user = Auth::user();
        $user->address()->create($validated);

        return response()->json(['message' => 'The address create successfully'], 201);
    }

    #[OA\Put(
        path: '/api/addressuser/{id}',
        description: 'Update address',
        summary: 'Update address',
        security: [['Bearer' => []]],
        tags: ['User - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/authorization')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'address_line', type: 'string', example: 'Main St 1'),
                    new OA\Property(property: 'city', type: 'string', example: 'Damascus'),
                    new OA\Property(property: 'country', type: 'string', example: 'Syria'),
                    new OA\Property(property: 'postal_code', type: 'string', example: '0000'),
                ]
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedUserAddressUpdateADbyuser'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function updateADbyuser(UpdateAddressRequest $request, int $id)
    {

        $validated = $request->validated();
        $address = Address::where('user_id', Auth::id())->findOrFail($id);
        $address->update($validated);

        return response()->json(['message' => 'update has been successfully', 'address' => $address], 200);
    }

    #[OA\Delete(
        path: '/api/addressuser/{id}',
        description: 'Delete address',
        summary: 'Delete address',
        security: [['Bearer' => []]],
        tags: ['User - Addresses'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/authorization')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function deleteByUser(int $id)
    {
        $address = Address::where('user_id', Auth::id())->findOrFail($id);
        $address->delete();

        return response()->json(['message' => 'delete successfully'], 200);
    }
}
