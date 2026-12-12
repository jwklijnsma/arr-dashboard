# How it works

```
browser ─► Laravel (Blade pages, sessions, auth)
              │  App\Services\Dashboard: asks every enabled instance, merges, caches 20 s
              ▼
   ArrClient (Sonarr/Radarr v3, Lidarr/Readarr v1) · ProwlarrClient · MediaClient (Emby/Jellyfin/Plex)
              ▼
   your servers (X-Api-Key / X-Emby-Token / X-Plex-Token)
```

- **Laravel 12** on **FrankenPHP**, one container; **SQLite** in `/data`.
- Server-rendered Blade pages with one stylesheet (light and dark) and a few lines of JavaScript
  for auto-refresh and confirmations; no build step.
- Every list is normalised to the same fields whatever the app, so the views don't care whether an
  item came from Sonarr or Readarr.
