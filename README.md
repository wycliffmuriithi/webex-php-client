# webex-php-client

Laravel 13 "Hello World", deployed to Vercel's free Hobby plan using the
community `vercel-php` runtime (PHP 8.5).

## Deploy
1. Push to GitHub.
2. On vercel.com: **Add New → Project → Import** this repository. Leave all
   settings at their defaults (`vercel.json` pins the preset to Other) and click **Deploy**.

No environment variables are required. You can optionally set `APP_KEY` in the
Vercel project settings to get a stable key; otherwise a key is generated at build.

Routes: `/` (hello page) and `/health` (JSON).

## Local development
```sh
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan serve        # http://localhost:8000
php artisan test
```
