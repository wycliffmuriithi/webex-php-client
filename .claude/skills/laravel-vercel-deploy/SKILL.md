---
name: laravel-vercel-deploy
description: How this Laravel app is built and deployed to Vercel (free Hobby tier) via the vercel-php community runtime. Load for any task about deployment, vercel.json, the api/ entrypoint, environment variables, build failures, or adding another free hosting target.
---

# Laravel on Vercel

Status: **DRAFT — setup not yet implemented.** Replace this section with what
actually worked once the first deploy succeeds.

## Intended setup
- Runtime: `vercel-php` community runtime (pin an exact version in `vercel.json`;
  match its PHP version to `composer.json`'s `php` constraint).
- Entrypoint: `api/index.php` requires `public/index.php`; all routes rewrite to it.
- Static assets served from `public/` via `vercel.json` routes/rewrites.
- Serverless filesystem is read-only except `/tmp`: point view/cache/session/log
  paths at `/tmp`, use `LOG_CHANNEL=stderr`, `SESSION_DRIVER=cookie`,
  `CACHE_STORE=array`; no SQLite file DB on Vercel.
- Secrets (`APP_KEY` etc.) live in Vercel project env vars, never in git.
- Laravel `/api/*` routes clash with Vercel's `api/` folder; avoid or prefix.

## Known pitfalls
- After bumping the runtime or packages, set `VERCEL_FORCE_NO_BUILD_CACHE=1` if
  the build uses stale vendor files.

## Self-update
After every deploy-related task, update this file with: what changed, exact
versions in use, commands that worked, and any new pitfall hit (with the fix).
Remove guidance proven wrong. Keep it short and current, not a history log.
