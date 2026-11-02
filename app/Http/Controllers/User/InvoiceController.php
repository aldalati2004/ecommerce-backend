<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $invoices = $user->saleOrders()
            ->with('invoice')
            ->get()
            ->pluck('invoice')
            ->filter()
            ->values();
        return response()->json($invoices, 200);
    }

    public function show(int $id){

          /** @var \App\Models\User $user */
        $user = Auth::user();
        $invoices = $user->saleOrders()->with('invoice')->findOrFail($id);
        return response()->json($invoices, 200);
    }
}
