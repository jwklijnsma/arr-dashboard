# Single sign-on

arr-dashboard logs in with OpenID Connect (authorization code + PKCE), for example with Authentik.

| Variable | Example |
|---|---|
| `ARR_DASHBOARD_OIDC_ISSUER` | `https://auth.example.com/application/o/arr-dashboard/` |
| `ARR_DASHBOARD_OIDC_CLIENT_ID` | `arr-dashboard` |
| `ARR_DASHBOARD_OIDC_CLIENT_SECRET` | the client secret |
| `ARR_DASHBOARD_PUBLIC_URL` | `https://arr.example.com` |
| `ARR_DASHBOARD_OIDC_ALLOWED_GROUPS` | `admins` (comma separated; empty: everyone the provider lets in) |

Redirect URI in the provider: `<ARR_DASHBOARD_PUBLIC_URL>/auth/callback`. Scopes asked:
`openid profile email groups` (`ARR_DASHBOARD_OIDC_SCOPES`).

With single sign-on set, the setup page is skipped: the first person who logs in through the
provider gets in. Set `ARR_DASHBOARD_LOCAL_LOGIN=false` to hide the password form.
