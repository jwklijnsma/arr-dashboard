<?php

namespace App\Models;

use Database\Factories\InstanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One Sonarr/Radarr/Lidarr/Readarr/Prowlarr/Emby/Jellyfin/Plex server.
 *
 * @property string $type
 * @property string $url
 * @property string $api_key
 */
class Instance extends Model
{
    /** @use HasFactory<InstanceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'type', 'url', 'api_key', 'enabled', 'managed', 'sort'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'enabled' => 'boolean',
            'managed' => 'boolean',
        ];
    }

    public function scopeEnabled(Builder $q): Builder
    {
        return $q->where('enabled', true)->orderBy('sort')->orderBy('name');
    }

    /** @param list<string> $types */
    public function scopeOfType(Builder $q, array $types): Builder
    {
        return $q->whereIn('type', $types);
    }

    public function kind(): string
    {
        return config("arr.types.{$this->type}.kind", 'arr');
    }

    public function label(): string
    {
        return config("arr.types.{$this->type}.label", ucfirst($this->type));
    }

    public function baseUrl(): string
    {
        return rtrim($this->url, '/');
    }

    /** Link to the instance's own web UI for an item, best effort. */
    public function webUrl(string $path = ''): string
    {
        return $this->baseUrl().$path;
    }
}
