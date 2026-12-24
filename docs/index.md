# arr-dashboard

**One dashboard for Sonarr, Radarr, Lidarr, Readarr, Prowlarr, Emby, Jellyfin and Plex.**
Built with Laravel, one container, SQLite, in English, Nederlands, Frysk, Deutsch and Français.

| Page | What it shows |
|---|---|
| Overview | Queue, this week's releases, missing items, streams, servers up, health warnings |
| Queue | Everything the *arr apps download, refreshing by itself; remove or blocklist |
| Calendar | Episodes, movies, albums and books coming up, per day |
| History | Latest grabs, imports and failures |
| Library | Series, movies, artists and authors with files, size and monitoring |
| Search | Every Prowlarr indexer at once; send a release to the download client |
| Now playing | Who watches what on Emby, Jellyfin and Plex |

It is a rewrite in Laravel of the ideas of [Kha-kis/arr-dashboard](https://github.com/Kha-kis/arr-dashboard)
(Next.js + Fastify, MIT). This first version covers the core: instances, the unified views, Prowlarr
search, now playing, local accounts and single sign-on. TRaSH Guides sync, Seerr, notifications and
cleanup automation are not in it (yet).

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

## Quick start

```bash
docker run -d --name arr-dashboard -p 8080:8080 -v arr-dashboard-data:/data \
  ghcr.io/jwklijnsma/arr-dashboard:latest
```

Open <http://localhost:8080>, create the first account, add your instances.
