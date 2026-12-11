<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SaleOrders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class BestsellerController extends Controller
{
    #[OA\Get(
        path: '/api/bestseller',
        description: 'Best selling products',
        summary: 'Best selling products',
        tags: ['Public - Products'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', example: 10))]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicBestsellerBestseller'))]
    public function bestseller(Request $request)
    {
        $limit = min(max($request->integer('limit', 10), 1), 100);

        /** @var SaleOrders */
        $saleoderitem = SaleOrders::join(
            'sale_order_items',
            'sale_orders.id',
            '=',
            'sale_order_items.sale_order_id'
        )
            ->whereColumn('sale_order_items.store_id', 'sale_orders.store_id')
            ->select(
                'sale_order_items.product_variant_id',
                DB::raw('SUM(quantity) as total_quantity')
            )
            ->groupBy('sale_order_items.product_variant_id')
            ->orderByDesc('total_quantity')
            ->paginate($limit);

        return response()->json(['best seller' => $saleoderitem], 200);
    }
}
