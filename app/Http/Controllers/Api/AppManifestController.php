<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Platform\OAuth\MachineTokenAuthority;
use Cbox\Id\AccessControl\Contracts\AppManifests;
use Cbox\Id\AccessControl\Exceptions\InvalidManifest;
use Cbox\Id\AccessControl\Manifest\ManifestParser;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The PUSH transport for an app's authorization manifest. An app (or its CI) POSTs
 * its roles/permissions with its own client-credentials token (scope
 * `apps.manifest`); the token's client_id identifies the app, so an app can only
 * ever declare its OWN catalog. Same {@see AppManifests::sync()} as the pull/SDK/
 * manual paths — this is just a different way in.
 */
final class AppManifestController
{
    public function push(Request $request, ManifestParser $parser, AppManifests $manifests): JsonResponse
    {
        $token = $request->attributes->get('cbox_token');

        // RequireScope guarantees an active token with a client_id; narrow for types.
        if (! $token instanceof Introspection || $token->clientId === null) {
            return new JsonResponse(
                ['error' => 'invalid_token', 'message' => 'The access token is invalid or expired.'],
                401,
                ['WWW-Authenticate' => 'Bearer error="invalid_token"'],
            );
        }

        // A login client may also hold this machine scope. A person (including a
        // support actor) must never publish its application catalog through that client.
        if (! MachineTokenAuthority::issued($token)) {
            return new JsonResponse(['error' => 'machine_token_required', 'message' => 'Publishing an app manifest requires its own client-credentials token.'], 403);
        }

        try {
            /** @var array<string, mixed> $body A JSON object body; the parser rejects anything else. */
            $body = $request->json()->all();
            $manifest = $parser->parse($body);
        } catch (InvalidManifest $e) {
            // `message`, not `detail`: the API has ONE error envelope and this was the
            // only endpoint spelling the human half differently.
            return new JsonResponse(['error' => 'invalid_manifest', 'message' => $e->getMessage()], 422);
        }

        try {
            $result = $manifests->sync($token->clientId, $manifest);
        } catch (InvalidManifest $e) {
            // A declared API this app may not serve (another app's, a registered API, a
            // domain it does not sign in on: ADR 0004). Refused whole, like a malformed one.
            return new JsonResponse(['error' => 'invalid_manifest', 'message' => $e->getMessage()], 422);
        }

        return new JsonResponse([
            'client_id' => $token->clientId,
            'version' => $manifest->version,
            'checksum' => $manifest->checksum(),
            'unchanged' => $result->unchanged,
            'roles_declared' => $result->rolesDeclared,
            'permissions_declared' => $result->permissionsDeclared,
            'orphaned_roles' => $result->orphanedRoleKeys,
            'orphaned_permissions' => $result->orphanedPermissionKeys,
            // The API Cbox ID now serves for this app (ADR 0004), so the SDK can tell a
            // declaration that was taken from one an older Cbox ID ignored.
            'resource' => $manifests->current($token->clientId)?->resource_identifier,
        ]);
    }
}
