<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('panel-assets/panel.css') }}">
    <link rel="stylesheet" href="{{ asset('shared-assets/order-notifications.css') }}">
    <script defer src="{{ asset('shared-assets/order-notifications.js') }}"></script>
    <script defer src="{{ asset('panel-assets/panel.js') }}"></script>
</head>
<body data-dashboard="{{ $dashboard }}" data-login-url="{{ route('panel.login', absolute: false) }}">
    @php($storeDashboard = in_array($dashboard, ['owner', 'manager'], true))
    @php($staffRoles = ['branch_manager' => 'مدير الفرع', 'branch_accountant' => 'المحاسب', 'store_staff' => 'الكاشير'])
    <div class="shell">
        <aside class="sidebar">
            <div class="brand"><span class="brand-mark" aria-hidden="true"></span> إدارة المتجر</div>
            <nav aria-label="أقسام لوحة الإدارة">
                <button data-section="overview" aria-current="page">نظرة عامة</button>
                @if ($storeDashboard)
                    <button data-section="stores">{{ $dashboard === 'owner' ? 'المتاجر والفروع' : 'إعدادات المتجر' }}</button>
                    <button data-section="team">الفريق</button>
                    <button data-section="inventory">المخزون</button>
                @endif
                @if ($storeDashboard || $dashboard === 'branch-manager')
                    <button data-section="orders">الطلبات</button>
                @endif
                <button data-section="payments">سجل الدفعات</button>
                <button data-section="invoices">الفواتير</button>
            </nav>
            <div class="sidebar-footer">
                <div><strong>{{ $user->f_name }} {{ $user->l_name }}</strong><small>{{ $title }}</small></div>
                <form method="post" action="{{ route('panel.logout') }}">@csrf<button type="submit">خروج</button></form>
            </div>
        </aside>

        <main class="workspace">
            <header class="page-header">
                <h1>{{ $title }}</h1>
                @include('shared.order-notifications')
                @if ($assignedBranch)
                    <div class="location"><strong>{{ $assignedStore->name }}</strong><span>{{ $assignedBranch->name }}</span></div>
                @else
                    <div class="context-selectors">
                        <label>المتجر<select id="store" disabled></select></label>
                        <label>الفرع<select id="branch" disabled></select></label>
                    </div>
                @endif
            </header>

            <div id="notice" class="feedback" role="status" hidden></div>
            <section id="workspace-content" aria-label="محتوى اللوحة" aria-live="polite"></section>
        </main>
    </div>

    @if ($storeDashboard)
        <template id="store-actions">
            <div class="actions-grid">
                @if ($dashboard === 'owner')
                    <form class="panel fields" data-action="createStore">
                        <h3>إنشاء متجر</h3>
                        <label>اسم المتجر<input name="name" required maxlength="255"></label>
                        <label>رمز المتجر<input name="slug" dir="ltr" required maxlength="64" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"></label>
                        <button class="primary">إنشاء المتجر</button>
                    </form>
                @endif
                <form class="panel fields" data-action="updateStore" data-requires-store>
                    <h3>اسم المتجر</h3>
                    <label>الاسم<input name="name" required maxlength="255"></label>
                    <button class="primary">حفظ الاسم</button>
                </form>
                <form class="panel fields" data-action="createBranch" data-requires-store>
                    <h3>إضافة فرع</h3>
                    <label>اسم الفرع<input name="name" required maxlength="255"></label>
                    <label>رمز الفرع<input name="slug" dir="ltr" required maxlength="64" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"></label>
                    <button class="primary">إضافة الفرع</button>
                </form>
                <form class="panel fields" data-action="updateBranch" data-requires-branch>
                    <h3>اسم الفرع المحدد</h3>
                    <label>الاسم<input name="name" required maxlength="255"></label>
                    <button class="primary">حفظ الاسم</button>
                </form>
                <form class="panel fields" data-action="uploadQr" data-requires-store enctype="multipart/form-data">
                    <h3>باركود استلام شام كاش</h3>
                    <label>صورة الباركود<input name="qr_image" type="file" accept="image/png,image/jpeg,image/webp" required></label>
                    <button class="primary">رفع الباركود</button>
                </form>
                <form class="panel fields" data-action="updateRate" data-requires-store hidden>
                    <h3>سعر الليرة</h3>
                    <label>عدد الليرات لكل دولار<input name="rate" dir="ltr" inputmode="decimal" required></label>
                    <button class="primary">حفظ سعر الصرف</button>
                </form>
            </div>
        </template>
        <template id="team-actions">
            <div class="actions-grid">
                @if ($dashboard === 'owner')
                    <form class="panel fields" data-action="createAccount">
                        <h3>إنشاء حساب عمل</h3>
                        <label>الاسم<input name="f_name" required maxlength="50" autocomplete="off"></label>
                        <label>الكنية<input name="l_name" required maxlength="50" autocomplete="off"></label>
                        <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" required autocomplete="off"></label>
                        <label>كلمة المرور<input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
                        <label>تأكيد كلمة المرور<input name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></label>
                        <button class="primary">إنشاء الحساب</button>
                    </form>
                    <form class="panel fields" data-action="assignManager" data-requires-store>
                        <h3>تعيين مدير المتجر</h3>
                        <label>رقم حساب المدير<input name="user_id" type="number" min="1" required></label>
                        <button class="primary">تعيين المدير</button>
                    </form>
                @endif
                <form class="panel fields" data-action="createStaff" data-requires-branch>
                    <h3>إضافة موظف للفرع المحدد</h3>
                    <label>الدور<select name="role">@foreach ($staffRoles as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
                    <label>الاسم<input name="f_name" required maxlength="50" autocomplete="off"></label>
                    <label>الكنية<input name="l_name" required maxlength="50" autocomplete="off"></label>
                    <label>البريد الإلكتروني<input name="email" type="email" dir="ltr" required autocomplete="off"></label>
                    <label>كلمة المرور<input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
                    <label>تأكيد كلمة المرور<input name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></label>
                    <button class="primary">إنشاء حساب الموظف</button>
                </form>
                <form class="panel fields" data-action="assignStaff" data-requires-branch>
                    <h3>تعيين دور وفرع لموظف</h3>
                    <label>رقم حساب الموظف<input name="user_id" type="number" min="1" required></label>
                    <label>الدور<select name="role">@foreach ($staffRoles as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
                    <button class="primary">حفظ التعيين</button>
                </form>
            </div>
        </template>
    @endif
</body>
</html>
