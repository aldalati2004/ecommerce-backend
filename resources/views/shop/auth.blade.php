<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $register ? 'إنشاء حساب' : 'تسجيل الدخول للمتجر' }}</title>
    <link rel="stylesheet" href="{{ asset('shop-assets/shop.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="brand" href="{{ route('shop.index') }}">المتجر</a>
        <h1>{{ $register ? 'إنشاء حساب زبون' : 'تسجيل الدخول' }}</h1>
        @if (session('verification_status'))
            <p class="notice" role="status">{{ session('verification_status') }}</p>
        @endif
        <form method="post" action="{{ route($register ? 'shop.signup' : 'shop.authenticate') }}" class="fields">
            @csrf
            @if ($register)
                <div class="two-fields">
                    <label>الاسم<input name="f_name" value="{{ old('f_name') }}" autocomplete="given-name" maxlength="50" required></label>
                    <label>الكنية<input name="l_name" value="{{ old('l_name') }}" autocomplete="family-name" maxlength="50" required></label>
                </div>
            @endif
            <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" value="{{ old('email') }}" autocomplete="username" required></label>
            @if ($register)
                <label>رقم الهاتف<input name="phone" type="tel" dir="ltr" value="{{ old('phone') }}" autocomplete="tel" maxlength="40" placeholder="+963…" required></label>
                @if (config('services.vonage.verify_customer_phone'))
                    <button class="auth-switch" type="submit" formaction="{{ route('shop.register-phone-code') }}" formnovalidate>إرسال رمز للهاتف</button>
                    <label>رمز الهاتف<input name="phone_code" dir="ltr" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                @endif
            @endif
            <label>كلمة المرور<input name="password" type="password" dir="ltr" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" minlength="{{ $register ? 8 : 1 }}" required></label>
            @if ($register)
                <label>تأكيد كلمة المرور<input name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" minlength="8" required></label>
            @endif
            @if ($errors->any())
                <ul class="notice error" role="alert">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            <button class="primary">{{ $register ? 'إنشاء الحساب' : 'دخول' }}</button>
        </form>
        <a class="auth-switch" href="{{ route($register ? 'shop.login' : 'shop.register') }}">{{ $register ? 'عندي حساب' : 'إنشاء حساب جديد' }}</a>
        @unless ($register)
            <a class="auth-switch" href="{{ route('shop.verify-email') }}">تأكيد البريد</a>
        @endunless
    </main>
</body>
</html>
