# Controller and operation inventory

Laravel runtime registration is the route source. Method targets are matched to declared public methods using PHP's case-insensitive method names and invokable-controller convention. Non-public methods are internal by visibility. The abstract base controller declares no public action.

| Controller | Public method | Surface | Registered method and path |
| --- | --- | --- | --- |
| `Admin/AddressController` | `index` | API | `GET /api/shAddressAdmin` |
| `Admin/AddressController` | `show` | API | `GET /api/{id}/shAddressAdmin` |
| `Admin/AddressController` | `store` | API | `POST /api/storeAddressAdmin/{id}/address` |
| `Admin/AddressController` | `update` | API | `PUT /api/updateAdressByAdmin/{id}/admin` |
| `Admin/AddressController` | `delete` | API | `DELETE /api/delAdressByAdmin/{id}/admin` |
| `Admin/BrandController` | `index` | API | `GET /api/indexBrand` |
| `Admin/BrandController` | `show` | API | `GET /api/showBrand/{id}` |
| `Admin/BrandController` | `store` | API | `POST /api/storeBrand` |
| `Admin/BrandController` | `update` | API | `PUT /api/updateBrand/{id}` |
| `Admin/BrandController` | `destroy` | API | `DELETE /api/destroyBrand/{id}` |
| `Admin/CartController` | `index` | API | `GET /api/CartAdmin` |
| `Admin/CartController` | `show` | API | `GET /api/CartAdmin/{id}` |
| `Admin/CategoryController` | `index` | API | `GET /api/indexCategory` |
| `Admin/CategoryController` | `show` | API | `GET /api/showCategory/{id}` |
| `Admin/CategoryController` | `store` | API | `POST /api/storeCategory` |
| `Admin/CategoryController` | `update` | API | `PUT /api/updateCategory/{id}` |
| `Admin/CategoryController` | `destroy` | API | `DELETE /api/destroyCategoyr/{id}` |
| `Admin/CommerceOverviewController` | `__invoke` | API | `GET /api/admin/overview` |
| `Admin/CurrencyController` | `index` | API | `GET /api/Admincurrencies` |
| `Admin/CurrencyController` | `store` | API | `POST /api/Admincurrencies` |
| `Admin/CurrencyController` | `show` | API | `GET /api/Admincurrencies/{id}` |
| `Admin/CurrencyController` | `update` | API | `PUT /api/Admincurrencies/{id}` |
| `Admin/CurrencyController` | `destroy` | API | `DELETE /api/Admincurrencies/{id}` |
| `Admin/CurrencyController` | `history` | API | `GET /api/Admincurrencies/{id}/history` |
| `Admin/FulfillmentController` | `shipment` | API | `PATCH /api/saleOrder/{id}/shipment` |
| `Admin/FulfillmentController` | `updateReturn` | API | `PATCH /api/saleOrder/{id}/returns/{returnId}` |
| `Admin/InventoryController` | `index` | API | `GET /api/Admininventory` |
| `Admin/InventoryController` | `show` | API | `GET /api/Admininventory/{id}` |
| `Admin/InventoryController` | `store` | API | `POST /api/Admininventory` |
| `Admin/InventoryController` | `Internal_Issuance` | API | `PUT /api/Admininventory` |
| `Admin/InventoryController` | `update` | API | `PUT /api/Admininventory/{id}` |
| `Admin/InvoiceController` | `index` | API | `GET /api/Admininvoices` |
| `Admin/InvoiceController` | `show` | API | `GET /api/Admininvoices/{id}` |
| `Admin/ManagerSessionController` | `__invoke` | API | `GET /api/admin/manager-session` |
| `Admin/OwnerSessionController` | `__invoke` | API | `GET /api/admin/owner-session` |
| `Admin/PaymentController` | `__construct` | Internal constructor | Dependency injection |
| `Admin/PaymentController` | `index` | API | `GET /api/payments` |
| `Admin/PaymentController` | `show` | API | `GET /api/payments/{id}` |
| `Admin/PaymentController` | `confirmpayment` | API | `PATCH /api/payments/{id}/confirm` |
| `Admin/PaymentMethosController` | `index` | API | `GET /api/paymentmethod` |
| `Admin/PaymentMethosController` | `show` | API | `GET /api/paymentmethod/{id}` |
| `Admin/PaymentMethosController` | `store` | API | `POST /api/paymentmethod` |
| `Admin/PaymentMethosController` | `update` | API | `PUT /api/paymentmethod/{id}` |
| `Admin/PaymentMethosController` | `destroy` | API | `DELETE /api/paymentmethod/{id}` |
| `Admin/ProductController` | `index` | API | `GET /api/Product` |
| `Admin/ProductController` | `show` | API | `GET /api/Product/{id}` |
| `Admin/ProductController` | `store` | API | `POST /api/Product` |
| `Admin/ProductController` | `update` | API | `PUT /api/Product/{id}` |
| `Admin/ProductController` | `destroy` | API | `DELETE /api/Product/{id}` |
| `Admin/ProductImagesController` | `store` | API | `POST /api/addimage` |
| `Admin/ProductImagesController` | `update` | API | `PUT /api/updateimage/{id}` |
| `Admin/ProductImagesController` | `destroy` | API | `DELETE /api/deleteimage/{id}` |
| `Admin/SaleOrdersController` | `index` | API | `GET /api/saleOrder` |
| `Admin/SaleOrdersController` | `show` | API | `GET /api/saleOrder/{id}` |
| `Admin/SaleOrdersController` | `Cancel_Order` | API | `PATCH /api/saleOrder/{order_id}/cancel` |
| `Admin/ShippingMethodsController` | `index` | API | `GET /api/getAllShippingMethodsByAdmin` |
| `Admin/ShippingMethodsController` | `show` | API | `GET /api/getShippingMethodByAdmin/{id}` |
| `Admin/ShippingMethodsController` | `store` | API | `POST /api/storeShippingMByAdmin` |
| `Admin/ShippingMethodsController` | `update` | API | `PUT /api/updateSHMethByAdmin/{id}/admin` |
| `Admin/ShippingMethodsController` | `destroy` | API | `DELETE /api/delShMethByAdmin/{id}/admin` |
| `Admin/SpecificationsController` | `index` | API | `GET /api/AdminSpecification` |
| `Admin/SpecificationsController` | `show` | API | `GET /api/AdminSpecification/{id}` |
| `Admin/SpecificationsController` | `store` | API | `POST /api/AdminSpecification` |
| `Admin/SpecificationsController` | `update` | API | `PUT /api/AdminSpecification/{id}` |
| `Admin/SpecificationsController` | `destroy` | API | `DELETE /api/AdminSpecification/{id}` |
| `Admin/StaffWorkspaceController` | `__invoke` | API | `GET /api/admin/staff-workspace` |
| `Admin/StoreController` | `publicIndex` | API | `GET /api/stores` |
| `Admin/StoreController` | `index` | API | `GET /api/admin/stores` |
| `Admin/StoreController` | `store` | API | `POST /api/admin/stores` |
| `Admin/StoreController` | `update` | API | `PUT /api/admin/stores/{store}` |
| `Admin/StoreController` | `branches` | API | `GET /api/stores/{store}/branches` |
| `Admin/StoreController` | `createBranch` | API | `POST /api/admin/stores/{store}/branches` |
| `Admin/StoreController` | `updateBranch` | API | `PUT /api/admin/stores/{store}/branches/{branch}` |
| `Admin/StoreController` | `manager` | API | `PUT /api/admin/stores/{store}/manager` |
| `Admin/StoreController` | `createManager` | API | `POST /api/admin/stores/{store}/manager` |
| `Admin/StoreController` | `staff` | API | `GET /api/admin/stores/{store}/staff` |
| `Admin/StoreController` | `createStaff` | API | `POST /api/admin/stores/{store}/staff` |
| `Admin/StoreController` | `assignStaff` | API | `PUT /api/admin/stores/{store}/staff/{user}` |
| `Admin/StoreController` | `removeStaff` | API | `DELETE /api/admin/stores/{store}/staff/{user}` |
| `Admin/UserController` | `index` | API | `GET /api/userAdmin` |
| `Admin/UserController` | `show` | API | `GET /api/userAdmin/{id}` |
| `Admin/UserController` | `store` | API | `POST /api/userAdmin` |
| `Admin/UserController` | `update` | API | `PUT /api/userAdmin/{id}` |
| `Admin/UserController` | `delete` | API | `DELETE /api/userAdmin/{id}` |
| `Admin/VariantSpecificationsController` | `index` | API | `GET /api/Adminvariantspecification` |
| `Admin/VariantSpecificationsController` | `show` | API | `GET /api/Adminvariantspecification/{id}` |
| `Admin/VariantSpecificationsController` | `store` | API | `POST /api/Adminvariantspecification` |
| `Admin/VariantSpecificationsController` | `update` | API | `PUT /api/Adminvariantspecification/{id}` |
| `Admin/VariantSpecificationsController` | `destroy` | API | `DELETE /api/Adminvariantspecification/{id}` |
| `Admin/VisaSimulationController` | `simulate` | API | `POST /api/admin/payment-sandbox/visa` |
| `Admin/productVariantsController` | `index` | API | `GET /api/showVariant` |
| `Admin/productVariantsController` | `show` | API | `GET /api/showVariant/{id}` |
| `Admin/productVariantsController` | `store` | API | `POST /api/storevariant` |
| `Admin/productVariantsController` | `update` | API | `PUT /api/updateVariant/{id}` |
| `Admin/productVariantsController` | `destroy` | API | `DELETE /api/deletevariant/{id}` |
| `Auth/CustomerPasswordResetController` | `send` | API | `POST /api/password/forgot` |
| `Auth/CustomerPasswordResetController` | `update` | API | `POST /api/password/reset` |
| `Auth/EmailVerificationController` | `show` | Web | `GET /shop/verify-email` |
| `Auth/EmailVerificationController` | `verify` | API / Web | `POST /api/email/verify`, `POST /shop/verify-email` |
| `Auth/EmailVerificationController` | `resend` | API / Web | `POST /api/email/resend`, `POST /shop/resend-code` |
| `Auth/LoginController` | `login` | API | `POST /api/login` |
| `Auth/LogoutController` | `logout` | API | `POST /api/logout` |
| `Auth/RegisterController` | `register` | API | `POST /api/reg` |
| `Auth/RegistrationPhoneController` | `status` | API | `GET /api/registration/phone` |
| `Auth/RegistrationPhoneController` | `send` | API / Web | `POST /api/registration/phone/code`, `POST /shop/register/phone-code` |
| `Controller` | — | Base class | — |
| `DashboardController` | `loginPage` | Web | `GET /panel/login` |
| `DashboardController` | `login` | Web | `POST /panel/login` |
| `DashboardController` | `index` | Web | `GET /panel` |
| `DashboardController` | `show` | Web | `GET /panel/accountant`, `GET /panel/branch-manager`, `GET /panel/cashier`, `GET /panel/manager`, `GET /panel/owner` |
| `DashboardController` | `logout` | Web | `POST /panel/logout` |
| `OrderNotificationsController` | `index` | API | `GET /api/notifications` |
| `OrderNotificationsController` | `read` | API | `PATCH /api/notifications/{id}/read` |
| `OrderNotificationsController` | `readAll` | API | `PATCH /api/notifications/read-all` |
| `Public/BestsellerController` | `bestseller` | API | `GET /api/bestseller` |
| `Public/BrandController` | `index` | API | `GET /api/viewbrandPublic` |
| `Public/BrandController` | `show` | API | `GET /api/viewbrandPublic/{id}` |
| `Public/CategoryController` | `index` | API | `GET /api/viewCategoryPublic` |
| `Public/CategoryController` | `show` | API | `GET /api/viewCategoryPublic/{id}` |
| `Public/CurrencyController` | `index` | API | `GET /api/currencies` |
| `Public/CurrencyController` | `shamCash` | API | `GET /api/sham-cash/currencies` |
| `Public/ProductController` | `index` | API | `GET /api/productsPublic` |
| `Public/ProductController` | `show` | API | `GET /api/productsPublic/{id}` |
| `Public/ProductImagesController` | `index` | API | `GET /api/productsImagePublic` |
| `Public/ProductImagesController` | `show` | API | `GET /api/productsImagePublic/{productId}` |
| `Public/ProductImagesController` | `showProductImage` | API | `GET /api/productsImagePublic/{productId}/images/{imageId}` |
| `Public/ShippingMethodsController` | `index` | API | `GET /api/shippingmethodpublic` |
| `Public/ShippingMethodsController` | `show` | API | `GET /api/shippingmethodpublic/{id}` |
| `Public/SpecificationsController` | `index` | API | `GET /api/Publicspecification` |
| `Public/SpecificationsController` | `show` | API | `GET /api/Publicspecification/{id}` |
| `Public/VariantSpecificationsController` | `index` | API | `GET /api/Publicspecificationvariant` |
| `Public/VariantSpecificationsController` | `show` | API | `GET /api/Publicspecificationvariant/{id}` |
| `Public/productVariantsController` | `index` | API | `GET /api/publicproductVariants` |
| `Public/productVariantsController` | `viewoneversionproduct` | API | `GET /api/publicproductVariants/{productId}/variant/{variantId}` |
| `Public/productVariantsController` | `indexByProduct` | API | `GET /api/publicproductVariants/{productId}` |
| `ShamCashController` | `upload` | API | `POST /api/admin/payment-methods/sham-cash/qr` |
| `ShamCashController` | `show` | API | `GET /api/my-orders/{order}/sham-cash` |
| `ShamCashController` | `image` | API | `GET /api/my-orders/{order}/sham-cash/qr` |
| `ShamCashController` | `submitReference` | API | `POST /api/my-orders/{order}/sham-cash/reference` |
| `ShamCashSandboxController` | `__invoke` | API | `POST /api/payment-sandbox/sham-cash/{order}/confirm` |
| `StorefrontController` | `index` | Web | `GET /`, `GET /shop` |
| `StorefrontController` | `loginPage` | Web | `GET /shop/login` |
| `StorefrontController` | `registerPage` | Web | `GET /shop/register` |
| `StorefrontController` | `login` | Web | `POST /shop/login` |
| `StorefrontController` | `register` | Web | `POST /shop/register` |
| `StorefrontController` | `logout` | Web | `POST /shop/logout` |
| `User/AddressController` | `showAdByUser` | API | `GET /api/addressuser` |
| `User/AddressController` | `storeByUser` | API | `POST /api/addressuser` |
| `User/AddressController` | `updateADbyuser` | API | `PUT /api/addressuser/{id}` |
| `User/AddressController` | `deleteByUser` | API | `DELETE /api/addressuser/{id}` |
| `User/CartController` | `index` | API | `GET /api/Cartuser` |
| `User/CartController` | `store` | API | `POST /api/Cartuser` |
| `User/CartController` | `update` | API | `PUT /api/Cartuser/{cartItemid}` |
| `User/CartController` | `destroy` | API | `DELETE /api/Cartuser/{variant_id}` |
| `User/CartController` | `clear` | API | `DELETE /api/Cartuser` |
| `User/InvoiceController` | `index` | API | `GET /api/invoices` |
| `User/InvoiceController` | `show` | API | `GET /api/invoices/{id}` |
| `User/PaymentController` | `viewmyPayments` | API | `GET /api/paymentuser` |
| `User/PaymentController` | `store` | API | `POST /api/paymentuser` |
| `User/PaymentMethosController` | `storefront` | API | `GET /api/storefront/payment-methods` |
| `User/PaymentMethosController` | `index` | API | `GET /api/paymeth` |
| `User/PaymentMethosController` | `viewonePayMeth` | API | `GET /api/paymeth/{id}` |
| `User/SaleOrdersController` | `__construct` | Internal constructor | Dependency injection |
| `User/SaleOrdersController` | `quote` | API | `GET /api/checkout/quote` |
| `User/SaleOrdersController` | `index` | API | `GET /api/my-orders` |
| `User/SaleOrdersController` | `show` | API | `GET /api/my-orders/{id}` |
| `User/SaleOrdersController` | `cancel` | API | `PATCH /api/my-orders/{id}/cancel` |
| `User/SaleOrdersController` | `requestReturn` | API | `POST /api/my-orders/{id}/returns` |
| `User/SaleOrdersController` | `checkout` | API | `POST /api/saleOrder` |
| `User/SaleOrdersController` | `checkoutShamCash` | API | `POST /api/sham-cash/checkout` |
| `User/UserController` | `show` | API | `GET /api/userme` |
| `User/UserController` | `update` | API | `PUT /api/userme` |
| `User/UserController` | `destroy` | API | `DELETE /api/userme` |

## OpenAPI payload coverage

The following supported operations declare a success status but no success-response content schema. Route existence, path parameters, operation IDs, and Bearer requirements are still checked for these operations.

142 operations.

- `DELETE /api/AdminSpecification/{id}`
- `DELETE /api/Admincurrencies/{id}`
- `DELETE /api/Adminvariantspecification/{id}`
- `DELETE /api/Cartuser`
- `DELETE /api/Cartuser/{variant_id}`
- `DELETE /api/Product/{id}`
- `DELETE /api/addressuser/{id}`
- `DELETE /api/admin/stores/{store}/staff/{user}`
- `DELETE /api/delAdressByAdmin/{id}/admin`
- `DELETE /api/delShMethByAdmin/{id}/admin`
- `DELETE /api/deleteimage/{id}`
- `DELETE /api/deletevariant/{id}`
- `DELETE /api/destroyBrand/{id}`
- `DELETE /api/destroyCategoyr/{id}`
- `DELETE /api/paymentmethod/{id}`
- `DELETE /api/userAdmin/{id}`
- `DELETE /api/userme`
- `GET /api/AdminSpecification`
- `GET /api/AdminSpecification/{id}`
- `GET /api/Admincurrencies`
- `GET /api/Admincurrencies/{id}`
- `GET /api/Admincurrencies/{id}/history`
- `GET /api/Admininventory`
- `GET /api/Admininventory/{id}`
- `GET /api/Admininvoices`
- `GET /api/Admininvoices/{id}`
- `GET /api/Adminvariantspecification`
- `GET /api/Adminvariantspecification/{id}`
- `GET /api/CartAdmin`
- `GET /api/Product`
- `GET /api/Product/{id}`
- `GET /api/Publicspecification`
- `GET /api/Publicspecification/{id}`
- `GET /api/Publicspecificationvariant`
- `GET /api/Publicspecificationvariant/{id}`
- `GET /api/addressuser`
- `GET /api/admin/manager-session`
- `GET /api/admin/overview`
- `GET /api/admin/owner-session`
- `GET /api/admin/staff-workspace`
- `GET /api/admin/stores`
- `GET /api/admin/stores/{store}/staff`
- `GET /api/bestseller`
- `GET /api/checkout/quote`
- `GET /api/getAllShippingMethodsByAdmin`
- `GET /api/getShippingMethodByAdmin/{id}`
- `GET /api/indexBrand`
- `GET /api/indexCategory`
- `GET /api/invoices`
- `GET /api/invoices/{id}`
- `GET /api/my-orders`
- `GET /api/my-orders/{id}`
- `GET /api/my-orders/{order}/sham-cash/qr`
- `GET /api/notifications`
- `GET /api/paymentmethod`
- `GET /api/paymentmethod/{id}`
- `GET /api/paymentuser`
- `GET /api/productsImagePublic`
- `GET /api/productsImagePublic/{productId}`
- `GET /api/productsImagePublic/{productId}/images/{imageId}`
- `GET /api/productsPublic`
- `GET /api/productsPublic/{id}`
- `GET /api/publicproductVariants`
- `GET /api/publicproductVariants/{productId}`
- `GET /api/publicproductVariants/{productId}/variant/{variantId}`
- `GET /api/saleOrder`
- `GET /api/saleOrder/{id}`
- `GET /api/shAddressAdmin`
- `GET /api/shippingmethodpublic`
- `GET /api/shippingmethodpublic/{id}`
- `GET /api/showBrand/{id}`
- `GET /api/showCategory/{id}`
- `GET /api/showVariant`
- `GET /api/showVariant/{id}`
- `GET /api/stores`
- `GET /api/stores/{store}/branches`
- `GET /api/userAdmin`
- `GET /api/userAdmin/{id}`
- `GET /api/userme`
- `GET /api/viewCategoryPublic`
- `GET /api/viewCategoryPublic/{id}`
- `GET /api/viewbrandPublic`
- `GET /api/viewbrandPublic/{id}`
- `GET /api/{id}/shAddressAdmin`
- `PATCH /api/my-orders/{id}/cancel`
- `PATCH /api/notifications/read-all`
- `PATCH /api/notifications/{id}/read`
- `PATCH /api/payments/{id}/confirm`
- `PATCH /api/saleOrder/{id}/returns/{returnId}`
- `PATCH /api/saleOrder/{id}/shipment`
- `PATCH /api/saleOrder/{order_id}/cancel`
- `POST /api/AdminSpecification`
- `POST /api/Admincurrencies`
- `POST /api/Admininventory`
- `POST /api/Adminvariantspecification`
- `POST /api/Cartuser`
- `POST /api/Product`
- `POST /api/addimage`
- `POST /api/addressuser`
- `POST /api/admin/payment-methods/sham-cash/qr`
- `POST /api/admin/payment-sandbox/visa`
- `POST /api/admin/stores`
- `POST /api/admin/stores/{store}/branches`
- `POST /api/admin/stores/{store}/manager`
- `POST /api/admin/stores/{store}/staff`
- `POST /api/email/resend`
- `POST /api/email/verify`
- `POST /api/logout`
- `POST /api/my-orders/{id}/returns`
- `POST /api/password/forgot`
- `POST /api/password/reset`
- `POST /api/payment-sandbox/sham-cash/{order}/confirm`
- `POST /api/paymentmethod`
- `POST /api/paymentuser`
- `POST /api/registration/phone/code`
- `POST /api/storeAddressAdmin/{id}/address`
- `POST /api/storeBrand`
- `POST /api/storeCategory`
- `POST /api/storeShippingMByAdmin`
- `POST /api/storevariant`
- `POST /api/userAdmin`
- `PUT /api/AdminSpecification/{id}`
- `PUT /api/Admincurrencies/{id}`
- `PUT /api/Admininventory`
- `PUT /api/Admininventory/{id}`
- `PUT /api/Adminvariantspecification/{id}`
- `PUT /api/Cartuser/{cartItemid}`
- `PUT /api/Product/{id}`
- `PUT /api/addressuser/{id}`
- `PUT /api/admin/stores/{store}`
- `PUT /api/admin/stores/{store}/branches/{branch}`
- `PUT /api/admin/stores/{store}/manager`
- `PUT /api/admin/stores/{store}/staff/{user}`
- `PUT /api/paymentmethod/{id}`
- `PUT /api/updateAdressByAdmin/{id}/admin`
- `PUT /api/updateBrand/{id}`
- `PUT /api/updateCategory/{id}`
- `PUT /api/updateSHMethByAdmin/{id}/admin`
- `PUT /api/updateVariant/{id}`
- `PUT /api/updateimage/{id}`
- `PUT /api/userAdmin/{id}`
- `PUT /api/userme`
