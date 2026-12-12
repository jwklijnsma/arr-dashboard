<?php

namespace App\Console\Commands;

use App\Models\Instance;
use Illuminate\Console\Command;

/**
 * Upserts the instances from ARR_DASHBOARD_INSTANCES (JSON list of {name, type, url, api_key,
 * enabled?}) by name and marks them managed. Managed instances that left the list are removed;
 * instances added in the UI are never touched.
 */
class SyncInstances extends Command
{
    protected $signature = 'arr:sync-instances {--json= : JSON instead of ARR_DASHBOARD_INSTANCES}';

    protected $description = 'Sync the instances given by configuration';

    public function handle(): int
    {
        $raw = $this->option('json') ?? config('arr.instances');
        if (blank($raw)) {
            $this->line('No ARR_DASHBOARD_INSTANCES: nothing to sync.');

            return self::SUCCESS;
        }
        $list = json_decode((string) $raw, true);
        if (! is_array($list) || ! array_is_list($list)) {
            $this->error('ARR_DASHBOARD_INSTANCES is not a JSON list.');

            return self::FAILURE;
        }

        $types = array_keys(config('arr.types'));
        $names = [];
        foreach ($list as $i => $row) {
            if (! is_array($row) || ! in_array($row['type'] ?? null, $types, true)
                || blank($row['name'] ?? null) || blank($row['url'] ?? null) || blank($row['api_key'] ?? null)) {
                $this->warn("Entry {$i} skipped: needs name, type (".implode('/', $types).'), url and api_key.');

                continue;
            }
            $inst = Instance::firstOrNew(['name' => $row['name']]);
            $inst->fill([
                'type' => $row['type'],
                'url' => rtrim($row['url'], '/'),
                'api_key' => $row['api_key'],
                'enabled' => (bool) ($row['enabled'] ?? true),
                'managed' => true,
                'sort' => (int) ($row['sort'] ?? $i),
            ]);
            if ($inst->isDirty(['type', 'url', 'enabled', 'sort']) || ! $inst->exists
                || $inst->getOriginal('api_key') !== $row['api_key']) {
                $inst->save();
            }
            $names[] = $row['name'];
        }
        $gone = Instance::where('managed', true)->whereNotIn('name', $names)->delete();
        $this->info(count($names).' instance(s) synced'.($gone ? ", {$gone} removed" : '').'.');

        return self::SUCCESS;
    }
}
