<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\StoreBranch;
use App\Models\User;
use App\Support\BranchStaff;
use App\Support\CashierAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Spatie\Permission\Models\Role;

#[OA\Tag(name: 'Stores', description: 'Manage stores, store managers and employee access.')]
class StoreController extends Controller
{
    #[OA\Get(path: '/api/stores', summary: 'List storefronts', operationId: 'listStorefronts', tags: ['Stores'])]
    #[OA\Response(response: 200, description: 'Store names and slugs', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStorePublicIndex'))]
    public function publicIndex()
    {
        return Store::orderBy('name')->get(['id', 'name', 'slug']);
    }

    #[OA\Get(path: '/api/admin/stores', summary: 'List accessible stores', operationId: 'listAdminStores', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Response(response: 200, description: 'All stores for the owner, or the assigned store for its manager', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreIndex'))]
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasRole('super_admin') || ($user->hasRole('admin') && $user->store_id), 403);

        return Store::query()
            ->when(! $user->hasRole('super_admin'), fn ($stores) => $stores
                ->whereKey($user->store_id)->where('manager_id', $user->id))
            ->with(['manager:id,f_name,l_name,email', 'branches'])
            ->orderBy('name')
            ->get();
    }

    #[OA\Post(path: '/api/admin/stores', summary: 'Create a store', operationId: 'createStore', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name', 'slug'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Damascus Store'),
            new OA\Property(property: 'slug', type: 'string', example: 'damascus'),
        ])),
    )]
    #[OA\Response(response: 201, description: 'Store created. Assign its manager next.', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreStore'))]
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:stores,slug'],
        ]);

        $store = DB::transaction(function () use ($data) {
            $store = Store::create($data);
            $store->branches()->create(['name' => 'Main Branch', 'slug' => StoreBranch::DEFAULT_SLUG]);
            $defaults = Currency::withoutGlobalScope('store')->where('store_id', 1)->get();
            foreach ($defaults as $currency) {
                $store->currencies()->create($currency->only([
                    'code', 'name', 'name_ar', 'symbol', 'decimal_places', 'rate', 'is_base', 'is_active',
                ]));
            }
            $store->currencies()->withoutGlobalScope('store')->firstOrCreate(['code' => 'USD'], [
                'name' => 'US Dollar', 'name_ar' => 'دولار أمريكي', 'symbol' => '$',
                'rate' => '1', 'decimal_places' => 2, 'is_base' => true, 'is_active' => true,
            ]);

            $store->paymentMethods()->make(['name' => 'cash', 'description' => 'Cash on delivery', 'is_active' => true])
                ->forceFill(['code' => PaymentMethod::CASH])->save();
            $store->paymentMethods()->make(['name' => 'Sham Cash', 'description' => 'Sham Cash transfer', 'is_active' => false])
                ->forceFill(['code' => PaymentMethod::SHAM_CASH])->save();

            return $store;
        });

        return response()->json($store->load('branches'), 201);
    }

    #[OA\Put(path: '/api/admin/stores/{store}', summary: 'Update a store name', operationId: 'updateStore', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Damascus Store'),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Updated store settings', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreUpdate'))]
    #[OA\Response(response: 403, description: 'Requires the platform owner or this store manager')]
    public function update(Request $request, Store $store)
    {
        $this->authorizeStoreManager($request, $store);
        $store->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return $store;
    }

    #[OA\Get(path: '/api/stores/{store}/branches', summary: 'List branches for a storefront', operationId: 'listStoreBranches', tags: ['Stores'])]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Branch IDs, names and slugs. Use the slug in X-Branch.', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreBranches'))]
    public function branches(Store $store)
    {
        return $store->branches()->orderBy('id')->get(['id', 'name', 'slug']);
    }

    #[OA\Post(path: '/api/admin/stores/{store}/branches', summary: 'Create a branch', operationId: 'createStoreBranch', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name', 'slug'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'West Branch'),
            new OA\Property(property: 'slug', type: 'string', example: 'west'),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: 'Branch created', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreCreateBranch'))]
    #[OA\Response(response: 403, description: 'Requires the platform owner or this store manager')]
    public function createBranch(Request $request, Store $store)
    {
        $this->authorizeStoreManager($request, $store);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:64', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique('store_branches')->where('store_id', $store->id)],
        ]);

        return response()->json($store->branches()->create($data), 201);
    }

    #[OA\Put(path: '/api/admin/stores/{store}/branches/{branch}', summary: 'Update a branch name', operationId: 'updateStoreBranch', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'Central Branch'),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'branch', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Updated branch settings', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreUpdateBranch'))]
    #[OA\Response(response: 403, description: 'Requires the platform owner or this store manager')]
    public function updateBranch(Request $request, Store $store, int $branch)
    {
        $this->authorizeStoreManager($request, $store);
        $branch = $store->branches()->findOrFail($branch);
        $branch->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return $branch;
    }

    #[OA\Put(path: '/api/admin/stores/{store}/manager', summary: 'Assign the single store manager', operationId: 'assignStoreManager', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(description: 'Send either user_id or email of an existing account.', properties: [
            new OA\Property(property: 'user_id', type: 'integer', description: 'An existing account ID.'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'The store manager is assigned', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreManager'))]
    public function manager(Request $request, Store $store)
    {
        $data = $request->validate([
            'user_id' => ['required_without:email', 'prohibits:email', 'integer'],
            'email' => ['required_without:user_id', 'prohibits:user_id', 'email', 'max:255'],
        ]);

        return DB::transaction(function () use ($store, $data) {
            $store = Store::lockForUpdate()->findOrFail($store->id);
            $userId = $data['user_id'] ?? User::where('email', strtolower($data['email']))->firstOrFail()->id;

            return $this->setManager($store, $this->assignableUser($store, $userId));
        }, 3);
    }

    #[OA\Post(path: '/api/admin/stores/{store}/manager', summary: 'Create and assign a store manager account', operationId: 'createStoreManager', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['f_name', 'l_name', 'email', 'password', 'password_confirmation'], properties: [
            new OA\Property(property: 'f_name', type: 'string', maxLength: 50),
            new OA\Property(property: 'l_name', type: 'string', maxLength: 50),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: 'Account created and assigned to this store', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreCreateManager'))]
    #[OA\Response(response: 403, description: 'Requires the super administrator')]
    #[OA\Response(response: 422, description: 'Invalid account details or a manager is already assigned')]
    public function createManager(Request $request, Store $store)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }
        $data = $request->validate([
            'f_name' => ['required', 'string', 'max:50'],
            'l_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        try {
            $store = DB::transaction(function () use ($store, $data) {
                $store = Store::lockForUpdate()->findOrFail($store->id);
                if ($store->manager_id !== null) {
                    throw ValidationException::withMessages(['manager' => __('This store already has a manager.')]);
                }

                return $this->setManager($store, User::create($data));
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (! User::withTrashed()->where('email', $data['email'])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        return response()->json($store, 201);
    }

    #[OA\Get(path: '/api/admin/stores/{store}/staff', summary: 'List branch managers, accountants, and cashiers', operationId: 'listStoreStaff', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Staff in this store and their assigned permissions', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreStaff'))]
    public function staff(Request $request, Store $store)
    {
        $this->authorizeStoreManager($request, $store);
        $staff = $store->members()->role(BranchStaff::ROLES, 'web')->with('roles')->orderBy('id')->get();

        return [
            'staff' => $staff->map($this->staffRecord(...)),
            'available_permissions' => CashierAccess::PERMISSIONS,
            'branch_roles' => BranchStaff::PERMISSIONS,
        ];
    }

    #[OA\Post(path: '/api/admin/stores/{store}/staff', summary: 'Create a branch staff account', operationId: 'createStoreStaff', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['branch_id', 'role', 'f_name', 'l_name', 'email', 'password', 'password_confirmation'], properties: [
            new OA\Property(property: 'branch_id', type: 'integer', example: 1),
            new OA\Property(property: 'role', type: 'string', enum: BranchStaff::ROLES, example: BranchStaff::ACCOUNTANT),
            new OA\Property(property: 'f_name', type: 'string'),
            new OA\Property(property: 'l_name', type: 'string'),
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8),
            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: 'The account is assigned to the branch', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreCreateStaff'))]
    #[OA\Response(response: 403, description: 'Requires the owner or manager of this store')]
    #[OA\Response(response: 422, description: 'Invalid assignment or the branch role is already filled')]
    public function createStaff(Request $request, Store $store)
    {
        $this->authorizeStoreManager($request, $store);
        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('store_branches', 'id')->where('store_id', $store->id)],
            'role' => ['required', Rule::in(BranchStaff::ROLES)],
            'f_name' => ['required', 'string', 'max:50'],
            'l_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'permissions' => ['prohibited'],
        ]);

        return DB::transaction(function () use ($request, $store, $data) {
            $store = Store::lockForUpdate()->findOrFail($store->id);
            $this->authorizeStoreManager($request, $store);
            $member = new User($data);
            $this->assignBranchStaff($member, $store, $data['role'], (int) $data['branch_id']);

            return response()->json($this->staffRecord($member), 201);
        }, 3);
    }

    #[OA\Put(path: '/api/admin/stores/{store}/staff/{user}', summary: 'Change a branch staff assignment', description: 'The store manager can change roles or branches for their employees. Only the platform owner can assign an existing account from outside the team.', operationId: 'assignStoreStaff', security: [['Bearer' => []]], tags: ['Stores'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['branch_id'], properties: [
            new OA\Property(property: 'branch_id', type: 'integer', example: 1),
            new OA\Property(property: 'role', type: 'string', enum: BranchStaff::ROLES),
        ])),
    )]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Staff account with permissions', content: new OA\JsonContent(ref: '#/components/schemas/ReviewedAdminStoreAssignStaff'))]
    public function assignStaff(Request $request, Store $store, int $user)
    {
        $this->authorizeStoreManager($request, $store);
        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('store_branches', 'id')->where('store_id', $store->id)],
            'role' => ['sometimes', 'required', Rule::in(BranchStaff::ROLES)],
            'permissions' => ['prohibited'],
        ]);

        return DB::transaction(function () use ($request, $store, $user, $data) {
            $store = Store::lockForUpdate()->findOrFail($store->id);
            $this->authorizeStoreManager($request, $store);
            $member = $this->assignableUser($store, $user);
            $currentRole = BranchStaff::roleOf($member);
            abort_if(! $request->user()->hasRole('super_admin') && ((int) $member->store_id !== $store->id || ! $currentRole), 403);
            abort_if($member->id === (int) $store->manager_id || $member->hasRole('admin'), 422, 'A manager cannot be reassigned here.');
            $this->assignBranchStaff($member, $store, $data['role'] ?? $currentRole ?? BranchStaff::CASHIER, (int) $data['branch_id']);

            return $this->staffRecord($member);
        }, 3);
    }

    #[OA\Delete(path: '/api/admin/stores/{store}/staff/{user}', summary: 'Remove staff access to a store', operationId: 'removeStoreStaff', security: [['Bearer' => []]], tags: ['Stores'])]
    #[OA\Parameter(name: 'store', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 204, description: 'Store access removed. The account is retained.')]
    public function removeStaff(Store $store, int $user)
    {
        DB::transaction(function () use ($store, $user) {
            $store = Store::lockForUpdate()->findOrFail($store->id);
            $member = $store->members()->role(BranchStaff::ROLES, 'web')->lockForUpdate()->findOrFail($user);
            $this->assign($member, null, 'user');
        }, 3);

        return response()->noContent();
    }

    private function authorizeStoreManager(Request $request, Store $store): void
    {
        $user = $request->user();
        abort_unless($user->hasRole('super_admin')
            || ($user->hasRole('admin') && (int) $user->store_id === $store->id
                && $user->id === (int) $store->manager_id), 403);
    }

    private function assignableUser(Store $store, int $userId): User
    {
        $user = User::lockForUpdate()->findOrFail($userId);
        if ($user->hasRole('super_admin') || ($user->store_id && (int) $user->store_id !== $store->id)) {
            throw ValidationException::withMessages(['user_id' => 'This account cannot be assigned to the selected store.']);
        }

        return $user;
    }

    private function setManager(Store $store, User $manager): Store
    {
        if ($store->manager_id && (int) $store->manager_id !== $manager->id) {
            $previous = User::lockForUpdate()->findOrFail($store->manager_id);
            $this->assign($previous, null, 'user');
        }

        $this->assign($manager, $store, 'admin');
        $store->forceFill(['manager_id' => $manager->id])->save();

        return $store->load('manager:id,f_name,l_name,email');
    }

    private function assign(User $user, ?Store $store, string $role, ?int $branchId = null): void
    {
        $user->syncPermissions([]);
        $user->syncRoles(Role::findOrCreate($role, 'web'));
        $user->forceFill(['store_id' => $store?->id, 'branch_id' => $branchId])->save();
    }

    private function assignBranchStaff(User $user, Store $store, string $role, int $branchId): void
    {
        if ($role !== BranchStaff::CASHIER) {
            $assigned = $store->members()->where('branch_id', $branchId)->role($role, 'web');
            if ($user->exists) {
                $assigned->whereKeyNot($user->id);
            }
            if ($assigned->exists()) {
                throw ValidationException::withMessages(['role' => __('This branch already has someone in this role.')]);
            }
        }

        if (! $user->exists) {
            $user->save();
        }
        $this->assign($user, $store, $role, $branchId);
    }

    private function staffRecord(User $user): array
    {
        $role = BranchStaff::roleOf($user);

        return [
            ...$user->only(['id', 'f_name', 'l_name', 'email', 'store_id', 'branch_id']),
            'role' => $role,
            'permissions' => BranchStaff::PERMISSIONS[$role] ?? [],
        ];
    }
}
