<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use OpenApi\Attributes as OA;

class PaymentMethosController extends Controller
{
    #[OA\Get(
        path: '/api/storefront/payment-methods',
        description: 'List available payment methods for the selected store without exposing payment configuration.',
        summary: 'List storefront payment methods',
        tags: ['User - Payments'],
    )]
    #[OA\Parameter(name: 'X-Store', in: 'header', description: 'Store slug. Defaults to the main store.', schema: new OA\Schema(type: 'string'))]
    #[OA\Response(
        response: 200,
        description: 'Available payment methods',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object', properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'code', type: 'string', nullable: true),
            new OA\Property(property: 'supported_currencies', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
        ])),
    )]
    public function storefront()
    {
        $methods = PaymentMethod::availableAtCheckout()->orderBy('id')->get(['id', 'name', 'code']);

        return response()->json($methods->map(fn (PaymentMethod $method) => [
            'id' => $method->id,
            'name' => $method->name,
            'code' => $method->code,
            'supported_currencies' => $method->supported_currencies,
        ]));
    }

    #[OA\Get(
        path: '/api/paymeth',
        description: 'List the methods available for real orders. Sham Cash appears after staff upload a receiving QR and supports USD and SYP. Use the returned id as payment_method_id at checkout.',
        summary: 'List payment methods',
        operationId: 'listCheckoutPaymentMethods',
        security: [['Bearer' => []]],
        tags: ['Sham-Cash', 'User - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Response(
        response: 200,
        description: 'Active payment methods',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: '#/components/schemas/PaymentMethod')),
    )]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    public function index()
    {
        $methods = PaymentMethod::availableAtCheckout()->orderBy('id')->get();
        $methods->each->append('supported_currencies');

        return response()->json($methods, 200);
    }

    #[OA\Get(
        path: '/api/paymeth/{id}',
        description: 'Get an active payment method',
        summary: 'Get payment method',
        security: [['Bearer' => []]],
        tags: ['User - Payments'],
    )]
    #[OA\Parameter(ref: '#/components/parameters/x-locale')]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1)]
    #[OA\Response(
        response: 200,
        description: 'Active payment method',
        content: new OA\JsonContent(ref: '#/components/schemas/PaymentMethod'),
    )]
    #[OA\Response(response: 401, description: 'Unauthenticated')]
    #[OA\Response(response: 404, description: 'Payment method is missing, inactive or deleted')]
    public function viewonePayMeth(int $id)
    {
        $method = PaymentMethod::availableAtCheckout()->findOrFail($id);

        return response()->json($method->append('supported_currencies'), 200);
    }
}
