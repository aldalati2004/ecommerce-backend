# تغطية واجهات الإدارة

الجرد مأخوذ من `php artisan route:list --path=api --json`، وعقود الإدخال من الـForm Requests والـControllers. عمليات المتجر والفرع تختار سياقها من Laravel قبل جلب السجلات. عند مدير المتجر يطابق Laravel المتجر والتعيين، وعند موظف الفرع يطابق الفرع وقائمة المسارات المسموحة أيضاً. السوبر أدمن يختار المتجر والفرع عند تنفيذ عملية محددة.

| HTTP | مسار Laravel | الصلاحية | النطاق | الشاشة أو الإجراء |
| --- | --- | --- | --- | --- |
| GET | `/api/AdminSpecification` | `view specification` | المتجر | المواصفات · القائمة |
| POST | `/api/AdminSpecification` | `add specification` | المتجر | المواصفات · إضافة |
| GET | `/api/AdminSpecification/{id}` | `view specification` | المتجر | المواصفات · التفاصيل |
| PUT | `/api/AdminSpecification/{id}` | `update specification` | المتجر | المواصفات · تعديل |
| DELETE | `/api/AdminSpecification/{id}` | `delete specification` | المتجر | المواصفات · حذف |
| GET | `/api/Admincurrencies` | `view currencies` | المتجر | العملات وأسعار الصرف · القائمة |
| POST | `/api/Admincurrencies` | `view currencies + manage currencies` | المتجر | العملات وأسعار الصرف · إضافة |
| GET | `/api/Admincurrencies/{id}` | `view currencies` | المتجر | العملات وأسعار الصرف · التفاصيل |
| PUT | `/api/Admincurrencies/{id}` | `view currencies + manage currencies` | المتجر | العملات وأسعار الصرف · تعديل |
| DELETE | `/api/Admincurrencies/{id}` | `view currencies + manage currencies` | المتجر | العملات وأسعار الصرف · حذف |
| GET | `/api/Admincurrencies/{id}/history` | `view currencies` | المتجر | العملات وأسعار الصرف · سجل أسعار الصرف |
| GET | `/api/Admininventory` | `view inventories` | المتجر والفرع | المخزون · القائمة |
| POST | `/api/Admininventory` | `add inventories` | المتجر والفرع | المخزون · إضافة |
| PUT | `/api/Admininventory` | `update inventories` | المتجر والفرع | المخزون · صرف كمية |
| GET | `/api/Admininventory/{id}` | `view inventories` | المتجر والفرع | المخزون · التفاصيل |
| PUT | `/api/Admininventory/{id}` | `update inventories` | المتجر والفرع | المخزون · تعديل |
| GET | `/api/Admininvoices` | `view invoices` | المتجر والفرع | الفواتير · القائمة |
| GET | `/api/Admininvoices/{id}` | `view invoices` | المتجر والفرع | الفواتير · التفاصيل |
| GET | `/api/Adminvariantspecification` | `view variantspecification` | المتجر | قيم المواصفات للأصناف · القائمة |
| POST | `/api/Adminvariantspecification` | `add variantspecification` | المتجر | قيم المواصفات للأصناف · إضافة |
| GET | `/api/Adminvariantspecification/{id}` | `view variantspecification` | المتجر | قيم المواصفات للأصناف · التفاصيل |
| PUT | `/api/Adminvariantspecification/{id}` | `update variantspecification` | المتجر | قيم المواصفات للأصناف · تعديل |
| DELETE | `/api/Adminvariantspecification/{id}` | `delete variantspecification` | المتجر | قيم المواصفات للأصناف · حذف |
| GET | `/api/CartAdmin` | `view carts` | المتجر والفرع | سلال التسوّق · القائمة |
| GET | `/api/Product` | `view products` | المتجر | المنتجات · القائمة |
| POST | `/api/Product` | `create products` | المتجر | المنتجات · إضافة |
| GET | `/api/Product/{id}` | `view products` | المتجر | المنتجات · التفاصيل |
| PUT | `/api/Product/{id}` | `update products` | المتجر | المنتجات · تعديل |
| DELETE | `/api/Product/{id}` | `delete products` | المتجر | المنتجات · حذف |
| POST | `/api/addimage` | `add images` | المتجر | صور المنتجات · إضافة |
| GET | `/api/admin/manager-session` | مدير المتجر المعيّن | المتجر | لوحة مدير المتجر · فحص الجلسة |
| GET | `/api/admin/owner-session` | `super_admin` | المنصة | لوحة السوبر أدمن · فحص الجلسة |
| POST | `/api/admin/payment-methods/sham-cash/qr` | `update paymentMethods` | المتجر | طرق الدفع · رفع أو تبديل باركود شام كاش |
| POST | `/api/admin/payment-sandbox/visa` | `confirm payment` | المتجر | اختبار Visa · تشغيل محاكاة معزولة · بيئة local أو testing |
| GET | `/api/admin/staff-workspace` | دور فرعي معيّن | المتجر والفرع | مساحة الفرع · فحص الجلسة |
| GET | `/api/admin/stores` | السوبر أدمن أو مدير المتجر وفق التعيين (المدير يرى متجره فقط) | المنصة | كل المتاجر · القائمة ومحدد المتجر |
| POST | `/api/admin/stores` | `super_admin` | المنصة | كل المتاجر · إضافة متجر |
| PUT | `/api/admin/stores/{store}` | السوبر أدمن أو مدير المتجر المعيّن | المتجر | إعدادات المتجر · تعديل الاسم |
| POST | `/api/admin/stores/{store}/branches` | السوبر أدمن أو مدير المتجر المعيّن | المتجر | الفروع · إضافة فرع |
| PUT | `/api/admin/stores/{store}/branches/{branch}` | السوبر أدمن أو مدير المتجر المعيّن | المتجر | الفروع · تعديل اسم فرع |
| PUT | `/api/admin/stores/{store}/manager` | `super_admin` | المنصة | كل المتاجر · تعيين حساب مدير موجود |
| POST | `/api/admin/stores/{store}/manager` | `super_admin` | المنصة | كل المتاجر · إنشاء حساب مدير وتعيينه |
| GET | `/api/admin/stores/{store}/staff` | السوبر أدمن أو مدير المتجر المعيّن | المتجر | الموظفون والصلاحيات · قائمة الفريق |
| POST | `/api/admin/stores/{store}/staff` | السوبر أدمن أو مدير المتجر المعيّن | المتجر | الموظفون والصلاحيات · إضافة موظف |
| PUT | `/api/admin/stores/{store}/staff/{user}` | السوبر أدمن أو المدير لموظفي متجره | المتجر | الموظفون والصلاحيات · ربط حساب أو تغيير الدور والفرع |
| DELETE | `/api/admin/stores/{store}/staff/{user}` | `super_admin` | المتجر | الموظفون والصلاحيات · إزالة صلاحية الموظف |
| DELETE | `/api/delAdressByAdmin/{id}/admin` | `super_admin` | المنصة | عناوين المستخدمين · حذف |
| DELETE | `/api/delShMethByAdmin/{id}/admin` | `delete shippingmethod` | المتجر | طرق الشحن · حذف |
| DELETE | `/api/deleteimage/{id}` | `delete images` | المتجر | صور المنتجات · حذف |
| DELETE | `/api/deletevariant/{id}` | `delete variantProducts` | المتجر | أصناف المنتجات · حذف |
| DELETE | `/api/destroyBrand/{id}` | `delete brands` | المتجر | العلامات التجارية · حذف |
| DELETE | `/api/destroyCategoyr/{id}` | `delete categories` | المتجر | التصنيفات · حذف |
| GET | `/api/getAllShippingMethodsByAdmin` | `view shippingmethod` | المتجر | طرق الشحن · القائمة |
| GET | `/api/getShippingMethodByAdmin/{id}` | `view shippingmethod` | المتجر | طرق الشحن · التفاصيل |
| GET | `/api/indexBrand` | `view brands` | المتجر | العلامات التجارية · القائمة |
| GET | `/api/indexCategory` | `view categories` | المتجر | التصنيفات · القائمة |
| GET | `/api/notifications` | الحساب صاحب الإشعار ضمن الفرع | المتجر والفرع | الإشعارات · القائمة والعدد غير المقروء |
| PATCH | `/api/notifications/read-all` | الحساب صاحب الإشعار ضمن الفرع | المتجر والفرع | الإشعارات · تعليم الكل كمقروء |
| PATCH | `/api/notifications/{id}/read` | الحساب صاحب الإشعار ضمن الفرع | المتجر والفرع | الإشعارات · تعليم إشعار كمقروء |
| GET | `/api/paymentmethod` | `view paymentMethods` | المتجر | طرق الدفع · القائمة |
| POST | `/api/paymentmethod` | `add paymentMethods` | المتجر | طرق الدفع · إضافة |
| GET | `/api/paymentmethod/{id}` | `view paymentMethods` | المتجر | طرق الدفع · التفاصيل |
| PUT | `/api/paymentmethod/{id}` | `update paymentMethods` | المتجر | طرق الدفع · تعديل |
| DELETE | `/api/paymentmethod/{id}` | `delete paymentMethods` | المتجر | طرق الدفع · حذف |
| GET | `/api/payments` | `view payment` | المتجر والفرع | المدفوعات · القائمة |
| GET | `/api/payments/{id}` | `view payment` | المتجر والفرع | المدفوعات · التفاصيل |
| PATCH | `/api/payments/{id}/confirm` | `confirm payment` | المتجر والفرع | المدفوعات · تسجيل نتيجة التحقق |
| GET | `/api/saleOrder` | `view saleOrder` | المتجر والفرع | الطلبات · القائمة |
| GET | `/api/saleOrder/{id}` | `view saleOrder` | المتجر والفرع | الطلبات · التفاصيل |
| PATCH | `/api/saleOrder/{id}/returns/{returnId}` | `update saleOrder` | المتجر والفرع | تفاصيل الطلب · قبول المرتجع أو رفضه أو استلامه أو تسجيل استرداده |
| PATCH | `/api/saleOrder/{id}/shipment` | `update saleOrder` | المتجر والفرع | تفاصيل الطلب · تحديث الشحنة |
| PATCH | `/api/saleOrder/{order_id}/cancel` | `update saleOrder` | المتجر والفرع | الطلبات · إلغاء الطلب |
| GET | `/api/shAddressAdmin` | `super_admin` | المنصة | عناوين المستخدمين · القائمة |
| GET | `/api/showBrand/{id}` | `view brands` | المتجر | العلامات التجارية · التفاصيل |
| GET | `/api/showCategory/{id}` | `view categories` | المتجر | التصنيفات · التفاصيل |
| GET | `/api/showVariant` | `view variantProducts` | المتجر | أصناف المنتجات · القائمة |
| GET | `/api/showVariant/{id}` | `view variantProducts` | المتجر | أصناف المنتجات · التفاصيل |
| POST | `/api/storeAddressAdmin/{id}/address` | `super_admin` | المنصة | عناوين المستخدمين · إضافة |
| POST | `/api/storeBrand` | `create brands` | المتجر | العلامات التجارية · إضافة |
| POST | `/api/storeCategory` | `create categories` | المتجر | التصنيفات · إضافة |
| POST | `/api/storeShippingMByAdmin` | `create shippingmethod` | المتجر | طرق الشحن · إضافة |
| GET | `/api/stores` | `عام` | المنصة | المتاجر · قائمة المتاجر العامة |
| GET | `/api/stores/{store}/branches` | `عام` | المتجر | إعدادات المتجر والفروع · قائمة الفروع |
| POST | `/api/storevariant` | `add variantProducts` | المتجر | أصناف المنتجات · إضافة |
| PUT | `/api/updateAdressByAdmin/{id}/admin` | `super_admin` | المنصة | عناوين المستخدمين · تعديل |
| PUT | `/api/updateBrand/{id}` | `update brands` | المتجر | العلامات التجارية · تعديل |
| PUT | `/api/updateCategory/{id}` | `update categories` | المتجر | التصنيفات · تعديل |
| PUT | `/api/updateSHMethByAdmin/{id}/admin` | `update shippingmethod` | المتجر | طرق الشحن · تعديل |
| PUT | `/api/updateVariant/{id}` | `update variantProducts` | المتجر | أصناف المنتجات · تعديل |
| PUT | `/api/updateimage/{id}` | `update images` | المتجر | صور المنتجات · تعديل |
| GET | `/api/userAdmin` | `super_admin + view users` | المنصة | حسابات المستخدمين · القائمة |
| POST | `/api/userAdmin` | `super_admin + create users` | المنصة | حسابات المستخدمين · إضافة |
| GET | `/api/userAdmin/{id}` | `super_admin + view users` | المنصة | حسابات المستخدمين · التفاصيل |
| PUT | `/api/userAdmin/{id}` | `super_admin + update users` | المنصة | حسابات المستخدمين · تعديل |
| DELETE | `/api/userAdmin/{id}` | `super_admin + delete users` | المنصة | حسابات المستخدمين · حذف |
| GET | `/api/{id}/shAddressAdmin` | `super_admin` | المنصة | عناوين المستخدمين · التفاصيل |

## المصادقة ومسارات التشغيل

| المسار | الاستخدام |
| --- | --- |
| `POST /api/login` | `audience=workspace` يجعل Laravel يحدد الوجهة ويرجع هوية الحساب وأدواره. القيم السابقة لـ`audience` تبقى متوافقة. |
| `POST /api/logout` | إلغاء توكن Sanctum للجلسة النشطة. |
| `GET /api/user` | مسار الحساب العام الموجود، وتستخدم اللوحات مسارات الجلسة المحددة في الجدول. |
| `/login` | تسجيل الدخول الموحّد في Next.js. |
| `/panel/owner` ثم `/panel/owner/operations` | متاجر المنصة وعمليات المتجر والفرع المحددين. |
| `/panel` ثم `/panel/operations` | مدير المتجر، ضمن متجره. |
| `/panel/staff` | مدير الفرع أو المحاسب أو الكاشير حسب التعيين. |
| `/shop` | المتجر العام ومساحة الزبون. |

مسار `POST /api/payment-sandbox/sham-cash/{order}/confirm` خاص بمالك الطلب في بيئة اختبار SQLite عند تفعيل إعداد الاختبار. التحقق اليدوي في لوحة الإدارة مرتبط بـ`PATCH /api/payments/{id}/confirm`. لا يوجد مسار إداري للاستعادة أو التصدير أو تقرير مالي موحّد في الجرد الحالي.

أوامر التشغيل المحلية من مجلدي المشروع.

```powershell
Set-Location 'E:\Ecommerce\pro2'
& "$env:USERPROFILE\.config\herd\bin\php85\php.exe" artisan serve --host=127.0.0.1 --port=8011 --no-reload
```

```powershell
Set-Location 'E:\Ecommerce\frontend'
npm run dev -- --hostname 127.0.0.1 --port 3000
```

إذا كان `php` يشير إلى إصدار PHP المتوافق مع Composer، يمكن استخدامه مباشرة بدل مسار Herd. فحص الواجهة بـ`npm run lint` و`npm run build`، وفحص Laravel بـ`php artisan test`.
