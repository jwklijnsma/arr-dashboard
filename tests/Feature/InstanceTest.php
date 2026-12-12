<?php

namespace Tests\Feature;

use App\Models\Instance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstanceTest extends TestCase
{
    public function test_create_stores_the_api_key_encrypted(): void
    {
        $this->signIn();
        $this->post('/instances', ['name' => 'Sonarr', 'type' => 'sonarr', 'url' => 'http://sonarr.test:8989/',
            'api_key' => 'plain-key', 'enabled' => '1'])->assertRedirect('/instances');

        $inst = Instance::firstOrFail();
        $this->assertSame('http://sonarr.test:8989', $inst->url);
        $this->assertSame('plain-key', $inst->api_key);
        $this->assertNotSame('plain-key', DB::table('instances')->value('api_key'));
    }

    public function test_update_keeps_the_key_when_left_empty(): void
    {
        $this->signIn();
        $inst = Instance::factory()->create(['api_key' => 'keep-me']);
        $this->put("/instances/{$inst->id}", ['name' => 'Renamed', 'type' => 'sonarr', 'url' => 'http://x.test', 'api_key' => '', 'enabled' => '1'])
            ->assertRedirect('/instances');
        $inst->refresh();
        $this->assertSame('Renamed', $inst->name);
        $this->assertSame('keep-me', $inst->api_key);
    }

    public function test_managed_instances_cannot_be_changed_in_the_ui(): void
    {
        $this->signIn();
        $inst = Instance::factory()->create(['managed' => true]);
        $this->delete("/instances/{$inst->id}")->assertForbidden();
        $this->assertModelExists($inst);
    }

    public function test_connection_test_reports_the_version(): void
    {
        $this->signIn();
        Http::fake(['radarr.test/api/v3/system/status' => Http::response(['version' => '5.9.1'])]);
        $this->from('/instances/create')->post('/instances/test', ['type' => 'radarr', 'url' => 'http://radarr.test', 'api_key' => 'k'])
            ->assertRedirect('/instances/create')->assertSessionHas('ok');
        Http::assertSent(fn ($r) => $r->hasHeader('X-Api-Key', 'k'));
    }

    public function test_connection_test_shows_auth_errors(): void
    {
        $this->signIn();
        Http::fake(['radarr.test/*' => Http::response([], 401)]);
        $this->from('/instances/create')->post('/instances/test', ['type' => 'radarr', 'url' => 'http://radarr.test', 'api_key' => 'bad'])
            ->assertSessionHasErrors('test');
    }

    public function test_sync_command_upserts_and_removes_managed_instances(): void
    {
        $manual = Instance::factory()->create(['name' => 'Manual']);
        $json = json_encode([
            ['name' => 'Sonarr', 'type' => 'sonarr', 'url' => 'http://s.test/', 'api_key' => 'a'],
            ['name' => 'Radarr', 'type' => 'radarr', 'url' => 'http://r.test', 'api_key' => 'b'],
            ['name' => 'Broken', 'type' => 'nope', 'url' => 'http://n.test', 'api_key' => 'c'],
        ]);
        $this->artisan('arr:sync-instances', ['--json' => $json])->assertSuccessful();
        $this->assertSame(['Manual', 'Radarr', 'Sonarr'], Instance::orderBy('name')->pluck('name')->all());
        $this->assertTrue(Instance::where('name', 'Sonarr')->first()->managed);
        $this->assertSame('http://s.test', Instance::where('name', 'Sonarr')->first()->url);

        $this->artisan('arr:sync-instances', ['--json' => json_encode([['name' => 'Sonarr', 'type' => 'sonarr', 'url' => 'http://s.test', 'api_key' => 'z']])])
            ->assertSuccessful();
        $this->assertSame(['Manual', 'Sonarr'], Instance::orderBy('name')->pluck('name')->all());
        $this->assertSame('z', Instance::where('name', 'Sonarr')->first()->api_key);
        $this->assertModelExists($manual);
    }

    public function test_user_command(): void
    {
        $this->artisan('arr:user', ['username' => 'cli', '--password' => 'long-enough-pw'])->assertSuccessful();
        $this->artisan('arr:user', ['username' => 'cli', '--password' => 'short'])->assertFailed();
    }
}
