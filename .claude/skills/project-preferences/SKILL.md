---
name: project-preferences
description: Standing working rules and preferences for this repository (plan-first workflow, stack choices, git habits). Load at the start of every task in this repo, and whenever the user states a preference, rule, or correction that should apply going forward.
---

# Project preferences

Durable rules the user has given. Follow them without being asked again.

## Workflow
- **Plan first.** For any non-trivial change, present a plan and wait for explicit
  approval before implementing. Trivial fixes (typos, one-line obvious changes)
  may go straight ahead.
- Keep plans concise: goal, steps, files touched, risks/open questions.

## Priorities
- This is a quick, temporary project: prefer the simplest working path over
  long-term robustness (e.g. an unmaintained-but-working tool is acceptable).
- A push to GitHub followed by a default Vercel import must yield a working site.

## Stack
- Framework: Laravel, latest supported major release (Laravel no longer ships LTS;
  "latest LTS" means latest major still in bug-fix support). Currently Laravel 13
  (PHP >= 8.3). Re-check on upgrades.
- Hosting: free-tier cloud. Vercel is the first target.

## Git
- Work on the session's assigned `claude/...` branch; never push to `main`
  without permission. No PRs unless asked.
- Use `gh api` for GitHub operations. In cloud sessions the proxy supplies its
  credentials, so it works even when `gh auth status` reports the token invalid.

## Webex integration
- Attendees do not have Webex accounts: they enter name + email in a form and the
  app registers them on the Webex meeting. The app acts for one host Webex account
  (refresh token in the `WEBEX_REFRESH_TOKEN` env var).
- Two auth modes, both kept working: an integration (host signs in once at
  /admin) and a Service App (on when `WEBEX_HOST_EMAIL` is set; every meeting
  call sends `hostEmail`). Don't remove either without asking.
- Free Webex accounts can't use meeting registration; test with the Webex
  Developer Sandbox.
- Registrant and attendance views are admin-only, behind `ADMIN_PASSWORD`.
- Webex env vars set by hand in Vercel are accepted; without them the site must
  still load and say what is missing.
- Limitations (registration must be enabled on the meeting; attendance appears
  ~15 min after a meeting ends) must be stated in the README and in the UI.

## Self-update
When the user gives a new standing instruction, preference, or correction:
1. Add or edit the relevant bullet above (replace outdated rules, don't stack
   contradictions). Create a new section if none fits.
2. If it is specific to a domain covered by another skill (e.g. deployment),
   update that skill instead.
3. Commit the skill change together with the work it relates to, and mention the
   update in one line in your reply.
Do not record one-off, task-specific instructions here.

## Changelog
- 2026-12-02: Added Service App mode alongside the integration.
- 2026-12-01: Added `gh api` rule and Webex integration decisions.
- 2026-12-01: Added priorities (quick temp project; push + import must work).
- 2026-11-30: Created. Plan-first rule, Laravel latest major, Vercel free tier.
