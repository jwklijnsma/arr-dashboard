<?php

namespace App\Services;

use App\Models\Instance;
use App\Services\Clients\ClientException;
use App\Services\Clients\ClientFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Fans a question out to every enabled instance of the right kind and merges the answers.
 * A server that is down never breaks the page: its error is returned next to the data.
 */
class Dashboard
{
    public const ARR = ['sonarr', 'radarr', 'lidarr', 'readarr'];

    public const MEDIA = ['emby', 'jellyfin', 'plex'];

    public function __construct(private ClientFactory $clients) {}

    /**
     * @param  list<string>  $types
     * @param  callable(object, Instance): array  $fetch
     * @return array{items: list<array<string, mixed>>, errors: list<string>}
     */
    private function collect(string $key, array $types, callable $fetch, bool $fresh = false): array
    {
        $items = [];
        $errors = [];
        foreach (Instance::enabled()->ofType($types)->get() as $inst) {
            $cacheKey = "arr:{$key}:{$inst->id}:{$inst->updated_at?->timestamp}";
            try {
                $rows = $fresh ? $fetch($this->clients->for($inst), $inst)
                    : Cache::remember($cacheKey, config('arr.cache_seconds'), fn () => $fetch($this->clients->for($inst), $inst));
                foreach ($rows as $row) {
                    $items[] = $row + ['instance' => $inst->name, 'instance_id' => $inst->id, 'type' => $inst->type];
                }
            } catch (ClientException $e) {
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                report($e);
                $errors[] = __('ui.err.http', ['name' => $inst->name, 'status' => class_basename($e)]);
            }
        }

        return ['items' => $items, 'errors' => $errors];
    }

    public function queue(bool $fresh = false): array
    {
        $r = $this->collect('queue', self::ARR, fn ($c) => $c->queue(), $fresh);
        $r['items'] = collect($r['items'])->sortBy([['progress', 'desc'], ['title', 'asc']])->values()->all();

        return $r;
    }

    public function calendar(?Carbon $start = null, ?int $days = null): array
    {
        $start = ($start ?? now())->copy()->startOfDay();
        $end = $start->copy()->addDays($days ?? config('arr.calendar_days'));
        $r = $this->collect("calendar:{$start->toDateString()}:{$end->toDateString()}", self::ARR,
            fn ($c) => $c->calendar($start, $end));
        $r['days'] = collect($r['items'])->sortBy('date')
            ->groupBy(fn ($i) => $i['date']->copy()->setTimezone(config('app.timezone'))->toDateString())
            ->all();
        $r['start'] = $start;
        $r['end'] = $end;

        return $r;
    }

    public function history(int $size = 50): array
    {
        $r = $this->collect("history:{$size}", self::ARR, fn ($c) => $c->history($size));
        $r['items'] = collect($r['items'])->sortByDesc('date')->take($size * 2)->values()->all();

        return $r;
    }

    public function library(string $type): array
    {
        return $this->collect('library', [$type], fn ($c) => $c->library());
    }

    public function nowPlaying(): array
    {
        return $this->collect('sessions', self::MEDIA, fn ($c) => $c->sessions(), true);
    }

    public function health(): array
    {
        return $this->collect('health', [...self::ARR, 'prowlarr'], fn ($c) => $c->health());
    }

    /**
     * Status of every enabled instance: up + version, or the error.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function status(): Collection
    {
        return Instance::enabled()->get()->map(function (Instance $inst) {
            $key = "arr:status:{$inst->id}:{$inst->updated_at?->timestamp}";

            return Cache::remember($key, 60, function () use ($inst) {
                try {
                    return ['id' => $inst->id, 'name' => $inst->name, 'type' => $inst->type, 'up' => true,
                        'version' => $this->clients->for($inst)->version(), 'error' => null];
                } catch (Throwable $e) {
                    return ['id' => $inst->id, 'name' => $inst->name, 'type' => $inst->type, 'up' => false,
                        'version' => null, 'error' => $e->getMessage()];
                }
            });
        });
    }

    /** @return array{total: int, errors: list<string>} */
    public function missing(): array
    {
        $r = $this->collect('missing', self::ARR, fn ($c) => [['n' => $c->missingCount()]]);

        return ['total' => (int) collect($r['items'])->sum('n'), 'errors' => $r['errors']];
    }

    /** Drops cached lists so the next page load asks the servers again. */
    public function forget(Instance $inst): void
    {
        $inst->touch();
    }
}
