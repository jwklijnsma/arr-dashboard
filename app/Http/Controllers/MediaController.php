<?php

namespace App\Http\Controllers;

use App\Models\Instance;
use App\Services\Clients\ClientException;
use App\Services\Clients\ClientFactory;
use App\Services\Dashboard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(private Dashboard $dash) {}

    public function queue(Request $request): View
    {
        $data = $this->dash->queue($request->boolean('fresh'));
        $view = $request->boolean('partial') ? 'partials.queue-table' : 'pages.queue';

        return view($view, ['queue' => $data]);
    }

    public function removeFromQueue(Request $request, Instance $instance, int $id, ClientFactory $clients): RedirectResponse
    {
        abort_unless(in_array($instance->type, Dashboard::ARR, true), 404);
        try {
            $clients->for($instance)->removeFromQueue($id, $request->boolean('blocklist'));
            $this->dash->forget($instance);
        } catch (ClientException $e) {
            return back()->withErrors(['queue' => $e->getMessage()]);
        }

        return back()->with('ok', __($request->boolean('blocklist') ? 'ui.queue.blocklisted' : 'ui.queue.removed'));
    }

    public function calendar(Request $request): View
    {
        $start = $request->date('start') ?? now();

        return view('pages.calendar', ['calendar' => $this->dash->calendar(Carbon::instance($start))]);
    }

    public function history(): View
    {
        return view('pages.history', ['history' => $this->dash->history()]);
    }

    public function library(Request $request): View
    {
        $types = Instance::enabled()->ofType(Dashboard::ARR)->distinct()->pluck('type')->all();
        $type = in_array($request->query('type'), $types, true) ? $request->query('type') : ($types[0] ?? null);
        $lib = $type ? $this->dash->library($type) : ['items' => [], 'errors' => []];
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter', 'all');
        $items = collect($lib['items'])
            ->when($q !== '', fn ($c) => $c->filter(fn ($i) => str_contains(mb_strtolower($i['title']), mb_strtolower($q))))
            ->when($filter === 'missing', fn ($c) => $c->filter(fn ($i) => $i['monitored'] && $i['have'] < $i['total']))
            ->when($filter === 'unmonitored', fn ($c) => $c->reject(fn ($i) => $i['monitored']))
            ->values();

        return view('pages.library', [
            'types' => $types, 'type' => $type, 'items' => $items, 'errors_lib' => $lib['errors'],
            'q' => $q, 'filter' => $filter, 'total' => count($lib['items']),
            'size' => collect($lib['items'])->sum('size'),
        ]);
    }

    public function search(Request $request, ClientFactory $clients): View
    {
        $indexers = Instance::enabled()->ofType(['prowlarr'])->get();
        $q = trim((string) $request->query('q'));
        $results = [];
        $errors = [];
        if ($q !== '') {
            foreach ($indexers as $inst) {
                try {
                    foreach ($clients->for($inst)->search($q, $request->query('kind', 'search')) as $r) {
                        $results[] = $r + ['instance' => $inst->name, 'instance_id' => $inst->id];
                    }
                } catch (ClientException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        return view('pages.search', ['q' => $q, 'kind' => $request->query('kind', 'search'), 'results' => $results,
            'errors_search' => $errors, 'hasIndexer' => $indexers->isNotEmpty()]);
    }

    public function grab(Request $request, Instance $instance, ClientFactory $clients): RedirectResponse
    {
        abort_unless($instance->type === 'prowlarr', 404);
        $data = $request->validate(['guid' => 'required|string', 'indexer_id' => 'required|integer', 'title' => 'nullable|string']);
        try {
            $clients->for($instance)->grab($data['guid'], (int) $data['indexer_id']);
        } catch (ClientException $e) {
            return back()->withErrors(['grab' => $e->getMessage()]);
        }

        return back()->with('ok', __('ui.search.grabbed', ['title' => $data['title'] ?? '']));
    }

    public function playing(Request $request): View
    {
        $data = $this->dash->nowPlaying();

        return view($request->boolean('partial') ? 'partials.playing' : 'pages.playing', ['playing' => $data]);
    }
}
