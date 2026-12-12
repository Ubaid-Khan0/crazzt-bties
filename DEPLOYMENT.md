# Production deployment

This deployment runs Laravel, Caddy, and PostgreSQL in Docker. PostgreSQL has no published host port and is reachable only on the private Docker network.

## Server prerequisites

- Ubuntu 24.04 LTS ARM64 or AMD64
- Docker Engine and Docker Compose plugin
- A domain whose DNS A record points to the server
- Inbound TCP ports 80 and 443; UDP 443 is optional; SSH restricted to the administrator IP where practical

## First deployment

```bash
sudo mkdir -p /opt/crazzy-bites
sudo chown "$USER":"$USER" /opt/crazzy-bites
git clone https://github.com/Ubaid-Khan0/crazzt-bties.git /opt/crazzy-bites
cd /opt/crazzy-bites
cp .env.production.example .env.production
chmod 600 .env.production
```

Edit `.env.production` and replace the domain, URL, database password, and mail address. Generate the Laravel key without exposing it in shell history:

```bash
docker run --rm php:8.4-cli-alpine php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Paste the result as `APP_KEY`. Then deploy:

```bash
docker compose --env-file .env.production -f compose.prod.yaml build
docker compose --env-file .env.production -f compose.prod.yaml up -d postgres
docker compose --env-file .env.production -f compose.prod.yaml run --rm app php artisan migrate --force
docker compose --env-file .env.production -f compose.prod.yaml run --rm app php artisan db:seed --class=MenuProductSeeder --force
docker compose --env-file .env.production -f compose.prod.yaml up -d
docker compose --env-file .env.production -f compose.prod.yaml ps
```

Open `https://YOUR_DOMAIN/` and create the initial Super Owner. Do not seed or commit credentials.

## Deploying updates

```bash
cd /opt/crazzy-bites
git pull --ff-only
docker compose --env-file .env.production -f compose.prod.yaml build
docker compose --env-file .env.production -f compose.prod.yaml run --rm app php artisan migrate --force
docker compose --env-file .env.production -f compose.prod.yaml up -d --remove-orphans
```

## Backups

```bash
chmod +x deploy/backup.sh deploy/restore.sh
./deploy/backup.sh
```

Copy every backup off the VM. To test restoration, use a separate test database/server; do not overwrite the live database merely to test a restore.

Example daily cron entry at 21:00 UTC (02:00 Asia/Karachi):

```cron
0 21 * * * cd /opt/crazzy-bites && ./deploy/backup.sh >> /var/log/crazzy-bites-backup.log 2>&1
```

## Verification

```bash
curl --fail https://YOUR_DOMAIN/up
docker compose --env-file .env.production -f compose.prod.yaml ps
docker compose --env-file .env.production -f compose.prod.yaml logs --tail=100 app web postgres
```

The cloud application still requires internet access. Durable offline order synchronization is not implemented yet.

