---
title: "ADR-0004: A product's API scopes come from one file in its own repository"
description: "Each product commits cbox-id-scopes.json with its API's resource and every scope a token for it may carry. The product's CI fails when an operation needs a scope the file lacks, and Cbox ID derives the resource's scopes, and the scopes of the product's own clients, from that file instead of a hand-kept list."
weight: 4
---

# ADR-0004: A product's API scopes come from one file in its own repository

- Status: accepted 2026-12-29 by Sylvester (»Godkend ADR-0004«,
  [Brain mem_M5qSVmSE2j3s9hiKrTQQS4](https://app.cboxbrain.com/orgs/cbox/memories/mem_M5qSVmSE2j3s9hiKrTQQS4)).
  Proposed the same day as step 6 of the plan he approved
  ([Brain mem_RZ3RxHZvs6958obNI1Qo03](https://app.cboxbrain.com/orgs/cbox/memories/mem_RZ3RxHZvs6958obNI1Qo03)).

## Context

A product's API scopes are written in three places that nothing compares:

1. The product's code: each operation's `permission`, and `Role::vocabulary()`, which also feeds the roles manifest
   that `cbox-id:publish-manifest` sends on every release.
2. The resource in `CBOX_ID_PROTECTED_RESOURCES` (infra `infra/sites/cbox-id.json`).
3. The scopes registered on the product's clients in Cbox ID's database, set by one-off scripts.

Cbox ID issues a token for a resource with only the scopes that resource lists and drops the rest without an
error. `minder:plates:produce` was on the Minder app's client but not on the resource, and Cbox's staff lost
Værksted for a week (Brain mem_RJFg3DiZaeHNYjyH2X1GHc). Infra now checks (2) against a snapshot of (3) in CI
(infra #333), but nothing checks (1) against (2): an operation can require a scope that no token can carry.

## Decision

1. **One file per product.** Each product commits `cbox-id-scopes.json` at its repository root:

   ```json
   { "resource": "https://api.foderplan.app", "scopes": ["foderplan:feeds:read", "..."] }
   ```

   `scopes` is every scope a token for the API may carry, sorted. Permissions a product grants only through another
   scope (Minder's `minder:plates:admin`, held through `minder:plates:produce`) are not in it.
2. **The product's CI guards it.** A test fails when the file differs from the scopes the code knows, and when an
   operation needs a scope that is not in the file and not derived from one that is.
3. **Cbox ID derives the resource from it.** `cbox-id:publish-manifest` (laravel-id-client 0.20.1) sends the file as
   the manifest's `resource`, and Cbox ID (laravel-id 2.14) serves exactly those scopes for the API, so the product's
   entry in `CBOX_ID_PROTECTED_RESOURCES` goes. Only the product's own client may declare it: the identifier must be on
   the domain of one of its redirect URIs, the first client to declare it holds it, and a configured entry with the
   same identifier wins while it exists. A manifest without `resource` leaves a declared one in place.
4. **Clients keep their own scopes.** A product's app client deliberately holds fewer scopes than its API takes (no
   `organization:admin`, no `webhooks:write`), so the file cannot say which client gets which. Client scopes stay
   registered in Cbox ID, and infra's scope check (`scripts/cbox_id_scope_check.py`) compares them with the
   configured and the declared resources on every push and every `drift`: a client asking for a scope its product's
   file dropped fails there.

## Rollout

1. Foderplan, Minder and Hverdag commit the file and the test (done with this ADR).
2. laravel-id-client sends `cbox-id-scopes.json` with the manifest; laravel-id stores it per client and serves it as the
   protected resource (laravel-id 2.14, laravel-id-client 0.20.1).
3. infra drops the product resources from `CBOX_ID_PROTECTED_RESOURCES` once Cbox ID serves them from the manifest,
   after checking that the declared scopes equal the configured ones. The scope check reads the declared resources
   from Cbox ID and from `infra/cbox-id-declared-resources.json` in CI.

## Consequences

- A product cannot ship an operation whose scope no token can carry.
- A new scope reaches Cbox ID with the product's release, not with a separate infra change, and with ADR-0003 it
  reaches signed-in people on their next refresh.
- The file is a contract: removing a scope from it removes it from every token, so a review sees it.
- Foderplan's configured resource listed `foderplan:sessions:write`, which no operation uses; the manifest does not,
  so step 3 removes it from tokens. No client holds it.
