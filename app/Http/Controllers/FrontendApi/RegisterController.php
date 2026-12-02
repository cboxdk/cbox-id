<?php

declare(strict_types=1);

namespace App\Http\Controllers\FrontendApi;

use App\Mail\EmailVerificationMail;
use App\Platform\FrontendApi\LoginTickets;
use App\Platform\Locale\MailLocale;
use App\Platform\MailLinks;
use App\Platform\OAuth\AppSignIns;
use App\Platform\Organizations\PersonalOrganizations;
use App\Platform\RiskGuard;
use App\Platform\SignupPolicy;
use App\Platform\ThrottleScope;
use Cbox\Id\Federation\Contracts\DomainVerification;
use Cbox\Id\FrontendApi\Models\PublishableKey;
use Cbox\Id\Identity\Contracts\EmailVerification;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\Rules\PasswordMeetsPolicy;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * SIGN-UP FROM AN APP'S OWN PAGE. The hosted `/signup` form, answered as JSON to a page on
 * an allow-listed origin holding a publishable key, so an app can draw the form in its own
 * design and the person never sees a page that looks like somebody else's.
 *
 * It creates exactly what the hosted form creates, behind the same checks in the same
 * order: open sign-up, the per-environment throttle, Radar, the capture gate, an existing
 * address. What it hands back is what the sign-in channel hands back — a sixty-second login
 * ticket, never a token — spent on the app's own authorize redirect.
 *
 * Anything that needs a human at Cbox ID is not done here: a challenged submission (a
 * CAPTCHA or an emailed code) and a domain that signs in through SSO both answer with where
 * to go instead, and nothing is created.
 *
 * The confirmation mail names the app the page says it is (`client_id`), resolved only
 * among the apps this environment's administrators registered ({@see AppSignIns::named()}),
 * so confirming the address leads back to that app and the field cannot point anywhere else.
 */
class RegisterController
{
    public function __construct(
        private readonly SignupPolicy $signup,
        private readonly Subjects $subjects,
        private readonly LoginTickets $tickets,
        private readonly RiskGuard $risk,
    ) {}

    public function __invoke(
        Request $request,
        Organizations $orgs,
        Memberships $memberships,
        DomainVerification $domains,
        MailLinks $links,
        PersonalOrganizations $personal,
    ): JsonResponse {
        $key = $request->attributes->get('cbox_publishable_key');

        if (! $key instanceof PublishableKey) {
            return new JsonResponse(['status' => 'invalid'], 401);
        }

        if (! $this->signup->isOpen()) {
            return new JsonResponse(['status' => 'closed'], 403);
        }

        $validator = Validator::make($request->all(), [
            'organization' => [$this->signup->identityOnly() ? 'nullable' : 'required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200', PasswordMeetsPolicy::for()],
            'client_id' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:200'],
            'rendered_at' => ['nullable', 'integer'],
        ]);

        if ($validator->fails()) {
            return new JsonResponse(['status' => 'invalid_fields', 'errors' => $validator->errors()->toArray()], 422);
        }

        $email = (string) $request->string('email');
        $name = trim((string) $request->string('name'));
        $organization = trim((string) $request->string('organization'));

        // The hosted form's limiter, the same bucket: a person who tries both doors gets
        // ten attempts, not twenty.
        $limiter = 'signup|'.ThrottleScope::key().'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiter, 10)) {
            return new JsonResponse(['status' => 'rate_limited', 'retry_after' => RateLimiter::availableIn($limiter)], 429);
        }

        RateLimiter::hit($limiter, 300);

        $assessment = $this->risk->assess($request, 'register', $email, [
            'honeypot' => (string) $request->string('website'),
            'form_rendered_at' => $request->integer('rendered_at'),
        ]);

        if ($this->risk->shouldBlock($assessment)) {
            return new JsonResponse(['status' => 'refused'], 422);
        }

        // A challenge belongs at Cbox ID, where the CAPTCHA or the emailed code can be asked.
        if ($this->risk->shouldStepUp($assessment)) {
            return new JsonResponse(['status' => 'hosted_sign_up_required']);
        }

        if ($domains->forEmail($email)?->capture === true && $domains->connectionForEmail($email) !== null) {
            return new JsonResponse(['status' => 'sso_required']);
        }

        // The same answer the hosted form gives, so this door reveals nothing that one does not.
        if ($this->subjects->findByEmail($email) !== null) {
            return new JsonResponse(['status' => 'account_exists'], 409);
        }

        $subject = $this->subjects->create($email, $name, (string) $request->string('password'));

        if (! $this->signup->identityOnly()) {
            $org = $orgs->create(new NewOrganization($organization, $this->uniqueSlug($orgs, $organization)));
            $memberships->add($org->id, $subject->id, MembershipRole::Owner);
        } elseif ($personal->enabled()) {
            $personal->ensureFor($subject);
        }

        $url = $links->route('verification.verify', app(EmailVerification::class)->issue($subject->id, $email));
        $app = app(AppSignIns::class)->named($request->input('client_id'), environmentWide: true);

        if ($app?->homeUrl !== null) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query([AppSignIns::PARAMETER => $app->clientId]);
        }

        Mail::to($email)->locale(app(MailLocale::class)->forRecipient())->queue(new EmailVerificationMail($url));

        if ($this->tickets->refuses($subject->id)) {
            return new JsonResponse(['status' => 'hosted_sign_in_required']);
        }

        return new JsonResponse([
            'status' => 'ok',
            'login_ticket' => $this->tickets->mint($key, $subject->id, ['pwd']),
            'expires_in' => 60,
        ], 201);
    }

    private function uniqueSlug(Organizations $orgs, string $organization): string
    {
        $base = Str::slug($organization) ?: 'org';
        $slug = $base;
        $n = 1;

        while ($orgs->bySlug($slug) !== null) {
            $slug = $base.'-'.(++$n);
        }

        return $slug;
    }
}
