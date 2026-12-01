---
name: laravel-vercel-deploy
description: How this Laravel app is built and deployed to Vercel (free Hobby tier) via the vercel-php community runtime. Load for any task about deployment, vercel.json, the api/ entrypoint, environment variables, build failures, or adding another free hosting target.
---

# Laravel on Vercel

Status: **DRAFT — setup not yet implemented.** Replace this section with what
actually worked once the first deploy succeeds.

## Acceptance criterion (user requirement)
A commit + push must be all it takes: importing the GitHub repo into Vercel
(defaults, no dashboard tweaks, no manual env vars) must produce a working site.
Anything that would need a manual step must be designed away or flagged in the
plan before implementation.

## Runtime choice: `vercel-php@0.9.0` (decided 2026-12-01)
User chose the archived runtime because this is a quick temp project. Revisit
the container runtime only if vercel-php stops working.
- `vercel-php` was ARCHIVED on 2026-10-29 (read-only, no fixes). Its README says
  new projects should use Vercel's container runtime instead. Last versions:
  0.9.0 = PHP 8.5, 0.8.0 = PHP 8.4, 0.7.4 = PHP 8.3. Build-time hook: composer
  script named `vercel` (only that script name is documented to run).
- Vercel container runtime (Docker + FrankenPHP) is Vercel's recommended path;
  Hobby-plan availability not yet verified (vercel.com is blocked from cloud
  sessions unless allowed in the environment's network settings).

## Intended setup
- Entrypoint: `api/index.php` requires `public/index.php`; all routes rewrite to it.
- Static assets served from `public/` via `vercel.json` routes/rewrites.
- Serverless filesystem is read-only except `/tmp`: point view/cache/session/log
  paths at `/tmp`, use `LOG_CHANNEL=stderr`, `SESSION_DRIVER=cookie`,
  `CACHE_STORE=array`; no SQLite file DB on Vercel.
- Secrets (`APP_KEY` etc.) live in Vercel project env vars, never in git. To meet
  the zero-config criterion, generate `APP_KEY` at build time if it is not set
  (new key per deploy is fine while the app has no sessions/encrypted data).
- Hello page must not use `@vite` (no npm build step on deploy).
- Laravel `/api/*` routes clash with Vercel's `api/` folder; avoid or prefix.

## Known pitfalls
- After bumping the runtime or packages, set `VERCEL_FORCE_NO_BUILD_CACHE=1` if
  the build uses stale vendor files.

## Self-update
After every deploy-related task, update this file with: what changed, exact
versions in use, commands that worked, and any new pitfall hit (with the fix).
Remove guidance proven wrong. Keep it short and current, not a history log.
