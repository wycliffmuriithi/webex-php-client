---
name: laravel-vercel-deploy
description: How this Laravel app is built and deployed to Vercel (free Hobby tier) via the vercel-php community runtime. Load for any task about deployment, vercel.json, the api/ entrypoint, environment variables, build failures, or adding another free hosting target.
---

# Laravel on Vercel

## Acceptance criterion (user requirement)
A commit + push must be all it takes: importing the GitHub repo into Vercel
(default settings, no manual env vars) must produce a working site. Anything
that would need a manual step must be designed away or flagged in the plan
before implementation.

## Current setup (Laravel 13.44, vercel-php@0.9.0 = PHP 8.5)
- `vercel.json`: `"framework": null`, empty install/build commands,
  `"outputDirectory": "public"`; one function `api/index.php` on
  `vercel-php@0.9.0`; routes send `favicon.ico`/`robots.txt` to the static
  output (`/$1`), everything else to `/api/index.php`. Never use
  `{"handle":"filesystem"}`: it would serve `public/index.php` as raw source.
- No `package.json`/`vite.config.js` (removed): their presence makes Vercel
  auto-detect the Vite preset. Re-adding a frontend build needs a matching
  `buildCommand` and an output dir under `public/`.
- `api/index.php`: sets serverless defaults via putenv/$_ENV/$_SERVER **only if
  not already set** (so Vercel dashboard env vars win), then requires
  `public/index.php`. Defaults: production, debug off, `LOG_CHANNEL=stderr`,
  `SESSION_DRIVER=cookie`, `QUEUE_CONNECTION=sync`,
  sqlite `:memory:`, `CACHE_STORE=file` with `CACHE_FILE_PATH=/tmp/cache`
  (config/cache.php reads it; holds the Webex access token and rate limits per
  instance), and all `APP_*_CACHE` + `VIEW_COMPILED_PATH` under `/tmp`.
  Add new defaults here when a feature needs a writable path or a service.
- `bootstrap/app.php` trusts all proxies (`trustProxies(at: '*')`): Vercel
  terminates HTTPS, and without it `route()` builds `http://` URLs, which breaks
  the Webex OAuth redirect URI.
- Manual env vars (accepted by the user for Webex; the site must still load
  without them): `ADMIN_PASSWORD`, `WEBEX_CLIENT_ID`, `WEBEX_CLIENT_SECRET`,
  `WEBEX_REFRESH_TOKEN`, and optional `WEBEX_HOST_EMAIL` (Service App mode).
  Changing one needs a redeploy. A refresh token Webex rotates is cached in
  `/tmp` per instance and shown on /admin for the user to copy into Vercel. The Webex redirect URI
  is the production domain's `/admin/webex/callback`; preview URLs can't sign in.
- `APP_KEY`: composer script `vercel` (the only script vercel-php documents as
  running at build) writes `.env` with a fresh key. If `.env` is absent at
  runtime, `api/index.php` generates a per-instance key so the app still boots.
- `.vercelignore` excludes vendor, node_modules, logs, .env, sqlite files.
- Pages must not use `@vite` (no npm build on deploy).
- Laravel `/api/*` routes clash with Vercel's `api/` folder; avoid that prefix.

## Verify before pushing
1. `php artisan test`
2. Read-only simulation: copy tracked files + vendor to a scratch dir, run
   `composer run vercel`, then
   `unshare -m sh -c "mount --bind D D && mount -o remount,bind,ro D && cd D && php -S 127.0.0.1:8099 api/index.php"`
   and curl `/`, `/health` and `/admin/login` (expect 200; `/` says "not
   connected to Webex yet"). Repeat with `.env` deleted.
vercel.com and developer.webex.com are blocked from cloud sessions, and a global `npm i -g vercel` (for
`vercel build`) was refused by the session's permission policy, so the real
deploy is only seen by the user.

## Runtime choice
`vercel-php` was archived 2026-10-29 (no fixes). User chose it anyway (quick temp
project, 2026-12-01). Last versions: 0.9.0 = PHP 8.5, 0.8.0 = 8.4, 0.7.4 = 8.3.
If it breaks, the fallback is Vercel's container runtime (Docker + FrankenPHP);
check that it's available on the Hobby plan first.

## Known pitfalls
- `STATIC_BUILD_NO_OUT_DIR ... "dist"` (hit 2026-12-01): Vercel auto-detected
  Vite from the skeleton's package.json. Fixed by `framework: null` +
  `outputDirectory: public` + removing the Vite files.
- Every deployment gets its own unique URL (`<project>-<hash>-<team>.vercel.app`);
  only the production domain under Settings → Domains stays the same. Point users
  and the Webex redirect URI at that domain, never a deployment URL (hit
  2026-12-01: the user saw the "changing URL" as the production URL).
- After bumping the runtime or packages, set `VERCEL_FORCE_NO_BUILD_CACHE=1` if
  the build uses stale vendor files.
- Composer on cloud sessions falls back to git clones (slow, ~10+ min for a fresh
  install); run it in the background.

## Self-update
After every deploy-related task, update this file with: what changed, exact
versions in use, commands that worked, and any new pitfall hit (with the fix).
Remove guidance proven wrong. Keep it short and current, not a history log.
