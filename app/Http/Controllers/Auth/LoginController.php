<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Customers\AccountIdentity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\BranchStaff;
use App\Support\StaffDashboard;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class LoginController extends Controller
{
    #[OA\Post(
        path: '/api/login',
        description: 'Send either email or phone with your password to get a Sanctum bearer token. Phone sign-in is available to customer accounts only. By default, staff tokens expire after 12 hours and customer tokens after 24 hours. Tokens without an expiry require a new login.',
        summary: 'Login',
        tags: ['Auth'],
    )]
    #[OA\RequestBody(
        content: new OA\MediaType(
            mediaType: 'application/json',
            schema: new OA\Schema(
                required: ['password'],
                oneOf: [new OA\Schema(required: ['email']), new OA\Schema(required: ['phone'])],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'buyer@example.test'),
                    new OA\Property(property: 'phone', description: 'Customer phone in Syrian local format or international format with country code.', type: 'string', example: '+963944567890'),
                    new OA\Property(property: 'password', type: 'string', example: 'password'),
                    new OA\Property(property: 'audience', description: 'Use workspace to let the server choose the authenticated dashboard.', type: 'string', enum: ['customer', 'store_manager', 'super_admin', 'workspace']),
                ]
            ),
            examples: [
                new OA\Examples(example: 'email', summary: 'Sign in with email', value: ['email' => 'buyer@example.com', 'password' => 'example-password', 'audience' => 'workspace']),
                new OA\Examples(example: 'phone', summary: 'Sign in with a customer phone', value: ['phone' => '0944567890', 'password' => 'example-password', 'audience' => 'workspace']),
            ],
        )
    )]
    #[OA\Response(response: 200, description: 'The token and, for workspace login, the server-selected workspace and identity.', content: new OA\JsonContent(
        required: ['message', 'Token'],
        properties: [
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'Token', type: 'string'),
            new OA\Property(property: 'workspace', type: 'string', enum: ['shop', 'owner', 'manager', 'branch-manager', 'accountant', 'cashier']),
            new OA\Property(property: 'user', type: 'object', properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'f_name', type: 'string'),
                new OA\Property(property: 'l_name', type: 'string'),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
            ]),
            new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
        ],
    ))]
    #[OA\Response(response: 401, description: 'Invalid credentials')]
    #[OA\Response(response: 403, description: 'Confirm the email code before signing in. Phone sign-in returns verification_email after valid credentials.')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 429, description: 'Too many attempts for this identity or network address. Respect Retry-After.', headers: [
        new OA\Header(header: 'Retry-After', schema: new OA\Schema(type: 'integer')),
    ], content: new OA\JsonContent(ref: '#/components/schemas/ReviewedMessage'))]
    public function login(LoginRequest $request)
    {
        return DB::transaction(fn () => $this->authenticate($request->validated()), 3);
    }

    private function authenticate(array $validate)
    {
        $phone = $validate['phone'] ?? null;
        $user = $phone === null
            ? AccountIdentity::find('email', $validate['email'], lock: true)
            : AccountIdentity::find('phone', $phone, lock: true);
        if (! $user || ! Hash::check($validate['password'], $user->password)) {
            return response()->json(['message' => $phone === null ? 'E-mail or password is incorrect ' : __('auth.failed')], 401);
        }

        $audience = $validate['audience'] ?? null;
        $isCustomer = $user->hasRole('user') && ! $user->hasAnyRole(['super_admin', 'admin', ...BranchStaff::ROLES]);
        if ($phone !== null && (! $isCustomer || ! in_array($audience, [null, 'customer', 'workspace'], true))) {
            return response()->json(['message' => __('auth.failed')], 401);
        }
        if ($audience === 'customer' && ! $user->hasRole('user')) {
            return response()->json(['message' => __('auth.failed')], 401);
        }

        $dashboard = match ($audience) {
            'store_manager' => 'manager',
            'super_admin' => 'owner',
            default => null,
        };
        if ($dashboard !== null && StaffDashboard::for($user) !== $dashboard) {
            return response()->json(['message' => __('auth.failed')], 401);
        }

        if ($user->needsEmailVerification()) {
            $verification = [
                'message' => __('email_verification.required'),
                'code' => 'email_verification_required',
            ];
            if ($phone !== null) {
                $verification['verification_email'] = $user->email;
            }

            return response()->json($verification, 403);
        }

        if ($audience === 'workspace') {
            $workspace = StaffDashboard::for($user);
            if ($workspace === null && $isCustomer) {
                $workspace = 'shop';
            }
            if ($workspace === null) {
                return response()->json(['message' => __('auth.failed')], 401);
            }

            $tokenName = match ($workspace) {
                'owner' => 'super_admin_panel',
                'manager' => 'store_manager_panel',
                default => 'branch_staff_panel',
            };
            $token = $this->issueToken($user, $workspace === 'shop' ? 'auth_token' : $tokenName, $isCustomer);

            return response()->json([
                'message' => 'Login successful', 'Token' => $token, 'workspace' => $workspace,
                'user' => $user->only(['id', 'f_name', 'l_name', 'email']),
                'roles' => $user->getRoleNames()->values(),
            ]);
        }

        $token = $this->issueToken($user, $dashboard === null ? 'auth_token' : $audience.'_panel', $isCustomer);

        return response()->json(['message' => 'Login successful', 'Token' => $token], 200);
    }

    private function issueToken(User $user, string $name, bool $isCustomer): string
    {
        $key = $isCustomer ? 'sanctum.customer_token_hours' : 'sanctum.staff_token_hours';
        $configured = config($key);
        $hours = is_int($configured) || is_string($configured)
            ? filter_var($configured, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8760]])
            : false;
        $hours = $hours === false ? ($isCustomer ? 24 : 12) : $hours;

        return $user->createToken($name, ['*'], now()->addHours($hours))->plainTextToken;
    }
}
