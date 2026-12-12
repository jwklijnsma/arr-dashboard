<?php

namespace App\Services\Clients;

use App\Models\Instance;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

abstract class BaseClient
{
    public function __construct(protected Instance $instance) {}

    abstract protected function request(): PendingRequest;

    /** Version string; throws ClientException when the server can't be reached. */
    abstract public function version(): string;

    protected function http(): PendingRequest
    {
        return Http::baseUrl($this->instance->baseUrl())
            ->timeout(config('arr.timeout'))
            ->connectTimeout(5)
            ->acceptJson()
            ->withUserAgent('arr-dashboard');
    }

    /** @param array<string, mixed> $query */
    protected function get(string $path, array $query = []): mixed
    {
        return $this->send(fn (PendingRequest $r) => $r->get($path, $query));
    }

    protected function send(callable $call): mixed
    {
        try {
            /** @var Response $res */
            $res = $call($this->request());
        } catch (ConnectionException $e) {
            throw new ClientException(__('ui.err.unreachable', ['name' => $this->instance->name]), previous: $e);
        }
        if ($res->status() === 401 || $res->status() === 403) {
            throw new ClientException(__('ui.err.auth', ['name' => $this->instance->name]));
        }
        if ($res->failed()) {
            throw new ClientException(__('ui.err.http', ['name' => $this->instance->name, 'status' => $res->status()]));
        }

        return $res->json();
    }
}
