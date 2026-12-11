# تثبيت الباك إند الحالي

خط البداية Laravel `c14e52c` على `main`. فرع التنفيذ `codex/backend-stabilization`. فحص القاعدة بدأ من 265 اختباراً ناجحاً على SQLite، واثنين خاصّين بـ PostgreSQL تم تخطّيهما. كشفت حزمة التتبّع الأعطال الثلاثة كما هي موثّقة قبل الإصلاح. الفرونت `4c60bcc` للقراءة فقط.

| البند | الحالة | الدليل والقرار | الملفات والاختبار |
| --- | --- | --- | --- |
| AUTH-01 | أُصلحت واختُبرت | API الدخول لم يكن مقيّداً. مسارا الويب يملكان throttle مسبقاً. أضفت عداداً للهوية المطبّعة وآخر للعنوان الشبكي الذي يحدده Laravel. | `routes/auth.php`، `AppServiceProvider`، `LoginRequest` و`LoginController`. اختبارات HTTP للحد والنافذة والبريد والهاتف ورفض تجاوز IP بترويسة مزوّرة. |
| ORDERS-01 | أُصلحت واختُبرت | الرد كان يجلب عنوان الحساب القابل للتعديل. Checkout يحفظ النسخة داخل معاملته. عرض الطلب والفاتورة يستخدم نفس المصدر. | `OrderAddressSnapshot`، `SaleOrders`، المتحكمات والترحيل الموصوف أدناه. اختبارات تعديل/حذف العنوان، طلب بعد التعديل، عزل وصول العنوان، إعادة backfill والبيانات المفقودة. |
| ORDERS-02 | أُصلحت واختُبرت | الإلغاء كان ينجح حتى لو لم يحدث الاسترجاع. يرفض الآن 422 قبل تعديل أي كمية عند غياب أي سجل مخزون مطلوب. | `CancelOrder` ورسائل اللغتين. HTTP للزبون والإدارة، عدم كتابة إشعار عند الفشل، وإلغاء متزامن على PostgreSQL. |
| تعديل الهاتف والبريد | أُصلحت واختُبرت | SQLite أعاد الرقم كما أدخله المستخدم. أصبح نفس تطبيع الهاتف المستخدم في الدخول، وفحص uniqueness يستثني حساب الطلب المستهدف. أخطاء قيد الهاتف أو البريد تحت التزامن تُربط بحقلهما. | `UpdateUserRequest`، `UpdateAccount` وواجهتا تحديث الحساب. HTTP للصيغ المتكافئة، المالك، تطابق رقم آخر، التحقق من البريد ودخول الزبون بالرقم الجديد. |
| التحصيل عبر طريقة قديمة | أُصلحت واختُبرت | الاختبار أعاد إنتاج إنشاء فاتورة قبل القبض. أصبح التحصيل يتحقق من المبلغ والعملة ويصدر أو يعيد فاتورة واحدة. | `ConfirmCashPayment` ومسارا `PaymentController`، `Invoices` وCheckout. HTTP للتحصيل المضبوط، نقص وزيادة وعملة خاطئة، التكرار، والاحتفاظ بفاتورة تاريخية غير محصّلة. |
| إنشاء دفعة لطلب قديم | أُصلحت واختُبرت | فحص التكرار كان خارج قفل الطلب. أصبح تحت نفس قفل الطلب المستخدم للإلغاء والتحصيل وأي ردّ مكرر 422. | `User/PaymentController` واختبارات `HPaymentsTest` و`StoreIsolationTest`. |
| الإرجاع للمخزون | أُصلحت واختُبرت | عملية الاستلام الآن تثبّت المتجر والفرع من الطلب وتستعملهما في تحديث مخزون الصنف. | `ManageOrderReturns` و`OrderFulfillmentTest` وتزامن الاستلام والاسترداد. |
| DB-01 | أُصلحت واختُبرت | الاختبارات تشغّل عمليتي HTTP مستقلتين بتوكنات اختبار حقيقية. اتصال ثالث يمسك الصف حتى يؤكد `pg_stat_activity` أن العمليتين تنتظران قفلاً. | `PostgresCommerceConcurrencyTest` و`postgres-http-worker.php`. CI يشملهما من حزمة Regression على PostgreSQL. |
| جلسات الحساب | مثبتة بالكود واختُبرت | توكنات API الفعلية والجلسة بعد حذف الحساب لا تستعيد المصادقة. الطلبات والدفعات والفواتير تبقى. استعادة كلمة المرور تلغي التوكنات والجلسات المسجلة. | `BackendStabilizationTest`، `CustomerPasswordResetTest`، `StorefrontTest`. |
| إعادة التحقق لتعديل حساب موثّق | تحتاج قراراً محدداً | سياسة التعديل الحالية تستند إلى الجلسة. تغيير البريد يعيد التحقق. إضافة `current_password` أو إلغاء الجلسات عند تعديل كلمة المرور عبر الملف سيغيّر عقد العملاء. | سجّلت الأثر في [تسليم الفرونت](../api/frontend-handoff.md). |
| Next.js وFlutter | مثبت بالقراءة للويب، التشغيل مستقل | فُحص registry ومسارات Next.js. تجربة العميل هي عمل تسليم منفصل. | [جرد الربط](../api/frontend-coverage.md). |

## التشغيل والبيانات القديمة

- ضبط الدخول من `API_LOGIN_IDENTITY_ATTEMPTS` الافتراضي 8 في الدقيقة و`API_LOGIN_IP_ATTEMPTS` الافتراضي 300 في الدقيقة. العدادان يحسبان الطلبات ضمن النافذة، والحد الشبكي أعلى لاستيعاب سيرفر Next.js. راقب الحمل قبل تغيير القيم. حافظ على إعداد trusted proxies الحالي. لا تمنح الثقة لمجرد وجود `X-Forwarded-For`.
- الترحيل الجديد `2026_12_11_000001_snapshot_order_shipping_addresses.php` يضيف `sale_orders.address_snapshot`. ينسخ على دفعات من 500 فقط عند وجود عنوان يطابق مالك الطلب، بما فيه العنوان المحذوف منطقياً، ويكتب عند كون الحقل فارغاً فقط. يوسم المصدر `backfill_current_address` للإشارة إلى أن البيانات كانت متاحة وقت النسخ. لو عُدّل العنوان قبل الترحيل فلا يمكن إثبات نسخته الأصلية. العنوان المفقود أو غير المطابق يبقى `null`.
- عند نشر الترحيل لاحقاً، أوقف كتابة الطلبات في نافذة الترقية وخذ نسخة احتياطية. اختبر حجم الدفعات على نسخة آمنة. إذا انقطع الترحيل قبل اكتماله، إعادة تشغيل الترحيل تجمع الصفوف المتبقية دون استبدال النسخ. الرجوع للتطبيق السابق مع إبقاء العمود يحتفظ بالنسخ. `down()` يسقطها، لذا احفظها قبل إسقاط العمود. الترحيلات القديمة ذات التراجع غير الآمن لا تُشغّل جماعياً على بيانات موجودة.
- الفواتير القديمة غير المحصّلة تبقى في السجل الإداري. الزبون يراها عند وجود دفعة مثبتة بحالة `paid`. إذا وجدت فاتورة سابقة عند تأكيد الدفعة يعود رقمها نفسه. الفاتورة المحصّلة تبقى عند تغيّر الشحنة أو تسجيل مرتجع.
- رمز تأكيد الدفع، المبلغ، العملة وتسجيل دور المؤكد مقتصرة على المسارات الحالية. تأكيد قديم بلا مبلغ أو عملة يرجع 422. قيود المحاكاة بقيت كما كانت. استرداد `refunded` تسجيل لمعاملة خارج المتجر.

## نطاق التحقق

تغطي الاختبارات القائمة السلة وتسعير الشحن، المخزون، قواعد الشحن، المرتجعات والاسترداد، متجر الزبون وعضوية الفروع، عزل QR وإشعارات الأدوار. لا تمتد النتيجة لأي مزود دفع أو بريد أو SMS فعلي. أمر PostgreSQL في [إرشادات الاختبار](testing.md) يفرض اتصال loopback وقاعدتي اختبار مستقلتين. اختبارات التزامن تعيد بناء قاعدة الاختبار المتخصصة فقط كي يمكن للعمال قراءة Fixtures مثبتة.

في أول تشغيل كامل بعد الإصلاح، كشفت أربعة اختبارات قديمة افتراضات عن الفاتورة قبل الدفع وعن تأكيد التحويل البنكي من دون مبلغ. عدّلت إعدادها لتثبت حقوق الوصول على فواتير مدفوعة وإخفاء القديمة غير المدفوعة، وتتحقق من وقت الإصدار والفرع بعد القبض. كشف PostgreSQL كذلك أن مبلغين في ردّ الفاتورة يصلان كسلاسل عشرية. وُسّع مخطط Swagger ليطابق الاستجابتين الفعليتين.

| أمر التحقق | البيئة | النتيجة الفعلية |
| --- | --- | --- |
| `artisan test --testsuite=Regression --compact --display-warnings --fail-on-warning` | PHP 8.5.12 / SQLite في الذاكرة | 276 ناجح، 0 فاشل، 10 تخطيات خاصة بـ PostgreSQL، 0 تحذيرات، 33,491 assertion. |
| الأمر نفسه | PHP 8.5.12 / PostgreSQL 18.7 على loopback | 286 ناجح، 0 فاشل، 0 تخطيات، 0 تحذيرات، 33,569 assertion. |
| `artisan test --filter PostgresCommerceConcurrencyTest` | PostgreSQL 18.7 | 8 ناجحة، 112 assertion. تغطي آخر كمية، تكرار Checkout، تكرار الإلغاء والتأكيد، مرجع شام كاش بين طلبين، التحصيل أو الشحن مقابل الإلغاء، وتكرار الاستلام والاسترداد. |
| اختبار ترحيل العناوين ضمن Regression | المحركان | نجح إنشاء القاعدة، وترقية بيانات سابقة، واستكمال backfill، والرجوع إلى المخطط السابق في الاختبار ثم إعادة الترقية. |
| مقارنة عقود Laravel وتوليد Swagger | PHP 8.5.12 | نفس المسارات الـ159 والصلاحيات والنطاق. تغيّر middleware الدخول وحده من سجل التوجيه. الملف المولد مطابق عند إعادة التوليد من نسخة نظيفة. |
| PHP lint، Pint و`git diff --check` | محلي | نجحت على الملفات المعدلة. |
| `composer audit --locked --abandoned=report --format=json` مع بوابة المشروع | Composer 2.11.1 | صفر تنبيهات ثغرات. الاستثناء الحالي الوحيد `doctrine/annotations`. القفل والتبعيات كما في خط البداية. |

الفحص محلي. GitHub Actions ما زال ينتظر نسخة مرفوعة من التعديلات. فرع الفرونت بقي نظيفاً. [جرد الشاشة الحالية](../api/frontend-coverage.md) · [تسليم العقود](../api/frontend-handoff.md)

## ملفات المراجعة

| المجموعة | الملفات والغرض |
| --- | --- |
| الدخول | `routes/auth.php`، `config/auth.php`، `app/Providers/AppServiceProvider.php`، `app/Http/Requests/Auth/LoginRequest.php`، `RegisterRequest.php`، `app/Http/Controllers/Auth/LoginController.php`، `app/Domain/Customers/CustomerEmail.php`. تطبيع البريد والمحدد الشبكي ومحدد الهوية. |
| الحساب | `app/Http/Requests/User/UpdateUserRequest.php`، `app/Domain/Customers/UpdateAccount.php`، `app/Http/Controllers/User/UserController.php`، `Admin/UserController.php`. التحقق من الحقول الاختيارية ومعالجة تعارض التفرد. |
| العنوان والطلبات | `app/Domain/Orders/OrderAddressSnapshot.php`، `app/Models/SaleOrders.php`، ترحيل 11 ديسمبر، `app/Http/Requests/SaleOrder/StoreSaleOrder.php`، متحكما `User/SaleOrdersController.php` و`Admin/SaleOrdersController.php` ومتحكما `InvoiceController.php`. حفظ العنوان وقراءته والتحقق منه. |
| الإلغاء والمخزون | `app/Domain/Orders/CancelOrder.php`، `ManageOrderReturns.php`، `lang/ar/orders.php` و`lang/en/orders.php`. منع الاسترجاع الجزئي وإرجاع المرتجع إلى الفرع الأصلي. قفل المخزون المتسق مع Checkout ضمن متحكم الطلب. |
| التحصيل | `app/Domain/Payments/ConfirmCashPayment.php`، `app/Models/Payment.php` و`Invoices.php`، متحكما `Admin/PaymentController.php` و`User/PaymentController.php`. تحقق التحصيل وترتيب الأقفال وإصدار الفاتورة وإظهارها. |
| عقد الـ API | `app/Http/Docs/Schemas/OrderCancellationValidation.php` وملفات `ReviewedAdminResponses.php` و`ReviewedSharedResponses.php` و`ReviewedUserResponses.php`، `storage/api-docs/api-docs.json`، `docs/api/contracts/baseline.json` و`tests/Feature/ApiContractTest.php`. مصدر العقد والتوليد والتحقق. |
| الاختبارات | `tests/Feature/BackendStabilizationTest.php`، `AuthorizationTest.php`، `PaymentsTest.php`، `StoreIsolationTest.php`، `tests/Audit/KInvoicesTest.php`، `tests/Database/OrderAddressMigrationTest.php` و`PostgresCommerceConcurrencyTest.php` و`tests/Support/postgres-http-worker.php`. انتقلت توقعات الأعطال الثلاثة إلى Regression وأزيل ملف KnownIssues القديم. |
| CI والتسليم | `.github/workflows/backend.yml`، `phpunit.xml`، `docs/quality/testing.md` وهذا التقرير. [جرد الربط](../api/frontend-coverage.md) و[تسليم الفرونت](../api/frontend-handoff.md). |
