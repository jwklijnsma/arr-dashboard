# arr-dashboard

[![ci](https://github.com/jwklijnsma/arr-dashboard/actions/workflows/ci.yml/badge.svg)](https://github.com/jwklijnsma/arr-dashboard/actions/workflows/ci.yml)
[![docker](https://github.com/jwklijnsma/arr-dashboard/actions/workflows/docker.yml/badge.svg)](https://github.com/jwklijnsma/arr-dashboard/actions/workflows/docker.yml)
[![Docs](https://github.com/jwklijnsma/arr-dashboard/actions/workflows/docs.yml/badge.svg)](https://jwklijnsma.github.io/arr-dashboard/)

**One dashboard for Sonarr, Radarr, Lidarr, Readarr, Prowlarr, Emby, Jellyfin and Plex** — queue,
calendar, history, library, Prowlarr search and now playing across all your servers. Built with
Laravel; one container; in **English, Nederlands, Frysk, Deutsch and Français**.

📖 **Documentation: <https://jwklijnsma.github.io/arr-dashboard/>**

## Quick start

```bash
docker run -d --name arr-dashboard -p 8080:8080 -v arr-dashboard-data:/data \
  ghcr.io/jwklijnsma/arr-dashboard:latest
```

Open <http://localhost:8080>, create the first account, add your instances — or pass them in with
`ARR_DASHBOARD_INSTANCES` ([configuration](https://jwklijnsma.github.io/arr-dashboard/getting-started/configuration/)).
Single sign-on with OpenID Connect (Authentik and others) is built in.

## How it fits together

```mermaid
flowchart LR
  browser([Browser]) --> app
  sso[OpenID Connect provider] -. "single sign-on" .-> app
  subgraph box[arr-dashboard container]
    app[Laravel on FrankenPHP<br>server-rendered pages] --> clients[Unified clients]
    app --> db[(SQLite in /data<br>API keys encrypted)]
  end
  clients --> arr[Sonarr, Radarr,<br>Lidarr, Readarr]
  clients --> prowlarr[Prowlarr<br>indexer search]
  clients --> media[Emby, Jellyfin, Plex<br>now playing]
```

## How it is built

- **Laravel 12** on **FrankenPHP**, **SQLite** in `/data`, API keys encrypted at rest.
- Server-rendered Blade pages in the same look as terp, ansreview and the other tools; light and dark.
- Unified clients for Sonarr/Radarr (v3), Lidarr/Readarr (v1), Prowlarr, Emby/Jellyfin and Plex.
- Tested with PHPUnit against faked servers; image smoke-tested in CI.

## Development

```bash
composer install && php artisan test && vendor/bin/pint --test
```

## Credits

A Laravel rewrite of the ideas of [Kha-kis/arr-dashboard](https://github.com/Kha-kis/arr-dashboard)
(MIT, see `LICENSE.upstream`). This version covers the core; TRaSH Guides sync, Seerr,
notifications and cleanup automation are not in it yet.

MIT licensed.
