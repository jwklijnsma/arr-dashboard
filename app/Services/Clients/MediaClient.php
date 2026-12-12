<?php

namespace App\Services\Clients;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;

/** Emby and Jellyfin (same API) and Plex: who is watching what right now. */
class MediaClient extends BaseClient
{
    protected function request(): PendingRequest
    {
        if ($this->instance->type === 'plex') {
            return $this->http()->withHeaders(['X-Plex-Token' => $this->instance->api_key]);
        }

        return $this->http()->withHeaders([
            'X-Emby-Token' => $this->instance->api_key,
            'Authorization' => 'MediaBrowser Client="arr-dashboard", Device="arr-dashboard", DeviceId="arr-dashboard", Version="1", Token="'.$this->instance->api_key.'"',
        ]);
    }

    public function version(): string
    {
        if ($this->instance->type === 'plex') {
            return (string) Arr::get($this->get('/identity') ?? [], 'MediaContainer.version', '?');
        }

        return (string) ($this->get('/System/Info')['Version'] ?? '?');
    }

    /** @return list<array<string, mixed>> */
    public function sessions(): array
    {
        return $this->instance->type === 'plex' ? $this->plexSessions() : $this->embySessions();
    }

    private function embySessions(): array
    {
        return collect($this->get('/Sessions') ?? [])
            ->filter(fn ($s) => isset($s['NowPlayingItem']))
            ->map(function (array $s) {
                $item = $s['NowPlayingItem'];
                $runtime = (int) ($item['RunTimeTicks'] ?? 0);
                $pos = (int) Arr::get($s, 'PlayState.PositionTicks', 0);
                $episode = ($item['Type'] ?? '') === 'Episode';

                return [
                    'user' => (string) ($s['UserName'] ?? '?'),
                    'title' => $episode ? (string) ($item['SeriesName'] ?? $item['Name']) : (string) ($item['Name'] ?? '?'),
                    'subtitle' => $episode
                        ? sprintf('S%02dE%02d · %s', $item['ParentIndexNumber'] ?? 0, $item['IndexNumber'] ?? 0, $item['Name'] ?? '')
                        : (string) ($item['ProductionYear'] ?? ''),
                    'player' => trim(($s['Client'] ?? '').' · '.($s['DeviceName'] ?? ''), ' ·'),
                    'paused' => (bool) Arr::get($s, 'PlayState.IsPaused', false),
                    'method' => (string) Arr::get($s, 'PlayState.PlayMethod', ''),
                    'progress' => $runtime > 0 ? round(100 * $pos / $runtime, 1) : 0.0,
                ];
            })->values()->all();
    }

    private function plexSessions(): array
    {
        return collect(Arr::get($this->get('/status/sessions') ?? [], 'MediaContainer.Metadata', []))
            ->map(function (array $m) {
                $duration = (int) ($m['duration'] ?? 0);
                $episode = ($m['type'] ?? '') === 'episode';

                return [
                    'user' => (string) Arr::get($m, 'User.title', '?'),
                    'title' => $episode ? (string) ($m['grandparentTitle'] ?? $m['title']) : (string) ($m['title'] ?? '?'),
                    'subtitle' => $episode
                        ? sprintf('S%02dE%02d · %s', $m['parentIndex'] ?? 0, $m['index'] ?? 0, $m['title'] ?? '')
                        : (string) ($m['year'] ?? ''),
                    'player' => trim(Arr::get($m, 'Player.product', '').' · '.Arr::get($m, 'Player.title', ''), ' ·'),
                    'paused' => Arr::get($m, 'Player.state') === 'paused',
                    'method' => Arr::get($m, 'TranscodeSession') ? 'Transcode' : 'DirectPlay',
                    'progress' => $duration > 0 ? round(100 * (int) ($m['viewOffset'] ?? 0) / $duration, 1) : 0.0,
                ];
            })->values()->all();
    }
}
