<?php

return [
    // Set at image build time (APP_VERSION), shown in the top bar.
    'version' => env('APP_VERSION', 'dev'),

    // Languages offered in the top bar (code => name in that language).
    'languages' => [
        'en' => 'English',
        'nl' => 'Nederlands',
        'fy' => 'Frysk',
        'de' => 'Deutsch',
        'fr' => 'Français',
    ],

    // Instance types: label, API base path and whether it is an *arr or a media server.
    'types' => [
        'sonarr' => ['label' => 'Sonarr', 'api' => '/api/v3', 'kind' => 'arr', 'port' => 8989],
        'radarr' => ['label' => 'Radarr', 'api' => '/api/v3', 'kind' => 'arr', 'port' => 7878],
        'lidarr' => ['label' => 'Lidarr', 'api' => '/api/v1', 'kind' => 'arr', 'port' => 8686],
        'readarr' => ['label' => 'Readarr', 'api' => '/api/v1', 'kind' => 'arr', 'port' => 8787],
        'prowlarr' => ['label' => 'Prowlarr', 'api' => '/api/v1', 'kind' => 'indexer', 'port' => 9696],
        'emby' => ['label' => 'Emby', 'api' => '', 'kind' => 'media', 'port' => 8096],
        'jellyfin' => ['label' => 'Jellyfin', 'api' => '', 'kind' => 'media', 'port' => 8096],
        'plex' => ['label' => 'Plex', 'api' => '', 'kind' => 'media', 'port' => 32400],
    ],

    // Seconds a fetched list stays cached; the UI refreshes the queue every `refresh` seconds.
    'cache_seconds' => (int) env('ARR_DASHBOARD_CACHE_SECONDS', 20),
    'refresh' => (int) env('ARR_DASHBOARD_REFRESH', 15),
    'timeout' => (int) env('ARR_DASHBOARD_TIMEOUT', 10),
    'calendar_days' => (int) env('ARR_DASHBOARD_CALENDAR_DAYS', 14),

    // Instances from configuration (JSON list), upserted by name on start (arr:sync-instances).
    'instances' => env('ARR_DASHBOARD_INSTANCES'),

    'oidc' => [
        'issuer' => env('ARR_DASHBOARD_OIDC_ISSUER'),
        'client_id' => env('ARR_DASHBOARD_OIDC_CLIENT_ID'),
        'client_secret' => env('ARR_DASHBOARD_OIDC_CLIENT_SECRET'),
        'public_url' => env('ARR_DASHBOARD_PUBLIC_URL'),
        // Comma separated; empty means every user the provider lets through.
        'allowed_groups' => env('ARR_DASHBOARD_OIDC_ALLOWED_GROUPS', ''),
        'scopes' => env('ARR_DASHBOARD_OIDC_SCOPES', 'openid profile email groups'),
    ],

    // Username/password login next to single sign-on.
    'local_login' => filter_var(env('ARR_DASHBOARD_LOCAL_LOGIN', true), FILTER_VALIDATE_BOOL),
];
