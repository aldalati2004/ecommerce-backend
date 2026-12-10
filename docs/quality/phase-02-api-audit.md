# Phase 02 API audit

Branch `phase-02-testing-api-audit` started at `de493d7f789108a99ef488f8dbfdeefbc81875a0`. The audit used Laravel's route collection, expanded middleware, source declarations, controller reflection, and the generated OpenAPI file. A registration-time pass checked duplicate URI/method/domain combinations and duplicate route names before Laravel's collection could overwrite them.

| Item | Before | After |
| --- | ---: | ---: |
| Laravel route collection entries, all surfaces | 186 | 187 |
| Application API operations, including the legacy alias | 158 | 159 |
| Supported application API operations | 157 | 158 |
| OpenAPI operations | 157 | 158 |
| Supported operations missing under exact method/path/parameter matching | 2 | 0 |
| Stale documented operation paths | 2 | 0 |
| Unregistered public controller actions, excluding constructors | 1 | 0 |
| Duplicate method, URI and domain registrations | 0 | 0 |
| Duplicate registered route names | 0 | 0 |
| Legacy application API documentation exclusions | 1 | 1 |

Automatic HEAD on a GET route shares the same operation. The supported API count excludes web routes, Sanctum's `/sanctum/csrf-cookie`, Laravel health and signed storage routes, the Swagger UI and OAuth callback, and Swagger JSON/assets infrastructure. `GET /api/user` remains a live authenticated legacy alias. `GET /api/userme` is the documented profile endpoint. The alias remains in the compatibility snapshot so its continued existence and authorization can be checked. Owner approval is required before changing its support status.

## Routing and coverage decisions

- `GET /api/CartAdmin/{id}` now connects the existing detail action with a numeric ID constraint. It uses the same `auth:sanctum`, confirmed-email, store admin and `view carts` permission checks as the list. The scoped cart model filters by store and branch. An authorized query that cannot see the cart returns 404, and an explicit header outside an account's scope returns 403. The response uses the administrative cart resource and its limited customer fields. Regression tests cover the authorized manager, both scope boundaries, a customer, and branch staff.
- `GET /api/productsImagePublic/{productId}` and `GET /api/publicproductVariants/{productId}` now use the existing runtime parameter in OpenAPI. Both keep their prior operation IDs. The descriptions reflect the actual empty image list and first-variant behavior.
- Phone verification and profile documentation now include verified validation and access conditions. The cart spec covers required scope and pagination inputs. Existing controller behavior and routes for login, registration, checkout, orders, payments, shipping, returns, invoices, and inventory were retained.
- Route coverage is complete at the operation level. There are 142 operations with status-only success documentation. The compatibility baseline preserves declared schemas and existing test-verified responses. The inventory identifies the payloads that still need source-verified schemas.

[Controller and operation inventory](controller-inventory.md) · [Compatibility baseline and update process](../api/contracts/README.md)

## Historical audit suite

Before Phase 02 the default Laravel suite passed 149 tests. Running the separate Audit directory exposed five failures among its 77 cases. The stale invoice-at-checkout expectations now check the pending payment and the single invoice issued after confirmation. The payment fixture supplies the existing confirmation payload and verifies the paid order state. The inventory test expects the actual `DomainException`. The missing-inventory case moved to KnownIssues with its desired expectation intact.

No-op assertions were replaced with meaningful checks for cart deletion at zero quantity, actual decimal persistence, and a synthetic registration failure returning a generic error. Misleading names and comments about search, route reachability, and inactive payment methods were corrected. Positive and negative coverage was added where a check previously accepted any non-500 result or failed to prove tenant filtering.

[Per-test historical classification](audit-test-inventory.md)

## Known issues

| ID | Severity | Evidence and current behavior | Expected behavior | Future phase | Release decision |
| --- | --- | --- | --- | --- | --- |
| AUTH-01 | High | `routes/auth.php` registers login without an application throttle. The tracking test checks resolved middleware. | Enforce a defined login attempt limit. | Phase 03, Authentication | Production release blocker pending application or independently verified upstream controls. |
| ORDERS-01 | High for order integrity | `User/SaleOrdersController::show` loads the live address. The tracking test edits a fixture address and observes the order address change. | Historical order detail keeps the address captured at checkout. | Checkout and Orders | Production release blocker for workflows requiring immutable shipping history. |
| ORDERS-02 | Medium | `Domain/Orders/CancelOrder::cancel` can succeed when an order item has no inventory row, without reporting the missing restock. | Reject the transition or report and durably record the discrepancy. | Checkout and Orders | Review before enabling unattended cancellation. |
| API-01 | Medium | Existing operations documented with status-only success responses cannot be protected at payload-field level by the OpenAPI baseline. | Document published payloads against controller outputs and response tests. | Subsequent API contract review | Contract coverage gap. Existing runtime APIs stay intact. |
| API-02 | Low | `/api/user` duplicates the identity purpose of the profile API and predates the supported contract. Its route remains protected. | Owner confirms support or approves a deprecation process. | API governance | No release blocker. |
| DB-01 | Medium | Functional lock paths and repeated cancellation are tested, while concurrent checkout/cancellation has no dedicated simultaneous-process proof in this phase. | Exercise concurrent writes with independent PostgreSQL sessions. | Checkout and Orders / Inventory | Verification gap, with no concurrency result claimed. |

The payment lifecycle, role model and tenant architecture are outside this phase. PHP lint and route reflection cover syntax and controller targets, while Larastan remains an optional, separately approved dependency. [Dependency audit](../security/dependency-audit.md)

## Verification evidence

| Command or suite | Environment | Observed result |
| --- | --- | --- |
| Baseline `php artisan test --compact` | PHP 8.5.12, SQLite | 149 passed, 1,781 assertions |
| Baseline PHPUnit over `tests/Audit` | SQLite | 77 cases, 72 passed and 5 failed |
| Final `php artisan test --compact` | SQLite | 236 cases, 234 passed, 2 PostgreSQL-specific skips, 11,697 assertions |
| Final `php artisan test --compact` | PostgreSQL 18.7, isolated full-suite and migration-history databases | 236 passed, zero skips, 11,682 assertions |
| `php artisan test --testsuite=AuditRegression --compact` | SQLite | 74 passed, 185 assertions |
| `php artisan test --testsuite=KnownIssues --compact` | SQLite | 3 cases, 3 expected failures, 8 assertions |
| `composer validate --strict` | Composer 2.11.1 | Baseline exact constraint warning corrected. Final result valid. |
| `composer check-platform-reqs` | PHP 8.5.12 | Passed |
| `composer audit --locked` and JSON audit | Composer 2.11.1 | 52 advisories before, zero after, one abandoned package still reported |
| `php artisan route:list --json` | Laravel 13.46 | 187 collection entries after the change |
| `php artisan l5-swagger:generate` | L5 Swagger 8.6 | Passed, with a matching checksum on repeat generation |
| PHP lint, targeted Pint and `git diff --check` | Local checkout | Passed |
| GitHub Actions workflow validation | Local YAML parsing and public action ref verification | Workflow execution requires an actual branch push or pull request |

## File changes

| File | Phase 02 purpose |
| --- | --- |
| `.github/workflows/backend.yml` | Backend-only test and security jobs, with pinned actions. |
| `composer.json` | Align the declared PHP floor with the lock and describe the allowed Swagger patch line. |
| `composer.lock` | Record the reviewed same-major security updates and required transitive changes. |
| `routes/admin.php` | Register the scoped admin cart-detail route. |
| `app/Http/Controllers/Admin/CartController.php` | Return the existing cart resource for details and document list and detail behavior. |
| `app/Http/Controllers/Auth/LoginController.php` | Document the actual workspace result and a synthetic email example. |
| `app/Http/Controllers/Auth/RegisterController.php` | Document the email-verification result and observed error responses. |
| `app/Http/Controllers/Auth/RegistrationPhoneController.php` | Document the policy response and SMS validation and throttle statuses. |
| `app/Http/Controllers/Controller.php` | Document common locale, store, branch and currency context. |
| `app/Http/Controllers/Public/ProductImagesController.php` | Correct the documented path parameter and list behavior. |
| `app/Http/Controllers/Public/productVariantsController.php` | Correct the documented path parameter and first-variant behavior. |
| `app/Http/Controllers/User/UserController.php` | Document accepted profile update fields and authorization responses. |
| `app/Http/Docs/Parameters.php` | Define reusable store and branch selector headers. |
| `app/Http/Docs/Schemas/AdminCartSchema.php` | Define the actual administrative cart resource envelope contents. |
| `storage/api-docs/api-docs.json` | Regenerate the published OpenAPI document. |
| `phpunit.xml` | Register the regression and tracking suites and isolate test settings. |
| `tests/TestCase.php` | Select the safe test database configuration before test traits execute. |
| `tests/Support/TestDatabase.php` | Enforce explicit local, disposable PostgreSQL settings or SQLite memory mode. |
| `tests/Support/ApiSurface.php` | Normalize routes, operation data, and references for contract review. |
| `tests/Support/export-api-contract.php` | Export the reviewable compatibility baseline. |
| `tests/Feature/ApiContractTest.php` | Check route coverage, references, IDs, authorization, validation, and backward compatibility. |
| `tests/Feature/AdminCartDetailTest.php` | Check the new route response and scope boundaries. |
| `tests/Feature/CartResourceTest.php` | Use the fixture's actual ID across both database engines. |
| `tests/Feature/PaymentsTest.php` | Check exact engine-specific decimal strings and the SQLite-only simulator boundary. |
| `tests/Feature/StoreIsolationTest.php` | Assert exact payment precision on each engine. |
| `tests/Feature/ShippingMigrationIntegrityTest.php` | Moved to the database compatibility suite. |
| `tests/Database/ShippingMigrationIntegrityTest.php` | Run the Phase 01 cases on the selected engine and a separate empty PostgreSQL database. |
| `tests/Database/PostgresBehaviorTest.php` | Exercise native case-insensitive filtering and numeric overflow. |
| `tests/Database/TestDatabaseSafetyTest.php` | Verify rejected database configuration before connection attempts. |
| `tests/KnownIssues/KnownApplicationIssuesTest.php` | Track desired behavior for three verified unresolved defects. |
| `tests/Audit/AAuthTest.php` | Assert registration creates no token and relocate the unresolved login throttle case. |
| `tests/Audit/BAuthorizationTest.php` | Assert real order denial, search matches and pagination shape. |
| `tests/Audit/CCatalogTest.php` | Check both sides of active catalog visibility. |
| `tests/Audit/DCartTest.php` | Check rejected inactive items and actual deletion at zero quantity. |
| `tests/Audit/EAddressTest.php` | Verify the address response envelope, ownership and empty update behavior. |
| `tests/Audit/FCheckoutTest.php` | Verify order and pending payment creation, with invoice issuance deferred. |
| `tests/Audit/GOrdersTest.php` | Assert supported route transitions and relocate the inventory discrepancy case. |
| `tests/Audit/HPaymentsTest.php` | Confirm payment using the current payload and verify exact money persistence. |
| `tests/Audit/IInventoryTest.php` | Assert the inventory domain exception actually used. |
| `tests/Audit/JCurrencyTest.php` | Verify the persisted USD fallback. |
| `tests/Audit/KInvoicesTest.php` | Assert a single invoice after repeated confirmation. |
| `tests/Audit/LValidationTest.php` | Check the published short-password validation response. |
| `tests/Audit/MDatabaseTest.php` | Verify live column metadata and relocate the historical address case. |
| `tests/Audit/NErrorHandlingTest.php` | Exercise an actual failure with a synthetic exception and verify response shapes. |
| `tests/Audit/OSecurityTest.php` | Verify active methods are visible and inactive methods are excluded. |
| `tests/Audit/Support/AuditFixtures.php` | Allow order setup without a pre-existing invoice. |
| `docs/api/contracts/README.md` | Explain the compatible API baseline and its update procedure. |
| `docs/api/contracts/baseline.json` | Store the reviewed API surface and declared schemas. |
| `docs/deployment/production-safety.md` | Point Phase 01 migration verification to the new test setup. |
| `docs/quality/audit-test-inventory.md` | Classify all original audit cases individually. |
| `docs/quality/controller-inventory.md` | Inventory all public controller methods and list the remaining schema gaps. |
| `docs/quality/phase-02-api-audit.md` | Record coverage, known issues, test results, and changes. |
| `docs/quality/testing.md` | Document engine isolation and test and CI commands. |
| `docs/security/dependency-audit.md` | Trace each advisory, remediation version and the remaining abandonment. |
