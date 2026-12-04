<?php

declare(strict_types=1);

namespace App\Platform\OAuth;

use App\Platform\SsoMandates;
use Cbox\Id\Identity\Models\Session;
use Cbox\Id\OAuthServer\Contracts\OrganizationSwitchPolicy;
use Cbox\Id\OAuthServer\Models\Client;

/**
 * A refresh may switch a first-party app into another organization only where the
 * authorization endpoint would have let the same sign-in in: an organization that mandates
 * SSO is entered on a session that came through its own connection ({@see SsoMandates::admits()}).
 *
 * The grant's session is read for its `amr` and the organization it was started for, the
 * same facts the consent screen judges. A grant that recorded no session, or whose session
 * row is gone, is judged as having none: refused wherever a mandate applies.
 */
final readonly class SsoMandatedOrganizationSwitch implements OrganizationSwitchPolicy
{
    public function __construct(private SsoMandates $mandates) {}

    public function allows(Client $client, string $userId, ?string $sessionId, string $organizationId): bool
    {
        $session = $sessionId === null ? null : Session::query()->whereKey($sessionId)->where('user_id', $userId)->first();

        return $this->mandates->admits($session, $organizationId);
    }
}
