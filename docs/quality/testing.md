# Backend testing

## Suites

| Suite | Purpose |
| --- | --- |
| `Regression` | Default. Unit, Feature, AuditRegression, and DatabaseCompatibility together. |
| `Unit` | Isolated application and domain tests. |
| `Feature` | Application workflows, authorization, Phase 01 safeguards, and OpenAPI/API contracts. |
| `AuditRegression` | Reviewed historical API, workflow, and database regression cases. |
| `DatabaseCompatibility` | Migration history, native PostgreSQL constraints and filtering, and test database safety. |

Use PHP 8.4.1 or newer in the 8.x series, Composer, and the PHP extensions reported by `composer check-platform-reqs`. The automated suite also uses SQLite, PostgreSQL, and GD extensions. Keep Laravel configuration uncached in the test checkout.

```sh
composer install --prefer-dist --no-interaction
php artisan test
php artisan test --testsuite=AuditRegression
php artisan test --testsuite=DatabaseCompatibility
php artisan test --filter ApiContractTest
php artisan test --filter PostgresCommerceConcurrencyTest
```

The default application database is in-memory SQLite. Tests override Laravel's configured database connections before `RefreshDatabase` or a migration runs. PHPUnit supplies its own test application key, file-independent sessions, and array mail transport. PostgreSQL-specific checks are explicitly skipped by SQLite. The former AUTH-01, ORDERS-01 and ORDERS-02 tracking checks have behavioral coverage in Regression. [Stabilization report](backend-stabilization.md)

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

PostgreSQL exercises native `ILIKE` searches, decimal overflow, constraints, migrations, and database-backed workflows. Tests preserve exact decimal amounts. Sham Cash simulation is required to return 404 on PostgreSQL. Staff confirmation is tested on both engines. `PostgresCommerceConcurrencyTest` exercises checkout, cancellation, confirmation, shipment, and returns using independent HTTP workers. The suite uses committed fixtures in the disposable regression database and checks that both workers actually wait on row locks before releasing the barrier. It clears only the protected regression schema between cases.

## CI and static checks

`backend.yml` runs on pull requests, pushes to `main` and the Phase 02 audit branch, and manual dispatch. It tests SQLite on PHP 8.4 and 8.5 and PostgreSQL on PHP 8.5. The workflow creates a comment-only `.env.testing`. PHPUnit and the job supply the test settings. PHPUnit displays warnings and fails for them. The PostgreSQL Regression job includes the concurrency tests. A separate Composer audit job blocks vulnerability advisories and all abandonments outside the approved exception. [Dependency audit policy](../security/dependency-audit.md#abandoned-dependency)

The checked baseline uses PHP lint, targeted Pint, and reflection of every registered controller action. Larastan 3.16.0 declares compatibility with Laravel 13 and PHPStan 2.4+, so it is a candidate for a separately approved static-analysis rollout.
