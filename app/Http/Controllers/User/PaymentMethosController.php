<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;

class PaymentMethosController extends Controller
{
     public function index()
    {
        $brand = PaymentMethod::all();
        return response()->json($brand, 200);
    }

    public function viewonePayMeth(int $id)
    {
        $brand=PaymentMethod::findOrFail($id);
        return response()->json($brand, 200);
    }
}
