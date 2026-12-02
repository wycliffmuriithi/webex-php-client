# webex-php-client

Laravel 13 app that lets people register for Webex meetings with just their
name and email, with no Webex account needed. Admins can see registrants and
compare them with who actually attended. Deployed to Vercel's free Hobby plan
using the community `vercel-php` runtime (PHP 8.5).

The app talks to Webex as **one host account**: everything it lists or
registers belongs to that host's meetings.

## Pages
| Route | Who | What |
| --- | --- | --- |
| `/` | anyone | Upcoming meetings (next 60 days) |
| `/meetings/{id}` | anyone | Meeting details and a name and email registration form |
| `/admin` | admin | Webex setup status, meetings from the last 30 days to 60 days ahead |
| `/admin/meetings/{id}/registrants` | admin | Who registered, and their approval status |
| `/admin/meetings/{id}/attendance` | admin | Registrants compared with who joined |
| `/health` | anyone | JSON health check |

## Deploy
1. Push to GitHub.
2. On vercel.com: **Add New → Project → Import** this repository. Leave all
   settings at their defaults (`vercel.json` pins the preset to Other) and click **Deploy**.

The site deploys and loads with no environment variables. Until Webex is set up
it says "not connected to Webex yet".

## Webex setup (one time)
Set these in Vercel under **Project → Settings → Environment Variables**, and
redeploy after each change:

| Variable | Value |
| --- | --- |
| `ADMIN_PASSWORD` | Any password; it protects `/admin`. |
| `WEBEX_CLIENT_ID`, `WEBEX_CLIENT_SECRET` | From your Webex integration (step 1). |
| `WEBEX_REFRESH_TOKEN` | Shown after the host signs in (step 3). |
| `WEBEX_HOST_EMAIL` | Leave empty. Only for the Service App setup below. |

1. **Create an integration** at developer.webex.com → My Webex Apps → Create an
   Integration, with:
   - Redirect URI: `https://<your-production-domain>/admin/webex/callback`
     (the admin page shows the exact URL).
   - Scopes: `meeting:schedules_read`, `meeting:schedules_write`,
     `meeting:participants_read`.
2. Set `ADMIN_PASSWORD`, `WEBEX_CLIENT_ID` and `WEBEX_CLIENT_SECRET`, then redeploy.
3. Open `/admin`, log in, click **Sign in with the host's Webex account** and
   sign in as the meeting host. Copy the refresh token it shows into
   `WEBEX_REFRESH_TOKEN` and redeploy.

## Alternative: Webex Service App
Instead of the host signing in, an organisation admin can authorize a Service App.
The connection then belongs to the organisation, not one person's login. The host
still needs a licence that allows registration.

1. On developer.webex.com, create a **Service App** with the meeting scopes for
   reading and scheduling meetings, registrants and participants (the admin-level
   meeting scopes, which act for a host given by email).
2. A Full Admin authorizes it in Control Hub: **Management → Apps → Service Apps**.
   The Developer Sandbox's admin login works for this; free accounts have no Control Hub.
3. On the Service App's page on the developer portal, open **Org Authorizations**,
   enter the client secret and generate tokens.
4. In Vercel set `WEBEX_CLIENT_ID` and `WEBEX_CLIENT_SECRET` (the Service App's),
   `WEBEX_REFRESH_TOKEN` (from Org Authorizations) and `WEBEX_HOST_EMAIL` (a
   licensed host in that organisation), then redeploy.

Setting `WEBEX_HOST_EMAIL` switches the app to Service App mode: every meeting
call sends `hostEmail`, and the "Sign in with the host's Webex account" button
is turned off. Leave it empty to keep using an integration.

Not yet confirmed against a live organisation: the exact Service App scope names,
and whether registrant calls work through a Service App.

## Limitations
- **The host needs a paid Webex licence (or the free Webex Developer Sandbox).**
  Free accounts can't use meeting registration; Webex answers "Registration is
  not allowed for a free account user."
- **Registration must be enabled on the meeting in Webex.** Meetings without it
  are listed as "Registration not enabled" and have no form. Webex may also
  require extra fields or host approval. Its error messages are shown as-is,
  and pending registrations are reported as waiting for approval.
- **Attendance appears about 15 minutes after a session ends**, and only for
  ended sessions. Registrants and participants are matched by email, ignoring
  case, so someone who joins with a different email counts as absent.
- **The refresh token expires after about 90 days.** The site then says to
  reconnect. Repeat step 3 (or generate new tokens under Org Authorizations).
- **If Webex issues a replacement refresh token**, the app keeps using it on
  that instance and shows it on `/admin`. There's no database, so copy it into
  `WEBEX_REFRESH_TOKEN` and redeploy.
- **Webex sign-in only works on the domain registered as the redirect URI**, so
  Vercel preview deployments can't complete step 3. Everything else works on them.
- The access token and rate limits are cached per serverless instance in `/tmp`.
  Rate limiting is per instance, not global.

## Local development
```sh
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan serve        # http://localhost:8000
php artisan test
```
For local Webex sign-in, also add `http://localhost:8000/admin/webex/callback`
as a redirect URI on the integration.
