<?php

declare(strict_types=1);

use App\Platform\Billing\OrganizationSettlement;
use App\Platform\Sudo;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Illuminate\Support\Facades\DB;

/**
 * CLOSING AN ORGANIZATION THAT STILL OWES: access ends at once, Billing ends its plans and
 * bills the rest, and the organization is archived only once Billing says it is settled.
 */

/** Billing's answer for every organization: owes, settled, or cannot be reached. */
final class ScriptedSettlement implements OrganizationSettlement
{
    /** @var list<string> */
    public array $asked = [];

    public function __construct(public string $answer = 'owes') {}

    public function settle(string $organizationId): bool
    {
        $this->asked[] = $organizationId;

        return match ($this->answer) {
            'settled' => true,
            'down' => throw new RuntimeException('Billing is down'),
            default => false,
        };
    }
}

function billing(string $answer): ScriptedSettlement
{
    $settlement = new ScriptedSettlement($answer);
    app()->instance(OrganizationSettlement::class, $settlement);

    return $settlement;
}

function statusOf(string $organizationId): ?OrganizationStatus
{
    return app(Organizations::class)->find($organizationId)?->status;
}

beforeEach(function (): void {
    installedDeployment();
});

it('suspends an organization that owes, and archives it only once Billing is settled', function (): void {
    [, $org] = actingAsRole(MembershipRole::Owner);
    app(Sudo::class)->confirm();
    $billing = billing('owes');

    test()->from(route('settings'))
        ->delete(route('settings.organization.destroy'), ['name' => 'Acme'])
        ->assertRedirect();

    // Nobody gets in, and Billing was asked to end its plans and bill the rest.
    expect(statusOf($org->id))->toBe(OrganizationStatus::Suspended)
        ->and(statusOf($org->id)?->revokesAccess())->toBeTrue()
        ->and($billing->asked)->toBe([$org->id]);

    // Still owing on the next round: it waits.
    $this->artisan('organizations:finish-closing')->assertSuccessful();
    expect(statusOf($org->id))->toBe(OrganizationStatus::Suspended);

    // Paid: closed for good, and the next round leaves it alone.
    $billing->answer = 'settled';
    $this->artisan('organizations:finish-closing')->assertSuccessful();
    expect(statusOf($org->id))->toBe(OrganizationStatus::Deleted)
        ->and(DB::table('organization_closures')->where('organization_id', $org->id)->value('closed_at'))->not->toBeNull();

    $this->artisan('organizations:finish-closing')->assertSuccessful();
    expect($billing->asked)->toHaveCount(3);
});

it('keeps waiting when Billing cannot be reached, and says why', function (): void {
    [, $org] = actingAsRole(MembershipRole::Owner);
    app(Sudo::class)->confirm();
    $billing = billing('down');

    test()->from(route('settings'))->delete(route('settings.organization.destroy'), ['name' => 'Acme'])->assertRedirect();

    expect(statusOf($org->id))->toBe(OrganizationStatus::Suspended)
        ->and(DB::table('organization_closures')->where('organization_id', $org->id)->value('last_error'))->toBe('Billing is down');

    $billing->answer = 'settled';
    $this->artisan('organizations:finish-closing')->assertSuccessful();

    expect(statusOf($org->id))->toBe(OrganizationStatus::Deleted);
});
