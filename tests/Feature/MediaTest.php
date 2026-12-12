<?php

namespace Tests\Feature;

use App\Models\Instance;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MediaTest extends TestCase
{
    private Instance $sonarr;

    private Instance $radarr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn();
        $this->sonarr = Instance::factory()->type('sonarr', 'http://sonarr.test:8989')->create();
        $this->radarr = Instance::factory()->type('radarr', 'http://radarr.test:7878')->create();
    }

    private function fakeArr(array $extra = []): void
    {
        Http::fake($extra + [
            '*/api/v3/system/status' => Http::response(['version' => '4.0.10']),
            'sonarr.test:8989/api/v3/queue*' => Http::response(['records' => [[
                'id' => 11, 'series' => ['title' => 'Severance'], 'episode' => ['seasonNumber' => 2, 'episodeNumber' => 3, 'title' => 'Who Is Alive?'],
                'title' => 'Severance.S02E03.1080p', 'status' => 'downloading', 'trackedDownloadState' => 'downloading',
                'size' => 1000, 'sizeleft' => 250, 'timeleft' => '00:12:00', 'protocol' => 'usenet', 'downloadClient' => 'NZBGet',
                'quality' => ['quality' => ['name' => 'WEBDL-1080p']],
            ]]]),
            'radarr.test:7878/api/v3/queue*' => Http::response(['records' => [[
                'id' => 22, 'movie' => ['title' => 'Dune: Part Two', 'year' => 2024], 'title' => 'Dune.Part.Two.2160p',
                'status' => 'queued', 'size' => 5000, 'sizeleft' => 5000, 'trackedDownloadStatus' => 'warning',
                'statusMessages' => [['messages' => ['No files found are eligible for import']]],
            ]]]),
            '*/api/v3/calendar*' => fn (Request $r) => Http::response(str_contains($r->url(), 'sonarr')
                ? [['series' => ['title' => 'Severance'], 'seasonNumber' => 2, 'episodeNumber' => 4, 'title' => 'Woe\'s Hollow', 'airDateUtc' => now()->addDay()->setTime(12, 0)->toIso8601ZuluString(), 'hasFile' => false]]
                : [['title' => 'Mickey 17', 'year' => 2025, 'digitalRelease' => now()->addDays(2)->toIso8601ZuluString(), 'hasFile' => true]]),
            '*/api/v3/history*' => Http::response(['records' => [[
                'eventType' => 'downloadFolderImported', 'date' => now()->subHour()->toIso8601ZuluString(),
                'sourceTitle' => 'Some.Release.1080p', 'quality' => ['quality' => ['name' => 'Bluray-1080p']], 'movie' => ['title' => 'Arrival', 'year' => 2016],
            ]]]),
            '*/api/v3/wanted/missing*' => Http::response(['totalRecords' => 7]),
            '*/api/v3/health' => Http::response([['type' => 'warning', 'message' => 'Indexer unavailable', 'source' => 'IndexerCheck']]),
            'sonarr.test:8989/api/v3/series' => Http::response([
                ['title' => 'The Expanse', 'year' => 2015, 'monitored' => true, 'status' => 'ended',
                    'statistics' => ['episodeFileCount' => 60, 'episodeCount' => 62, 'sizeOnDisk' => 3 * 1024 ** 4]],
                ['title' => 'Andor', 'year' => 2022, 'monitored' => false, 'statistics' => ['episodeFileCount' => 24, 'episodeCount' => 24, 'sizeOnDisk' => 1]],
            ]),
        ]);
    }

    public function test_queue_merges_instances_with_progress(): void
    {
        $this->fakeArr();
        $this->get('/queue')->assertOk()
            ->assertSeeInOrder(['Severance', 'S02E03', '75%', 'Dune: Part Two', 'No files found are eligible'])
            ->assertSee('NZBGet');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'includeSeries=true') && $r->hasHeader('X-Api-Key', 'secret-key'));
        $this->get('/queue?partial=1')->assertOk()->assertDontSee('<html', false)->assertSee('Severance');
    }

    public function test_queue_remove_with_blocklist(): void
    {
        $this->fakeArr(['sonarr.test:8989/api/v3/queue/11*' => Http::response(null, 200)]);
        $this->from('/queue')->delete("/queue/{$this->sonarr->id}/11", ['blocklist' => '1'])
            ->assertRedirect('/queue')->assertSessionHas('ok');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE'
            && str_contains($r->url(), '/api/v3/queue/11?removeFromClient=true&blocklist=true'));
    }

    public function test_a_server_that_is_down_does_not_break_the_page(): void
    {
        $this->fakeArr(['radarr.test:7878/*' => Http::failedConnection()]);
        $this->get('/queue')->assertOk()->assertSee('Severance')->assertSee(__('ui.err.unreachable', ['name' => 'Radarr']));
    }

    public function test_calendar_groups_by_day(): void
    {
        $this->fakeArr();
        $this->get('/calendar')->assertOk()->assertSeeInOrder(['Severance', 'S02E04', 'Mickey 17'])->assertSee(__('ui.cal.downloaded'));
    }

    public function test_history(): void
    {
        $this->fakeArr();
        $this->get('/history')->assertOk()->assertSee('Arrival')->assertSee(__('ui.event.downloadFolderImported'));
    }

    public function test_library_filters(): void
    {
        $this->fakeArr();
        $this->get('/library?type=sonarr')->assertOk()->assertSee('The Expanse')->assertSee('Andor')->assertSee('3.0 TB');
        $this->get('/library?type=sonarr&filter=missing')->assertOk()->assertSee('The Expanse')->assertDontSee('Andor');
        $this->get('/library?type=sonarr&q=and')->assertOk()->assertSee('Andor')->assertDontSee('The Expanse');
    }

    public function test_dashboard_shows_totals_and_health(): void
    {
        $this->fakeArr();
        $this->get('/')->assertOk()->assertSee('Indexer unavailable')->assertSee('Severance')->assertSee('Mickey 17');
    }

    public function test_prowlarr_search_and_grab(): void
    {
        $p = Instance::factory()->type('prowlarr', 'http://prowlarr.test:9696')->create();
        Http::fake([
            '*/system/status' => Http::response(['version' => '1.20']),
            'prowlarr.test:9696/api/v1/search?*' => Http::response([
                ['guid' => 'g1', 'indexerId' => 3, 'indexer' => 'NZBgeek', 'title' => 'Arrival.2016.1080p', 'size' => 8 * 1024 ** 3,
                    'publishDate' => now()->subDays(3)->toIso8601ZuluString(), 'protocol' => 'usenet', 'categories' => [['name' => 'Movies/HD']]],
            ]),
            'prowlarr.test:9696/api/v1/search' => Http::response(['title' => 'ok']),
        ]);
        $this->get('/search?q=arrival&kind=movie')->assertOk()->assertSee('Arrival.2016.1080p')->assertSee('8.0 GB');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'query=arrival') && str_contains($r->url(), 'type=movie'));

        $this->from('/search?q=arrival')->post("/search/{$p->id}/grab", ['guid' => 'g1', 'indexer_id' => 3, 'title' => 'Arrival'])
            ->assertRedirect('/search?q=arrival')->assertSessionHas('ok');
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['guid'] === 'g1' && $r['indexerId'] === 3);
    }

    public function test_grab_only_on_prowlarr(): void
    {
        $this->post("/search/{$this->sonarr->id}/grab", ['guid' => 'g', 'indexer_id' => 1])->assertNotFound();
    }

    public function test_now_playing_from_emby_and_plex(): void
    {
        Instance::factory()->type('emby', 'http://emby.test:8096')->create();
        Instance::factory()->type('plex', 'http://plex.test:32400')->create(['api_key' => 'plex-token']);
        Http::fake([
            '*/api/v3/system/status' => Http::response(['version' => '4']),
            'emby.test:8096/System/Info' => Http::response(['Version' => '4.9']),
            'plex.test:32400/identity' => Http::response(['MediaContainer' => ['version' => '1.41']]),
            'emby.test:8096/Sessions' => Http::response([
                ['UserName' => 'admin', 'Client' => 'Emby Web', 'DeviceName' => 'Firefox',
                    'NowPlayingItem' => ['Type' => 'Episode', 'Name' => 'Pilot', 'SeriesName' => 'Lost', 'ParentIndexNumber' => 1, 'IndexNumber' => 1, 'RunTimeTicks' => 1000],
                    'PlayState' => ['PositionTicks' => 500, 'IsPaused' => false, 'PlayMethod' => 'DirectPlay']],
                ['UserName' => 'idle'],
            ]),
            'plex.test:32400/status/sessions' => Http::response(['MediaContainer' => ['Metadata' => [
                ['type' => 'movie', 'title' => 'Heat', 'year' => 1995, 'duration' => 100, 'viewOffset' => 25,
                    'User' => ['title' => 'nastaran'], 'Player' => ['state' => 'paused', 'product' => 'Plex Web', 'title' => 'Chrome']],
            ]]]),
        ]);
        $this->get('/playing')->assertOk()->assertSee('Lost')->assertSee('S01E01')->assertSee('Heat')->assertSee(__('ui.playing.paused'))->assertDontSee('idle');
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-Plex-Token', 'plex-token'));
    }

    public function test_pages_need_a_login(): void
    {
        auth()->logout();
        foreach (['/', '/queue', '/calendar', '/history', '/library', '/search', '/playing', '/instances'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}
