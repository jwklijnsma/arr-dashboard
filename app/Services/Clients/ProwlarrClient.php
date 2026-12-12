<?php

namespace App\Services\Clients;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;

class ProwlarrClient extends BaseClient
{
    protected function request(): PendingRequest
    {
        return $this->http()->withHeaders(['X-Api-Key' => $this->instance->api_key]);
    }

    public function version(): string
    {
        return (string) ($this->get('/api/v1/system/status')['version'] ?? '?');
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query, string $type = 'search'): array
    {
        $data = $this->get('/api/v1/search', ['query' => $query, 'type' => $type, 'limit' => 100, 'offset' => 0]);

        return collect($data ?? [])->map(fn (array $r) => [
            'guid' => (string) ($r['guid'] ?? ''),
            'indexer_id' => (int) ($r['indexerId'] ?? 0),
            'indexer' => (string) ($r['indexer'] ?? ''),
            'title' => (string) ($r['title'] ?? ''),
            'size' => (float) ($r['size'] ?? 0),
            'seeders' => $r['seeders'] ?? null,
            'leechers' => $r['leechers'] ?? null,
            'grabs' => $r['grabs'] ?? null,
            'age' => isset($r['publishDate']) ? Carbon::parse($r['publishDate']) : null,
            'protocol' => (string) ($r['protocol'] ?? ''),
            'info_url' => $r['infoUrl'] ?? null,
            'categories' => collect($r['categories'] ?? [])->pluck('name')->filter()->take(2)->implode(', '),
        ])->sortByDesc(fn ($r) => [$r['seeders'] ?? -1, $r['grabs'] ?? -1])->values()->all();
    }

    /** Sends the release to the download client Prowlarr uses for that indexer. */
    public function grab(string $guid, int $indexerId): void
    {
        $this->send(fn (PendingRequest $r) => $r->post('/api/v1/search', ['guid' => $guid, 'indexerId' => $indexerId]));
    }

    /** @return list<array{type: string, message: string, source: string}> */
    public function health(): array
    {
        return collect($this->get('/api/v1/health') ?? [])->map(fn (array $h) => [
            'type' => strtolower((string) ($h['type'] ?? 'notice')),
            'message' => (string) ($h['message'] ?? ''),
            'source' => (string) ($h['source'] ?? ''),
        ])->values()->all();
    }
}
