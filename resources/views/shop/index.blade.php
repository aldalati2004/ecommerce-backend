<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>المتجر</title>
    <link rel="stylesheet" href="{{ asset('shop-assets/shop.css') }}">
    @if ($customer)
        <link rel="stylesheet" href="{{ asset('shared-assets/order-notifications.css') }}">
        <script defer src="{{ asset('shared-assets/order-notifications.js') }}"></script>
    @endif
    <script defer src="{{ asset('shop-assets/shop.js') }}"></script>
</head>
<body data-customer="{{ $customer ? '1' : '0' }}" data-login-url="{{ route('shop.login', absolute: false) }}">
    <header class="shop-header">
        <div class="wrap header-inner">
            <a class="brand" href="{{ route('shop.index') }}">المتجر</a>
            <nav aria-label="أقسام المتجر">
                <button type="button" data-section="catalog" aria-current="page">المنتجات</button>
                @if ($customer)
                    <button type="button" data-section="cart">السلة</button>
                    <button type="button" data-section="orders">طلباتي</button>
                @endif
            </nav>
            <div class="account">
                @if ($customer)
                    @include('shared.order-notifications')
                    <span>{{ $customer->f_name }}</span>
                    <form method="post" action="{{ route('shop.logout') }}">@csrf<button class="secondary">خروج</button></form>
                @else
                    <a class="primary" href="{{ route('shop.login') }}">تسجيل الدخول</a>
                @endif
            </div>
        </div>
    </header>

    <main class="wrap">
        <div class="store-bar">
            <div><p class="store-name" id="store-name"></p><h1 id="view-title">المنتجات</h1></div>
            <div class="context">
                <label>المتجر<select id="store" disabled></select></label>
                <label>الفرع<select id="branch" disabled></select></label>
                <label>العملة<select id="currency" disabled></select></label>
            </div>
        </div>
        <p id="notice" class="notice" role="status" hidden></p>
        <section id="content" aria-labelledby="view-title">
            <p class="empty">عم نحمّل المنتجات…</p>
        </section>
        <noscript><p class="notice">فعّل JavaScript لتتصفح المنتجات وتستخدم السلة.</p></noscript>
    </main>
</body>
</html>
