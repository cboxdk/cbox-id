---
title: "ADR-0002: A granted first-party app gets the person's personal organization without the screen"
description: "Cbox ID founds a signed-in person's personal organization at /oauth/authorize, in their own session and named the app's way, for the few realm apps an operator grants it. Key-based organization creation stays held for a person's approval."
weight: 2
---

# ADR-0002: A granted first-party app gets the person's personal organization without the screen

- Status: accepted 2026-12-22, implementing Sylvester's decision
  ([Brain mem_yqQdz7pMFMeRSMoBEwyaIl](https://app.cboxbrain.com/orgs/cbox/memories/mem_yqQdz7pMFMeRSMoBEwyaIl)):
  "ændr Cbox ID så organisationen oprettes automatisk", for Cbox Foderplan's very low entry barrier
  ([mem_lT0Erk7dhglGJHqCGbd5CS](https://app.cboxbrain.com/orgs/cbox/memories/mem_lT0Erk7dhglGJHqCGbd5CS)).
- Requested from thread T-01a29a2b-553e-705e-8e1b-180b203143f2.

## Context

A new person who signs in to Foderplan with Apple, Google or email should land in Foderplan with an organization of
their own. Two things stood in the way:

1. **Key-based creation is held.** In the platform root environment every write with a service's key needs a person's
   approval, and an operator-minted key has no approver, so `POST /v1/organizations` answers `202 approval_required`
   or `403 approval_unavailable` (Brain mem_fOqFdFofwj4MjAyXtni4K2, mem_SwEJhrqOZFN3KMXG91b01i). That hold is
   deliberate: a leaked key must not be able to mint organizations. Apps also must not create organizations on their
   own because a token lacks an `org` claim (mem_djp2y67iPhGKkqTkigSI4U, mem_m5COBajxHHzNXGusPlg9Fs).
2. **The realm asks a question first.** With `CBOX_ID_SIGNUP_PERSONAL_ORGANIZATION` on, the email sign-up form founds
   a personal organization named after the person ("Sylvester Damgaard"). A social sign-up, or anybody else with no
   organization, meets the "no organization" screen at `/oauth/authorize`: accept a waiting invitation, or continue
   with a personal organization. That is one extra click, and the name means nothing in Foderplan.

## Decision

1. **The founding happens in Cbox ID, in the person's session, never through a key.** At `/oauth/authorize`, when the
   signed-in person has no organization and the client holds the grant, Cbox ID calls the same
   `PersonalOrganizations::ensureFor()` the screen's button calls: an ordinary organization, the person its Owner,
   founded and owned in one transaction, idempotent per person, renamable later. The grant is bound to it and the
   request carries on (a first-party client skips consent as before). The app does nothing but send the person to
   sign in.
2. **The grant is an operator's, per client id.** `CBOX_ID_PERSONAL_ORGANIZATION_APPS` (config
   `cbox-id.signup.personal_organization_apps`) is JSON keyed by client id with the name template:
   `{"<client_id>": {"name": "{first_name_possessive} stald", "fallback": "Min stald"}}`. It is set in the deployment's
   site configuration, reviewed in git like `CBOX_SERVICE_CONNECTION_CLIENTS` (ADR-0001). Nothing in the console or
   the API can set it.
3. **Only a realm app can hold it.** The grant is honoured only for a first-party client that is platform-owned
   (`organization_id` null), was registered by an operator (not RFC 7591 or a metadata document), and stands in the
   realm (the platform root of a multi-tenant deployment). A configured id that fails any of these is ignored.
4. **The name is the app's.** `{first_name}` is the first word of the person's name, and `{first_name_possessive}` its
   Danish genitive ("Sylvesters", "Klaus'"). A person without a name gets `fallback`, else the usual personal name.
   The email sign-up form, opened for a granted app, names the organization it already founds the same way.
5. **The screen still asks when there is something to ask.** It is shown instead when the app named an
   organization (`organization=`) or asked for an organization step (`prompt=create_organization` or
   `select_organization`), when a confirmed address has an invitation waiting, and when the person has been given
   3 organizations this way within 24 hours (rate limit per person). A silent request (`prompt=none`) never founds
   anything; it gets `interaction_required` as before.
6. **A person whose organizations the app lets them into nowhere counts as having none.** Added 2026-12-22 after a
   TestFlight tester who was only a plain member of the Cbox organization signed in to Foderplan and landed where
   Foderplan gave her no access (Sylvester: "en edge case som selvfølgelig skal fikses"). For a granted client,
   when the person owns none of their live organizations and holds none of the client's own declared app roles in
   any of them (as the token's `roles` claim would carry them; another app's roles and org-wide roles do not
   count), Cbox ID founds their organization the same way and binds the grant to it. The exceptions in 5 hold, but
   when the grant declines (invitation waiting, over the limit) or the request is silent, the grant carries the
   session's organization as before instead of showing the screen, since the person is in one. Somebody who owns
   an organization or holds one of the app's roles anywhere lands as before.
7. **It is audited.** Besides the framework's `organization.created` and membership events, each founding records
   `organization.personal_founded_for_app` with the person as actor, the organization as target, and the client id,
   client name and organization name in its context.

## Consequences

- Foderplan's whole first run is: sign in, land in "Sylvesters stald". No Cbox ID screen, no key, no approval.
- Key-based organization creation is unchanged and stays held in the platform root environment.
- A new app gets the behaviour only by an operator adding its client id to the site configuration.
- A person who leaves their organization and comes back to a granted app gets a new personal one (bounded by the
  rate limit); one who still owns their personal organization keeps using it, since they are not without an
  organization.
- `{first_name_possessive}` is Danish. An app in another language uses `{first_name}` or needs a new placeholder.
