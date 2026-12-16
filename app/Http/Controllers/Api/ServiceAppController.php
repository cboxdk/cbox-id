<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\ServiceConnections\ServiceApp;
use App\ServiceConnections\ServiceApps;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A provider service registers and runs the third-party apps that consume its connections. */
class ServiceAppController
{
    public function __construct(private readonly ServiceApps $apps) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'service' => ['required', 'string', 'max:255'],
            'organization_id' => ['required', 'string', 'ulid'],
            'name' => ['required', 'string', 'max:120'],
            'registered_by' => ['required', 'string', 'max:255'],
        ]);
        $registered = $this->apps->register($this->caller($request), $request->string('service')->toString(),
            $request->string('organization_id')->toString(), $request->string('name')->toString(), $request->string('registered_by')->toString());
        $app = $this->apps->find($this->caller($request), $registered->client->client_id);

        return $this->response([...$this->present($app), 'client_secret' => $registered->secret], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->response($this->present($this->apps->find($this->caller($request), $id)));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate(['status' => ['required', 'string', 'in:'.ServiceApp::ACTIVE.','.ServiceApp::SUSPENDED]]);

        return $this->response($this->present($this->apps->setStatus($this->caller($request), $id, $request->string('status')->toString())));
    }

    public function rotate(Request $request, string $id): JsonResponse
    {
        $request->validate(['grace_seconds' => ['sometimes', 'integer', 'min:0', 'max:604800']]);

        return $this->response(['client_id' => $id, 'client_secret' => $this->apps->rotate($this->caller($request), $id, $request->integer('grace_seconds'))]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->apps->delete($this->caller($request), $id);

        return $this->response(['deleted' => true]);
    }

    private function caller(Request $request): Introspection
    {
        $token = $request->attributes->get('cbox_token');
        abort_unless($token instanceof Introspection && $token->active, 401);

        return $token;
    }

    /** @return array<string, mixed> */
    private function present(ServiceApp $app): array
    {
        return ['client_id' => $app->client_id, 'service' => $app->service, 'organization_id' => $app->organization_id,
            'name' => $app->name, 'status' => $app->status, 'registered_by' => $app->registered_by];
    }

    /** @param array<string, mixed> $body */
    private function response(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status)->header('Cache-Control', 'no-store');
    }
}
