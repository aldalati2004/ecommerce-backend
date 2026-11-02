<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethods\StorePaymentMethodRequest;
use App\Http\Requests\PaymentMethods\UpdatePaymentMethodRequest;
use App\Models\PaymentMethod as ModelsPaymentMethods;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentMethosController extends Controller
{
    public function index()
    {
        $method = QueryBuilder::for(ModelsPaymentMethods::query())
            ->allowedFilters(
                'name',
                'description',
                AllowedFilter::exact('is_active'),

                AllowedFilter::callback(
                    'search',
                    function ($query, $value) {
                        $query->where(function ($query) use ($value) {
                            $query->where('name', 'ILIKE', "%{$value}%")
                                ->orWhere('description', 'ILIKE', "%{$value}%");
                        });
                    }
                ),
            )->defaultSort('-created_at')
            ->allowedSorts('name', 'created_at')
            ->paginate(10)
            ->appends(request()->query());
        return response()->json($method, 200);
    }


    public function show(int $id)
    {
        $methos = ModelsPaymentMethods::findOrFail($id);
        return response()->json($methos, 200);
    }


    public function store(StorePaymentMethodRequest $requsert)
    {

        $validated = $requsert->validated();
        $methods = ModelsPaymentMethods::create($validated);
        return response()->json(['create payment methode successfuly','methods' =>$methods], 201);
    }

    public function update(UpdatePaymentMethodRequest $requsert, int $id)
    {
        $validated = $requsert->validated();
        $paymet = ModelsPaymentMethods::findOrFail($id);
        $paymet->update($validated);
        $paymet->refresh();
        return response()->json(['message' => 'update payment method successfully', 'pay meth' => $paymet], 200);
    }

    public function destroy(int $id)
    {
        $paymeth = ModelsPaymentMethods::findOrFail($id);
        $paymeth->delete();
        return response()->json(['message' => 'deleted payment method successfully'], 200);
    }
}
