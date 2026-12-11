# Backend testing

## Suites

| Suite | Purpose |
| --- | --- |
| `Regression` | Default. Unit, Feature, AuditRegression, and DatabaseCompatibility together. |
| `Unit` | Isolated application and domain tests. |
| `Feature` | Application workflows, authorization, Phase 01 safeguards, and OpenAPI/API contracts. |
| `AuditRegression` | Reviewed historical API, workflow, and database regression cases. |
| `DatabaseCompatibility` | Migration history, native PostgreSQL constraints and filtering, and test database safety. |
| `KnownIssues` | Desired behavior for confirmed issues scheduled for future phases. It currently fails by design. |

Use PHP 8.4.1 or newer in the 8.x series, Composer, and the PHP extensions reported by `composer check-platform-reqs`. The automated suite also uses SQLite, PostgreSQL, and GD extensions. Keep Laravel configuration uncached in the test checkout.

```sh
composer install --prefer-dist --no-interaction
php artisan test
php artisan test --testsuite=AuditRegression
php artisan test --testsuite=DatabaseCompatibility
php artisan test --filter ApiContractTest
php artisan test --testsuite=KnownIssues
```

The default application database is in-memory SQLite. Tests override Laravel's configured database connections before `RefreshDatabase` or a migration runs. PHPUnit supplies its own test application key, file-independent sessions, and array mail transport. PostgreSQL-specific checks are explicitly skipped by SQLite. The tracking suite makes the outstanding assertions visible without turning them into green security tests. Its three failing cases remain outside the required regression check. [Known issues](phase-02-api-audit.md#known-issues)

## Full PostgreSQL suite

Provision a dedicated PostgreSQL instance accessible only locally to the test runner, plus two databases owned by a dedicated test role. The first is a disposable schema for `RefreshDatabase`. The second must be empty and is used for transactional migration-history rehearsals.

```sh
export PHASE02_TEST_DB=pgsql
export PHASE02_PG_HOST=127.0.0.1
export PHASE02_PG_PORT=55474
export PHASE02_PG_USERNAME=phase02_ci
export PHASE02_PG_PASSWORD=disposable-test-only
export PHASE02_PG_DATABASE=ecommerce_backend_test
export PHASE02_PG_HISTORY_DATABASE=ecommerce_migration_history_test
php artisan test --testsuite=Regression
```

Set the same variable names in PowerShell with `$env:VARIABLE = 'value'`. Select a loopback host, a dedicated test role other than `postgres`, and distinct database names matching `ecommerce_*_test`. PostgreSQL mode rejects missing or unsafe configuration. Configuration, credentials, and connections from the application's normal database environment are excluded. The selected engine is printed at startup.

PostgreSQL exercises the native `ILIKE` search and actual `NUMERIC(16,4)` overflow, foreign keys, unique constraints, migrations, currency snapshots, and database-backed workflows. Tests compare raw decimal strings with the scale returned by each engine while preserving exact amounts. On PostgreSQL the Sham Cash simulation is required to return 404 even with the test flag enabled. Staff confirmation remains tested end to end on both engines. The schema has no native JSON/JSONB columns in the audited migrations. Row-locking paths are exercised by the functional suite, while a simultaneous checkout/cancel race test is still outstanding.

## CI and static checks

`backend.yml` runs on pull requests, pushes to `main` and the Phase 02 branch, and manual dispatch. It tests SQLite on PHP 8.4 and 8.5 and PostgreSQL on PHP 8.5. The workflow creates a comment-only `.env.testing` so Laravel can load its test environment in a clean checkout. PHPUnit and the job supply the test settings. PHPUnit displays warnings and fails for them. A separate Composer audit job blocks vulnerability advisories and all abandonments outside the approved exception. Manual dispatch can run `KnownIssues` and exposes its real result. [Dependency audit policy](../security/dependency-audit.md#abandoned-dependency)

The checked baseline uses PHP lint, targeted Pint, and reflection of every registered controller action. Larastan 3.16.0 declares compatibility with Laravel 13 and PHPStan 2.4+, so it is a candidate for a separately approved static-analysis rollout.
