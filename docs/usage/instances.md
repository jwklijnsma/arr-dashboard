# Instances

*Manage instances* lists every server with its status and version (also shown in the top bar and the
sidebar). *Add instance* asks for:

- **Name** — unique, shown everywhere.
- **Type** — Sonarr, Radarr, Lidarr, Readarr, Prowlarr, Emby, Jellyfin or Plex.
- **URL** — as arr-dashboard reaches it, with the port (`http://192.168.1.10:8989`). Include a URL
  base if the app has one (`http://host:8989/sonarr`).
- **API key** — *Settings → General* in the *arr apps; an API key from *Dashboard → API keys* in
  Emby/Jellyfin; the `X-Plex-Token` for Plex.

*Test connection* tries the values in the form without saving. API keys are stored encrypted with
the app key and are never shown again; leave the field empty when editing to keep the stored key.

Instances from [configuration](../getting-started/configuration.md#instances-from-configuration)
carry a *config* badge and can only be viewed and tested.
