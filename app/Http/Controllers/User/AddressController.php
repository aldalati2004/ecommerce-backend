<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Adderss\StoreAddressRequest;
use App\Http\Requests\Adderss\UpdateAddressRequest;
use App\Models\Address;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
     public function showAdByUser()
    {

        $address = Address::where('user_id', Auth::id())->get();
        return response()->json(['address' => $address], 200);
    }

     public function storeByUser(StoreAddressRequest $request)
    {

        $validated = $request->validated();
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->address()->create($validated);
        return response()->json(['message' => 'The address create successfully'], 201);
    }

    public function updateADbyuser(UpdateAddressRequest $request, int $id)
    {

        $validated = $request->validated();
        $address = Address::findOrFail($id);
        $address->update($validated);
        return response()->json(['message' => 'update has been successfully', 'address' => $address], 200);
    }

    public function deleteByUser(int $id)
    {
        $address = Address::findOrFail($id);
        $address->delete();
        return response()->json(['message' => 'delete successfully'], 200);
    }

}
