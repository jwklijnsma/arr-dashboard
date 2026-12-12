# Install

## Docker / Podman

```bash
docker run -d --name arr-dashboard -p 8080:8080 \
  -e APP_URL=http://localhost:8080 -e APP_TIMEZONE=Europe/Amsterdam \
  -v arr-dashboard-data:/data ghcr.io/jwklijnsma/arr-dashboard:latest
```

Or `docker compose up -d` with the `docker-compose.yml` in the repository.

`/data` holds everything that must survive an update:

| File | What |
|---|---|
| `/data/database.sqlite` | users, instances (API keys encrypted), sessions, cache |
| `/data/app.key` | the app key, made on the first start; it decrypts the stored API keys |

!!! warning "Keep `app.key`"
    Without it the stored API keys can't be read. Back up `/data` as a whole, or set `APP_KEY`
    yourself (`base64:` + 32 random bytes) and keep it in your secrets.

The container runs as uid 1000 and listens on port 8080. Health check: `GET /up`.

## Podman Quadlet (systemd)

```ini
# /etc/containers/systemd/arr-dashboard.container
[Container]
ContainerName=arr-dashboard
Image=ghcr.io/jwklijnsma/arr-dashboard:latest
AutoUpdate=registry
PublishPort=8080:8080
Volume=arr-dashboard-data:/data:U
EnvironmentFile=/etc/arr-dashboard/arr-dashboard.env

[Install]
WantedBy=multi-user.target
```

`systemctl daemon-reload && systemctl start arr-dashboard`; `podman auto-update` then follows new images.

## First start

With no users and no single sign-on, every page goes to **/setup**: make the first account there.
From the command line: `docker exec -it arr-dashboard php artisan arr:user admin`.
