<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Adderss\StoreAddressRequest;
use App\Http\Requests\Adderss\UpdateAddressRequest;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AddressController extends Controller
{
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
                                    $userQuery->where('name', 'ILIKE', "%{$value}%")
                                        ->orWhere('email', 'ILIKE', "%{$value}%");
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

    public function show(int $id)
    {
        $address = Address::with('user')->findOrFail($id);
        return response()->json($address, 200);
    }
    public function store(StoreAddressRequest $request, int $id)
    {
        $user = User::findOrFail($id);
        $validated = $request->validated();
        $user->address()->create($validated);
        return response()->json(['message' => 'The address create successfully'], 201);
    }

    public function update(UpdateAddressRequest $request, int $id)
    {
        $address = Address::findOrFail($id);
        $validated = $request->validated();
        $address->update($validated);
        return response()->json(['message' => 'update has been successfully', 'address' => $address], 200);
    }

    public function delete(int $id)
    {
        $address = Address::findOrFail($id);
        $address->delete();
        return response()->json(['message' => 'address delete successfully'], 200);
    }
}