# Production Docker Deployment Guide

This project includes a production Docker setup alongside the existing local dev setup:

- `Dockerfile.prod` — Multi-stage image (`app` target for PHP 8.4-FPM, `queue`, `scheduler`; `nginx` target with fresh built Vite & Filament assets)
- `docker-compose.prod.yml` — Runs `nginx`, `app`, `queue`, `scheduler`, `mysql`, and `redis`
- `docker/entrypoint.sh` — Sets permissions, runs migrations, and caches config/routes/views on startup
- `docker/nginx/prod.conf` — Production Nginx config (gzip, static caching, security headers)
- `docker/php/opcache.ini` — Production OPcache settings

> Your existing local dev files (`Dockerfile`, `docker-compose.yml`) were left unchanged.

## 1. Push your code to the server

```bash
git add Dockerfile.prod docker-compose.prod.yml .dockerignore docker/entrypoint.sh docker/nginx/prod.conf docker/php/opcache.ini DOCKER_DEPLOY.md
git commit -m "Add production Docker deployment files"
git push origin main
```

On the server:

```bash
git clone <your-repo-url> app && cd app
# or if already cloned:
git pull origin main
```

## 2. Configure `.env` on the server

```bash
cp .env.example .env
nano .env
```

Make sure these values are set in `.env`:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_PORT=80

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=maskan
DB_USERNAME=maskan_user
DB_PASSWORD=CHANGE_ME_STRONG_PASSWORD
MYSQL_ROOT_PASSWORD=CHANGE_ME_ROOT_PASSWORD

REDIS_HOST=redis
REDIS_PORT=6379
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
FILESYSTEM_DISK=public
```

Generate `APP_KEY` after starting (or before, if you already have PHP on the server):

```bash
docker compose -f docker-compose.prod.yml run --rm --no-deps app php artisan key:generate --show
```

Paste the generated key into `APP_KEY=` in `.env`.

## 3. Build and start

```bash
docker compose -f docker-compose.prod.yml up -d --build
```

Check container status and logs:

```bash
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml logs -f app
```

## 4. Seed database (first time only, if needed)

```bash
docker compose -f docker-compose.prod.yml exec app php artisan db:seed --force
```

## 5. Updating / redeploying later

```bash
git pull origin main
docker compose -f docker-compose.prod.yml up -d --build
```

## Useful commands

```bash
# Run an artisan command
docker compose -f docker-compose.prod.yml exec app php artisan <command>

# Restart queue worker after code changes
docker compose -f docker-compose.prod.yml restart queue

# Stop all services (keeps DB & uploaded files volumes intact)
docker compose -f docker-compose.prod.yml down
```
