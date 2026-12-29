---
title: "ADR-0003: A product's app lists its own organizations, and gains new scopes without a new login"
description: "The organizations claim of a product's app lists the organizations enrolled in that product in Cbox Billing, fed by Billing's product.enrolled and product.left webhooks. A first-party app gains a scope it was registered for after sign-in on its next refresh."
weight: 3
---

# ADR-0003: A product's app lists its own organizations, and gains new scopes without a new login

- Status: accepted 2026-12-28, implementing Sylvester's decision
  ([Brain mem_RZ3RxHZvs6958obNI1Qo03](https://app.cboxbrain.com/orgs/cbox/memories/mem_RZ3RxHZvs6958obNI1Qo03)):
  "Ja, byg tilmelding pr. produkt med ADR'er og releases, Foderplan først", for the plan in the artifact
  "Login og Billing gennemgang".
- Builds on cbox-billing ADR 0006 (one enrollment per organization and product) and laravel-id 2.12
  (`ClientOrganizations`, scope upgrade on refresh).
- Requested from thread T-01a29a2b-553e-705e-8e1b-180b203143f2.

## Context

Two things made login look messy across the products:

1. **Every app saw every organization.** The `organizations` claim listed all of a person's active memberships,
   whichever app asked. Minder's "Familiens konti" showed Hubhus, Dotsquare and Det Lille Bryggeri next to the
   families, and "Cbox" twice; choosing the non-family "Test" sent the person to a login that failed (Brain
   mem_tfqh76AQASD9jYIikkCiBO). Each product then guessed on its own who its customers are (at least one horse, one
   page, one person), and Foderplan subscribed 9 foreign organizations on 2026-12-22 (mem_vUEyjoFweLkjFq5cIjRhKN).
2. **A new scope needed a new login.** A refresh re-minted the scopes of the original grant. When Minder's app was
   given `minder:plates:produce`, staff kept tokens without it until they signed in again, and the apps force a
   new login when their configured scopes grow (mem_RJFg3DiZaeHNYjyH2X1GHc).

Billing now owns the answer to "which organizations use product X" (cbox-billing ADR 0006): an organization is
enrolled by a person's action in the product, and Billing reports it with the webhooks `product.enrolled` and
`product.left`.

## Decision

1. **Cbox ID keeps a copy of Billing's enrollments.** An endpoint registered in Billing for `product.enrolled` and
   `product.left` delivers to `POST /webhooks/cbox-billing` on the application host, signed with
   `CBOX_ID_BILLING_WEBHOOK_SECRET` (`X-Cbox-Signature`, five minutes' tolerance). Each event records
   `(cbox_org_id, product) → enrolled` in `product_enrollments`; the newest `occurred_at` wins, so an event that
   arrives late changes nothing. An event without an organization or product is refused with 422, so Billing
   retries it and the failing delivery shows in Billing. No polling and no sync job.
2. **A product's app lists the organizations enrolled in its product.** `CBOX_ID_CLIENT_PRODUCTS` (config
   `services.cbox_billing.client_products`) maps client ids to product keys, as JSON:
   `{"<client_id>": "cbox-minder"}`. For a mapped client, `EnrolledClientOrganizations` narrows the
   `organizations` claim to the enrolled organizations. The organization the grant is bound to is always listed
   (laravel-id adds it), so a switcher can always show where the person is. A client that is not mapped lists every
   membership, as before. The switch on refresh is not narrowed: a person may still enter one of their
   organizations that the product has not seen; the product enrolls it when the person starts using it there.
3. **A first-party app gains a new scope on refresh.** With `CBOX_ID_REFRESH_SCOPE_UPGRADE` on, a refresh that
   names `scope` gains the scopes the client is registered for that the grant lacks, for a first-party,
   platform-owned client with a person behind the grant. Such a client skips the consent screen, so a new login
   would grant the same scopes without asking; nothing the person approved changes. Any other refresh naming a
   scope its grant lacks gets `invalid_scope` and keeps its token. Every decorator of `RefreshTokens` in this app
   (`WithdrawingRefreshTokens`, `SourceRefreshTokens`) forwards the capability, and a test checks discovery says so.

## Consequences

- An app's organization list is the product's customers, from one source. The products stop filtering the claim
  themselves (Minder's `1ec390b` filter can go once Minder is mapped).
- A product is mapped only after its organizations are enrolled in Billing and the events have reached Cbox ID.
  Mapping a product early hides its customers' organizations from its own switcher. Order per product: register
  the Billing endpoint, enroll (product code or backfill), check `product_enrollments`, then add the client to
  `CBOX_ID_CLIENT_PRODUCTS`.
- One more secret in Cbox ID (`CBOX_ID_BILLING_WEBHOOK_SECRET`), for every product at once.
- The scope upgrade widens a grant without a consent screen. That is limited to the platform's own apps, which
  never show one, and to scopes an operator registered on the client.
- The apps can drop their "re-login when scopes grow" code once they send their scopes on refresh
  (laravel-id-client).

## Amendment 2026-12-29: an existing organization can join a product, by its owner

Sylvester tested Minder build 40: switching families works, but »Opret ny« could only make a new organization.
His words: »Opret ny, men vælg at oprette en ny eller oprette familie på en eksisterende org?«, then »Kun ejere må
tilmelde, ikke admins« (Brain mem_ALxjGaKN9hfnL5GEyxDtsN).

1. **The app is told which organizations the person could bring in.** Beside `organizations`, under the same scope,
   the claim `addable_organizations` lists the organizations the person **owns** that the client is not shown
   (laravel-id 2.13). It comes from Cbox ID, which alone knows every membership and role, not from the
   product-filtered list. It is `[]` for a client that is shown everything.
2. **The person enters it as any other organization.** The switch on refresh is not narrowed (decision 2), so the
   app moves the sign-in into the chosen organization without the browser, and the product's server enrolls the
   token's organization in Billing (cbox-billing ADR 0006).
3. **Billing checks the owner itself.** An app's own client-credentials token may now carry `members:read` on the
   environment plane (`AppManagementScopes::MACHINE_SCOPES`), so Billing reads who owns the organization at the
   moment a person enrolls it. It is a read, weaker than the `invitations:write` such a token already carries, and
   only a client an operator registered with it can ask for it (Cbox Billing's own client has it since
   2026-12-29).

## Alternatives considered

- **Cbox ID asks Billing at token time.** Every token and UserInfo call would wait on Billing, and an outage of
  Billing would break sign-in. Rejected.
- **Products filter the claim themselves.** That is the state that produced four different customer rules.
  Rejected.
- **A periodic sync of enrollments.** Polling, which is not allowed (mem_rw2jgC4CoTRFLF3bJmUGv1). Rejected.
