<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>دخول لوحة المتجر</title>
    <link rel="stylesheet" href="{{ asset('panel-assets/panel.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="brand"><span class="brand-mark" aria-hidden="true"></span> إدارة المتجر</div>
        <h1>تسجيل الدخول</h1>
        <p>استخدم حساب العمل للانتقال إلى لوحة صلاحياتك.</p>
        <form method="post" action="{{ route('panel.authenticate') }}" class="fields">
            @csrf
            <label>البريد الإلكتروني<input type="email" name="email" dir="ltr" value="{{ old('email') }}" required autocomplete="username" autofocus></label>
            <label>كلمة المرور<input type="password" name="password" dir="ltr" required autocomplete="current-password"></label>
            @if ($errors->any())
                <p class="feedback error" role="alert">{{ $errors->first() }}</p>
            @endif
            <button type="submit" class="primary">دخول</button>
        </form>
    </main>
</body>
</html>
