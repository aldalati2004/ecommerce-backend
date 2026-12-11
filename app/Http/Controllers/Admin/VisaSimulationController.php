<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class VisaSimulationController extends Controller
{
    #[OA\Post(
        path: '/api/admin/payment-sandbox/visa',
        summary: 'Simulate Visa payment success or failure',
        description: 'Available in local and testing environments with confirm payment permission. The response is simulated and never creates an order, payment or charge. Send only a scenario.',
        security: [['Bearer' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['scenario'],
            properties: [new OA\Property(property: 'scenario', type: 'string', enum: ['success', 'failure'], example: 'success')],
        )),
        tags: ['Payment Sandbox'],
    )]
    #[OA\Response(response: 200, description: 'Simulated payment outcome', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminVisaSimulationSimulate'))]
    #[OA\Response(response: 403, description: 'Missing permission')]
    #[OA\Response(response: 404, description: 'Sandbox is disabled in this environment')]
    #[OA\Response(response: 422, description: 'Invalid scenario or extra input')]
    public function simulate(Request $request)
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $validated = $request->validate(['scenario' => ['required', Rule::in(['success', 'failure'])]]);
        abort_if(count($request->all()) !== 1, 422, 'Send only the scenario field.');

        return response()->json([
            'simulation' => true,
            'reference' => 'visa-test-'.Str::uuid(),
            'status' => $validated['scenario'] === 'success' ? 'paid' : 'failed',
        ]);
    }
}
