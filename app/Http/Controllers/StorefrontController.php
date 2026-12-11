<?php

namespace App\Http\Controllers;

use App\Domain\Customers\RegisterCustomer;
use App\Domain\Customers\AccountIdentity;
use App\Domain\Customers\VerifyCustomerEmail;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StorefrontController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user?->hasRole('user') && $user->needsEmailVerification()) {
            $request->session()->put('verification_email', $user->email);

            return redirect()->route('shop.verify-email');
        }

        return view('shop.index', [
            'customer' => $user?->hasRole('user') ? $user : null,
        ]);
    }

    public function loginPage(Request $request)
    {
        return $request->user()?->hasRole('user') ? redirect()->route('shop.index') : view('shop.auth', ['register' => false]);
    }

    public function registerPage(Request $request)
    {
        return $request->user()?->hasRole('user') ? redirect()->route('shop.index') : view('shop.auth', ['register' => true]);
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
            $needsVerification = false;
            $signedIn = Auth::guard('web')->attemptWhen(
                ['id' => $user?->id, 'password' => $credentials['password']],
                function (User $account) use (&$needsVerification): bool {
                    if (! $account->hasRole('user')) {
                        return false;
                    }
                    $needsVerification = $account->needsEmailVerification();

                    return ! $needsVerification;
                },
            );
            if (! $signedIn && ! $needsVerification) {
                throw ValidationException::withMessages(['email' => 'تأكد من الإيميل وكلمة المرور لحساب الزبون.']);
            }
            if ($needsVerification) {
                $request->session()->put('verification_email', $user->email);

                return redirect()->route('shop.verify-email')->with('verification_status', __('email_verification.required', [], 'ar'));
            }

            $request->session()->regenerate();

            return redirect()->route('shop.index');
        }, 3);
    }

    public function register(RegisterRequest $request, RegisterCustomer $customers, VerifyCustomerEmail $verification)
    {
        $user = $customers->register($request->validated());
        $request->session()->put('verification_email', $user->email);
        $sent = $verification->send($user->email, 'ar');

        return redirect()->route('shop.verify-email')->with('verification_status', __(
            $sent ? 'email_verification.sent' : 'email_verification.delivery_unavailable',
            [],
            'ar',
        ));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('shop.index');
    }
}
