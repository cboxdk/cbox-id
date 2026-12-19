---
title: Upgrading
description: Breaking changes for an already-running deployment, and the migration each one needs
weight: 4
---

# Upgrading

Breaking changes only, newest first. Everything else is in [`CHANGELOG.md`](CHANGELOG.md).

This app embeds `cboxdk/laravel-id`, so a release usually crosses two changelogs. The
package's own breaking changes are in
[`vendor/cboxdk/laravel-id/UPGRADING.md`](https://github.com/cboxdk/laravel-id/blob/main/UPGRADING.md);
this file covers what an **operator of this deployment** has to do, and repeats the
package changes that need action here rather than in a client.

## Telemetry API and Status service connections (2026-12-19)

`cbox_telemetry_api` uses Telemetry's existing `CBOX_TELEMETRY_SERVICE_CLIENT_ID`, which may
now also introspect `https://api.cboxtelemetry.com`. Set `CBOX_STATUS_SERVICE_CLIENT_ID` to
Status's confidential client to let Status inspect `cbox_status` grants; without it Status
cannot verify a lease. Consumers (Cbox Signage) must be in `CBOX_SERVICE_CONNECTION_CLIENTS`.
Nothing to migrate.

## Groceries service connections (2026-12-15)

Set `CBOX_GROCERIES_SERVICE_CLIENT_ID` to Groceries' confidential client to enable the
`cbox_groceries` catalog entry. Without it, connecting answers 404 as before. Nothing to
migrate.

## Third-party apps (2026-12-16)

Migration `2026_12_16_120000_create_service_apps_table` adds a table only, so it is safe
for the release before. Before a provider can register apps, add `id:service-apps:write`
to its client's scopes; nothing else changes until it does.

## Commerce service connections (2026-12-03)

Set `CBOX_COMMERCE_SERVICE_CLIENT_ID` to Commerce's confidential client to enable the
`cbox_commerce` catalog entry. Without it, connecting answers 404 as before. Nothing to
migrate.

## Retired Assets consumer scopes (2026-11-28)

The pilot connection `01m8edwdd7qdyvqatq86jp7wpf` has transitioned, so the catalog no
longer keeps its `assets:consumer:read` / `assets:consumer:write` exception, and those
scopes are no longer reserved or offered on the Assets audience. Before deploying,
check that no active `cbox_assets` connection still has them; such a grant stops
leasing. Nothing to migrate; `CBOX_SITES_ASSETS_TRANSITION` stays unset.

## Sites ordinary Assets grants (2026-11-28)

New `cbox_assets` grants use exactly `organization:read`, `assets:read`,
`assets:write` and `assets:webhooks:write`. Once this release runs, every grant Sites
provisions has these four scopes, so Sites must not provision new grants until
coordinated Sites/Assets acceptance, including the ordinary Sites installers;
deploying the matching Assets API alone is insufficient. The unset transition
manifest prevents rotation, not creation of these new ordinary grants.
The existing pilot connection
`01m8edwdd7qdyvqatq86jp7wpf` keeps its two legacy scopes for lease and inspection;
automatic provisioning refuses to upgrade it.

Run additive migration `2026_11_28_150000_create_service_connection_transitions`
before serving the new code. It creates an empty receipt table and does not change
existing clients, grants or tokens. Keep `CBOX_SITES_ASSETS_TRANSITION` unset during
the initial deployment. No engine or SDK release is needed for this transition;
Sites continues to store the same six-field grant.

Production rotation is a separate operator-approved operation, only after the
whole-Sites maintenance gate and drain, verified byte-copy manifest, matching Sites
installers and joint acceptance are ready. Preserve an unexpired old bearer for
the protected GET/HEAD/Range revocation checks. Configure the expiring exact plan,
approve it once, and retain its `plan_digest` and idempotency key. If the outcome is
unknown, read its durable receipt rather than rotating again.

Before any rotation, rolling back the application leaves existing pilot grants
untouched; keep the additive table. Once ordinary grants have been created or the
pilot has rotated, the old catalog cannot lease them. Keep Sites closed on failure
and recover forward; do not revive old accounts or revert scope data. Retain all
receipts. See [the transition and recovery contract](docs/integrations/service-event-connections.md#native-transition-and-durable-recovery).

## Device authentication evidence (2026-11-27)

The device approval correction requires `laravel-id` 2.9.1 and its migration
`2026_11_27_000100_remember_device_grant_authentication` before the new application
serves traffic. It adds nullable `auth_time` and `amr` columns to `device_codes`, with
no backfill. Keep those columns if rolling application code back.

New approvals carry the approving session's recorded authentication into access and
ID tokens and preserve it through refresh. Existing contextless tokens and refresh
families do not gain assurance: an AAL2-protected API requires a fresh device flow
approved from a genuine MFA session. Neither clicking Approve nor completing a Radar
email challenge counts as a second factor.

## 3.0.0 (unreleased): the workspace is the organization

The Cbox customer was called a *workspace*; v3 calls it an **organization**, in the
console, the API and all 21 languages. Every old URL keeps answering: `/api/v1/workspace/…`
next to the API host's `/v1/organization` (below), and the old console paths. Everything renamed below keeps
its old name working **until v3.1**; move to the new names before then.

- **No migration, and nothing stored is rewritten.** ID is live: the release before v3
  keeps serving while v3 rolls out, and comes back if the rollout fails, on the same
  database. So v3.0 is expand-only. It reads the v2 names and the v3 names everywhere, and it
  still writes the v2 spelling wherever v2 reads a row: key provenance (`workspace_key`), the
  action name and owner kind of a pending approval or an idempotent answer, and the approval
  digest. It writes organization keys' scope lists in both spellings, and the billing usage
  outbox keeps its `workspace_id` column. The hash-chained audit tables are never touched.
  The rewrite to the v3 names (and the outbox column rename) ships one release later, once
  v2 can no longer come back.

### Approval ids are idapr_, not apr_

An approval's public id is `idapr_01K…` (2026-11-26: a contested prefix goes to the app that
owns the domain, and `apr` has none). `apr_…` is still read wherever an approval id comes
in until **15 January 2027**. `cbox_id_retired_prefix_input_total` counts who still sends
one, by its `caller` label: move those callers first.

- **One data migration**, `2026_11_26_120000_rename_the_approval_public_id_prefix`: it
  rewrites the approval ids in stored webhook deliveries to endpoints that receive public
  ids, so a retry or redelivery sends the new form. Ids are stored bare, so no key or
  foreign-key column changes. The release before keeps working on the rewritten rows: it
  reads `idapr_…` there as an opaque string, as it did with any id it does not know.
- **A caller that matches `apr_` itself** (a regex, a `startsWith`, a stored id parsed by
  prefix) must accept `idapr_` before 15 January 2027. Treat ids as opaque and nothing
  changes.

### Organization keys stay cbid_ws_ in v3.0

New organization keys are still minted `cbid_ws_…`: the released cbox-cli reads a
`cbid_org_…` key as retired and refuses it. v3 already resolves both prefixes, and neither
key is deprecated (the `/api/v1` path is; see the API host below). Minting switches to `cbid_org_` once a cbox-cli release that
reads it as an organization key is out. A revoked 1.x `cbid_org_` key stays revoked.

### Organization-plane scopes are `id:<resource>:<read|write>`

| v2 | v3 |
|---|---|
| `workspace:read` | `id:organization:read` |
| `settings:write` | `id:organization:write` |
| `projects:write` | `id:projects:write` |
| `environments:write` | `id:environments:write` |
| `team:read` / `team:write` | `id:members:read` / `id:members:write` |
| `keys:write` | `id:environment-keys:write` **and** `id:organization-keys:write` |
| `billing:write` | `id:billing:write` |

Existing organization keys keep their v2 names, and every check accepts both. A request may
send either name when minting a key; v3.0 stores both spellings, so v2 reads the key as it
was minted. `keys:write` split in two: a key that held it holds both halves, and a new key
stores `keys:write` only when it holds both. The OpenAPI document carries `x-scope` and
`x-scope-aliases`. An MCP resource advertises each scope once, under the name its action
declares, and still grants a client the other spelling when it asks for it.

The other planes' scopes (environment keys, OAuth tokens, `account:*`, `operator:*`) keep
their v2 names in v3.0: laravel-id's key and token vocabulary does not know the new names
yet, and a key minted with an unknown name is refused. The registry
(`App\Platform\Scopes\ScopeRegistry`) already maps them and every check accepts both, so
they move with laravel-id.

### Action and MCP tool names

| v2 | v3 |
|---|---|
| `workspace.get` | `organization.get` |
| `workspace.settings.update` | `organization.settings.update` |
| `keys.workspace.list` / `.create` / `.revoke` | `keys.organization.list` / `.create` / `.revoke` |
| `platform.workspaces.create` / `.set_status` | `admin.organizations.create` / `.set_status` |
| `platform.organizations.create` / `.set_status` / `.move` | `admin.tenant_organizations.create` / `.set_status` / `.move` |
| `platform.operators.create` / `.set_status` | `admin.operators.create` / `.set_status` |
| `platform.environments.create` / `.provision` | `admin.environments.create` / `.provision` |

A call by the old action name still resolves. MCP tool names follow the action names
(`workspace_get` is now `organization_get`). `tools/list` shows only the new names, but
`tools/call` still takes the old ones until v3.1. Every such call is counted
(`cbox_id_retired_name_uses_total`, by surface and name) and logged, and the alias goes once
the count has been zero for seven days. The OpenAPI operations carry the old names as
`x-action-aliases`, for a client that builds its verbs from `x-action`. A stored step-up
policy that names an old action still holds the renamed one.

### Smaller renames

- `whoami` calls an organization key's connection kind `organization_key` (was
  `workspace_key`), and so does a key's `created_by.type` in the API (stored as
  `workspace_key` through v3.0).
- `CBOX_ID_API_RATE_LIMIT_ORGANIZATION` replaces `CBOX_ID_API_RATE_LIMIT_WORKSPACE`; the old
  variable is read when the new one is unset.
- The console's API snippets read the key from `CBOX_ID_ORGANIZATION_KEY`.
- Onboarding (`/api/v1/onboarding/eligibility` and the Engage snapshot) takes and sends
  `organization_id`; `workspace_id` is still accepted and still sent until v3.1.
- The doc *Workspaces & organizations* is now
  [Organizations & customers](docs/core-concepts/organizations-and-customers.md).

### The management API moved to the API host

Every management plane is now at `https://api.cboxid.com/v1` (`CBOX_ID_API_HOST`), with one
OpenAPI document at `/openapi.json` and its reference at `/docs`. The environment comes from
the credential, never the host. Lists are `{object: "list", data, has_more, next_cursor}`,
paged with `?limit=&after=`, and every failure is an RFC 9457 `application/problem+json`.
The workspace plane is `/v1/organization` and `/v1/projects`, and the platform plane is
`/v1/admin/…`.

What changes for you:

- **Set `CBOX_ID_API_HOST`** and route that name to ID before you deploy (Cbox:
  `docs/operations/v3-api-host-infra.md`). In production there is no default. Until the
  variable is set, the CLI and the Authenticator keep the old base.
- **`/api/v1/*` keeps answering as before**, on every host, now with `Deprecation`,
  `Sunset` (`CBOX_ID_API_V1_SUNSET`, default 2027-02-01) and a `successor-version` link. Each
  call is counted per caller in `cbox_id_legacy_api_requests_total`. A path goes after seven
  days with no traffic. The Authenticator's `/api/v1/devices` and `/api/v1/approvals*` stay
  until a new app version is out.
- **Tokens:** request resource `https://api.cboxid.com` (or `https://app.cboxid.com/mcp`).
  A token for an issuer's own `/mcp` keeps working on the API host until
  `CBOX_ID_LEGACY_MCP_AUDIENCE=false`.
- `/.well-known/cbox-cli` and `/.well-known/cbox-authenticator` now advertise `api_base`.
- In-cluster paths moved to `/internal/v1/*` (health, metrics, onboarding eligibility, which
  also accepts `organization_id`). Inbound webhooks moved to `/webhooks/*`. The old paths
  still answer.
- Environment slugs the platform's hosts use (`api`, `app`, `www`, `admin`, …) are
  reserved. A new environment that asks for one gets `<slug>-env`. The migration
  stops if an existing environment already holds one.

### Public ids: `usr_01j…` on `/v1`, in console URLs and in webhooks that ask

A record's id at the boundary is `<prefix>_<ULID>` (`usr_`, `org_`, `env_`, `mbr_`, …; the
registry is `App\Platform\PublicIds\PublicId::PREFIXES`). The database keeps the bare ULID.

What changes for you:

- **`/v1` answers with public ids**: every `id`, every `<kind>_id` and `<kind>_ids` field.
  `/api/v1` keeps the bare ids it has always returned.
- **Every id is read in both forms**, on `/v1`, `/api/v1` and in console URLs, so stored
  bare ids and old bookmarks keep working. A prefix of the wrong kind (`org_…` where a user
  belongs) is a 404. The bare form is accepted until the next minor. Each bare id read on `/v1`
  or in the console is counted in `cbox_id_bare_id_input_total` (by caller and route); the
  tolerance goes once that counter has stood still for seven days.
- **Compare ids in their bare form.** A client that compares an id from `/v1` (or a
  `prefixed` webhook) with a token claim or a mirror key must strip the prefix first:
  `organization_id` from `/v1/service-connections/{id}/inspect` is `org_01j…`, while `org_id`
  in the token stays `01j…`.
- **Console URLs carry public ids** (`…/users/usr_01j…`). SSO, SAML, OAuth and one-time-token
  URLs keep their shape, because they are registered with other identity providers.
- **Webhooks:** every existing endpoint keeps receiving bare ids. An endpoint made on `/v1`
  starts with public ids. Move any endpoint with `id_format` (`raw` or `prefixed`) on
  `PATCH /v1/webhooks/{id}`, or under *Ids in deliveries* on its page in the console. Move a
  receiver only once it reads the new form.
- **Token claims do not change.** `sub`, `org` and `org_id` stay bare ULIDs, because every
  app's user mirror is joined on them.
- Run the migrations (`webhook_endpoints.id_format`, default `raw`).

Not in this release, and following in step 7b (`id/public-ids-console`): the console's page
data and the URLs the frontend builds itself still carry bare ids (the user, organization and
webhook pages already show the public id their URL uses); the operator console (`/admin`)
keeps bare ids in its URLs; and MCP tool output keeps bare ids. All of them read both forms.

### The environment console moved to the app host

Each environment's console is now on the app host, in the one session people sign in to
there:

- A customer's environment: `/orgs/{org}/projects/{project}/environments/{environment}/…`
- The platform root's own environment: `/admin/environment/…`

What changes for you:

- The old addresses, `{environment host}/admin/…` and `{root host}/admin/…`, answer **301**
  to the same page at the new address, with `Deprecation: true`. They go once they have
  seen no traffic for seven days. `/open/{environment}` (and its `?to=/admin/…`) redirects
  too. The signed handoff into an environment's host (`/admin/handoff`) and its sign-out
  (`/admin/logout`) are gone.
- Who may open a console is asked on every request: an active membership of the owning
  organization, the native product's read role, and that environment among the ones the
  member may reach. Anybody else signed in gets a 404. A Reader may open the console and
  change nothing.
- The environment step-up is its own, at `…/sudo` (and `…/sudo/mobile`), and is bound to
  the environment it was confirmed in.
- "Act as" and a support session start on the environment's own host through a signed,
  single-use link, since the app host and an environment's host share no cookie.
- Values a console page gives you to paste elsewhere (SCIM base URL, SAML entity id and ACS,
  OIDC and OAuth callback URIs, sign-in links) still name the environment's own host.
- A data migration attaches every environment that has no project to a project of the one
  organization that grants it, since the console's address names a project. One it cannot
  place (no organization, or several) is left as it is and logged as a warning: check the
  log after migrating, and give each a project before its console can be opened.

## 2.2.0

**cboxid.com took 2.2.0 continuously**, as it did 2.1.0. The `v2.2.0` tag marks a commit on
`main`. Another deployment crossing from 2.1.x:

- **laravel-id 2.1.0.** One additive migration (`ciba_requests.resource`), run with the
  release as usual.
- **CIBA `login_hint` must be a user id or a confirmed email address.** A request keyed to
  an unconfirmed address now gets `unknown_user_id`. Check that your agents send ids, or
  that the people they ask have confirmed their address.
- **CIBA is rate limited**: 5 requests per client and hint per minute
  (`CBOX_ID_CIBA_PER_CLIENT_HINT`) and 10 per person per 10 minutes
  (`CBOX_ID_CIBA_PER_PERSON`). Past either, the client gets `429 slow_down` with
  `Retry-After`.
- **Optional:** to let self-registered agents and CLIs use CIBA or the device grant for a
  resource, add `dynamic_client_grants` to its entry in `CBOX_ID_PROTECTED_RESOURCES`. See
  *Agents and CLIs without a browser*. Nothing changes until you do.

## 2.1.0

**cboxid.com took 2.1.0 continuously**, as it did 2.0.0: each change reached production as
it merged to `main`. The `v2.1.0` tag marks a commit on `main`, so nothing below is run again
for cboxid.com. Another deployment crossing from 2.0.x reads the sections below; the
migrations are additive and run with the release as usual.

New and optional: `CBOX_ID_APPROVAL_EMAIL` (`fallback` by default) mails a person a link to
their Approvals page when a CIBA request or a held action waits for them and no enrolled
device can take the push. Set it to `off` to keep the previous behaviour.

### `connectors.webhook_event_types` is gone

Connectors › Connections now reads webhook endpoints directly, so it lists every endpoint
whatever it subscribes to, paused ones included. The `webhook_event_types` key in
`config/connectors.php` is no longer read; a published copy that still has it is harmless
and can be deleted.

### `/platform` moved to `/admin/platform`

Platform admin is the **Platform** area of the platform environment's console now, at
`/admin/platform/…` on the root host (on a single-tenant install, at the same paths in the
console's rail). Every old page answers **301** to its new address with the query string
kept, so bookmarks and links in mail keep working. As with the last move, a redirect is
not a route:

| What | Why | Fix |
| --- | --- | --- |
| Uptime monitors on `/platform` or `/platform/queues` | They answer **301**, not 200 | Point them at `/admin/platform/environments` and `/admin/platform/queues` |
| Reverse-proxy / WAF rules matching `/platform*` | The traffic is on `/admin/platform*` now | Rewrite the location blocks; `/admin` already reaches the app on the root host |
| Anything that POSTs to a `/platform/...` path | Writes are not redirected | Use the `/admin/platform/...` path |
| `QUEUE_MONITOR_*` links or alerts naming `/platform/queues/monitor` | The monitor moved with the page that links it | `/admin/platform/queues/monitor` |

The operator API is unchanged at `/api/v1/platform`, and `platform.*` route names are
unchanged. The old `/platform` addresses, like the new ones, exist only on the root's own
host of a multi-tenant deployment.

### Logos are uploads; remote logo URLs are no longer shown

`PUT /api/v1/branding/appearance` (and the MCP tool `branding.appearance.set`) no longer
takes a logo **URL**. Send the image itself as a base64 `data:` URI in `logo` (and, new,
`favicon`); an https URL is refused with `invalid_logo`. A logo URL saved before is kept in
the settings but **not drawn** on any hosted page and never fetched — every visitor's
browser used to report to whoever hosted it. Until an administrator uploads a logo (or
removes it), the Branding page says so. Nothing to migrate; tell the environments that
had a remote logo to upload it.

The content security policy's `img-src` is now `'self' data:`. A deployment that serves
brand assets from its own CDN keeps working: set `WHITELABEL_ASSETS_CDN_URL` and that origin
is admitted. The consent screen no longer draws an app's `logo_uri`.

## 2.0.0

### The operator checklist

**cboxid.com took 2.0.0 continuously.** Each change in it reached production as it merged
to `main` — on the Kubernetes cluster through the
[release from main](docs/operations/deployment.md#releases-from-main), and before that
move through the previous host's deploy on every push. The `v2.0.0` tag marks a commit on
`main`, not a deployment, so nothing below is run again for cboxid.com. The list is what
production needed, and what any other deployment crossing to 2.0.0 needs.

For cboxid.com (Kubernetes, defined in the private infrastructure repository):

1. **Have a restore point.** PostgreSQL is backed up continuously (WAL archive, nightly
   backups); take a fresh full backup before a release whose migrations write data — here
   portal-link intents and the revoked `cbid_org_` keys — and confirm `APP_KEY` and
   `CBOX_ID_CRYPTO_KEY` are in the recovery bundle kept apart from the database.
2. **The environment lives in `cbox-id-env`**, the ConfigMap and Secret the infrastructure
   repository assembles: `APP_KEY` and `CBOX_ID_CRYPTO_KEY` carried over unchanged (a new
   crypto key cannot open anything sealed under the old one), `HEALTH_TOKEN`,
   `CBOX_ID_REPLICAS=2`, cache, sessions and queue on Valkey, and queue-manager cluster
   mode. A variable a release needs goes in there **before** the merge, because the
   release does not wait.
3. **Replace every `cbid_org_` key first.** They stop working on deploy, with no alias.
   Mint `cbid_ws_` keys under **Workspace settings › Keys** and move every integration and
   CLI to `/api/v1/workspace` (below).
4. **Decide on the root's MCP sign-in.** `CBOX_ID_ROOT_MCP_OAUTH` is on by default. To keep
   the platform root answering `404` to MCP clients, the operator sets
   `CBOX_ID_ROOT_MCP_OAUTH=false` in `cbox-id-env` before the release (below).
5. **Migrations run by themselves.** The release CronJob runs `php artisan migrate --force`
   as a Job on the new image before the web and worker pods roll; a failed migration holds
   the release on the running one.
6. **Nothing to add for the workers.** The scheduler and the queue manager run in the
   worker pod under `cbox-init` and roll with the release.
7. **Check:** `php artisan cbox-id:doctor` in a web pod (no ✗), then `/health/status` with
   the `HEALTH_TOKEN` green once the scheduler and queue manager have reported in, then
   `php artisan cbox-id:cli:client --environment=<id>` for each environment with a CLI
   client.

**Anywhere else**, the same steps with your own secrets store and process supervisor:
back up, put `HEALTH_TOKEN` and any new variable in place, replace the `cbid_org_` keys,
run `php artisan migrate --force` once from the new release before the web tier rolls, run
the queue manager and the scheduler, and check. The order and the reasons are in
[Rolling out a release](docs/operations/deployment.md#rolling-out-a-release).

### Admin Portal links take `intents`

`POST /api/v1/organizations/{id}/portal-links` (`organizations.portal_links.create`, and
its MCP tool) takes `intents` — a list of `sso`, `dsync`, `domain_verification`,
`log_streams`, `certificate_renewal`, `audit_logs` — instead of `covers`, and its answer
carries `intents` instead of `covers`. Replace `{"covers": "sso"}` with
`{"intents": ["sso"]}`, `"scim"` with `["dsync"]`, `"both"` with `["sso", "dsync"]` and
`"audit_logs"` with `["audit_logs"]`. A request still sending `covers` is `422`.

Run the migrations: links already minted are carried across to the same intents.

### The platform root signs MCP clients in

Multi-tenant deployments only. The platform root now answers an MCP client the way an
environment's host does, for the root's own `/mcp` and nothing else: the resource and
authorization-server metadata, `/oauth/register` (`mcp` profile only), client ID metadata
documents, and `/oauth/authorize` and the token endpoints for those clients. Before, all of
these answered `404` on the root. Every token such a client gets is audienced to the root's
`/mcp`, `openid` is refused, and only someone on a workspace's team or an operator can
finish signing in. OpenID Connect discovery, UserInfo, SAML and SCIM stay `404` there.

Nothing to run. To keep the root as it was, set `CBOX_ID_ROOT_MCP_OAUTH=false`. If you set
`CBOX_ID_DCR_MODE` to anything but `mcp`, the root registers no clients (metadata documents
still work).

### MCP clients can register themselves, and the `cbox` CLI needs its scopes

People can now sign an MCP client or the `cbox` CLI in and act on the management plane as
themselves ([Agents and MCP](docs/guides/agents-and-mcp.md)). Three defaults change to make
that work without configuration; each has a variable to keep the old behaviour:

- **`/oauth/register` is open in the `mcp` profile** (`CBOX_ID_DCR_MODE`, was `disabled`):
  anyone may register a PUBLIC client with a loopback or https callback for the `/mcp`
  scopes. Such a client always gets the consent screen and can do nothing the person
  cannot. Set `CBOX_ID_DCR_MODE=disabled` to keep registration closed. A deployment that
  set `open` keeps `open`.
- **Client ID metadata documents are accepted** (`CBOX_ID_CIMD_ENABLED`, was off): the
  server fetches an https `client_id` URL through the SSRF guard.
- **Self-registered clients unused for 30 days are pruned** by the daily sweep
  (`CBOX_ID_PRUNE_UNUSED_DYNAMIC_CLIENTS`; empty keeps them).

Run `php artisan cbox-id:cli:client --environment=<id>` once per environment that has a
CLI client: it adds the management scopes to the existing client (nothing else changes,
and machines already signed in keep working). Until you do, `cbox login` gets a token for
sign-in only.

### laravel-id 1.21: run the migrations

`cboxdk/laravel-id` is now `^1.21`. Run `php artisan migrate`: the framework's 1.21
migrations are additive. Read the package's
[1.21 upgrade notes](https://github.com/cboxdk/laravel-id/blob/v1.21.0/UPGRADING.md).

- **New API endpoints** for sign-in rules, social providers, frontend keys, SAML apps,
  the legacy login, branding and the custom domain, behind the new `signin:*`,
  `frontend_keys:*`, `saml_apps:*`, `branding:*` and `domains:*` scopes. An existing key
  carries none of them, so nothing changes until an administrator mints a key that does.

### Your customers' administrators lose the product's pages

Multi-tenant deployments only. On a customer's environment host, the organization console
(the one a customer's administrator signs in to as a user of your product) keeps Members,
Roles, Permissions, Single sign-on and its domains, Sync users in, the Activity log, the
Overview and the person's own pages. Everything else answers **404** there: apps, webhooks,
inline hooks, token vault, access reviews, role conflicts, sync users out, log streaming,
social sign-in, sign-in rules, appearance, settings, usage, member API keys, the setup guide
and the module pages (sign-in activity, compliance, connectors, trusted devices, risk
events, branding).

- **Nothing is deleted.** Every record those pages manage is still there, and environment
  administrators reach all of it at `/admin` on the same host, as before.
- **Tell the customers who used them.** A customer admin who registered an app, a webhook
  or a log stream for their organization can no longer change it themselves; an
  environment administrator does it from `/admin`, acting on that organization. Bookmarks
  to those pages will 404.
- **Single-tenant installs, operators and the workspace console are unchanged.**
- **`cbox-id:doctor` no longer has a "Console parity" check.** If you alert on its output
  by check name, drop that one.

### laravel-id 1.21: run the migrations; management keys can mint keys

`cboxdk/laravel-id` is now `^1.21`. Run `php artisan migrate`: two additive framework
migrations (who minted each management key and from which key; action approvals on the
CIBA store). Read the package's
[1.21 upgrade notes](https://github.com/cboxdk/laravel-id/blob/v1.21.0/UPGRADING.md).

- **New API endpoints:** `GET/POST /api/v1/keys`, `POST /api/v1/keys/{id}/rotate` and
  `DELETE /api/v1/keys/{id}`, behind the new `keys:read` / `keys:write` scopes. An existing
  key carries neither, so nothing changes until an administrator mints a key that does.
- **Revoking a key now revokes every key it minted.** Keys minted before this release have
  no recorded parent and are unaffected.
- **A key carrying a scope nothing recognises can no longer be minted** (the framework
  refuses it). The console only ever offered recognised scopes.

### Integrations on the management API; console integration writes are audited

- **New scopes** `webhooks:read/write`, `hooks:read/write`, `log_streams:read/write`,
  `events:read` and `audit:read`. An existing key carries none of them, so nothing changes
  until an administrator mints a key that does.
- **New audit entries.** Editing, pausing, resuming, re-keying and deleting a webhook,
  pausing, activating and removing an inline hook, and disabling, resuming and deleting a
  log stream now each write an entry (`webhook.*`, `inline_hook.*`, `log_stream.*`). A
  SIEM filter keyed on action names will see them.
- **Registering an inline hook or a log stream at a private address is now a form error**
  on the URL field, as it already was for a webhook, rather than an unhandled exception.
- **`cboxdk/laravel-id` is now `^1.21`** (its `ManagementScopes` contract carries the new
  scopes). Run `php artisan migrate`; the framework's 1.21 migrations are additive.
### The workspace API is `/api/v1/workspace`, and its keys start `cbid_ws_` — a clean break

The plane the console calls a workspace was `/api/v1/organization` with `cbid_org_` keys
on the API. It is now named the same everywhere. **There are no aliases.**

- **Every existing `cbid_org_` key stops working** when you deploy. The migration marks
  them revoked so the Keys page says so. Mint a `cbid_ws_` replacement under **Workspace
  settings › Keys** and update whatever used the old one *before* you deploy if you need
  zero downtime — or straight after, if a short gap is acceptable.
- **Paths:** `/api/v1/organization/*` → `/api/v1/workspace/*`. The spec moved from
  `/api/v1/openapi.yaml` to `/api/v1/workspace/openapi.yaml`.
- **Rate limit:** `CBOX_ID_API_RATE_LIMIT_ORGANIZATION` → `CBOX_ID_API_RATE_LIMIT_WORKSPACE`.
- **CLI and SDKs:** use a release of `cbox-cli` and the SDKs that knows `cbid_ws_`.
- The environment API (`/api/v1/*` on an environment's host, `cbid_env_` keys) is unchanged.


### Run the scheduler — and alert on it

Production runs a scheduler (`php artisan schedule:work`) in its worker pod, and the local
`cbox.yaml` declares one as a `scheduler` process. Every other deployment MUST run one too:
the event relay behind webhooks, outbound SCIM, the audit-stream pump and pruning are all
scheduled, and none of them run without it. Nothing errors when it is missing.

- **Alerting:** `/health/status` gains `scheduler` (red when the scheduler has not run for
  five minutes, or never has) and `event_relay` (red when the oldest undelivered event is
  older than five minutes). Both are off readiness. Limits:
  `HEALTH_SCHEDULER_MAX_AGE_SECONDS`, `HEALTH_EVENT_RELAY_MAX_LAG_SECONDS`.
- **Doctor:** `cbox-id:doctor` fails in production with no scheduler, a lagging relay, mail
  to `log`/`array`, a cache or session store local to one process, or no `HEALTH_TOKEN`.
  Run it after deploying.

### Token Vault: whose secrets a token reaches is the app's decision

`/api/v1/vault/*` resolves the owner from the app the token was issued to. Check your
integrations against the new rules:

- A token issued to an **organization's app** acts in that organization only. A
  user-delegated token whose `org` names a different organization is refused (`403`);
  previously it reached that other organization's secrets.
- A token issued to an **environment-owned app** behaves as before: the organization its
  `org` claim names, or the environment's unowned secrets when it has none.
- A token whose app the environment does not know is refused (`403`, or `lease_denied` on
  the lease endpoint).

### Management API: `vault.manage` and `decisions:read` are granted in the console

`POST /api/v1/apps` answers `422 scope_not_grantable` for an app (short form or blueprint)
holding `vault.manage` or `decisions:read`. Create the app through the API, then add the
scope on its **Scopes** page in the console. A blueprint promoted from staging that holds
either scope needs the same step. `vault.lease` and `apps.manifest` are unaffected.

### Run the queue manager — without it, webhooks and back-channel logout are never sent

**Operators MUST run `php artisan queue:autoscale`, exactly one per host, as a long-lived
process.** It is the queue worker now: it starts, sizes and stops the `queue:work`
processes itself. Until it runs, every queued job — webhook deliveries, back-channel logout
tokens, app manifest syncs, Postal delivery reports, queued mail — sits in the queue and is
never delivered. Nothing else errors.

- **Kubernetes:** run it in a worker pod (production: `cbox-init` with
  `CBOX_INIT_PROCESS_AUTOSCALER_ENABLED=true`, nginx and PHP-FPM off), with
  `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis` and cluster mode on. A rollout replaces
  the pod and the manager drains on SIGTERM.
- **A PaaS:** add one long-lived background process running `php artisan queue:autoscale`.
  Do not also add the platform's own queue-worker type; if it runs the process on every
  instance and the app scales past one, set `QUEUE_AUTOSCALE_CLUSTER_ENABLED=true`. Keep
  `QUEUE_CONNECTION=redis` and `CACHE_STORE=redis`.
- **A VM:** run it under systemd or Supervisor (a unit is in
  `docs/operations/queue-workers.md`) and keep `php artisan queue:restart` in the deploy
  script; the manager honours it. Remove any `queue:work` program you ran before — two
  supervisors fight over the same jobs.
- **Migrations:** `php artisan migrate` creates the queue monitor's four
  `queue_monitor_*` tables.
- **Alerting:** point an uptime monitor at `/health/status?token=…` (`HEALTH_TOKEN`). It
  now answers 503 with a failing `queue_workers` check when no manager is running or a
  queue is behind its 30 s pickup SLA. `/up` and `/health/ready` are unchanged and do not
  include the queue: route on those, alert on `/health/status`.
- **Jobs already queued** since the worker went missing are processed as soon as the
  manager starts. Back-channel logout tokens are minted at delivery, so late ones are still
  valid, but relying parties hear about old sign-outs late.

### laravel-id 1.19: ten migrations, and a queue worker for back-channel logout

`cboxdk/laravel-id` is now `^1.19`. Run `php artisan migrate`: ten additive migrations
(APIs and their scopes, `oauth_client_secrets` backfilled from `oauth_clients.secret_hash`,
customer API keys, back-channel logout, staff roles, support sessions). No existing row
changes meaning. Read the package's
[1.19 upgrade notes](https://github.com/cboxdk/laravel-id/blob/main/UPGRADING.md#1190).

**Run a queue worker.** Back-channel logout tokens are delivered by a queued job; with no
worker, nothing is sent. An app registers for them with a `backchannel_logout_uri`; until
one does, nothing changes for it.

What changes for people using this deployment:

- **App lifecycle entries are renamed.** The activity log records `app.created`,
  `app.updated` (with a from/to of each changed field), `app.secret_rotated` and
  `app.deleted`, written by the framework. The console's own `client.created`,
  `client.updated`, `client.secret_rotated` and `client.deleted` are no longer written.
  Existing `client.*` entries stay. A saved alert or export that filters on `client.`
  should filter on `app.` too. Changing an app's manifest URL now shows up as
  `app.updated`.
- **Ownership goes only to an active member.** Transfer ownership refuses someone who is
  suspended or has not accepted their invitation yet.
- **Leaving is logged once.** A member leaving shows up as `organization.member_removed`
  with `reason: left`, attributed to them. The separate `organization.member_left` entry is
  gone.
- **Deleting an organization from the environment console** logs
  `organization.archived` (it logged `organization.deleted`) and now sends the
  `organization.deleted` webhook.
- **Closing an organization signs its members out of its apps.** Every member's refresh
  tokens in that organization are revoked, and apps registered for back-channel logout are
  told. Before, those tokens kept refreshing.
- **An administrator's "Revoke all sessions" revokes refresh tokens too**, so apps can no
  longer mint new access tokens for that person afterwards.
- **Webhook pickers list the framework's catalogue.** `user.password_reset`,
  `user.email_verified`, `user.mfa_enrolled` and `user.passkey_registered` are gone:
  nothing ever delivered them. The legacy `organization.member_*` and
  `organization.invitation_*` names are no longer offered for new endpoints. Use
  `membership.*` and `invitation.*` instead. An existing endpoint keeps everything it
  subscribes to, and its edit form still lists those events.
- **Tenant admins cannot give out staff-only roles.** A role an app declares with
  `"tenant_assignable": false` is not listed and not accepted on the People page,
  in invitations or in directory group mappings. Only the environment console grants it.
  No role is staff-only until an app says so. The People page now also lists the
  environment's shared roles, which it always accepted.

### Environment management API: new scopes on the Keys page, and a slug that is optional

- The Keys page now offers `members:*`, `invitations:*`, `roles:*`, `apps:*`, `apis:*`,
  `api_keys:*` and `support:write`: each has an endpoint now. Existing keys keep exactly
  the scopes they have; give a key a new scope by minting a new one.
- `POST /v1/organizations` no longer requires `slug`. Left out, it is derived from the
  name and made unique. A client that retries creates should keep sending one.
- `Organization.status` can be `deleted` (what `DELETE /v1/organizations/{id}` leaves).
  A generated client with the old two-value enum needs regenerating.
- Audit entries a management key causes now read `actor_type: service` with the key's
  id, where they used to read `system` with no actor. A saved filter on
  `actor_type = system` for provisioning will miss them.

### Workspace API: a team invitation is answered like the Team page answers it

`POST /api/v1/organization/members` now goes through the same service as Workspace ›
Team. For a client of the workspace API:

- When the mail server refuses the invitation, the answer is `503` with
  `error: mail_failed` and **nothing is created**. It used to be `201` with a live
  invitation nobody received. Retry on `503`.
- Somebody already on the team is still `422 email_taken`; the message now reads "That
  person is already on this list."
- New: `GET /api/v1/organization/invitations`, `POST …/invitations/{id}/resend` (at most
  once a minute per address, `429 too_soon`) and `DELETE …/invitations/{id}`.
- The spec's role enums now list `admin`, `developer`, `member` and `viewer`, which is
  what the API has accepted all along (`billing` was never accepted). Regenerate a client
  built from the old spec.

### Sign-up on tenant environments follows a new environment switch (off)

On the SaaS shape, sign-up on a customer's environment is now decided by that
environment's **Self-service sign-up** switch (environment console › Sign-in rules), not
by `CBOX_ID_SIGNUP_MODE`. The switch is off for every existing environment. Two things
change for an environment that leaves it off:

- The sign-in page no longer shows "Create an account". The link pointed at `/signup`,
  which 404'd on tenant hosts anyway.
- A magic link is only sent to an address that already has an account. Before, it was
  sent to any address (the deployment mode defaulted to `open`) and created the account
  on first use. **If an environment relied on magic links to onboard new people, turn its
  switch on.**

`CBOX_ID_SIGNUP_MODE=closed` still closes every environment. `invite_only` now only
affects the platform root. Nothing changes on a single-tenant install or on the platform
root.

### Apps can bind a sign-in to an organization

Nothing to do. An authorization without the new parameters is bound to the session's
organization, as before. `prompt=none` combined with another prompt value is now refused
with `invalid_request` (OIDC Core §3.1.2.1); before, the other value was ignored.

### App scopes moved to their own tab; rotation takes a grace period

For forks and scripts that drive the console's routes directly:

- `PATCH /apps/{client}` (`clients.update`, `environment.clients.update`) edits the name,
  redirect URIs and sign-out URIs only. `scopes` and `customScopes` sent to it are
  ignored — send them to `PUT /apps/{client}/scopes` (`clients.scopes.update`). The app
  page's props no longer carry `client.scopes` / `client.customScopes`; the Scopes tab
  carries `stored`.
- `POST /apps/{client}/rotate` accepts `grace` (seconds: 0, 3600, 86400 or 604800, only
  those within `CBOX_ID_CLIENT_SECRET_MAX_ROTATION_GRACE`). Without it a rotation is
  immediate, as before. After a step-up it returns to the Secrets tab.
- Nothing to migrate: APIs, secrets and the new settings live in laravel-id 1.19's tables.

### Staff roles, staff reviews and support access

Nothing to migrate: the tables are laravel-id 1.19's.

- **The user page's "Staff roles" offers app roles too.** Any role no organization owns
  can be granted everywhere; an app's own role then reaches only that app. The page's
  checkboxes are now a list with **Take back** and a picker. A refused grant is reported
  under `staffRole`, naming the rule and the organization.
- **Granting or taking back a staff role revokes the person's refresh tokens in every
  organization**, so apps get the new roles on their next refresh. Nobody is signed out.
- **Support access needs a first-party app the environment owns, with a web redirect
  URI.** Mark your own apps first-party (`first_party`) and leave them unowned by any
  organization to offer them. `CBOX_ID_SUPPORT_SESSION_MAX_TTL` (seconds, default and
  maximum 3600) caps a session. An app that keeps its own session must let a support
  session start a fresh sign-in, and should show a banner when a token carries `act`.
- **`/oauth/authorize` answers an administrator's support session before anything else.**
  A browser that started a support session for an app gets a code for it the next time
  that app signs in, for as long as the session is open and the administrator is still
  signed in to the console.

### Console pages have one URL each; old GET URLs answer 301

Every console page now has one path, the same on both consoles; the environment
console's is that path under `/admin`. Old **GET** URLs answer `301 Moved Permanently`
and keep their query string, so bookmarks, runbooks and links in support replies keep
working. **Writes (POST, PATCH, PUT, DELETE) moved too and are not redirected**, because
a 301 turns a POST into a GET. If a script posts to a console form, point it at the new
path.

Organization and workspace console (detail and `new` paths follow, e.g.
`/clients/{id}` → `/apps/{id}`):

| Old | New |
|---|---|
| `/clients` | `/apps` |
| `/connections` | `/single-sign-on` |
| `/social-providers` | `/social-sign-in` |
| `/directories` | `/sync-in` |
| `/provisioning` | `/sync-out` |
| `/governance` | `/access-reviews` |
| `/sod-policies` | `/role-conflicts` |
| `/hooks` | `/inline-hooks` |
| `/vault` | `/token-vault` |
| `/members` | `/team` |
| `/api-keys` | `/keys/workspace` |
| `/environment-keys` | `/keys` |
| `/organization-settings` | `/workspace-settings` |
| `/analytics` | `/sign-in-activity` |
| `/sign-in/devices` | `/trusted-devices` |
| `/settings/branding` | `/branding` |

Environment console:

| Old | New |
|---|---|
| `/admin/applications` | `/admin/apps` |
| `/admin/login-methods` | `/admin/saml-apps` |
| `/admin/directories` | `/admin/sync-in` |
| `/admin/outbound-sync` | `/admin/sync-out` |
| `/admin/conflict-rules` | `/admin/role-conflicts` |
| `/admin/event-hooks` | `/admin/inline-hooks` |
| `/admin/stored-tokens` | `/admin/token-vault` |
| `/admin/frontend-keys` | `/admin/keys/frontend` |
| `/admin/analytics` | `/admin/usage` |

Unchanged, and already the same on both consoles: `/webhooks`, `/audit`,
`/log-streaming`, `/roles`, `/permissions`, `/settings`, `/sign-in-rules`, `/appearance`,
`/usage`, `/access-reviews`, `/single-sign-on`, `/social-sign-in`, `/approvals`,
`/projects`, `/environment-domains`, `/billing`.

### Renamed routes, for forks and plugins that call `route()`

Route **names** are unchanged except the merged key pages and one misnamed page. Code
that builds URLs with `route()` or Wayfinder from these names throws
`RouteNotFoundException` until it is updated:

| Old name | New name |
|---|---|
| `api-keys`, `api-keys.store`, `api-keys.destroy` | `keys.workspace`, `keys.workspace.store`, `keys.workspace.destroy` |
| `environment-keys`, `environment-keys.store`, `environment-keys.destroy` | `keys`, `keys.store`, `keys.destroy` |
| `environment.frontend-keys`, `.store`, `.origins`, `.destroy` | `environment.keys.frontend`, `.store`, `.origins`, `.destroy` |
| `environment.analytics` | `environment.usage` |
| (new) | `environment.keys`, `environment.keys.store`, `environment.keys.destroy` |

### A plugin that adds a page to the Workspace area must pass its label and icon

The area's key is still `identity-platform`; only its label and icon changed, to
**Workspace** and `briefcase`. console-kit's `area()` applies the label and icon it is
given, so a plugin that still passes the old ones renames the host's area for the whole
console. Register the way the billing module does:

```php
Console::nav()->area('identity-platform', 'Workspace', 'briefcase', 15)
    ->page('your-page', 'Your page', order: 60);
```

### A workspace console no longer lists the end-user administration pages

At the platform root of a multi-tenant deployment, a workspace's console now shows only
Workspace, Team sign-in, Logs › Activity log and My account. Roles, permissions, apps,
webhooks, inline hooks, token vault, connectors, access reviews and the other end-user
pages are **hidden from the rail, not removed**: they answer at their URLs as before,
with a notice that the page manages the workspace's own record in Cbox. Nothing to
migrate. If you documented those pages for your workspace's team, point them at the
environment console instead, where the product's users and apps live. Operators,
single-tenant installs and every other organization keep the full console.

### New environment keys can no longer carry `directories:read` / `directories:write`

The console's environment-key form offered both scopes, and no route in `routes/api.php`
requires either — a key carrying them could do nothing more than one without. The form no
longer offers them, and `POST /keys` (was `/environment-keys`) now refuses them with a validation error
on `scopes.N`. **Existing keys are untouched**: a key that already carries a directory scope
keeps it, and the list shows it. Nothing to do unless a script posts to the console form
with one of them; drop it from the request.
### Mailed links take one more click

Invitation, sign-in, email-confirmation and Admin Portal setup links now open a page with
a button; the button spends the link (`POST` to the same path). Nothing to migrate —
links already in inboxes keep working and simply land on that page. If you script against
these URLs (end-to-end tests, a support tool that opens them), send a `POST` to the same
path instead of a `GET`. New route names: `invitation.accept.store`, `magic.redeem.store`,
`verification.verify.store`, `portal.enter.store`.

### Run the migration for invitation return addresses

`2026_09_24_000100_create_invitation_contexts_table` adds `invitation_contexts`. It is
additive; invitations sent before it simply have no app context.

### Owner is no longer a choice in the organization role pickers

`App\Platform\OrgRoles::assignable()` is `[Admin, Member]`. A request that posts
`role=owner` to an invite, add-member or change-role endpoint is refused with
"Choose one of: Admin, Member." Use the transfer endpoints instead
(`directory.members.transfer-ownership`, `environment.organizations.members.transfer-ownership`).
Organizations that already have several owners keep them; **Make owner** on the
environment console reduces them to one.

### Everyone is signed out on deploy

There were three session stores for what is one human, and two of them are gone.
`cbox.account_member`, `cbox.account_member_v` and `cbox.env_admin_subject` are no
longer read or written: an account member and a platform operator are ordinary
subjects in the platform-root environment, so there is one session and the rest is a
permission read off it.

Nothing migrates a session held in one of the retired shapes, and nothing can — the
keys held a selection rather than a credential. **Every signed-in browser is logged
out the moment this deploys**, including yours, including the one you would use to
fix a bad deploy. There is no error and no warning; people simply land on a sign-in
form.

Before you deploy:

- Have a credential you can sign in with **that is not a live session** — the
  operator's password and second factor, in a password manager you can reach from
  another device.
- Pick a window. This logs out every end user of every tenant, not only staff.
- Expect the sign-in rate to spike immediately afterwards; a per-IP limiter in front
  of `/login` sized for steady state will start refusing real people.

### `/operator` moved to `/platform`

The staff pages stopped being a console of their own and became a section of the one
console, so they moved with it. `/operator/login` and `/operator/login/mfa` are gone
outright — the sign-in is `/workspace/login`, the same door everyone else uses.

`/operator`, `/operator/login` and `/operator/login/mfa` are kept as **redirects**, so
a bookmark still lands somewhere that works. A redirect is not a route, though, and
three things break on one:

| What | Why | Fix |
| --- | --- | --- |
| Uptime monitors on `/operator` | It answers **302**, not 200 | Point them at `/platform` |
| Reverse-proxy / WAF rules matching `/operator*` | The traffic is on `/platform*` and `/workspace/login` now | Rewrite the location blocks |
| Anything that POSTs to an `/operator/...` path | Only the three paths above redirect; nothing else at that prefix exists | Use the `/platform/...` path |

Grep your deployment for the old prefix before you cut over:

```
grep -rn '/operator' k8s/ nginx/ monitoring/
```

### The unauthenticated first-operator form is gone

A fresh install used to offer a one-time "create the first operator" form at
`/operator/login`. It was an unauthenticated takeover vector on any platform whose
last operator had been removed, so it was deleted rather than repaired.

The first operator is created by **`php artisan cbox-id:install`**, or — where nobody
can open a shell — from **`/first-run`**, which requires the setup token the
deployment writes to `storage/app/private/cbox-id-first-run.token` and to the
application log. **No action for a deployment that already has an operator**; this
matters only if you were relying on the old form to recover one.

## 0.35.0

### The `ID_*` env var fallback is gone — rename before upgrading

0.34.0 renamed the vendored modules' env vars to the `CBOX_ID_` prefix and kept the old
`ID_*` names readable as a fallback. That fallback is removed: one prefix configures
this deployment, and two spellings for the same setting is a footgun in a ConfigMap
nobody reads twice.

**Action required if you still set any `ID_*` variable.** Rename it before deploying:

| Old | New |
| --- | --- |
| `ID_DEVICES_*` | `CBOX_ID_DEVICES_*` |
| `ID_ANALYTICS_*` | `CBOX_ID_ANALYTICS_*` |
| `ID_COMPLIANCE_*` | `CBOX_ID_COMPLIANCE_*` |
| `ID_CONNECTORS_*` | `CBOX_ID_CONNECTORS_*` |

An unrenamed variable is not an error — it is silently ignored, and the setting falls
back to its default. Two of those defaults are worth knowing before you find out the
hard way: `CBOX_ID_DEVICES_ENABLED` defaults to **off**, and
`CBOX_ID_COMPLIANCE_SINK` to **null**. Grep your deployment for `ID_` first:

```
grep -rn 'ID_[A-Z]' k8s/ .env | grep -v CBOX_ID_
```

## 0.34.0

### Module env vars renamed `ID_*` → `CBOX_ID_*`

The vendored modules' env vars (`ID_DEVICES_*`, `ID_ANALYTICS_*`, `ID_COMPLIANCE_*`,
`ID_CONNECTORS_*`) are renamed to the `CBOX_ID_` prefix the rest of the deployment
already uses, e.g. `ID_DEVICES_ENABLED` → `CBOX_ID_DEVICES_ENABLED`.

The fallback that shipped with this release was removed in 0.35.0 — see below.

### The devices authenticator client provisions itself

`php artisan cbox-id:devices:client` is no longer a required setup step: the first
visit to **My account → Trusted devices** registers the authenticator's OAuth client
for that environment. The command remains for provisioning an environment nobody has
opened the console in, or for adding extra redirect URIs.

### Device enrolment moved to My account

The enrolment QR now lives on **My account → Trusted devices**, reachable by every
signed-in user; the admin page under **Sign-in → Trusted devices** keeps the fleet
inventory and delivery health. If your mobile-app or help-desk copy points users at
the Sign-in page to scan the code, update it — plain members never could open that
page.

## 0.32.0

### Every capability is now on by default

`CBOX_ID_ENTITLEMENTS` defaults to `open`, meaning an unset entitlement is **granted**.
If your deployment relies on the entitlement projection to gate SSO/SCIM per
organization — that is, if you have a billing plane feeding it — you must set it
explicitly or every organization gains those screens on deploy:

```dotenv
CBOX_ID_ENTITLEMENTS=metered
```

An explicit entitlement still wins in both directions under `open`, so hand-written
grants and revocations (`{"enabled": false}`) keep working either way.

### The five console modules are no longer separate packages

If you ran the composed image or installed the plugins yourself, remove them — the code
is in the application now and Composer will otherwise resolve two copies of the same
namespaces:

```bash
composer remove cboxdk/laravel-id-analytics cboxdk/laravel-id-compliance \
    cboxdk/laravel-id-connectors cboxdk/laravel-id-risk-plus \
    cboxdk/laravel-id-whitelabel cboxdk/laravel-id-licensing
```

No private Composer registry and no read-only GitHub token are needed any more. Their
configuration keys are unchanged, so existing env values keep binding.

### The licensing layer is gone

`CBOX_ID_LICENSE_*` is no longer read; drop those keys. `EntitlementSource::License` is
removed from the framework — if you ever ran the licensing plugin **with a real key**,
check for rows before upgrading, because a stored `license` source will no longer
hydrate:

```sql
SELECT count(*) FROM entitlements WHERE source = 'license';
```

Migrate any to `manual` and they keep working.

### If you switch on the relational analytics store

`CBOX_ID_ANALYTICS_STORE=database` (named `ID_ANALYTICS_STORE` when this release
shipped) is opt-in and off by default. If you enable it, **the
scheduler must be running**: `id_analytics_events` is the only table that grows with
traffic rather than with tenants, and the daily `model:prune` is what bounds it.

## Unreleased (from 0.22.x)

### Pre-deploy checklist

Do all of these before the new version serves traffic. The first three fail in ways that
do not raise an error.

- [ ] **A queue worker is running.** Webhook delivery is queued now; without a worker it
      silently delivers nothing.
- [ ] **The scheduler is running** (`schedule:run` every minute). The outbox relay, the
      webhook retry sweep, provisioning drain and nightly pruning all hang off it.
- [ ] **Every OAuth client's registered scope list covers what its SDK sends.**
      `invalid_scope` is now a hard refusal at `/authorize`.
- [ ] **On PostgreSQL: no case-variant duplicate usernames or emails remain** in
      `directory_users`.
- [ ] **Clients point at their environment's issuer, not at the apex host.**
- [ ] **Migrations run** — this release adds several, including the normalized SCIM
      columns and the webhook circuit-breaker columns.

---

### Webhooks now require a running queue worker — SILENT if missing

Delivery moved from an in-band HTTP call to a queued `DeliverWebhook` job. **A deployment
with no worker enqueues jobs nothing ever runs**: deliveries sit at `pending`, no exception
is raised, and nothing is logged as an error. From the console the endpoint just looks
quiet.

```sh
php artisan queue:work
```

Run it under a supervisor. `docker-compose.yml` in this repo runs one; a bare
`php artisan serve` install does not.

Optionally give webhooks their own connection or queue so a slow endpoint cannot starve
other work:

```env
CBOX_ID_WEBHOOKS_QUEUE_CONNECTION=redis
CBOX_ID_WEBHOOKS_QUEUE=webhooks
```

To confirm it is working: `php artisan cbox-id:events:backlog --json`. A depth that only
grows means the relay or the worker is not running. See
[Operations](docs/operations/operations.md).

### The apex host now 404s the IdP protocol surface

`config/cbox-id.php` sets `api.middleware => ['plane:subject']`, which confines OIDC
discovery, JWKS, the RFC 8414 / RFC 9728 metadata, every `/oauth/*` endpoint, SAML and SCIM
to the **subject plane** — i.e. to an environment's own host.

The platform-root host is the *account* door (sign up, manage environments). It is not an
issuer, and it never was a working one: it used to answer discovery advertising
`issuer: https://<apex>` next to an `authorization_endpoint` that 404s, so a conformant
client followed the document into a dead end. Half an IdP is worse than none, because it is
discoverable.

**This is inert in a single-tenant / self-hosted install** (no `CBOX_ID_ENVIRONMENT_BASE_DOMAINS`):
the gate is a no-op and one host serves everything, exactly as before.

**What breaks.** Anything that was pointed at the apex for a protocol endpoint now gets a
`404`. It will look like an outage. Repoint it at the issuer the environment's discovery
document advertises.

`GET /up` is deliberately registered outside the gate and still answers on every host, so a
kubelet hitting the pod directly is unaffected. See
[Deployment](docs/operations/deployment.md).

### `/up` returns JSON

The app no longer registers Laravel's built-in health route, which was rendering an HTML
status page at `/up` and shadowing the package's documented JSON probe. `/up` now returns
`{"status":"ok"}` as `application/json`.

The HTML page also pulled Tailwind from a CDN and fonts from a third-party host, both
refused by this app's CSP — so every probe rendered unstyled and generated CSP violation
noise.

**What to do.** A probe asserting on the status code alone is unaffected. A probe asserting
on an empty body or on `text/html` needs updating.

### `invalid_scope` at `/authorize` — the widest blast radius in the release

A scope a client is not registered for used to be accepted and then quietly dropped when
the token was minted; the client's next API call failed with an unexplained 403. It is now
refused at `/authorize` with `error=invalid_scope`.

**Every deployed client whose SDK requests more scopes than it registered now hard-fails
instead of degrading.** You do not control when those clients next run. `email` and
`offline_access` are the usual culprits — SDK defaults nobody added to the registration.

Audit the registrations **before** you deploy: the console lists each application's scopes
under its detail page, or

```sh
php artisan tinker
>>> \Cbox\Id\OAuthServer\Models\Client::query()->get(['client_id', 'name', 'scopes']);
```

A client registered with no scopes at all is exempt (it has declared no surface to check
against), so an empty list is not a finding.

### SCIM and SAML got stricter

Both are package-level changes. They are summarised here because the integrations they
affect are configured in this console:

- **SCIM** — `DELETE` of an unknown id is `404` (was `204`); a `PATCH` with malformed or
  absent `Operations` is `400` (was a silent `200`); a non-boolean `active` is `400`;
  `429` is now framed in the SCIM Error envelope; **`GET /Groups` listings omit `members`
  unless asked for** (request `?attributes=members`, or read the group singly); filter
  literals are type-checked against their attribute.
- **SAML** — `NameIDPolicy` is enforced against what the SP registered; a signed
  `AuthnRequest` must carry a `Destination`; an `AuthnRequest` is single-use and must be
  under 15 minutes old.

Full detail and the migration steps are in the package's `UPGRADING.md`.

### `userName` / email equality is case-insensitive on every driver

Previously this depended on the database collation — case-insensitive on MySQL's default,
case-**sensitive** on PostgreSQL.

**On PostgreSQL you may be holding rows that are now duplicates.** Find them before
deploying:

```sql
SELECT directory_id, lower(user_name), count(*)
FROM directory_users
GROUP BY directory_id, lower(user_name)
HAVING count(*) > 1;
```

Repeat for `email`. The migration backfills and indexes the normalized columns; it does not
merge duplicates, and it should not — the two rows can carry different memberships, so
which one survives is a decision only you can make. Left unreconciled, the next SCIM
create or update touching either row returns `409 uniqueness`.

### `CACHE_STORE=database` is no longer a reasonable production setting

Not breaking, but it belongs on the same checklist. The platform leans hard on the cache:
JWKS and verification keys, host → environment resolution on **every request**, the
entitlement hot path, and the active inline-hook set on every token mint. On the `database`
store each of those becomes a query against the `cache` table — the very round trip the
caching exists to remove — plus write contention on top.

Use Redis anywhere real. `docker-compose.yml` already does; `database` is the
zero-dependency default for a first `php artisan serve` and nothing more.

### New configuration

Roughly twenty new `CBOX_ID_*` keys ship with this release — retention windows for the new
`cbox-id:prune` command, webhook queue and circuit-breaker settings, the environment
resolution cache TTL, and the OTP rate limits. They all have defaults, so none of them is
required to deploy. They are documented in
[Environment variables](docs/configuration/environment-variables.md).

---

## How to read this file

An entry earns a place here only if a deployment that was working can stop working, or
behave differently, without anyone changing their own code. Additive features and bug fixes
live in [`CHANGELOG.md`](CHANGELOG.md).
