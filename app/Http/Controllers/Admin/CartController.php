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
        description: 'List all carts',
        summary: 'List all carts',
        security: [['Bearer' => []]],
        tags: ['Admin - Carts'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success')]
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

    public function show(int $id)
    {
        $cart = Cart::with(['user', 'cartitems'])->findOrFail($id);

        return response()->json($cart, 200);
    }
}
