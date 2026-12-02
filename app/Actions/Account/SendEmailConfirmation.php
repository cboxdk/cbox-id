<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionMessage;
use App\Platform\Actions\ActionPlane;
use App\Platform\Actions\ActionRefused;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\ConsoleGate;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\Field;
use App\Platform\Actions\Input\InputSchema;
use App\Platform\MemberEmailVerification;
use App\Platform\OAuth\AppSignIns;
use App\Platform\VerifiedEmailGate;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Platform\PlatformRoot;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Mail yourself a link that confirms your email address.
 *
 * The console refuses writes from an unconfirmed address ({@see VerifiedEmailGate})
 * and its refusal said "send a new one from your account page" — where no such button
 * existed. A workspace owner on cboxid.com hit exactly that: refused, told to click
 * something that was not there. This is the something, behind the console's banner and on
 * the API for a person's own token.
 *
 * Limited per person, like the signup resend: outbound mail is the abusable resource.
 *
 * `app` names the app the person is on their way to, so confirming sends them on to it
 * rather than back to their account pages — the console passes the app this browser last
 * signed in to ({@see AppSignIns::last()}). Only one of this environment's own apps is ever
 * named in the link; any other id is left out.
 */
#[AsAction(
    name: 'account.email.confirmation.send',
    summary: 'Mail yourself a link that confirms your email address.',
    scope: 'account:profile:write',
    danger: Danger::Write,
    plane: ActionPlane::Account,
    rest: ['POST', '/email/confirmation'],
    consoleRoutes: ['account.email.confirmation'],
    consoleGate: ConsoleGate::Person,
    tag: 'Profile',
)]
final readonly class SendEmailConfirmation implements Action
{
    public const int ATTEMPTS = 3;

    public const int DECAY_SECONDS = 600;

    public function __construct(
        private MemberEmailVerification $verification,
        private Subjects $subjects,
        private PlatformRoot $platformRoot,
    ) {}

    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('app')->nullable()->max(255)->describe("The client id of the app you are signing in to. Confirming then sends you on to that app's sign-in instead of your account. Only an app registered for the whole environment is honoured; any other id is ignored."),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        $subjectId = AsPerson::subjectId($context->principal);
        $subject = $this->platformRoot->run(fn () => $this->subjects->find($subjectId))
            ?? throw ActionRefused::notFound('account');

        if ($subject->emailVerified) {
            return ActionResult::item($subject, ['outcome' => 'already_confirmed', 'email' => $subject->email]);
        }

        $key = 'email-confirmation:'.$subjectId;

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            throw new ActionRefused('too_soon', new ActionMessage('console.we_have_sent_a_few_links_already_try_again_in_part1_sec_a84fe552', ['part1' => (string) (RateLimiter::availableIn($key))]), 429);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        // A mail server that cannot be reached is the deployment's problem, not the person's:
        // say so in a sentence instead of a 500, and leave the detail in the log. The attempt
        // is not counted against them — they did nothing wrong by clicking.
        try {
            $app = app(AppSignIns::class)->named($context->nullableString('app'), environmentWide: true);
            $this->verification->sendConfirmation($subject, $app?->clientId);
        } catch (Throwable $e) {
            RateLimiter::clear($key);
            Log::error('Could not send an email confirmation link', ['subject' => $subjectId, 'error' => $e->getMessage()]);

            throw new ActionRefused('mail_unavailable', new ActionMessage('console.we_could_not_send_the_email_right_now_this_deployment_c_03e046b9'), 503);
        }

        return ActionResult::item($subject, ['outcome' => 'sent', 'email' => $subject->email]);
    }
}
