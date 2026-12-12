<?php

namespace App\Services\Clients;

use App\Models\Instance;

class ClientFactory
{
    public function for(Instance $instance): ArrClient|ProwlarrClient|MediaClient
    {
        return match ($instance->kind()) {
            'indexer' => new ProwlarrClient($instance),
            'media' => new MediaClient($instance),
            default => new ArrClient($instance),
        };
    }
}
