# Configuration

All settings are environment variables.

| Variable | Default | What |
|---|---|---|
| `APP_URL` | `http://localhost` | The address users open |
| `APP_TIMEZONE` | `UTC` | Time zone for the calendar |
| `APP_LOCALE` | `en` | Language when the browser asks for none of the five |
| `APP_KEY` | from `/data/app.key` | Encryption key (`base64:...`) |
| `ARR_DASHBOARD_INSTANCES` | – | Instances from configuration (below) |
| `ARR_DASHBOARD_REFRESH` | `15` | Seconds between queue / now playing refreshes |
| `ARR_DASHBOARD_CACHE_SECONDS` | `20` | How long a fetched list is reused |
| `ARR_DASHBOARD_TIMEOUT` | `10` | Seconds before a server counts as down |
| `ARR_DASHBOARD_CALENDAR_DAYS` | `14` | Days on one calendar page |
| `ARR_DASHBOARD_LOCAL_LOGIN` | `true` | Username/password login next to single sign-on |
| `ARR_DASHBOARD_OIDC_*` | – | [Single sign-on](sso.md) |

## Instances from configuration

A JSON list, synced on every start (`php artisan arr:sync-instances`): entries are matched by name,
created or updated, and marked *config* in the UI, where they can't be changed. Entries that leave
the list are removed. Instances added in the UI are never touched.

```bash
ARR_DASHBOARD_INSTANCES='[
  {"name": "Sonarr",   "type": "sonarr",   "url": "http://192.168.1.10:8989", "api_key": "..."},
  {"name": "Radarr",   "type": "radarr",   "url": "http://192.168.1.11:7878", "api_key": "..."},
  {"name": "Prowlarr", "type": "prowlarr", "url": "http://192.168.1.12:9696", "api_key": "..."},
  {"name": "Emby",     "type": "emby",     "url": "http://192.168.1.13:8096", "api_key": "..."}
]'
```

Types: `sonarr`, `radarr`, `lidarr`, `readarr`, `prowlarr`, `emby`, `jellyfin`, `plex`.
Optional per entry: `enabled` (default true) and `sort`.
