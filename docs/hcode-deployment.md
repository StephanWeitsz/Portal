# Deploying Portal on hcode

Choose Dockerfile deployment, repository root as build context, `Dockerfile` as the file, and container HTTP port **80**. The image builds PHP dependencies and Vite assets, then serves Laravel through Apache from `public/`.

Set runtime environment variables in hcode (the local `.env` is excluded):

- `APP_KEY`: generate once with `php artisan key:generate --show` and keep it stable.
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`.
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` for your database.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- Your mail and other integration settings.

After deployment, run `php artisan migrate --force` through the platform console/release command. Database migrations are deliberately not run during image build or web startup. Run `php artisan storage:link` if public uploads are used. Mount persistent storage at `/var/www/html/storage` and ensure it is writable by `www-data`; do not mount over the application root. Use an external persistent database. The image does not configure SQLite persistence.

If background jobs are used, run a separate worker from the same image with `php artisan queue:work --tries=3`. Configure the scheduler separately with `php artisan schedule:run` once per minute if scheduled tasks are needed.

Local verification:

```sh
docker build -t portal .
docker run --rm -p 8080:80 --env-file .env.production portal
```

Use production environment settings in `.env.production`; never commit this file. Asset compilation downloads fonts from Bunny, so build networking must allow that service as well as npm and Composer registries.

An inspection failure is not enough to determine the platform cause: check hcode's inspection log and repository authorization/selected branch. This repository is a PHP application; its `package.json` only builds browser assets and has no Node server start script. A Node-only deployment cannot serve it.
