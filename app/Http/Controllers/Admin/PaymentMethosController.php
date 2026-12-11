<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentMethods\StorePaymentMethodRequest;
use App\Http\Requests\PaymentMethods\UpdatePaymentMethodRequest;
use App\Models\PaymentMethod as ModelsPaymentMethods;
use OpenApi\Attributes as OA;
use Illuminate\Validation\ValidationException;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentMethosController extends Controller
{
    #[OA\Get(
        path: '/api/paymentmethod',
        description: 'List payment methods',
        summary: 'List payment methods',
        security: [['Bearer' => []]],
        tags: ['Admin - Payment Methods'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminPaymentMethosIndex'))]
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

    #[OA\Get(
        path: '/api/paymentmethod/{id}',
        description: 'Get payment method',
        summary: 'Get payment method',
        security: [['Bearer' => []]],
        tags: ['Admin - Payment Methods'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminPaymentMethosShow'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function show(int $id)
    {
        $methos = ModelsPaymentMethods::findOrFail($id);

        return response()->json($methos, 200);
    }

    #[OA\Post(
        path: '/api/paymentmethod',
        description: 'Create payment method',
        summary: 'Create payment method',
        security: [['Bearer' => []]],
        tags: ['Admin - Payment Methods'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Cash on Delivery'),
                    new OA\Property(property: 'description', type: 'string'),
                    new OA\Property(property: 'is_active', type: 'boolean'),
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminPaymentMethosStore'))]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function store(StorePaymentMethodRequest $requsert)
    {

        $validated = $requsert->validated();
        $methods = ModelsPaymentMethods::create($validated);

        return response()->json(['create payment methode successfuly', 'methods' => $methods], 201);
    }

    #[OA\Put(
        path: '/api/paymentmethod/{id}',
        description: 'Update payment method',
        summary: 'Update payment method',
        security: [['Bearer' => []]],
        tags: ['Admin - Payment Methods'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'description', type: 'string'),
                    new OA\Property(property: 'is_active', type: 'boolean'),
                ]
            )
        )
    )]
    #[OA\Response(response: 200, description: 'Success', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminPaymentMethosUpdate'))]
    #[OA\Response(response: 404, description: 'Not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    public function update(UpdatePaymentMethodRequest $requsert, int $id)
    {
        $validated = $requsert->validated();
        $paymet = ModelsPaymentMethods::findOrFail($id);
        if (($validated['is_active'] ?? false) && (
            $paymet->code === ModelsPaymentMethods::VISA_TEST
            || ($paymet->code === ModelsPaymentMethods::SHAM_CASH && $paymet->qr_path === null)
        )) {
            throw ValidationException::withMessages(['is_active' => 'Visa is simulation only. Sham Cash requires an uploaded receiving QR.']);
        }
        $paymet->update($validated);
        $paymet->refresh();

        return response()->json(['message' => 'update payment method successfully', 'pay meth' => $paymet], 200);
    }

    #[OA\Delete(
        path: '/api/paymentmethod/{id}',
        description: 'Delete payment method',
        summary: 'Delete payment method',
        security: [['Bearer' => []]],
        tags: ['Admin - Payment Methods'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(response: 200, description: 'Deleted', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    #[OA\Response(response: 404, description: 'Not found')]
    public function destroy(int $id)
    {
        $paymeth = ModelsPaymentMethods::findOrFail($id);
        $paymeth->delete();

        return response()->json(['message' => 'deleted payment method successfully'], 200);
    }
}
