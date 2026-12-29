---
title: "ADR-0004: A product's API scopes come from one file in its own repository"
description: "Each product commits cbox-id-scopes.json with its API's resource and every scope a token for it may carry. The product's CI fails when an operation needs a scope the file lacks, and Cbox ID derives the resource's scopes, and the scopes of the product's own clients, from that file instead of a hand-kept list."
weight: 4
---

# ADR-0004: A product's API scopes come from one file in its own repository

- Status: proposed 2026-12-29 (agent). Step 6 of the plan Sylvester approved
  ([Brain mem_RZ3RxHZvs6958obNI1Qo03](https://app.cboxbrain.com/orgs/cbox/memories/mem_RZ3RxHZvs6958obNI1Qo03)); the
  coordinator left the format to the agent. Requested from thread T-01a29a2b-553e-705e-8e1b-180b203143f2.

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
3. **Cbox ID derives from it (later step).** `cbox-id:publish-manifest` sends the file with the roles manifest. Cbox ID
   then lists exactly those scopes on the resource and keeps the product's first-party clients registered for them, so
   `CBOX_ID_PROTECTED_RESOURCES` and the one-off scope scripts go for products. Until then, infra's resource list is
   checked against the file by hand when a scope changes.

## Rollout

1. Foderplan, Minder and Hverdag commit the file and the test (done with this ADR).
2. laravel-id-client sends `cbox-id-scopes.json` with the manifest; laravel-id stores it per client and serves it as the
   protected resource. Needs releases of both.
3. infra drops the product resources from `CBOX_ID_PROTECTED_RESOURCES` and the product clients from
   `infra/cbox-id-client-scopes.json` once Cbox ID serves them from the manifest.

## Consequences

- A product cannot ship an operation whose scope no token can carry.
- A new scope reaches Cbox ID with the product's release, not with a separate infra change, and with ADR-0003 it
  reaches signed-in people on their next refresh.
- The file is a contract: removing a scope from it removes it from every token, so a review sees it.
- Today Foderplan's resource still lists `foderplan:sessions:write`, which no operation uses; step 3 removes it.
