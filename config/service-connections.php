<?php

declare(strict_types=1);

return [
    // Platform registration, never customer-supplied credentials or destinations.
    'consumers' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('CBOX_SERVICE_CONNECTION_CLIENTS', ''))))),
    'sites_consumer_client_id' => env('CBOX_SITES_SERVICE_CLIENT_ID'),
    // Temporary, operator-approved migration inventory. Missing/invalid JSON disables it.
    'sites_assets_migration' => json_decode((string) env('CBOX_SITES_ASSETS_MIGRATION', ''), true),
    // Separately attested, one-time replacement of the existing pilot's backing client.
    'sites_assets_transition' => json_decode((string) env('CBOX_SITES_ASSETS_TRANSITION', ''), true),
    // The only consumer-service pairs a machine may connect with no person, each with the grant it
    // gets and the two Billing products that must both admit the organization. The audience and
    // scopes are pinned here: a catalog entry that drifts from them refuses provisioning.
    'automatic' => [
        [
            'consumer_client_id' => env('CBOX_SITES_SERVICE_CLIENT_ID'), 'service' => 'cbox_assets',
            'audience' => 'https://api.cboxassets.com', 'scopes' => ['organization:read', 'assets:read', 'assets:write', 'assets:webhooks:write'],
            'products' => ['cbox-sites', 'cbox-assets'],
        ],
        // Groceries is Hverdag's internal service: every household has it, nobody connects it (decision mem_JbCIgzcPM7bLvFGzt4ZRxw).
        [
            'consumer_client_id' => env('CBOX_HVERDAG_SERVICE_CLIENT_ID'), 'service' => 'cbox_groceries',
            'audience' => 'https://api.cboxgroceries.com', 'scopes' => ['groceries:products:read', 'groceries:stores:read', 'groceries:stores:write', 'groceries:baskets:write'],
            'products' => ['cbox-hverdag', 'cbox-groceries'],
        ],
        // Hverdag keeps its library recipe images in Cbox's own Assets organization (decision mem_BvmrP6UKIKeDH5hLsHmYlR).
        [
            'consumer_client_id' => env('CBOX_HVERDAG_SERVICE_CLIENT_ID'), 'service' => 'cbox_assets',
            'audience' => 'https://api.cboxassets.com', 'scopes' => ['organization:read', 'assets:read', 'assets:write', 'assets:webhooks:write'],
            'products' => ['cbox-hverdag', 'cbox-assets'],
        ],
        // Commerce keeps its app marketplace's listing images in Cbox's own Assets organization:
        // dogfooding, with Commerce's server client as the consumer (cbox-commerce ADR-0095).
        [
            'consumer_client_id' => env('CBOX_COMMERCE_SERVICE_CLIENT_ID'), 'service' => 'cbox_assets',
            'audience' => 'https://api.cboxassets.com', 'scopes' => ['organization:read', 'assets:read', 'assets:write', 'assets:webhooks:write'],
            'products' => ['cbox-commerce', 'cbox-assets'],
        ],
        // Minder med liv keeps each family's photos and videos in that family's own Assets
        // organization: one connection per family, provisioned when Billing admits it to both.
        // assets:location lets it suggest where a photo was taken (Sylvester, 2026-12-22); a family
        // connected before gets it when Minder med liv provisions again.
        [
            'consumer_client_id' => env('CBOX_MINDER_SERVICE_CLIENT_ID'), 'service' => 'cbox_assets',
            'audience' => 'https://api.cboxassets.com', 'scopes' => ['organization:read', 'assets:read', 'assets:write', 'assets:webhooks:write', 'assets:location'],
            'products' => ['cbox-minder', 'cbox-assets'],
        ],
        // Commerce issues Minder med liv plates for a merchant's paid orders (the plates arrive linked to
        // the buyer): Commerce's server client provisions the merchant's cbox_minder connection.
        [
            'consumer_client_id' => env('CBOX_COMMERCE_SERVICE_CLIENT_ID'), 'service' => 'cbox_minder',
            'audience' => 'https://api.mindermedliv.dk', 'scopes' => ['minder:plates:issue', 'minder:plates:read', 'minder:webhooks:write'],
            'products' => ['cbox-commerce', 'cbox-minder'],
        ],
        // Cbox Foderplan keeps each organization's horse photos in that organization's own Assets
        // organization: one connection per organization, provisioned when Billing admits it to both.
        [
            'consumer_client_id' => env('CBOX_FODERPLAN_SERVICE_CLIENT_ID'), 'service' => 'cbox_assets',
            'audience' => 'https://api.cboxassets.com', 'scopes' => ['organization:read', 'assets:read', 'assets:write', 'assets:webhooks:write'],
            'products' => ['cbox-foderplan', 'cbox-assets'],
        ],
    ],
    // Separate product-bound read credentials. Missing credentials fail automatic provisioning closed.
    'admission_tokens' => [
        'cbox-sites' => env('CBOX_SITES_CONNECTION_ADMISSION_TOKEN'),
        'cbox-assets' => env('CBOX_ASSETS_CONNECTION_ADMISSION_TOKEN'),
        'cbox-hverdag' => env('CBOX_HVERDAG_CONNECTION_ADMISSION_TOKEN'),
        'cbox-groceries' => env('CBOX_GROCERIES_CONNECTION_ADMISSION_TOKEN'),
        'cbox-commerce' => env('CBOX_COMMERCE_CONNECTION_ADMISSION_TOKEN'),
        'cbox-minder' => env('CBOX_MINDER_CONNECTION_ADMISSION_TOKEN'),
        'cbox-foderplan' => env('CBOX_FODERPLAN_CONNECTION_ADMISSION_TOKEN'),
    ],
    'services' => [
        'cbox_billing_events' => ['client_id' => env('CBOX_BILLING_SERVICE_CLIENT_ID'), 'audience' => env('CBOX_BILLING_CONNECTION_RESOURCE', 'https://app.cboxbilling.com/api/v1/service-connections'), 'scopes' => ['billing:financial-events:read']],
        'cbox_id_events' => ['client_id' => env('CBOX_ID_SERVICE_CLIENT_ID'), 'audience' => env('CBOX_ID_CONNECTION_RESOURCE'), 'scopes' => ['signals:events:read']],
        'cbox_billing' => [
            'client_id' => env('CBOX_BILLING_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_BILLING_CONNECTION_RESOURCE', 'https://app.cboxbilling.com/api/v1/service-connections'),
            'scopes' => ['billing:engage:sync', 'billing:usage:read'],
        ],
        // A merchant's own Cbox Verify, connected from Cbox Commerce's checkout (cbox-commerce ADR-0012).
        'cbox_verify' => ['client_id' => env('CBOX_VERIFY_SERVICE_CLIENT_ID'), 'audience' => env('CBOX_VERIFY_CONNECTION_RESOURCE', 'https://api.cboxverify.com'), 'scopes' => ['verify:organization:read', 'verify:policies:read', 'verify:sessions:write']],
        'cbox_assets' => [
            'client_id' => env('CBOX_ASSETS_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_ASSETS_CONNECTION_RESOURCE', 'https://api.cboxassets.com'),
            'scopes' => ['organization:read', 'assets:read', 'assets:write', 'assets:webhooks:write', 'assets:location'],
            // Where a photo was taken is held only by an automatic pair that names it; connect never offers it.
            'pair_only' => ['assets:location'],
        ],
        // Cbox Commerce as a provider, like Assets (cbox-commerce ADR-0030). Never organization:admin.
        // events:subscribe registers the caller's own webhook endpoints, for kinds its read scopes
        // cover (cbox-commerce ADR-0086). Grants approved before it keep exactly their scopes:
        // consumers check a lease against the scopes they stored, so they are never widened here.
        'cbox_commerce' => [
            'client_id' => env('CBOX_COMMERCE_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_COMMERCE_CONNECTION_RESOURCE', 'https://api.cboxcommerce.com'),
            'scopes' => ['organization:read', 'business:read', 'business:write', 'catalog:read', 'catalog:write', 'inventory:read', 'inventory:write',
                'checkout:read', 'checkout:write', 'orders:read', 'orders:write', 'shipping:read', 'shipping:write', 'customers:read', 'customers:write',
                'events:subscribe'],
        ],
        // Cbox ID's own organization API, so a consumer can stand up an identity platform for
        // the organization in one click (cbox-commerce ADR-0059). Cbox ID is the provider, so
        // no provider client inspects it; the leased token is read by the organization API.
        'cbox_id' => [
            'client_id' => null,
            'audience' => env('CBOX_ID_WORKSPACE_CONNECTION_RESOURCE', 'https://api.cboxid.com'),
            'scopes' => ['id:organization:read', 'id:projects:write', 'id:environments:write'],
        ],
        // Cbox Groceries as a provider, so a household connects it from Cbox Hverdag in one click: search,
        // offers, matching, its own store logins and baskets. Never groceries:organization:admin.
        'cbox_groceries' => [
            'client_id' => env('CBOX_GROCERIES_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_GROCERIES_CONNECTION_RESOURCE', 'https://api.cboxgroceries.com'),
            'scopes' => ['groceries:products:read', 'groceries:stores:read', 'groceries:stores:write', 'groceries:baskets:write'],
        ],
        // Cbox Hverdag as a provider, so a household connects it from Cbox Signage in one click: the family
        // calendar, people and tasks on a big screen. hverdag:webhooks:write registers the caller's own
        // endpoints, for kinds its read scopes cover. Never hverdag:organization:admin.
        'cbox_hverdag' => [
            'client_id' => env('CBOX_HVERDAG_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_HVERDAG_CONNECTION_RESOURCE', 'https://api.hverdag.app'),
            'scopes' => ['hverdag:organization:read', 'hverdag:people:read', 'hverdag:calendar:read', 'hverdag:tasks:read', 'hverdag:webhooks:write'],
        ],
        // Minder med liv as a provider: a merchant's Cbox Commerce issues and reads plates for paid orders
        // and registers its own webhook endpoints. Never minder:organization:admin.
        'cbox_minder' => [
            'client_id' => env('CBOX_MINDER_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_MINDER_CONNECTION_RESOURCE', 'https://api.mindermedliv.dk'),
            'scopes' => ['minder:plates:issue', 'minder:plates:read', 'minder:webhooks:write'],
        ],
        'cbox_telemetry' => ['client_id' => env('CBOX_TELEMETRY_SERVICE_CLIENT_ID'), 'audience' => env('CBOX_TELEMETRY_CONNECTION_RESOURCE', 'https://app.cboxtelemetry.com/api/v1/service-connections'), 'scopes' => ['telemetry:engage:sync']],
        // Cbox Telemetry's public API as a provider, so an organization connects it from Cbox Signage in one
        // click: its projects listed to choose from, read only, and telemetry:channels:write for the caller's
        // own alert channel. The same client inspects as cbox_telemetry; never telemetry:organization:admin.
        'cbox_telemetry_api' => [
            'client_id' => env('CBOX_TELEMETRY_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_TELEMETRY_API_CONNECTION_RESOURCE', 'https://api.cboxtelemetry.com'),
            'scopes' => ['telemetry:projects:read', 'telemetry:channels:write'],
        ],
        // Cbox Status as a provider, so an organization connects it from Cbox Signage in one click: its status
        // pages listed to choose from, read only, and status:subscribers:write for the caller's own webhook
        // subscriber. Never status:organization:admin.
        'cbox_status' => [
            'client_id' => env('CBOX_STATUS_SERVICE_CLIENT_ID'),
            'audience' => env('CBOX_STATUS_CONNECTION_RESOURCE', 'https://api.cboxstatus.com'),
            'scopes' => ['status:pages:read', 'status:subscribers:write'],
        ],
    ],
];
