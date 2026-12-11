<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\CartResources as AdminCartRes;
use App\Models\Cart;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CartController extends Controller
{
    #[OA\Get(
        path: '/api/CartAdmin',
        description: 'List carts in the selected store and branch. Requires view carts permission.',
        summary: 'List all carts',
        security: [['Bearer' => []]],
        tags: ['Admin - Carts'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(ref: '#/components/parameters/store')]
    #[OA\Parameter(ref: '#/components/parameters/branch')]
    #[OA\Parameter(name: 'filter[user_id]', in: 'query', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'filter[search]', in: 'query', description: 'Search customer names and email.', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'sort', in: 'query', description: 'Sort by created_at or updated_at. Prefix a field with - for descending order.', schema: new OA\Schema(type: 'string'))]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminCartIndex'))]
    #[OA\Response(response: 401, description: 'Authentication required')]
    #[OA\Response(response: 403, description: 'Missing permission or outside assigned scope')]
    public function index()
    {
        $cart = QueryBuilder::for(Cart::class)->with(['user', 'cartitems'])
            ->allowedFilters(
                AllowedFilter::exact('user_id'),
                AllowedFilter::callback('search', function ($query, $value) {
                    $query->whereHas('user', function ($userQuery) use ($value) {
                        $userQuery->where('f_name', 'ILIKE', "%{$value}%")
                            ->orWhere('l_name', 'ILIKE', "%{$value}%")
                            ->orWhere('email', 'ILIKE', "%{$value}%");
                    });
                }),
            )
            ->allowedSorts('created_at', 'updated_at')
            ->defaultSort('-created_at')
            ->paginate(10)
            ->appends(request()->query());

        return AdminCartRes::collection($cart);
    }

    #[OA\Get(
        path: '/api/CartAdmin/{id}',
        description: 'Requires view carts permission. The cart must belong to the selected store and branch.',
        summary: 'Get an administrative cart',
        operationId: 'showAdminCart',
        security: [['Bearer' => []]],
        tags: ['Admin - Carts'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/store')]
    #[OA\Parameter(ref: '#/components/parameters/branch')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Cart details', content: new OA\JsonContent(
        required: ['data'],
        properties: [new OA\Property(property: 'data', ref: '#/components/schemas/AdminCart')],
    ))]
    #[OA\Response(response: 401, description: 'Authentication required')]
    #[OA\Response(response: 403, description: 'Missing permission or outside assigned scope')]
    #[OA\Response(response: 404, description: 'Cart absent from the selected branch or store')]
    public function show(int $id): AdminCartRes
    {
        $cart = Cart::with(['user', 'cartitems.productVariants.product', 'cartitems.productVariants.inventory'])->findOrFail($id);

        return new AdminCartRes($cart);
    }
}
