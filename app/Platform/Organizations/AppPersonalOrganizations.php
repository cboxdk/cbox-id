<?php

declare(strict_types=1);

namespace App\Platform\Organizations;

use App\Platform\Invitations\Contracts\OrganizationInvitations;
use App\Platform\OAuth\Contracts\AuthorizationOrganizations;
use Cbox\Id\AccessControl\Contracts\AccessChecker;
use Cbox\Id\Identity\ValueObjects\Subject;
use Cbox\Id\Kernel\Audit\Contracts\AuditLog;
use Cbox\Id\Kernel\Audit\Enums\ActorType;
use Cbox\Id\Kernel\Audit\ValueObjects\AuditEvent;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * A PERSONAL ORGANIZATION FOUNDED WITHOUT A SCREEN, for the few of the realm's own apps
 * granted it (docs/decisions/0002).
 *
 * Without the grant, a person with no organization who signs in to one of the realm's
 * apps meets the "no organization" screen ({@see OrganizationRequired}) and founds their
 * personal organization with one click. An app with a very low entry barrier (Foderplan)
 * is granted the click: Cbox ID founds the same organization at `/oauth/authorize`, in the
 * person's own signed-in session, named the way the app names a customer's space
 * ("Sylvesters stald"). Nothing about it is new authority:
 *
 *  - it is the same {@see PersonalOrganizations::ensureFor()} the screen calls, owned by
 *    the person, ordinary, renamable, idempotent per person;
 *  - no key or token creates anything: the app only sends the person to sign in, and
 *    key-based organization creation stays held for a person's approval;
 *  - the grant is an operator's, per client id, in the deployment's configuration
 *    (`cbox-id.signup.personal_organization_apps`), and it holds only for a platform-owned,
 *    operator-registered first-party client in the realm.
 *
 * The screen still answers whenever it has something to ask: a confirmed address with an
 * invitation waiting, or a person who has founded {@see LIMIT} organizations this way
 * within a day.
 */
final readonly class AppPersonalOrganizations
{
    /** Organizations one person may be given this way per {@see WINDOW_SECONDS}; then the screen. */
    public const int LIMIT = 3;

    public const int WINDOW_SECONDS = 86400;

    /** The kinds of organization the hosted "create" step has wording for (lang oauth.create_organization.kinds). */
    public const array KINDS = ['stable', 'family'];

    /** The audit action for an organization founded this way. */
    public const string AUDIT_ACTION = 'organization.personal_founded_for_app';

    public function __construct(
        private PersonalOrganizations $personal,
        private OrganizationInvitations $invitations,
        private AuditLog $audit,
        private AuthorizationOrganizations $organizations,
        private AccessChecker $access,
    ) {}

    /**
     * Whether this client holds the grant here: configured for it, and a platform-owned,
     * operator-registered first-party client of the realm. A client an organization owns,
     * or one that registered itself, never does, whatever the configuration names.
     */
    public function grantedTo(Client $client): bool
    {
        return $client->first_party === true
            && $client->organization_id === null
            && ! $client->isDynamicallyRegistered()
            && $this->personal->inRealm()
            && $this->template($client->client_id) !== null;
    }

    /**
     * Found the person's personal organization for this app, or null when the screen must
     * ask instead (no grant, an invitation waiting, over the limit). The caller has
     * established that the person has no organization, or none this app lets them into
     * ({@see usableSomewhere()}).
     */
    public function foundFor(Client $client, Subject $subject, ?string $ip = null): ?Organization
    {
        if (! $this->grantedTo($client) || $this->invitationWaiting($subject)) {
            return null;
        }

        $key = 'app-personal-organization|'.$subject->id;

        if (RateLimiter::tooManyAttempts($key, self::LIMIT)) {
            return null;
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        $organization = $this->personal->ensureFor($subject, $this->nameFor($client->client_id, $subject));

        $this->audit->record(new AuditEvent(
            action: self::AUDIT_ACTION,
            actorType: ActorType::User,
            actorId: $subject->id,
            organizationId: $organization->id,
            targetType: 'organization',
            targetId: $organization->id,
            context: ['client_id' => $client->client_id, 'client_name' => $client->name, 'name' => $organization->name],
            ip: $ip,
        ));

        return $organization;
    }

    /**
     * Whether the person can use this app in any of their live organizations: one they own,
     * or one where they hold a role this app declares, as the token's `roles` claim would
     * carry it. A plain member of another product's organization cannot, and an app granted
     * the click founds them their own instead of binding them to one that lets them in nowhere.
     */
    public function usableSomewhere(Client $client, string $userId): bool
    {
        $declared = [];

        foreach (DB::table('roles')->where('client_id', $client->client_id)->whereNotNull('key')->pluck('key') as $key) {
            if (is_string($key)) {
                $declared[] = mb_strtolower($key);
            }
        }

        foreach ($this->organizations->choicesFor($userId) as $choice) {
            if ($choice->role === MembershipRole::Owner) {
                return true;
            }

            $held = array_map(mb_strtolower(...), $this->access->forToken($userId, $choice->id, $client->client_id)->roles);

            if (array_intersect($held, $declared) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name this app gives a person's personal organization, or null when the app has
     * no grant (the caller then names it after the person, as always).
     *
     * Placeholders: `{first_name}` and `{first_name_possessive}`, the Danish genitive
     * ("Sylvesters", "Klaus'"). A person without a first name gets the template's
     * `fallback`, else null.
     */
    public function nameFor(string $clientId, Subject $subject): ?string
    {
        $template = $this->template($clientId);

        if ($template === null) {
            return null;
        }

        $first = Str::of((string) $subject->name)->trim()->explode(' ')->first();
        $first = is_string($first) ? trim($first) : '';

        if ($first === '') {
            return $template['fallback'];
        }

        $possessive = preg_match('/[sxz]$/iu', $first) === 1 ? $first."'" : $first.'s';
        $name = trim(strtr($template['name'], ['{first_name_possessive}' => $possessive, '{first_name}' => $first]));

        return $name === '' ? $template['fallback'] : mb_substr($name, 0, 120);
    }

    /**
     * The kind of organization this app's people found, when the app names one the hosted
     * pages have wording for (`kind` in its entry): its "create" step then says "Create your
     * stable", not "Create an organization". Null for anything else.
     */
    public function kindFor(string $clientId): ?string
    {
        $kind = $this->template($clientId)['kind'] ?? null;

        return in_array($kind, self::KINDS, true) ? $kind : null;
    }

    /** @return array{name: string, fallback: string|null, kind: string|null}|null */
    private function template(string $clientId): ?array
    {
        $apps = config('cbox-id.signup.personal_organization_apps');
        $entry = is_array($apps) ? ($apps[$clientId] ?? null) : null;

        if (is_string($entry)) {
            $entry = ['name' => $entry];
        }

        if (! is_array($entry) || ! is_string($entry['name'] ?? null) || trim($entry['name']) === '') {
            return null;
        }

        $fallback = is_string($entry['fallback'] ?? null) && trim($entry['fallback']) !== ''
            ? mb_substr(trim($entry['fallback']), 0, 120)
            : null;

        return ['name' => $entry['name'], 'fallback' => $fallback, 'kind' => is_string($entry['kind'] ?? null) ? $entry['kind'] : null];
    }

    /** A confirmed address with an invitation waiting: that is for the person to choose. */
    private function invitationWaiting(Subject $subject): bool
    {
        return $subject->emailVerified
            && $subject->email !== null
            && $this->invitations->openFor($subject->email) !== [];
    }
}
