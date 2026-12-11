<?php

namespace App\Http\Controllers;

use App\Domain\Customers\AccountIdentity;
use App\Models\StoreBranch;
use App\Models\User;
use App\Support\BranchStaff;
use App\Support\StaffDashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    private const DASHBOARDS = [
        'owner' => 'لوحة السوبر أدمن',
        'manager' => 'لوحة مدير المتجر',
        'branch-manager' => 'لوحة مدير الفرع',
        'accountant' => 'لوحة المحاسب',
        'cashier' => 'لوحة الكاشير',
    ];

    public function loginPage(Request $request)
    {
        return $request->user() && StaffDashboard::for($request->user())
            ? redirect()->route('panel.index')
            : view('panel.login');
    }

    public function login(Request $request)
    {
        AccountIdentity::normalizeInput($request, 'email');
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return DB::transaction(function () use ($request, $credentials) {
            $user = AccountIdentity::find('email', $credentials['email'], lock: true);
            if (! Auth::guard('web')->attemptWhen(
                ['id' => $user?->id, 'password' => $credentials['password']],
                fn (User $account) => StaffDashboard::for($account) !== null,
            )) {
                throw ValidationException::withMessages(['email' => 'بيانات الدخول غير صحيحة أو الحساب ما عنده صلاحية لوحة الإدارة.']);
            }

            $request->session()->regenerate();

            return redirect()->route('panel.index');
        }, 3);
    }

    public function index(Request $request)
    {
        $dashboard = StaffDashboard::for($request->user());
        abort_unless($dashboard, 403);

        return redirect()->route('panel.'.$dashboard);
    }

    public function show(Request $request, string $dashboard)
    {
        $user = $request->user();
        abort_unless(StaffDashboard::for($user) === $dashboard, 403);
        $branch = in_array($dashboard, BranchStaff::DASHBOARDS, true) ? StoreBranch::findOrFail($user->branch_id) : null;

        return view('panel.dashboard', [
            'dashboard' => $dashboard,
            'title' => self::DASHBOARDS[$dashboard],
            'user' => $user,
            'assignedStore' => $branch ? $user->store : null,
            'assignedBranch' => $branch,
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('panel.login');
    }
}
