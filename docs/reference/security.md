# Security

- API keys are encrypted at rest (AES-256-CBC with the app key) and never sent to the browser.
- Passwords are hashed with bcrypt; logins are rate limited (10 per minute).
- Every form has CSRF protection; sessions are in the database and regenerated on login.
- Single sign-on uses the authorization code flow with PKCE and a state check, and can be limited to
  groups.
- The container runs as an unprivileged user (uid 1000).
- arr-dashboard only reads from your servers, except for *Remove/Blocklist* in the queue and *Grab*
  in search.

Put it behind HTTPS (a reverse proxy such as Traefik); it trusts `X-Forwarded-*` headers.
