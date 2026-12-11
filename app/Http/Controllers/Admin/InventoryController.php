<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreInventoryRequest;
use App\Http\Requests\Inventory\UpdateInventoryRequest;
use App\Http\Resources\Admin\InventoryResource;
use App\Models\inventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InventoryController extends Controller
{
    #[OA\Get(
        path: '/api/Admininventory',
        description: 'List inventories',
        summary: 'List inventories',
        security: [['Bearer' => []]],
        tags: ['Admin - Inventory'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(name: 'filter[search]', in: 'query', description: 'Product name or SKU', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'filter[stock_status]', in: 'query', schema: new OA\Schema(type: 'string', enum: ['in_stock', 'out_of_stock']))]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInventoryIndex'))]
    public function index()
    {
        $inventory = QueryBuilder::for(
            inventory::query()->with('productvariant.product.thumbnail')
        )
            ->allowedFilters(
                AllowedFilter::exact('product_variant_id'),
                AllowedFilter::exact('quantity'),
                AllowedFilter::callback('stock_status', function ($query, $value) {
                    match ($value) {
                        'out_of_stock' => $query->where('quantity', 0),
                        'in_stock' => $query->where('quantity', '>', 0),
                        default => throw ValidationException::withMessages(['stock_status' => 'Select a valid stock status.']),
                    };
                }),

                AllowedFilter::callback('search', function ($query, $value) {
                    $search = '%'.implode(',', (array) $value).'%';
                    $query->whereHas('productvariant', function ($variantQuery) use ($search) {
                        $variantQuery->where(function ($query) use ($search) {
                            $query->whereLike('sku', $search)
                                ->orWhereHas('product', fn ($product) => $product->whereLike('name', $search));
                        });
                    });
                }),
            )->defaultSort('-created_at')
            ->allowedSorts('product_variant_id', 'quantity', 'created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(request()->query());

        return InventoryResource::collection($inventory);
    }

    #[OA\Get(
        path: '/api/Admininventory/{id}',
        description: 'Get inventory',
        summary: 'Get inventory',
        security: [['Bearer' => []]],
        tags: ['Admin - Inventory'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInventoryShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $inventory = inventory::with('productvariant.product.thumbnail')
            ->findOrFail($id);
        $product = $inventory->productvariant?->product;
        $product?->setAttribute('image_url', $product->thumbnail ? Storage::disk('public')->url($product->thumbnail->path) : null);

        return response()->json($inventory, 200);
    }

    #[OA\Post(
        path: '/api/Admininventory',
        description: 'Create inventory',
        summary: 'Create inventory',
        security: [['Bearer' => []]],
        tags: ['Admin - Inventory'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['product_variant_id', 'quantity'],
                properties: [
                    new OA\Property(property: 'product_variant_id', type: 'integer', example: 1),
                    new OA\Property(property: 'quantity', type: 'integer', example: 100),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInventoryStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StoreInventoryRequest $request)
    {
        $validated = $request->validated();
        $inventory = DB::transaction(function () use ($validated) {
            $inventory = inventory::query()->firstOrCreate(
                ['product_variant_id' => $validated['product_variant_id']],
                ['quantity' => 0],
            );
            if ($validated['quantity'] > 0) {
                $inventory->increaseStock($validated['quantity']);
            }

            return $inventory->refresh();
        });

        return response()->json([
            'message' => 'store inventory successful',
            'inventory' => $inventory,
        ], 201);
    }

    #[OA\Put(
        path: '/api/Admininventory',
        description: 'Internal stock issuance',
        summary: 'Internal stock issuance',
        security: [['Bearer' => []]],
        tags: ['Admin - Inventory'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(type: 'object')
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInventoryInternalIssuance'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function Internal_Issuance(UpdateInventoryRequest $request)
    {
        $validated = $request->validated();
        try {
            $inventory = DB::transaction(function () use ($validated) {
                $inventory = inventory::where('product_variant_id', $validated['product_variant_id'])->lockForUpdate()->first();
                $inventory?->decreaseStock($validated['quantity']);

                return $inventory;
            });
        } catch (\DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
        if (! $inventory) {
            return response()->json(['message' => 'Not Found variant product'], 404);
        }

        return response()->json([
            'message' => 'The requested quantity has been successfully withdrawn',
            'inventory' => $inventory->fresh(['productvariant.product']),
        ], 200);
    }

    #[OA\Put(
        path: '/api/Admininventory/{id}',
        description: 'Update inventory',
        summary: 'Update inventory',
        security: [['Bearer' => []]],
        tags: ['Admin - Inventory'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'quantity', type: 'integer', minimum: 0),
                    new OA\Property(property: 'expected_quantity', description: 'Reject the update if the current quantity differs from this value.', type: 'integer', minimum: 0),
                    new OA\Property(property: 'product_variant_id', type: 'integer', minimum: 1),
                ],
                type: 'object'
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminInventoryUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 409, description: 'Stock changed after the form was opened')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdateInventoryRequest $request, int $id)
    {
        $validated = $request->validated();
        $expected = $validated['expected_quantity'] ?? null;
        unset($validated['expected_quantity']);
        $inventory = DB::transaction(function () use ($id, $expected, $validated) {
            $inventory = inventory::query()->lockForUpdate()->findOrFail($id);
            abort_if($expected !== null && (int) $expected !== (int) $inventory->quantity, 409, 'Stock quantity has changed.');
            $inventory->update($validated);

            return $inventory;
        });

        return response()->json([
            'message' => 'update inventory successful',
            'inventory' => $inventory->fresh(['productvariant.product']),
        ], 200);
    }
}
