---
title: "ADR-0001: Third-party apps are service-connection consumers that their provider registers"
description: "A Cbox service such as Commerce registers a developer's app with Cbox ID as a machine client of the developer's organization. A merchant's install is an ordinary service connection whose consumer is that app, so the app leases short-lived tokens from Cbox ID exactly as Cbox's own services do."
weight: 1
---

# ADR-0001: Third-party apps are service-connection consumers that their provider registers

- Status: accepted 2026-12-16, implementing Sylvester's accepted decision E for the Commerce app platform
  ([Brain mem_NZgs5BdF6nPWXfMPTwNtSa](https://app.cboxbrain.com/orgs/cbox/memories/mem_NZgs5BdF6nPWXfMPTwNtSa):
  "external apps are Cbox ID OAuth clients with consent and per-org grants") and replacing the interim Commerce-issued
  app tokens of cbox-commerce ADR-0090 §2 (mem_fdXAOS5FedLJikHwYHZHcr).
- Requested by the go-live coordinator, thread T-01a269fd-a229-74c7-9180-6359e017629f.

## Context

A service connection is how one Cbox service gets into another for an organization in one click: an owner or admin
approves it, Cbox ID records a grant (organization, consumer, service, audience, scopes) and backs it with an
organization-owned machine client, and the consumer leases short-lived tokens for it. The provider inspects the grant
and refuses it once revoked.

Three things kept a third-party app out of that:

1. Only consumers listed in this deployment's configuration (`CBOX_SERVICE_CONNECTION_CLIENTS`) may connect or lease.
2. The platform realm refuses organization-owned OAuth clients that a person can sign in through.
3. A dynamically registered client may not hold a provider's API scopes.

Commerce therefore issues its own app tokens for now (ADR-0090 §2). Everything else about an install (consent sheet,
scopes, pause, uninstall) already has the shape of a service connection.

## Decision

1. **The provider registers its apps.** A provider service, as its own configured provider client
   (`services.<service>.client_id`) with the new scope `id:service-apps:write`, calls `POST /v1/service-apps` with the
   developer's organization and the app's name. Cbox ID creates a machine client owned by that organization:
   confidential, `client_credentials` only, no redirect URI, and one scope, `service_connections.lease`. Its secret is
   returned once, to the provider, which shows it to the developer. The provider can read, suspend or resume, rotate the
   secret of, and delete only the apps it registered.
2. **An install is a service connection.** The merchant's owner or admin signs in to the provider (person token from
   the provider's client with `service_connections.manage`) and approves the consent sheet. The provider then calls
   `PUT /v1/service-connections/<service>` with `consumer_client_id` = the app and the consented `scopes`. The grant's
   consumer is the app, its scopes are a subset of the service's catalog, and the usual rules hold: a repeat with the
   same set reuses it, a different set answers 409, revoke first to change it.
3. **The app leases from Cbox ID.** With its own client credentials and `service_connections.lease`, the app leases
   tokens for its installs: `sub` the backing client, `org` the merchant, `aud` the service, exactly the granted scopes.
   The provider inspects them as it does any connection.
4. **Fences.** An app is a consumer only of the service that registered it. A suspended app leases nothing, its
   installs inspect inactive, and it cannot be installed. Deleting an app revokes every install (each sends
   `service_connection.revoked`) and retires its client. A registered app's client, like a connection's backing
   client, is never shown, changed or rotated from a console; the provider runs it.

Neither realm rule changes: a machine-only organization client was already admitted, and no person signs in through an
app. Nothing new is reserved for dynamic registration except `id:service-apps:write`.

## Consequences

- Commerce moves an install from its own `app_tokens` to a Cbox ID grant without changing the consent sheet, scopes or
  API calls: it registers each app once, records the grant id on the installation, and accepts the leased token as
  kind `app` instead of `cbcm_app_…`. Uninstall becomes a revoke at Cbox ID.
- The provider's protected resource (`CBOX_ID_PROTECTED_RESOURCES`) must still accept every scope a grant may hold,
  or the lease answers 503 (mem_qjQiOlIu6blgUSoJSSrvjM). No new provider scope is introduced here.
- The provider's client needs `id:service-apps:write` added to its registration before it can register apps.
- A third-party app holds a secret from Cbox ID, not from the provider. Rotation is the provider's call, with an
  overlap (`grace_seconds`).
