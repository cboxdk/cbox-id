---
title: Organization event connections
weight: 70
description: Read organization login events with a centrally revocable service grant.
---

# Organization event connections

Register the consumer client in `CBOX_SERVICE_CONNECTION_CLIENTS`, allow its human
OAuth flow `service_connections.manage`, and its machine flow
`service_connections.lease`. Configure `CBOX_ID_CONNECTION_RESOURCE` to the exact
realm issuer. The `cbox_id_events` catalog entry grants only `signals:events:read`.
No environment management key is issued to the consumer.

An organization administrator authorizes the selected organization with PKCE and
calls `POST /api/v1/service-connections/cbox_id_events`. Its consumer can subsequently
lease through `POST /api/v1/service-connections/{id}/token`, even after that person
logs out. Use the lease at `GET /api/v1/service-connections/{id}/events`, with
`types[]`, `after` and `limit` (1–100). The response uses the same domain-event
shape and cursor as the public events API. An `organization_id` query parameter
is rejected: the grant fixes that boundary.

Every page requires the lease's service client, organization, scope and audience,
a live grant and active organization, and the continued registration of its
consumer. Central revocation or removing consumer trust stops existing leases
at the read endpoint. Platform events and other organizations are not returned.
The same contract is available to registered external consumers.

## Groceries API connections

`cbox_groceries` makes Cbox Groceries a provider, so a household connects it from Cbox
Hverdag in one click. Set `CBOX_GROCERIES_SERVICE_CLIENT_ID` to Groceries' confidential
client; it inspects with `service_connections.inspect`. The audience is
`https://api.cboxgroceries.com` (`CBOX_GROCERIES_CONNECTION_RESOURCE` overrides it). A
grant carries exactly `groceries:products:read`, `groceries:stores:read`,
`groceries:stores:write` and `groceries:baskets:write`, never
`groceries:organization:admin`. Groceries mirrors the household on the first leased call.

## Telemetry API and Status connections

`cbox_telemetry_api` and `cbox_status` let a consumer such as Cbox Signage connect an
organization's own Cbox Telemetry or Cbox Status in one click and then list what to choose.
`cbox_telemetry_api` has the audience `https://api.cboxtelemetry.com`
(`CBOX_TELEMETRY_API_CONNECTION_RESOURCE` overrides it) and grants exactly
`telemetry:projects:read` and `telemetry:channels:write`; Telemetry's
`CBOX_TELEMETRY_SERVICE_CLIENT_ID` inspects it, as it does `cbox_telemetry`. `cbox_status`
has the audience `https://api.cboxstatus.com` (`CBOX_STATUS_CONNECTION_RESOURCE`) and grants
exactly `status:pages:read` and `status:subscribers:write`; `CBOX_STATUS_SERVICE_CLIENT_ID`
inspects it. An administrator connects them with `service_connections.manage`.

## Commerce API connections

`cbox_commerce` makes Cbox Commerce a provider like Assets (cbox-commerce ADR-0030).
Set `CBOX_COMMERCE_SERVICE_CLIENT_ID` to Commerce's confidential client; it inspects
with `id:service-connections:read`. The audience is `https://api.cboxcommerce.com`
(`CBOX_COMMERCE_CONNECTION_RESOURCE` overrides it). A grant carries exactly
`organization:read`, `business:read`/`write`, `catalog:read`/`write`,
`inventory:read`/`write`, `checkout:read`/`write`, `orders:read`/`write`,
`shipping:read`/`write`, `customers:read`/`write` and `events:subscribe`, never
`organization:admin`. `events:subscribe` lets the consumer register its own Commerce
webhook endpoints for the kinds of events its read scopes cover, as Cbox Flow does for
its triggers (cbox-commerce ADR-0086). An administrator connects it with
`service_connections.manage`; there is no automatic provisioning for it.

A grant approved before `events:subscribe` was offered keeps exactly its fifteen scopes:
ID never widens it, because a consumer refuses a lease whose scopes differ from the ones
it stored. To add the scope, revoke the connection and connect again.

### Third-party apps

A provider can let third-party apps consume its connections
([ADR-0001](../decisions/0001-third-party-apps-as-service-connection-consumers.md)). Its
provider client, holding `id:service-apps:write`, registers an app with
`POST /v1/service-apps` (`service`, the developer's `organization_id`, `name`,
`registered_by`) and gets back the app's `client_id` and, once, its `client_secret`. To
install it for a merchant, the provider, signed in as the merchant's owner or admin through
its own client, connects with `{"scopes": [...], "consumer_client_id": "<app>"}`. The app
then leases tokens for that connection with its own credentials. `PATCH
/v1/service-apps/{id}` with `status` suspends or resumes an app everywhere,
`POST /v1/service-apps/{id}/rotate-secret` rotates its secret with an overlap, and `DELETE`
revokes every install and retires the client.

### Least-privilege grants

Any person-managed connection can grant fewer scopes than its catalog entry. Send a
JSON body `{"scopes": ["catalog:read", "organization:read"]}` with the connect request:
a non-empty subset of the catalog scopes, anything else is 422. The connection and its
backing client store exactly that set (in catalog order); leases issue exactly it and
inspection returns it as `scopes`, so a provider that enforces the inspected grant needs
no change. Without `scopes` the grant has every catalog scope, as before.

While a connection is active, a repeat connect without `scopes`, or with the same set,
returns it; a different set answers 409. Revoke the connection, then connect again with
the new set: the connection id stays and a new backing client is created. The grant keeps
working while the catalog still offers every scope it holds under the same audience. Commerce drops a cached inspection on `service_connection.revoked`.

## Assets API connections

The `cbox_assets` service grants exactly `organization:read`, `assets:read`,
`assets:write` and `assets:webhooks:write` for `https://api.cboxassets.com`
(not the `/mcp` resource). Sites does not need the optional `storage:read` scope;
neither `organization:admin` nor ID's `webhooks:write` is granted.
It reuses the organization connection protocol; it grants no Assets dashboard
membership and creates no Assets subscription. Sites is an ordinary Assets API
client (Assets ADR-0031). Assets enforces organization entitlements separately;
`assets:webhooks:write` lets a connected service register its own webhook endpoints
without `organization:admin`.

### Registration and activation

The operator registers Sites' confidential OAuth client in
`CBOX_SERVICE_CONNECTION_CLIENTS` and sets `CBOX_ASSETS_SERVICE_CLIENT_ID` to the
Assets provider's confidential client. `CBOX_ASSETS_CONNECTION_RESOURCE` defaults
to the audience above. These are ID configuration, not customer-supplied values.
Set `CBOX_SITES_SERVICE_CLIENT_ID` to that same Sites client. Sites needs
`id:service-connection-provisions:write` for automatic provisioning and
`id:service-connection-leases:write` for leasing. Assets needs
`id:service-connections:read` for provider inspection. The legacy scope names
`service_connections.lease` and `service_connections.inspect` remain accepted for
those operations. `service_connections.manage` still authorizes person management,
never machine provisioning.

If `CBOX_ID_PROTECTED_RESOURCES` declares the Assets audience for MCP, the host
adds the ordinary scopes to that declaration. They are not reserved globally against
dynamic registration (`webhooks:write` also belongs to ID). Do not declare the
retired `assets:consumer:*` scopes there. Existing MCP scopes, resource settings and operator reservations remain
unchanged. Do not register a second API row at this audience or register the
Assets scopes under another API: registered APIs take precedence and would
change the existing MCP or lease grants. This needs no engine upgrade or data
migration; deploy the host change and rebuild its configuration cache normally.

Automatic provisioning is limited to the pairs in `service-connections.automatic`. Each
names the consumer client, the service, the exact audience and scopes it gets, and the two
Billing products that must both admit the organization. Today there are six:

| Consumer (env) | Service | Billing products | Admission tokens |
| --- | --- | --- | --- |
| `CBOX_SITES_SERVICE_CLIENT_ID` | `cbox_assets` | `cbox-sites`, `cbox-assets` | `CBOX_SITES_CONNECTION_ADMISSION_TOKEN`, `CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN` |
| `CBOX_HVERDAG_SERVICE_CLIENT_ID` | `cbox_groceries` | `cbox-hverdag`, `cbox-groceries` | `CBOX_HVERDAG_CONNECTION_ADMISSION_TOKEN`, `CBOX_GROCERIES_CONNECTION_ADMISSION_TOKEN` |
| `CBOX_HVERDAG_SERVICE_CLIENT_ID` | `cbox_assets` | `cbox-hverdag`, `cbox-assets` | `CBOX_HVERDAG_CONNECTION_ADMISSION_TOKEN`, `CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN` |
| `CBOX_COMMERCE_SERVICE_CLIENT_ID` | `cbox_assets` | `cbox-commerce`, `cbox-assets` | `CBOX_COMMERCE_CONNECTION_ADMISSION_TOKEN`, `CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN` |
| `CBOX_MINDER_SERVICE_CLIENT_ID` | `cbox_assets` | `cbox-minder`, `cbox-assets` | `CBOX_MINDER_CONNECTION_ADMISSION_TOKEN`, `CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN` |
| `CBOX_COMMERCE_SERVICE_CLIENT_ID` | `cbox_minder` | `cbox-commerce`, `cbox-minder` | `CBOX_COMMERCE_CONNECTION_ADMISSION_TOKEN`, `CBOX_MINDER_CONNECTION_ADMISSION_TOKEN` |
| `CBOX_FODERPLAN_SERVICE_CLIENT_ID` | `cbox_assets` | `cbox-foderplan`, `cbox-assets` | `CBOX_FODERPLAN_CONNECTION_ADMISSION_TOKEN`, `CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN` |

Hverdag's Assets pair holds the shared library's recipe images, and Commerce's holds its
app marketplace's listing images (cbox-commerce ADR-0095). Both live in Cbox's own Assets
organization, so Billing admits that organization to both products of the pair. Minder med
liv's pair is per family: each family's photos and videos live in that family's own Assets
organization, which Billing admits to both products. Commerce's `cbox_minder` pair lets a
merchant's paid orders issue Minder med liv plates; the merchant is admitted to both products.
Cbox Foderplan's pair is per organization, like Minder med liv's: its horse photos live in the
organization's own Assets organization.

The consumer must also be in `CBOX_SERVICE_CONNECTION_CLIENTS` and hold
`id:service-connection-provisions:write` with `client_credentials`. A pair whose
consumer is unset never matches, and a consumer can provision only its own service.

Sites calls `POST /v1/service-connections/cbox_assets/provision` with
`{"organization_id":"org_<ULID>"}` (a bare ULID also works). Its client-credentials
token uses the issuer audience and the separate provisioning scope. No person
token, membership inference, MFA or consent is required. The SDK capability is
`ProvisionsServiceConnections::provision($organization, 'cbox_assets', $audience)`;
it requires `CBOX_ID_API_URL`. The scope is reserved against dynamic registration
and client metadata documents, and is not advertised on the person API resource.

Only the configured, non-dynamic, platform-owned confidential Sites client can
provision, only in the active platform root, and only to the configured confidential
Assets provider with the fixed audience and four scopes. ID requires the organization
to be active and admitted to **both** Sites and Assets. It checks Billing using two
production-environment/product-bound operator credentials with only `access:check`:

- `CBOX_SITES_CONNECTION_ADMISSION_TOKEN`, bound to `cbox-sites`.
- `CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN`, bound to `cbox-assets`.
- `CBOX_WAITLISTS_BILLING_URL`, the trusted HTTPS Billing origin, without a path.

These credentials only read policy/check; do not use broader `access:enroll`,
`access:read` or admission credentials. Billing must deploy `access:check` support
before activation. ID sends the verified Sites client id as `subject` and the bare
organization id as `organization` to each `/api/v1/access/services/{key}/check`.
Only an organization-scoped service policy for the exact key and `allowed: true`
with reason `granted` or `subscription` passes. `open` is not admission. ID performs
no enrollment, grant creation in Billing, subscription or purchase. Billing may keep
positive decisions for 60 seconds with feature-epoch invalidation; ID adds no cache.

Repeated provisioning returns the same matching active connection. Revoked,
missing-backing-client or conflicting grants return 409; provisioning never revives
them. Denied caller/organization returns 403; unavailable or malformed eligibility
returns 503. Requests fail closed, without a person-connect or storage fallback.
Sites stores the connection id, never its backing credentials. Matching ordinary
grants are retained and leased; new-site creation and explicit backfill use the same
operation. An old-scope grant is a conflict, not an implicit upgrade.

### Retired consumer scopes

`assets:consumer:read` and `assets:consumer:write` are retired. The pilot connection
`01m8edwdd7qdyvqatq86jp7wpf` moved to the four ordinary scopes through the
transition below (2026-11-28). A grant that still has the consumer scopes no longer
leases or inspects as active, and provisioning answers 409 for it rather than
upgrading it.

ID permits one connection per organization, consumer client and service. Calling
automatic provisioning for this pilot returns 409 without mutation. The agreed
migration direction is an Assets-side byte copy into the ordinary library, with
an old-version/output to new-asset/version manifest containing SHA-256 and byte
counts, verified before changing the grant. There is no second consumer identity
and no union of old and new scopes.

Sites stores the SDK's six-field grant: `id`, `organizationId`, `service`,
`consumerClientId`, `audience` and `scopes`. SDK 0.19.12 does not store
`service_client_id`; lease/status checks require exact scope equality. Sites obtains
a fresh opaque provider lease for each Assets HTTP request, not a cached provider
lease. All three sites sharing this grant must switch together. Write and
publication fences alone do not protect reads. Sites proposes a bounded fail-closed
maintenance window: block new reads and writes across **whole Sites**, drain
old web/worker requests, transition ID, atomically replace Sites' grant and mappings,
start fresh processes, then probe before reopening. Infra reports whole-Sites gating
is feasible, not yet implemented or tested; there is no three-site-only gate. Protected storage URLs must stay server-side. Drain
requests already holding old bearers; fresh leasing alone does not cancel them.

#### Native transition and durable recovery

The transition is a separate, critical platform operator action with a
one-use approval of the exact plan, not an automatic-provision fallback or direct
database edit. The plan binds the environment, connection, organization, consumer,
provider, backing client and service account, audience, expected old scopes, fixed new scopes, verified
copy-manifest digest and expiry. It does not assert that ID itself verified the bytes
or drained Sites; those are operator prerequisites.

`CBOX_SITES_ASSETS_TRANSITION` is a JSON object with exactly nine fields:
`environment_id`, `organization_id`, `connection_id`, `consumer_client_id`,
`provider_client_id`, `old_service_client_id`, `old_service_account_id`,
`manifest_digest` (the lowercase SHA-256 of the complete verified byte-copy manifest)
and `expires_at` (UTC `YYYY-MM-DDTHH:MM:SSZ`). Use bare ULIDs in deployment config.
Missing, malformed or expired configuration disables execution. Deploy the manifest
only for the coordinated cutover; it is not automatic permission to run it.

The operator API uses `id:admin-service-connections:read` / `:write`:

- `GET /v1/admin/sites-assets-transitions/plan` returns `plan` with the fixed old/new
  scopes, service and audience, plus `plan_digest`, the SHA-256 of the entire plan.
- `POST /v1/admin/sites-assets-transitions` takes `{"plan": <exact returned plan>}`.
  Keep an `Idempotency-Key`; answer its one-use approval and repeat with `Cbox-Approval`.
  There is no machine or console approval bypass.
- `GET /v1/admin/sites-assets-transitions/{plan_digest}` recovers the committed
  outcome, even after the manifest or idempotency record expires or the grant is revoked.
  It requires an authorized operator; 404 means no committed receipt was found.

Inside the root environment, lock its active row, then organization, connection and backing client
in that order. Recheck the exact expected-old tuple, active organization, unrevoked
grant, active organization-owned service account, confidential machine client and
unchanged platform registrations. Any mismatch fails without writes. Revoked,
missing or unexpected records are never recreated. Concurrent lease and revoke
operations already take the connection lock. Expiry is rechecked after acquiring locks.

Replace the backing service account through `ServiceAccounts::create()`
and `retire()` in the same transaction, keeping the connection id and consumer id
unchanged. That retires old credentials and marks their issued tokens revoked in
ID; merely updating `ClientRegistry` scopes only changes the next token. Sites
confirmed that this backing-client rotation is compatible with its six-field grant.
It is not a second consumer or parallel grant. Assets' uncached inspection must
enforce the changed backing client against each request's JWT.

The response contains `grant` (the six SDK fields in snake_case) and `receipt`.
The receipt contains `connection_id`, `consumer_client_id`, `organization_id`,
`environment_id`, `service`, `audience`, `old_service_client_id`,
`old_service_account_id`, `provider_client_id`, `new_service_client_id`,
`old_scopes`, `new_scopes`, `manifest_digest`, `plan_digest`, `expires_at`,
`approval_id`, `audit_entry_id`, `operator_id` and `transitioned_at`. The append-only
`service_connection_transitions` row is saved with the grant and audit record in one
transaction so it can be compared with the approved expected-old
plan and fresh inspection. No bearer or secret belongs in this receipt, and no
backing-client field is added to the SDK grant. Sites atomically replaces only
its six-field grant and all three sites' mappings. Idempotent replay returns the
same receipt, never permission to reopen without fresh lease/inspect probes.

If the response or idempotency write is lost, recover by `plan_digest`; do not rotate
again. A unique environment/connection constraint permits only one transition, even
with another manifest or approval. A repeated POST without its saved idempotency
response returns 409; GET is the durable recovery path. A receipt-write failure rolls
back the replacement and retirement. The approval was already spent: after confirming
no committed receipt and unchanged state, a new operator approval is needed to retry.
Application writes/deletes of receipts are refused; they are retained without foreign-key
cascades. This is application-level immutability plus a tamper-evident audit trail, not
protection against a database administrator rewriting history.
Environment deletion retains these receipts unchanged. A later realm flip archives
the old realm's receipts verbatim in `realm_flip_archive`, like its audit history;
they are not re-keyed into a different approved plan. After that separate migration,
historical recovery uses the archive rather than the new realm's receipt endpoint.

Before reopening, use an already-issued, unexpired old bearer with the same
connection header against an authenticated Assets endpoint that it successfully
accessed before transition. The identical request must now be refused with no
protected bytes; also verify the ordinary endpoint refuses that bearer and a fresh
new lease succeeds on the migrated asset. Exercise GET, HEAD and Range where those
paths serve protected media. ID token introspection or retirement alone is not
proof: a resource server validating JWTs offline could still accept the old bearer.
These joint Assets checks are required evidence, not checks this change has run.

If any post-transition step fails, keep whole Sites closed. Do not silently
restore old scopes, reopen stale processes or revive a revoked account. Recovery
that changes state needs a separately coordinated expected-state operation. Receipt
recovery only reads the committed outcome. This implementation authorizes no production
scope switch; the whole-Sites gate, verified manifest and joint acceptance remain required.

The ordinary person-managed `ServiceConnections::connect()` and revocation paths
retain their administrator checks. Their explicit API audience support is unchanged;
provisioning, leasing and inspection retain issuer-audience tokens. Do not add a
shadow API registration or change global approval policy. The temporary operator
migration below describes the earlier migration mechanism, not automatic activation.

### Leasing and provider inspection

Sites' ID-audience machine token calls
`POST /v1/service-connections/{id}/lease`. The resulting bearer JWT has the
customer organization in `org`, the fixed Assets audience, and exactly the two
legacy scopes for the retained pilot, or the four ordinary catalog scopes for a
new connection. Its `sub` and `client_id` both equal the connection's
`service_client_id`, **not** Sites' OAuth client id. The response contains
`access_token`, `token_type`, `expires_in`, `scope` and `audience`; retain the
token only server-side until its returned expiry. `ServiceConnections::lease()`
supports this without an SDK change.

Sites sends that bearer and `Cbox-Service-Connection: {id}` to Assets. After
validating JWT signature, issuer, expiry and audience, Assets must inspect the
connection on every request, including HEAD and Range, using its own ID-audience
machine token with `id:service-connections:read`:

```http
POST /v1/service-connections/{id}/inspect
Authorization: Bearer <Assets provider's ID-audience machine token>
Accept: application/json
```

An active response contains `active: true`, `id`, `organization_id`, `service`,
`consumer_client_id`, `audience`, `scopes`, `revoked_at: null` and
`service_client_id`. An inactive or absent connection returns
`{"active": false}`. Invalid credentials return 401; an unrelated provider or
consumer is refused with 403. Responses are `no-store`.

The connection `id` is currently a bare ULID on both API surfaces; pass back the
returned value unchanged. `conn_` belongs to SSO connections, not these grants.
On `/v1`, `organization_id` is `org_<ULID>` while JWT `org` stays bare: normalize
only that known organization prefix when comparing. Both client ids are opaque
OAuth protocol values and must never be stripped or rewritten.

Assets compares the connection id, organization, `service=cbox_assets`, audience
and service client against the verified token; requires machine `sub=client_id`
with no acting party; and compares token scopes with the inspected connection's
exact scopes, regardless of order. It enforces the requested operation's scope.
Any connected Cbox service can use this ordinary API path, not only Sites.
An active response alone is not enough. Only after those checks may Assets
idempotently mirror the organization and connection without adding a membership
or standalone subscription. A local binding may deny access but cannot replace
live ID inspection. An ID outage fails closed; no positive authorization cache.
A stream authorized before revocation may finish; the next request rechecks.

Provider inspection uses the HTTP contract above: the current SDK's
`ServiceConnections::status()` is consumer-only and rejects another client's
connection. It is not a provider inspection method.

### Revocation and rotation

`DELETE /v1/service-connections/{id}` with the authorized administrator token
retires the backing client and invalidates its existing tokens. Inspection then
returns inactive and new leases fail. Removing consumer trust, disabling the
organization or changing the catalog also stops live authorization.

Revocation also sends the `service_connection.revoked` webhook to every endpoint
subscribed to it, so a provider can drop a cached inspection at once. Register an
environment-wide endpoint in the platform environment to receive every
organization's revocations. The payload is `id`, `organization_id`,
`consumer_client_id`, `service`, `audience` and `revoked_at`, signed like every
other Cbox ID webhook. ID enqueues it in the revoking request rather than through
the minute-cadence event relay; delivery then depends only on the webhook queue.
Treat it as a hint to recheck: the webhook can arrive late, more than once or not
at all, and the next inspection stays authoritative. Revoking an already revoked
connection sends nothing.

Reactivation uses the same PUT as activation. It retains the connection id but
creates a **new service client**. Assets must revalidate and mirror the new tuple;
an old JWT cannot match the new `service_client_id` even if its expiry is later.
An explicitly revoked local binding remains an additional deny boundary. Never
rotate or disclose the backing client's secret: only the lease endpoint issues
its tokens. Rotation of Sites' own confidential credentials uses the normal ID
client-credential lifecycle and does not change its customer connections.

Before rollout, register the required ID operation scopes and both trusted clients, verify
the no-consent Sites round trip, prove first-call provisioning and revocation
against Assets, and attest/approve the existing-organization inventory. The ID
regression in `tests/Feature/ServiceConnectionsTest.php` exercises the public API
with real signed tokens for two organizations, unrelated-client denial,
idempotency, revocation without collateral revocation, and reactivation without
reviving the old token; it does not prove the cross-service rollout.

## Temporary operator provisioning for existing Sites organizations

**Obsolete consumer migration, disabled by the ordinary Assets catalog.** The
implementation remains pinned to the former two consumer scopes and returns 503
with the new catalog. Do not restore the old catalog or renew its expired operator
login to activate this path. The following describes the earlier rollout only;
automatic provisioning above is the current new-grant path.

This capability only migrates the explicit inventory of already-admitted Sites
organizations. It is not product admission and cannot enroll an organization in
Sites. The infra operator must independently verify Sites' inventory and Billing
admission before installing the manifest. ID validates the attestation and current
organization standing, not Sites' database or Billing's admission ledger.

Set `CBOX_SITES_SERVICE_CLIENT_ID` to the registered Sites consumer and install
`CBOX_SITES_ASSETS_MIGRATION` as a JSON object with exactly these fields:

```json
{
  "environment_id": "<bare platform-root ULID>",
  "consumer_client_id": "<exact Sites OAuth client id>",
  "organization_ids": ["<bare admitted organization ULID>"],
  "evidence": "<verified inventory reference or digest>",
  "expires_at": "<UTC YYYY-MM-DDTHH:MM:SSZ>"
}
```

The example is a schema illustration, not deployable inventory. Use 1–50 distinct
organization ids, at most 300 characters of evidence, and a short explicit expiry.
Both client registrations must exist in that realm; the consumer must also match
the configured Sites client and existing consumer allowlist. ID fixes service
`cbox_assets`, audience `https://api.cboxassets.com` and the two consumer scopes.
Changing the catalog to broader scopes disables migration rather than widening it.
The provider client, realm, inventory, evidence and expiry all enter the plan digest.

The public Actions are `admin.service_connections.sites_assets.plan` (read) and
`admin.service_connections.sites_assets.provision` (critical). They require a real
platform operator's delegated token with `id:admin-service-connections:read` for
the plan and `id:admin-service-connections:write` for provisioning. The aliases
`operator:service-connections:read` and `operator:service-connections:write` also work.
There is no management-key, service-token or console bypass for provisioning.

1. GET `/v1/admin/sites-assets-migrations/plan` on the ID API host. The
   `plan` object lists every organization and the fixed grant shared by each,
   plus `manifest_digest`, provider/client ids, evidence and expiry. It writes
   nothing. Public organization/environment ids are accepted back by `/v1`.
2. POST `/v1/admin/sites-assets-migrations/provision` with
   `{"plan": <the exact returned plan>}` and a durable `Idempotency-Key`.
   HTTP 202 returns the approval itself (`object: "approval"`, `id: "idapr_…"`,
   `poll_url`); nothing was provisioned. The held approval contains the full
   bounded plan for the operator to inspect.
3. The real operator approves through ID's normal approval flow. Poll the returned
   approval URL, then repeat the identical body/key with `Cbox-Approval` set to
   that approval id. A changed plan cannot spend the approval.
4. A successful response contains `connections`, each with
   `object: "service_connection"`, a bare `id`, `organization_id` and
   `service_client_id`. No secrets or access tokens are returned. Install the
   connection references into Sites through its supported migration workflow;
   Sites uses its existing lease client from then on.

Execution revalidates the current manifest and all active organizations, locks the
organization rows in stable order, then creates the whole batch atomically through
ID's service-account domain service. Matching active grants are reused. Revoked,
missing-client or conflicting grants refuse the batch: an operator migration must
not undo a customer's revocation. Audit records identify the operator, approval,
manifest digest and inventory evidence. A spent approval cannot execute again;
an identical idempotency replay only returns the recorded result, not new grants.

Missing/expired configuration returns 503. A changed plan, inactive organization or
conflicting connection returns 409. A caller without operator authority or the
scope is refused. Legacy equivalents are below `/api/v1/platform/` on the issuer
host; `/v1` is preferred. The generated OpenAPI describes both.

After verified migration, remove `CBOX_SITES_ASSETS_MIGRATION` from deployment
configuration and remove these temporary operator scopes from migration credentials.
New organizations continue through the person-admin activation path. Removal of
the temporary Actions can follow once their rollout is complete; expiry/removal
of the manifest does not revoke the successfully created service connections.
Production execution remains blocked until infra supplies the verified inventory,
installs the expiring attestation and obtains the real runtime operator approval.
