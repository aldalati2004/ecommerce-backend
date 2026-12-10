# API compatibility baseline

`baseline.json` records the reviewed Laravel HTTP operations, route names, controller actions, resolved middleware, URI constraints, and declared OpenAPI request and response structures. The store and branch middleware and scope selectors are part of review. Examples, prose, timestamps, and host-specific values are not contract inputs. The legacy `GET /api/user` alias remains in the runtime portion of the snapshot.

Use the generated Swagger file as the published documentation, and use the snapshot to review changes against the last approved baseline. The contract test protects existing operations, HTTP methods, operation IDs, access middleware, documented request requirements, types and response properties, and documented statuses. Additional routes and compatible optional fields are permitted by the checks. Existing feature and audit tests exercise runtime payloads and both paginator representations, including admin cart resource pagination and the existing flat admin order paginator.

When making an approved API change, edit the authoritative route or OpenAPI attributes and update its runtime regression. Then regenerate and review both diffs:

```sh
php artisan l5-swagger:generate
php tests/Support/export-api-contract.php > docs/api/contracts/baseline.json
php artisan test --filter ApiContractTest
```

In PowerShell, pipe the exporter to `Set-Content -Encoding utf8NoBOM`. Identify removed operations, stronger request requirements, newly restricted access, and incompatible types in review before replacing the baseline. Update the snapshot only after agreeing the intended contract. See the [Phase 02 audit](../../quality/phase-02-api-audit.md) for the documentation boundary.
