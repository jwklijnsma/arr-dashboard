<?php

namespace App\Services\Clients;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Sonarr (v3), Radarr (v3), Lidarr (v1) and Readarr (v1): one client, normalised output.
 * Every list method returns plain arrays with the same keys whatever the app.
 */
class ArrClient extends BaseClient
{
    protected function request(): PendingRequest
    {
        return $this->http()->withHeaders(['X-Api-Key' => $this->instance->api_key]);
    }

    private function api(string $path): string
    {
        return config("arr.types.{$this->instance->type}.api", '/api/v3').$path;
    }

    public function version(): string
    {
        return (string) Arr::get($this->get($this->api('/system/status')) ?? [], 'version', '?');
    }

    /** Includes per app so queue/history/calendar records carry the series/movie/... */
    private function includes(): array
    {
        return match ($this->instance->type) {
            'sonarr' => ['includeSeries' => 'true', 'includeEpisode' => 'true'],
            'radarr' => ['includeMovie' => 'true'],
            'lidarr' => ['includeArtist' => 'true', 'includeAlbum' => 'true'],
            'readarr' => ['includeAuthor' => 'true', 'includeBook' => 'true'],
            default => [],
        };
    }

    /** @return array{0: string, 1: string} title and subtitle of a queue/history/calendar record */
    private function names(array $r): array
    {
        return match ($this->instance->type) {
            'sonarr' => [
                Arr::get($r, 'series.title', Arr::get($r, 'title', '?')),
                $this->episodeLabel(Arr::get($r, 'episode', $r)),
            ],
            'radarr' => [
                Arr::get($r, 'movie.title', Arr::get($r, 'title', '?')),
                (string) Arr::get($r, 'movie.year', Arr::get($r, 'year', '')),
            ],
            'lidarr' => [
                Arr::get($r, 'artist.artistName', '?'),
                Arr::get($r, 'album.title', Arr::get($r, 'title', '')),
            ],
            'readarr' => [
                Arr::get($r, 'author.authorName', '?'),
                Arr::get($r, 'book.title', Arr::get($r, 'title', '')),
            ],
            default => [Arr::get($r, 'title', '?'), ''],
        };
    }

    private function episodeLabel(array $e): string
    {
        if (! isset($e['seasonNumber'], $e['episodeNumber'])) {
            return (string) ($e['title'] ?? '');
        }
        $code = sprintf('S%02dE%02d', $e['seasonNumber'], $e['episodeNumber']);

        return trim($code.' · '.($e['title'] ?? ''), ' ·');
    }

    /** @return list<array<string, mixed>> */
    public function queue(): array
    {
        $data = $this->get($this->api('/queue'), ['page' => 1, 'pageSize' => 200] + $this->includes());

        return collect($data['records'] ?? [])->map(function (array $r) {
            [$title, $sub] = $this->names($r);
            $size = (float) ($r['size'] ?? 0);
            $left = (float) ($r['sizeleft'] ?? 0);
            $messages = collect($r['statusMessages'] ?? [])->flatMap(fn ($m) => $m['messages'] ?? [])->filter()->values()->all();

            return [
                'id' => (int) $r['id'],
                'title' => $title,
                'subtitle' => $sub,
                'release' => $r['title'] ?? '',
                'status' => strtolower((string) ($r['status'] ?? 'unknown')),
                'state' => (string) ($r['trackedDownloadState'] ?? ''),
                'health' => (string) ($r['trackedDownloadStatus'] ?? 'ok'),
                'messages' => $messages,
                'error' => $r['errorMessage'] ?? null,
                'progress' => $size > 0 ? round(100 * ($size - $left) / $size, 1) : 0.0,
                'size' => $size,
                'left' => $left,
                'timeleft' => $r['timeleft'] ?? null,
                'protocol' => $r['protocol'] ?? '',
                'client' => $r['downloadClient'] ?? '',
                'quality' => Arr::get($r, 'quality.quality.name', ''),
            ];
        })->values()->all();
    }

    public function removeFromQueue(int $id, bool $blocklist): void
    {
        $this->send(fn (PendingRequest $r) => $r->delete($this->api("/queue/{$id}").'?'.http_build_query([
            'removeFromClient' => 'true',
            'blocklist' => $blocklist ? 'true' : 'false',
        ])));
    }

    /** @return list<array<string, mixed>> */
    public function calendar(Carbon $start, Carbon $end): array
    {
        $data = $this->get($this->api('/calendar'), [
            'start' => $start->toIso8601ZuluString(),
            'end' => $end->toIso8601ZuluString(),
            'unmonitored' => 'false',
        ] + match ($this->instance->type) {
            'sonarr' => ['includeSeries' => 'true'],
            'lidarr' => ['includeArtist' => 'true'],
            'readarr' => ['includeAuthor' => 'true'],
            default => [],
        });

        return collect($data ?? [])->map(function (array $r) {
            [$title, $sub] = $this->names($r);
            $date = match ($this->instance->type) {
                'sonarr' => $r['airDateUtc'] ?? null,
                'radarr' => $r['digitalRelease'] ?? $r['physicalRelease'] ?? $r['inCinemas'] ?? null,
                default => $r['releaseDate'] ?? null,
            };
            if ($this->instance->type === 'radarr') {
                $sub = trim(($r['year'] ?? '').' · '.match (true) {
                    isset($r['digitalRelease']) => __('ui.cal.digital'),
                    isset($r['physicalRelease']) => __('ui.cal.physical'),
                    default => __('ui.cal.cinema'),
                }, ' ·');
            }

            return [
                'date' => $date ? Carbon::parse($date) : null,
                'title' => $title,
                'subtitle' => $sub,
                'has_file' => (bool) ($r['hasFile'] ?? false),
            ];
        })->filter(fn ($r) => $r['date'] !== null)->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function history(int $size = 50): array
    {
        $data = $this->get($this->api('/history'), [
            'page' => 1, 'pageSize' => $size, 'sortKey' => 'date', 'sortDirection' => 'descending',
        ] + $this->includes());

        return collect($data['records'] ?? [])->map(function (array $r) {
            [$title, $sub] = $this->names($r);

            return [
                'date' => isset($r['date']) ? Carbon::parse($r['date']) : null,
                'title' => $title,
                'subtitle' => $sub,
                'event' => (string) ($r['eventType'] ?? ''),
                'source' => $r['sourceTitle'] ?? '',
                'quality' => Arr::get($r, 'quality.quality.name', ''),
            ];
        })->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function library(): array
    {
        [$path, $name] = match ($this->instance->type) {
            'sonarr' => ['/series', 'title'],
            'radarr' => ['/movie', 'title'],
            'lidarr' => ['/artist', 'artistName'],
            'readarr' => ['/author', 'authorName'],
        };
        $data = $this->get($this->api($path));

        return collect($data ?? [])->map(function (array $r) use ($name) {
            [$have, $total] = match ($this->instance->type) {
                'sonarr' => [Arr::get($r, 'statistics.episodeFileCount', 0), Arr::get($r, 'statistics.episodeCount', 0)],
                'radarr' => [($r['hasFile'] ?? false) ? 1 : 0, 1],
                'lidarr' => [Arr::get($r, 'statistics.trackFileCount', 0), Arr::get($r, 'statistics.totalTrackCount', 0)],
                'readarr' => [Arr::get($r, 'statistics.bookFileCount', 0), Arr::get($r, 'statistics.bookCount', 0)],
            };

            return [
                'title' => (string) ($r[$name] ?? '?'),
                'year' => $r['year'] ?? null,
                'monitored' => (bool) ($r['monitored'] ?? false),
                'status' => (string) ($r['status'] ?? ''),
                'size' => (float) ($r['sizeOnDisk'] ?? Arr::get($r, 'statistics.sizeOnDisk', 0)),
                'have' => (int) $have,
                'total' => (int) $total,
            ];
        })->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    public function missingCount(): int
    {
        $data = $this->get($this->api('/wanted/missing'), ['page' => 1, 'pageSize' => 1, 'monitored' => 'true']);

        return (int) ($data['totalRecords'] ?? 0);
    }

    /** @return list<array{type: string, message: string, source: string}> */
    public function health(): array
    {
        return collect($this->get($this->api('/health')) ?? [])->map(fn (array $h) => [
            'type' => strtolower((string) ($h['type'] ?? 'notice')),
            'message' => (string) ($h['message'] ?? ''),
            'source' => (string) ($h['source'] ?? ''),
        ])->values()->all();
    }
}
