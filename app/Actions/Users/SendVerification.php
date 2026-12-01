<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Mail\EmailVerificationMail;
use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\ConsoleGate;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\Field;
use App\Platform\Actions\Input\InputSchema;
use App\Platform\Locale\MailLocale;
use App\Platform\MailLinks;
use App\Platform\OAuth\AppSignIns;
use Cbox\Id\Identity\Contracts\EmailVerification;
use Illuminate\Support\Facades\Mail;

/**
 * Mail a person the link that confirms their address. An address already verified is left
 * alone and nothing is sent — the answer is the same, so a retry is harmless.
 *
 * `app` names the app the person is on their way to, so confirming sends them on to it
 * rather than to their account pages — the same as the link mailed at signup
 * ({@see AppSignIns::carry()}). Only one of this environment's own apps is ever named in
 * the link; any other id is left out, and the link confirms as it always did.
 */
#[AsAction(
    name: 'users.verification.send',
    summary: 'Mail a user the link that verifies their email address. Does nothing for an address already verified.',
    scope: 'users:write',
    danger: Danger::Write,
    tag: 'Users',
    rest: ['POST', '/users/{id}/verification'],
    status: 204,
    consoleRoutes: ['environment.users.verification'],
    consoleGate: ConsoleGate::EnvironmentAdmin,
)]
final readonly class SendVerification implements Action
{
    public function __construct(
        private EmailVerification $verification,
        private MailLinks $links,
    ) {}

    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('id')->inPath()->max(64)->describe('The user id.'),
            Field::string('app')->nullable()->max(255)->describe("The client id of the app the user is signing up to. Confirming then sends them on to that app's sign-in instead of their account. Only an app registered for the whole environment is honoured; any other id is ignored."),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        $user = UserFields::find($context->string('id'));

        if ($user->email_verified_at === null) {
            $token = $this->verification->issue($user->id, $user->email);
            $app = app(AppSignIns::class)->named($context->nullableString('app'), environmentWide: true);
            $url = $this->links->route('verification.verify', $app === null ? ['token' => $token] : ['token' => $token, AppSignIns::PARAMETER => $app->clientId]);

            Mail::to($user->email)->locale(app(MailLocale::class)->forRecipient(false))->send(new EmailVerificationMail($url));
        }

        return ActionResult::none($user);
    }
}
