# Production safety and deployment

## Runtime configuration

- Supply deployment secrets through the hosting environment or a private `.env` outside the public document root. Use `APP_ENV=production` in production, `APP_ENV=staging` on external staging, `APP_DEBUG=false`, and the real HTTPS origin in `APP_URL`. The PHP configuration permits debug output only in `local` and `testing`. Generate a new `APP_KEY` only for a new installation. Preserve the existing key securely across upgrades and restores.
- Use HTTPS for all public traffic and point the web server at Laravel's `public/` directory. Preserve the public scheme and host through the existing trusted reverse proxy. Restrict access to the application upstream so traffic cannot bypass HTTPS. Session cookies are Secure and HttpOnly outside local and testing. Keep cookies host-only unless a reviewed same-site deployment requires a wider domain, and keep `SESSION_SAME_SITE=lax` for the standard configuration.
- Use a dedicated PostgreSQL database and service credentials with the access needed for their roles. The deployment database account needs the required schema migration privileges. Store database, mail, SMS, and object storage credentials privately. Select a production log level such as `LOG_LEVEL=warning`, restrict access to logs, and set log retention at the host. Avoid logging passwords, authorization headers, and verification codes.
- Leave `CORS_ALLOWED_ORIGINS` empty for same-origin or server-to-server clients. For a browser client on a separate origin, list its exact HTTPS origin, including the port when applicable. Use commas for multiple origins and omit trailing slashes. The CORS configuration does not enable cross-origin cookies. Verify configured origins before switching traffic if existing browser clients call the API directly.
- Use `public/storage` only for files intended for public access. Keep private uploads, payment QR records, logs, and backups outside that symlink. Keep the existing signed or authenticated delivery used for private files. The gitignore covers local env variants, keys, certificates, database dumps, and logs. Review deployment archives separately because gitignore does not filter a filesystem backup.
- Set `SHAM_CASH_SANDBOX=false` outside isolated tests. Sham Cash simulation additionally requires the testing environment and SQLite. Visa simulation is limited to local and testing. The live payment workflow and payment credentials use their existing configuration.

## First installation

1. Review advisories from `composer audit --locked` against the intended release. Install locked dependencies and prepare an empty PostgreSQL database for this instance, durable storage, and environment values. Run `php artisan key:generate --force` only after verifying this is a new installation and has no prior key.
2. From the new Laravel release configured for that environment, run:

   ```sh
   php artisan migrate:status
   php artisan migrate --force --isolated=1
   php artisan db:seed --force
   php artisan storage:link
   php artisan config:cache
   ```

   On a clean database, `migrate:status` can report that the migration table does not exist before the first migration. A single deployment runner must own the migration and seeding steps. If multiple hosts can deploy, use a shared cache lock supported by Laravel and ensure its backing store exists before using `--isolated`. On a fresh single-runner installation whose configured database cache table does not yet exist, run `php artisan migrate --force` under that single runner instead.
3. Migrations create the default store, its main branch, and the inactive Sham Cash and Visa definitions. The default seeder creates system role/permission definitions, initializes USD as the base on an empty default-store currency catalog, and initializes cash on delivery when the default store has no other payment methods beyond inactive system definitions without a receiving QR. Merchants set real additional exchange rates, payout settings, and shipping methods through the existing administration.
4. Create a dedicated owner account via the existing account registration, choose a strong unique password, and confirm its email. Then run `php artisan stores:set-owner owner@example.com`, substituting the intended account. This command uses the existing account's credentials and refuses to provision a second owner. Use a dedicated account before promoting it because promotion sets its roles and direct grants to the owner configuration.

## Upgrade an existing installation

1. Record the currently running release, current migration status, database, storage locations, and existing services. Back up PostgreSQL before running migrations and verify a restore in a disposable instance. A typical command with PostgreSQL service credentials is:

   ```sh
   pg_dump --dbname=service=ecommerce_prod --format=custom --file=/secure/backups/ecommerce-predeploy.dump
   pg_restore --list /secure/backups/ecommerce-predeploy.dump
   ```

   Keep the dump and private storage off the app host or in protected backup storage. Coordinate their recovery point and retain the corresponding application key and configuration separately. A listing verifies that PostgreSQL can read the archive, while a restore rehearsal verifies its contents and compatibility.
2. Rehearse the migration on a restored copy before approving the upgrade. In the prepared release, clear any config cache carried over from another environment before validating the database target or running Artisan. Through the approved deployment process, quiesce writes as needed, verify the selected database and application environment again, and run the migrations once. Use the production default seeder if initialization or repair of missing system records is required. It leaves existing account passwords, role grants, currency and payment settings, and archived merchant rows intact. Existing operator-managed role grants remain the authority.
3. For the renamed shipping migration, use `php artisan migrate:status` and inspect the restored schema and the migration ledger read-only:

   ```sql
   SELECT migration, batch
     FROM migrations
    WHERE migration IN (
      '2026_10_15_045246_create_shipping_methods_table',
      '2026_10_15_040000_create_shipping_methods_table'
    )
    ORDER BY batch, migration;
   ```

   - Fresh installs run `2026_10_15_040000_create_shipping_methods_table` before the sale-order foreign key.
   - When only the original name was applied, the pending migration validates compatible shipping columns, key and unique-index definitions, and relevant foreign keys. It accounts for whether store isolation already ran. Laravel records the new name after validation, and the original ledger entry and all data stay intact.
   - When the renamed migration is already recorded, Laravel skips it. Subsequent deployments use the normal ledger and do not re-run either operation.
   - A conflicting table, missing ledger entry, or incompatible schema stops the migration. Before proceeding, preserve a verified backup, compare the database against both historical migrations in a restored copy, and have the owner and database administrator approve a dedicated repair migration if needed. Preserve existing shipping IDs and order references. Do not hand-edit the production ledger or drop/recreate the table to make validation pass.
4. Clear any cached configuration from the release build and run `php artisan config:cache` in the target environment. Start or reload PHP and worker processes under the target environment after switching releases. Take care with framework caches and shared sessions when rotating the release.
5. Inventory any privileged accounts created by the historical seeders. Have their owners rotate credentials and review active sessions manually using the existing account administration. This phase does not reset, remove, or disable those accounts.

## Local demonstration data

Use `php artisan db:seed --class=DemoDataSeeder` only in a disposable local or testing database. Demo users and their fixtures are available separately. The demo administrator gets a generated password. Use a dedicated local account and `stores:set-owner` when you need a known test-owner login.

## Swagger and OpenAPI

- Local development keeps `/api/doc` and `/docs/api-docs.json` available. External staging and production conceal the UI, spec, supporting assets, and OAuth callback by default.
- To enable documentation for authorized developers, set `SWAGGER_PROTECTED_ACCESS=true` in the target environment and rebuild its configuration cache. Sign in first through the existing Laravel web administration login on the same HTTPS backend origin. Use the designated account with the `super_admin` role. In deployments where a reverse proxy sends `/panel/login` elsewhere, make the existing Laravel web login accessible to the authorized operators through the approved private origin or proxy path. A storefront or separate frontend session is insufficient for Laravel's docs middleware.
- Generate the OpenAPI file with `php artisan l5-swagger:generate` in the prepared release if it needs refreshing. Keep the generated file in `storage/api-docs`. The production and staging documentation routes do not regenerate it on request. Do not publish that directory separately or cache authenticated documentation responses in a CDN. Use explicit examples and never add real credentials or tokens to the spec.

## Smoke checks and rollback

- Confirm healthy application and database connections, migration status, normal API authentication, catalog access, and a known read-only order or invoice lookup under the expected store and branch.
- Verify HTTPS session cookies, a representative CORS request from each expected browser origin, and both simulation endpoints returning 404 for eligible authenticated calls to an external environment. Anonymous calls can instead be rejected by ordinary API authentication before they reach a simulation controller.
- Verify anonymous Swagger UI and JSON access yields 404 by default. With explicit enablement expect 401 without the Laravel web session, 403 for a non-owner session, and 200 for an authorized owner session on both routes.
- Migration history reconciliation is forward-only. Its rollback refuses to drop the shipping table. A general Laravel batch rollback could still reverse other migrations before reaching that safeguard. Prefer reverting application code only if the existing schema is compatible, or correct forward. When a database restore is needed, coordinate it with the application release, private storage, downtime, and any writes made after the backup. Never use reset, refresh, fresh, wipe, or a broad rollback as a production recovery shortcut.

## Local verification

The regression suite defaults to isolated SQLite. The shipping-history tests also support a dedicated empty PostgreSQL database and roll back each test transaction. From the repository, point the test at that disposable database:

```sh
PHASE01_TEST_POSTGRES_URL=pgsql://test_user@127.0.0.1:55473/ecommerce_phase01 \
  php artisan test --filter ShippingMigrationIntegrityTest
```
