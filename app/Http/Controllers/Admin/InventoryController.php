<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreInventoryRequest;
use App\Http\Requests\Inventory\UpdateInventoryRequest;
use App\Http\Resources\Admin\InventoryResource;
use App\Models\inventory;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InventoryController extends Controller
{
    public function index()
    {
        $inventory = QueryBuilder::for(
            inventory::query()->with(['productvariant.product'])
        )
            ->allowedFilters(
                AllowedFilter::exact('product_variant_id'),
                AllowedFilter::exact('quantity'),

                AllowedFilter::callback('search', function ($query, $value) {
                    $query->whereHas('productvariant', function ($variantQuery) use ($value) {
                        $variantQuery->where('sku', 'ILIKE', "%{$value}%")
                            ->orWhereHas('product', function ($productQuery) use ($value) {
                                $productQuery->where('name', 'ILIKE', "%{$value}%");
                            });
                    });
                }),
            )->defaultSort('-created_at')
            ->allowedSorts('product_variant_id', 'quantity', 'created_at')
            ->paginate(10)
            ->appends(request()->query());

        return InventoryResource::collection($inventory);
    }

    public function show(int $id)
    {
        $inventory = inventory::with(['productvariant.product'])
            ->findOrFail($id);

        return response()->json($inventory, 200);
    }

    public function store(StoreInventoryRequest $request)
    {
        $validated = $request->validated();
        $newquantity = $validated['quantity'];
        $inventory = inventory::where(
            'product_variant_id',
            $validated['product_variant_id']
        )->first();

        if (!$inventory) {
            $inventory = inventory::create($validated);
            return response()->json([
                'message' => 'store inventory successful',
                'inventory' => $inventory,
            ], 201);
        }
        $inventory->increaseStock($newquantity);
        $inventory->refresh();
        return response()->json([
            'message' => 'store inventory successful',
            'inventory' => $inventory,
        ], 201);
    }

    public function Internal_Issuance(UpdateInventoryRequest $request)
    {
        $validated = $request->validated();
        $inventory = inventory::where(
            'product_variant_id',
            $validated['product_variant_id']
        )->first();
        if (!$inventory) {
            return response()->json(['message' => 'Not Found variant product'], 404);
        }
        try {
            $inventory->decreaseStock($validated['quantity']);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'The requested quantity has been successfully withdrawn',
            'inventory' => $inventory->fresh(['productvariant.product']),
        ], 200);
    }


    public function update(UpdateInventoryRequest $request, int $id)
    {
        $inventory = inventory::findOrFail($id);

        $validated = $request->validated();

        $inventory->update($validated);

        return response()->json([
            'message' => 'update inventory successful',
            'inventory' => $inventory->fresh(['productvariant.product']),
        ], 200);
    }
}
