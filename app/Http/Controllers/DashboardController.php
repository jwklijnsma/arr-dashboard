<?php

namespace App\Http\Controllers;

use App\Models\Instance;
use App\Services\Dashboard;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Dashboard $dash): View
    {
        $status = $dash->status();
        $queue = $dash->queue();
        $calendar = $dash->calendar(now(), 7);
        $missing = $dash->missing();
        $health = $dash->health();
        $playing = $dash->nowPlaying();

        return view('pages.dashboard', [
            'hasInstances' => Instance::query()->exists(),
            'status' => $status,
            'queue' => $queue,
            'calendar' => $calendar,
            'missing' => $missing,
            'health' => $health,
            'playing' => $playing,
            'errors_all' => array_values(array_unique(array_merge(
                $queue['errors'], $calendar['errors'], $missing['errors'], $health['errors'], $playing['errors'],
            ))),
        ]);
    }
}
