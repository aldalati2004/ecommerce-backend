# Historical audit classification

Classifications use the methods at the approved starting commit. PHPUnit reported 77 test cases. The shared fixture trait was reviewed for user, order, invoice, cart, payment, shipping, and stock setup. It now supports an order without an invoice so the confirmation test verifies creation rather than reuse.

| Original source | Original test method | Classification | Disposition |
| --- | --- | --- | --- |
| `AAuthTest.php` | `test_register_creates_user_with_user_role_and_no_token` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `AAuthTest.php` | `test_register_with_role_field_does_not_escalate` | Valid regression | Retained |
| `AAuthTest.php` | `test_login_returns_token_and_token_works` | Valid regression | Retained |
| `AAuthTest.php` | `test_logout_revokes_token` | Valid regression | Retained |
| `AAuthTest.php` | `test_login_wrong_password_fails` | Valid regression | Retained |
| `AAuthTest.php` | `test_login_is_not_rate_limited` | Unresolved defect | Desired-behavior assertion in KnownIssues, AUTH-01 |
| `BAuthorizationTest.php` | `test_user_cannot_read_or_modify_other_users_address` | Valid regression | Retained |
| `BAuthorizationTest.php` | `test_user_cannot_read_other_users_order_or_invoice_or_payment` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `BAuthorizationTest.php` | `test_user_payment_for_other_users_order_is_denied` | Valid regression | Retained |
| `BAuthorizationTest.php` | `test_user_cannot_modify_other_users_cart_item` | Valid regression | Retained |
| `BAuthorizationTest.php` | `test_admin_order_search_uses_nonexistent_name_column` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `BAuthorizationTest.php` | `test_admin_cannot_be_reached_without_permission` | Valid regression | Retained |
| `CCatalogTest.php` | `test_public_products_exclude_inactive_and_include_active` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `CCatalogTest.php` | `test_public_product_show_404_for_inactive` | Valid regression | Retained |
| `CCatalogTest.php` | `test_bestseller_respects_limit_and_does_not_break` | Valid regression | Retained |
| `CCatalogTest.php` | `test_public_variants_listing` | Valid regression | Retained |
| `DCartTest.php` | `test_add_update_remove_clear_cart_item` | Valid regression | Retained |
| `DCartTest.php` | `test_add_rejects_quantity_above_stock` | Valid regression | Retained |
| `DCartTest.php` | `test_add_rejects_inactive_product` | Valid regression | Retained |
| `DCartTest.php` | `test_cart_index_returns_redesigned_shape_with_zero_money_when_empty` | Valid regression | Retained |
| `DCartTest.php` | `test_cart_item_for_deleted_variant_does_not_500` | Valid regression | Retained |
| `DCartTest.php` | `test_cart_quantity_update_to_zero_removes_item` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `EAddressTest.php` | `test_address_crud_for_own_user` | Valid regression | Retained |
| `EAddressTest.php` | `test_address_list_only_returns_own` | Valid regression | Retained |
| `EAddressTest.php` | `test_address_update_accepts_empty_payload` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_success_creates_order_payment_invoice_and_clears_cart` | Outdated | Updated to the verified current application behavior |
| `FCheckoutTest.php` | `test_checkout_with_x_currency_snapshots_rate` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_empty_cart_422` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_foreign_address_rejected_by_validation` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_insufficient_stock_rolls_back` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_without_active_payment_method_returns_clean_error` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_rejects_inactive_product` | Valid regression | Retained |
| `FCheckoutTest.php` | `test_checkout_payment_method_inactive_rejected` | Valid regression | Retained |
| `GOrdersTest.php` | `test_my_orders_index_returns_only_own_orders` | Valid regression | Retained |
| `GOrdersTest.php` | `test_my_orders_show_returns_order` | Outdated | Updated to the verified current application behavior |
| `GOrdersTest.php` | `test_cannot_cancel_shipped_or_delivered_order` | Valid regression | Retained |
| `GOrdersTest.php` | `test_cancel_pending_order_restores_stock_once` | Valid regression | Retained |
| `GOrdersTest.php` | `test_cancel_with_missing_inventory_row_is_flagged` | Unresolved defect | Desired-behavior assertion in KnownIssues, ORDERS-02 |
| `GOrdersTest.php` | `test_order_status_enum_has_no_transition_guard_documented` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `HPaymentsTest.php` | `test_confirming_payment_updates_order_status` | Outdated | Updated to the verified current application behavior |
| `HPaymentsTest.php` | `test_paymentuser_after_checkout_is_always_duplicate` | Valid regression | Retained |
| `HPaymentsTest.php` | `test_payment_amount_precision_documented` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `HPaymentsTest.php` | `test_paymentuser_store_ignores_client_amount` | Valid regression | Retained |
| `IInventoryTest.php` | `test_checkout_decrements_stock` | Valid regression | Retained |
| `IInventoryTest.php` | `test_inventory_never_goes_negative_via_cart` | Valid regression | Retained |
| `IInventoryTest.php` | `test_admin_issuance_rejects_insufficient_stock` | Valid regression | Retained |
| `IInventoryTest.php` | `test_admin_issuance_success_decrements` | Valid regression | Retained |
| `IInventoryTest.php` | `test_inventory_model_decreaseStock_throws_when_insufficient` | Outdated | Updated to the verified current application behavior |
| `JCurrencyTest.php` | `test_order_snapshots_exchange_rate_at_checkout` | Valid regression | Retained |
| `JCurrencyTest.php` | `test_currency_list_public_endpoint` | Valid regression | Retained |
| `JCurrencyTest.php` | `test_unknown_currency_header_falls_back_safely` | Valid regression | Retained |
| `KInvoicesTest.php` | `test_checkout_generates_invoice` | Outdated | Updated to the verified current application behavior |
| `KInvoicesTest.php` | `test_user_lists_only_own_invoices` | Valid regression | Retained |
| `KInvoicesTest.php` | `test_user_cannot_view_other_users_invoice` | Valid regression | Retained |
| `KInvoicesTest.php` | `test_admin_invoice_routes_require_permission` | Valid regression | Retained |
| `LValidationTest.php` | `test_login_request_rejects_short_password` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `LValidationTest.php` | `test_register_duplicate_email_422` | Valid regression | Retained |
| `LValidationTest.php` | `test_update_user_same_email_accepted` | Valid regression | Retained |
| `LValidationTest.php` | `test_checkout_requires_existing_address_shipping` | Valid regression | Retained |
| `LValidationTest.php` | `test_cart_unique_variant_per_cart_enforced` | Duplicate or overlapping | Retained for a separate no-match, payload, authorization, or constraint assertion |
| `MDatabaseTest.php` | `test_payments_amount_column_is_wide_enough_for_local_currency` | Environment-dependent | Checks native PostgreSQL precision and SQLite numeric affinity separately |
| `MDatabaseTest.php` | `test_sale_orders_has_currency_snapshot_columns` | Valid regression | Retained |
| `MDatabaseTest.php` | `test_payments_has_unique_sale_order_id` | Valid regression | Retained |
| `MDatabaseTest.php` | `test_cart_items_unique_cart_variant` | Valid regression | Retained |
| `MDatabaseTest.php` | `test_users_email_phone_unique_despite_soft_deletes` | Valid regression | Retained |
| `MDatabaseTest.php` | `test_addresses_have_no_snapshot_on_orders` | Unresolved defect | Desired-behavior assertion in KnownIssues, ORDERS-01 |
| `NErrorHandlingTest.php` | `test_guest_api_requests_get_401_json_not_redirect` | Valid regression | Retained |
| `NErrorHandlingTest.php` | `test_register_does_not_leak_exception_message_on_500` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `NErrorHandlingTest.php` | `test_admin_order_search_does_not_500` | Duplicate or overlapping | Retained for a separate no-match, payload, authorization, or constraint assertion |
| `NErrorHandlingTest.php` | `test_my_orders_show_does_not_500` | Duplicate or overlapping | Retained for a separate no-match, payload, authorization, or constraint assertion |
| `NErrorHandlingTest.php` | `test_unknown_route_returns_404_json` | Valid regression | Retained |
| `NErrorHandlingTest.php` | `test_user_model_does_not_expose_password` | Valid regression | Retained |
| `OSecurityTest.php` | `test_paymeth_lists_inactive_methods` | Incorrect or misleading | Replaced or renamed to assert a meaningful contract |
| `OSecurityTest.php` | `test_register_mass_assignment_role_ignored` | Duplicate or overlapping | Retained for a separate no-match, payload, authorization, or constraint assertion |
| `OSecurityTest.php` | `test_user_update_cannot_change_role_or_id` | Valid regression | Retained |
| `OSecurityTest.php` | `test_tokens_are_per_user_and_revocable` | Valid regression | Retained |
| `OSecurityTest.php` | `test_bearer_token_with_quotes_normalized` | Valid regression | Retained |
