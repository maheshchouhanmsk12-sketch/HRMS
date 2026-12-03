#!/bin/sh
set -e

PORT="${PORT:-80}"

# Configure Apache to listen on Render's dynamic PORT
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Auto-import schema on first boot if DB env vars are configured and tables don't exist yet
php /var/www/html/app/config/init_db.php || echo "[entrypoint] DB auto-init skipped or failed; continuing Apache startup." >&2

exec "$@"
