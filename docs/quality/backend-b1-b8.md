# Backend stabilization B1–B8

## Authentication

- `SANCTUM_STAFF_TOKEN_HOURS` defaults to 12 hours. The application uses this policy for staff, administrators, and identities without the customer role. `SANCTUM_CUSTOMER_TOKEN_HOURS` defaults to 24 hours for customer accounts without a staff or administrator role. Both settings accept integer hours from 1 to 8,760. Missing or invalid values use the applicable default.
- The server selects the lifetime from the authenticated roles. The optional `audience` still controls which existing login flow the caller requests. The response key remains `Token`.
- Sanctum enforces its built-in validity checks and requires an `expires_at` strictly in the future. An existing global Sanctum age limit can shorten validity. Bearer tokens with no expiry require a new sign-in. Existing rows can be left for the standard pruning or retention procedure.
- Changing your own password through `PUT /api/userme` or `PUT /api/userAdmin/{id}` requires `current_password` and the existing password confirmation. An authorized administrator resetting another user uses the existing authorization and confirmation. A successful change, authorized reset, or completed recovery invalidates authentication for the affected account.
- Manager replacement, branch staff assignment or removal, and `stores:set-owner` require a fresh sign-in for each account whose resulting role, direct permissions, store, or branch changed. A reassignment with the same result keeps existing authentication. Existing per-request authorization still applies.
- The affected user row coordinates login and invalidation. The transaction deletes bearer tokens, increments the web session version, and rotates the remember token. Database sessions on the same connection are removed in that transaction. Session versions also reject old cookies when the session store is separate.

## Legacy account data and rollout

Run the dry run against a sanitized PostgreSQL clone with this command.

```text
php artisan users:normalize-identities
```

It reports IDs and affected fields for normalization candidates, invalid values, and collisions. Archived users participate. Resolve collisions with the account owners and rerun the audit before the affected rollout step. The command and email-index migration halt on collisions. Invalid values are reported for manual correction.

After the audit passes, an operator can apply deterministic corrections with `php artisan users:normalize-identities --apply` during a maintenance window. The command is repeatable and preserves existing verification timestamps. Coordinate account writes while auditing and applying to production. For a legacy email whose spelling is corrected, a pending verification email can be requested again if its code was issued before the correction.

Run the release migrations before serving application traffic from the new code:

- `2026_12_11_000002_add_user_auth_version.php` adds the session generation counter.
- `2026_12_11_000003_enforce_canonical_email_uniqueness.php` adds the unique normalized email index, which includes archived records. The existing unique phone index arbitrates concurrent writes to the same E.164 number.

The rollout can use both token defaults without environment changes. Coordinate the first sign-in after rollout for users holding a legacy bearer token and for API clients that need the new `current_password` field.

## Historical order addresses and cart verification

- The PostgreSQL upgrade starts with the migrations preceding `2026_12_11_000001_snapshot_order_shipping_addresses.php`. It covers 1,211 legacy orders, soft-deleted and shared addresses, incorrect address ownership, financial invariants, API reads, and partial backfill recovery. The legacy schema requires a valid address foreign key. The test models unavailable trustworthy history with owner mismatches. A backfill records the address available at the time of the migration with `backfill_current_address`. An owner mismatch leaves the snapshot empty.
- The existing unique `carts(branch_id, user_id)` key arbitrates the first cart insert. Cart mutation paths and both checkout paths acquire the cart row before acting on its items. Checkout locks inventory in ascending variant order. PostgreSQL tests queue independent HTTP processes behind explicit database barriers and check the resulting order, cart, payment, and inventory state for both execution orders.

## Verification commands

Run the same regression command in two isolated environments.

```text
php artisan test --testsuite=Regression --compact --display-warnings --fail-on-warning
```

The default test database is SQLite in memory. For PostgreSQL use `PHASE02_TEST_DB=pgsql` and supply `PHASE02_PG_HOST`, `PHASE02_PG_PORT`, `PHASE02_PG_DATABASE`, `PHASE02_PG_HISTORY_DATABASE`, `PHASE02_PG_USERNAME`, and `PHASE02_PG_PASSWORD`. The test runner requires loopback, two distinct disposable `ecommerce_*_test` databases, and a dedicated database role. The full runs for this change used PHP 8.5.12 and PostgreSQL 18.7.

```text
php artisan l5-swagger:generate
php artisan route:list --json
php vendor/bin/pint --test tests/Support tests/Database tests/Feature/AccountStabilizationTest.php tests/Feature/ApiContractTest.php tests/Feature/AdminCartDetailTest.php app/Http/Docs/Schemas/AdminCartSchema.php
composer validate --strict
composer check-platform-reqs
composer audit --locked --abandoned=report --format=json
php .github/scripts/check-composer-audit.php <audit-report.json> composer.lock
git diff --check
```

The local checks also linted every changed PHP file and compared the OpenAPI file hash before and after regeneration. The existing Composer policy still reports `doctrine/annotations` as the documented exception.

| Local regression run | Passed | Skipped | Assertions |
| --- | ---: | ---: | ---: |
| SQLite | 286 | 30 PostgreSQL-only tests | 33,847 |
| PostgreSQL | 316 | 0 | 36,463 |
