<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تأكيد البريد الإلكتروني</title>
    <link rel="stylesheet" href="{{ asset('shop-assets/shop.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="brand" href="{{ route('shop.index') }}">المتجر</a>
        <h1>تأكيد البريد الإلكتروني</h1>
        @if (session('verification_status'))
            <p class="notice" role="status">{{ session('verification_status') }}</p>
        @endif
        <form method="post" action="{{ route('shop.submit-email-code') }}" class="fields">
            @csrf
            <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" value="{{ old('email', session('verification_email')) }}" autocomplete="email" maxlength="255" required></label>
            <label>كود التأكيد ({{ $codeLength }} محرفًا)
                <input name="code" type="text" dir="ltr" autocomplete="one-time-code" autocapitalize="none" spellcheck="false" pattern="{{ $codeFormat }}" minlength="{{ $codeLength }}" maxlength="{{ $codeLength }}" title="بيحتوي على أحرف كبيرة وصغيرة وأرقام وشرطة سفلية (_)" required>
            </label>
            @if ($errors->any())
                <ul class="notice error" role="alert">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            <button class="primary">تأكيد الكود</button>
            <button class="secondary" formaction="{{ route('shop.resend-email-code') }}" formnovalidate>إعادة إرسال الكود</button>
        </form>
        <a class="auth-switch" href="{{ route('shop.login') }}">تسجيل الدخول</a>
    </main>
</body>
</html>
