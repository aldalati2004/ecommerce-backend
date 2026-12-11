<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Public\ProductVariantResource;
use App\Models\productVariant;
use App\Support\StoreContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class productVariantsController extends Controller
{
    #[OA\Get(
        path: '/api/publicproductVariants',
        description: 'List product variants. Send X-Currency header to get prices converted to that currency (price_money field).',
        summary: 'List product variants',
        tags: ['Public - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/X-Currency')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'in_stock', in: 'query', required: false, description: 'Only variants with positive inventory in the selected store and branch.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Parameter(name: 'has_inventory', in: 'query', required: false, description: 'Only variants with a branch inventory record, including zero stock.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Parameter(name: 'include_images', in: 'query', required: false, description: 'Include the product gallery in each result.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Parameter(name: 'group_by_product', in: 'query', description: 'Paginate one available representative variant per matching product.', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Parameter(name: 'product_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'filter[category_id]', in: 'query', required: false, description: 'Filter variants by their product category.', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string'), description: 'Search by sku or product name')]
    #[OA\Parameter(name: 'price_min', in: 'query', required: false, schema: new OA\Schema(type: 'number'), description: 'Min price in USD (base currency)')]
    #[OA\Parameter(name: 'price_max', in: 'query', required: false, schema: new OA\Schema(type: 'number'), description: 'Max price in USD (base currency)')]
    #[OA\Response(response: 200, description: 'Return paginated product variants', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductVariantsIndex'))]
    public function index(Request $request)
    {
        $inStock = $request->boolean('in_stock');
        $variant = QueryBuilder::for(productVariant::query())
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->when($inStock || $request->boolean('has_inventory'), fn ($query) => $query->whereHas(
                'inventory', fn ($inventory) => $inventory->when($inStock, fn ($stock) => $stock->where('quantity', '>', 0))
            ))

            ->allowedFilters(
                AllowedFilter::exact('product_id'),
                AllowedFilter::exact('category_id', 'product.category_id'),
                AllowedFilter::exact('price'),

                AllowedFilter::callback('search', function ($query, $value) {
                    $pattern = '%'.implode(',', (array) $value).'%';
                    $query->where(function ($query) use ($pattern) {
                        $query->whereLike('sku', $pattern)
                            ->orWhereHas('product', function ($productQuery) use ($pattern) {
                                $productQuery->whereLike('name', $pattern);
                            });
                    });
                }),

                AllowedFilter::callback('price_min', function ($query, $value) {
                    $query->where('price', '>=', $value);
                }),

                AllowedFilter::callback('price_max', function ($query, $value) {
                    $query->where('price', '<=', $value);
                }),
            )
            ->allowedSorts('id', 'product_id', 'price');
        if ($request->boolean('group_by_product')) {
            $eligible = $variant->getEloquentBuilder()->clone()->reorder()->select('product_variants.id')
                ->selectRaw('ROW_NUMBER() OVER (PARTITION BY product_variants.product_id ORDER BY EXISTS (
                    SELECT 1 FROM inventories WHERE inventories.product_variant_id = product_variants.id
                    AND inventories.branch_id = ? AND inventories.store_id = product_variants.store_id AND inventories.quantity > 0
                ) DESC, product_variants.price, product_variants.id) AS catalog_rank', [StoreContext::branch()?->id]);
            $variant->whereIn('product_variants.id', DB::query()->fromSub($eligible->toBase(), 'catalog_variants')
                ->select('id')->where('catalog_rank', 1));
        }
        $variant = $variant->with([
            'product' => fn ($product) => $product->withCount('productVariants')->with('productImages'),
            'inventory',
        ])->when($request->boolean('include_images'), fn ($query) => $query->with('VariantSpecifications.specification'))
            ->paginate(10)->appends($request->query());

        return ProductVariantResource::collection($variant);
    }

    #[OA\Get(
        path: '/api/publicproductVariants/{productId}/variant/{variantId}',
        description: 'Get a single product variant. Prices are converted when X-Currency header is sent.',
        summary: 'Get one product variant',
        tags: ['Public - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/X-Currency')]
    #[OA\Parameter(name: 'productId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'variantId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Return product variant', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductVariantsViewoneversionproduct'))]
    #[OA\Response(response: 404, description: 'Variant not found')]
    public function viewoneversionproduct(int $productId, int $variantId)
    {
        $variant = productVariant::where('product_id', $productId)
            ->where('id', $variantId)
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })->with(['inventory'])
            ->firstOrFail();

        return new ProductVariantResource($variant);
    }

    #[OA\Get(
        path: '/api/publicproductVariants/{productId}',
        description: 'Return the first variant of the selected product.',
        summary: 'Get the first variant of a product',
        operationId: '27bb23e42f7a168830cb1ff2eaa10ced',
        tags: ['Public - Product Variants'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'productId', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedPublicProductVariantsIndexByProduct'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function indexByProduct(int $productId)
    {
        $variant = productVariant::where('product_id', $productId)
            ->firstOrFail();

        return response()->json($variant, 200);
    }
}
