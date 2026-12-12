# Releases and updates

- Every push to `main` builds `ghcr.io/jwklijnsma/arr-dashboard:latest` (after the smoke test).
- Merging your own PR starts a release (patch; label `release:minor` / `release:major` for more).
  Bot updates go out with the Monday release. Releases push `:X.Y.Z` and `:X.Y` too.
- Renovate keeps Composer packages, Actions and the docs tooling up to date; patch and minor updates
  merge themselves when every check passes.
- A host running the image with Podman `AutoUpdate=registry` picks up a new `:latest` on its next
  `podman auto-update`.
