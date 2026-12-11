# Phase 02 pre-merge review

Reviewed `phase-02-testing-api-audit` at `f7e415ffb47cc94040de0130acef78680db139e2`. The GitHub results below are for that pushed commit. The new verification runs are local.

## GitHub Actions evidence

| Job | Result from the job log |
| --- | --- |
| [PHP 8.4 / SQLite](https://github.com/aldalati2004/ecommerce-backend/actions/runs/48637354164/job/149477222610) | Passed with 232 warning-marked cases, 4 passed cases and 11,697 assertions. |
| [PHP 8.5 / SQLite](https://github.com/aldalati2004/ecommerce-backend/actions/runs/48637354164/job/149477222608) | Passed with 232 warning-marked cases, 4 passed cases and 11,697 assertions. OpenAPI regeneration and the PHP syntax check passed in this job. |
| [PHP 8.5 / PostgreSQL](https://github.com/aldalati2004/ecommerce-backend/actions/runs/48637354164/job/149477222117) | Passed with 232 warning-marked cases, 4 passed cases and 11,682 assertions. |
| [Dependency audit](https://github.com/aldalati2004/ecommerce-backend/actions/runs/48637354164/job/149477222782) | `composer audit --locked` exited 1. The log reported zero vulnerability advisories and one abandoned package, `doctrine/annotations`. |

The published regression logs truncate the warning message after `file_get_contents(...)`. PHPUnit's event log reproduced 232 warnings in a clean checkout with no dotenv file. All 232 came from `vlucas/phpdotenv/src/Store/File/Reader.php:73` trying to open the missing `.env` during Laravel boot. The matrix now creates a comment-only `.env.testing` before any Artisan command. The regression command retains warning output and enables PHPUnit's failure-on-warning option.

## Dependency decision

`composer why doctrine/annotations --locked` identified `darkaonline/l5-swagger` 8.6.0 as the requiring package. The approved workflow runs `composer audit --locked --abandoned=report --format=json`, prints the report, and checks it against the lock file. The gate rejects any advisory, including ignored advisories, and any unapproved abandonment. See the [exception owner, review date, and removal plan](../security/dependency-audit.md#abandoned-dependency).

The live audit during policy verification found three advisories against the locked `league/commonmark` 2.10.2 and the new gate failed. The only lockfile version change was to the upstream security patch `league/commonmark` 2.10.9. Swagger versions remain on the reviewed lock. [CommonMark security release](https://github.com/thephpleague/commonmark/releases/tag/2.10.9)

## Reviewed changes

- Added response contracts for all 142 status-only operations, covering their 143 success statuses. Three HTTP 204 responses have an empty body. The receiving QR returns PNG, JPEG or WebP. The cart list had an example but no schema, so it gained a contract as well. [Operation-by-operation evidence](../api/contracts/verified-success-responses.md)
- Updated controller OpenAPI attributes and added reusable schema attributes in `app/Http/Docs/Schemas/Reviewed*Responses.php`. Schemas describe the JSON Laravel already emits, including the existing pagination envelopes, nullable relationships and differences in decimal serialization between SQLite and PostgreSQL. Required fields are marked where the source establishes their presence. Reviewed response fields remain open to compatible additions. The public product-image detail description now identifies its JSON metadata response.
- Corrected five Swagger status codes using explicit HTTP tests. The generated document and compatibility baseline include these documentation corrections.

| Operation | Previous Swagger | Verified Laravel |
| --- | ---: | ---: |
| `PUT /api/updateCategory/{id}` | 200 | 201 |
| `PUT /api/updateSHMethByAdmin/{id}/admin` | 200 | 201 |
| `DELETE /api/delShMethByAdmin/{id}/admin` | 200 | 201 |
| `POST /api/storevariant` | 201 | 200 |
| `DELETE /api/deletevariant/{id}` | 200 | 201 |

- Tightened `ApiContractTest` and `ApiSurface`. Bearer authorization must be present in every alternative on a protected route. Duplicate parameters are rejected within the same scope while valid operation-level overrides work. Request tightening checks cover types, bounds, enums, nullability, patterns, formats, and referenced schemas. HTTP header names are normalized in the snapshot. The success coverage check requires a schema for each documented body and verifies references. Positive and negative test cases exercise the compatibility checks themselves.
- Added HTTP evidence fixtures in `ResponseContractCoverageTest` and broadened the existing commerce and payment tests for populated reporting data, QR media types, and order relationships. `TestCase` and `ResponseEvidence` verify exercised success statuses, reviewed JSON payloads, binary media and empty bodies against Swagger. The opt-in `PHASE02_RESPONSE_EVIDENCE` capture stores route templates, shapes and source test names.
- Strengthened the ORDERS-02 tracking test. It requires an inventory warning on HTTP 200, or an inventory-specific HTTP 409/422 rejection with a pending order. HTTP 500 fails the status assertion. The fixture still exposes the existing silent cancellation and produces a deliberate tracking failure.

The original and current snapshots have identical runtime metadata for all 159 application operations, including the legacy alias. All documented requests, security declarations, error responses, and previously declared components were compared to the pushed baseline. Routes, authorization, tenancy, payment, order processing, and deployment configuration retain their existing implementation.

## Remaining issues and limits

| Item | Status |
| --- | --- |
| Abandoned Swagger dependency | Covered by the approved temporary CI exception. Removing the dependency is tracked for review on January 15, 2027. |
| Hosted CI results | The reported GitHub run is for the original pushed commit. The updated workflow was verified locally. |
| AUTH-01 | Known-issues suite still confirms that the login route has no application-level throttle. |
| ORDERS-01 | Known-issues suite still confirms that editing the address changes historical order details. |
| ORDERS-02 | Known-issues suite still confirms silent cancellation with missing inventory. |
| API-02 | Authenticated `GET /api/user` remains a legacy alias. |
| DB-01 | This review did not exercise concurrent checkout or cancellation from independent PostgreSQL sessions. |
| Compatibility automation | The baseline and exercised success payloads cover the checks above. Business-rule equivalence, all validation branches and every possible response value still require source review and scenario coverage. Existing error bodies and the earlier response schemas were kept as documented. |

## Local verification

SQLite uses an in-memory database. PostgreSQL uses a disposable loopback cluster and separate regression and migration-history databases. The default regression suite excludes the three tracked known issues.

| Check | Result |
| --- | --- |
| Full regression, PHP 8.5.12 / SQLite | 265 passed, 2 PostgreSQL-specific skips, 32,999 assertions and zero warning events. |
| Full regression, PHP 8.5.12 / PostgreSQL 18.7 | 267 passed, 32,965 assertions and zero warning events. |
| Response coverage during contract review | 144 operation/status pairs observed on SQLite and 143 on PostgreSQL. PostgreSQL verifies the Sham Cash sandbox confirmation's 404 boundary. |
| Final live audit and policy checks | Composer reported zero advisories and the single approved abandonment. Nine gate tests passed. The workflow shell block also passed checks for Composer failures, advisories, and a second abandoned package. |
| Known issues, SQLite | Three expected failures under AUTH-01, ORDERS-01 and ORDERS-02. ORDERS-02 failed on the missing inventory warning. |
| Swagger generation, compatibility snapshot, syntax, targeted Pint and whitespace | Passed. Swagger generation reproduced the same checksum. PHP syntax trees of the 46 edited controllers are identical after excluding attributes. |

The final SQLite and PostgreSQL regression runs used fresh copies with the CI dotenv setup and warning flags. The hosted workflow for the updated branch, including its PHP 8.4 SQLite job, remains to be run.
