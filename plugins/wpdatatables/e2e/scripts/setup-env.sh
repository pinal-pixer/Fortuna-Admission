#!/usr/bin/env bash
set -euo pipefail

# Load .env if present (allows overriding WP_DOCKER_DIR and other vars)
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
[ -f "$SCRIPT_DIR/../.env" ] && set -a && . "$SCRIPT_DIR/../.env" && set +a

WP_DOCKER_DIR="${WP_DOCKER_DIR:-$HOME/Projects/wp-docker}"
[ -d "$WP_DOCKER_DIR" ] || { printf "\033[0;31m✗ WP_DOCKER_DIR not found: %s\033[0m\n" "$WP_DOCKER_DIR"; exit 1; }

SITE_NAME="${SITE_NAME:-wpdatatables}"
WP_ADMIN_USER="${WP_ADMIN_USER:-root}"
WP_ADMIN_PASS="${WP_ADMIN_PASS:-pass}"
PLUGIN_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
CONTAINER="wordpress-$SITE_NAME"
OVERRIDE_FILE="$WP_DOCKER_DIR/docker-compose.override.yml"

log() { printf "\033[0;36m→ %s\033[0m\n" "$1"; }
ok()  { printf "\033[0;32m✓ %s\033[0m\n" "$1"; }

# 1. Ensure wp-docker DB is running
if ! docker ps --format '{{.Names}}' | grep -qx "db"; then
  log "Starting wp-docker..."
  cd "$WP_DOCKER_DIR" && make up
fi

# 2. Create site if it doesn't exist yet
if ! docker ps -a --format '{{.Names}}' | grep -qx "$CONTAINER"; then
  log "Creating $SITE_NAME site in wp-docker..."
  cd "$WP_DOCKER_DIR" && bash bin/site-manager.sh create "$SITE_NAME"
fi

# 3. Ensure plugin volume mount is in docker-compose.override.yml and applied

# Auto-fix: if the file exists but is missing the top-level 'services:' key, prepend it
if [ -f "$OVERRIDE_FILE" ] && ! grep -q "^services:" "$OVERRIDE_FILE" 2>/dev/null; then
  log "Fixing docker-compose.override.yml (missing 'services:' key)..."
  printf 'services:\n' | cat - "$OVERRIDE_FILE" > "$OVERRIDE_FILE.tmp" && mv "$OVERRIDE_FILE.tmp" "$OVERRIDE_FILE"
fi

VOLUME_MOUNTED=false
if docker ps --format '{{.Names}}' | grep -qx "$CONTAINER"; then
  docker exec "$CONTAINER" sh -c "[ -d /mnt/plugins/wpdatatables ]" 2>/dev/null && VOLUME_MOUNTED=true
fi

if ! grep -q "wordpress-$SITE_NAME" "$OVERRIDE_FILE" 2>/dev/null; then
  log "Adding wpdatatables volume mount to docker-compose.override.yml..."
  if ! grep -q "^services:" "$OVERRIDE_FILE" 2>/dev/null; then
    printf 'services:\n' > "$OVERRIDE_FILE"
  fi
  # Ensure the file ends with a newline before appending, or the new block glues onto the last line
  [ -s "$OVERRIDE_FILE" ] && [ -n "$(tail -c1 "$OVERRIDE_FILE")" ] && printf '\n' >> "$OVERRIDE_FILE"
  printf '  wordpress-%s:\n    volumes:\n      - %s:/mnt/plugins/wpdatatables\n' \
    "$SITE_NAME" "$PLUGIN_DIR" >> "$OVERRIDE_FILE"
fi

if [ "$VOLUME_MOUNTED" = "false" ]; then
  COMPOSE_FILES="-f docker-compose.yml -f docker-compose.traefik.yml"
  [ -f "$WP_DOCKER_DIR/docker-compose.sites.yml" ]    && COMPOSE_FILES="$COMPOSE_FILES -f docker-compose.sites.yml"
  [ -f "$WP_DOCKER_DIR/docker-compose.override.yml" ] && COMPOSE_FILES="$COMPOSE_FILES -f docker-compose.override.yml"

  log "Recreating $CONTAINER to apply volume mount..."
  cd "$WP_DOCKER_DIR" && docker compose $COMPOSE_FILES up -d --force-recreate "$CONTAINER"
fi

# 4. Ensure container is running
if ! docker ps --format '{{.Names}}' | grep -qx "$CONTAINER"; then
  log "Starting $CONTAINER..."
  COMPOSE_FILES="-f docker-compose.yml -f docker-compose.traefik.yml"
  [ -f "$WP_DOCKER_DIR/docker-compose.sites.yml" ]    && COMPOSE_FILES="$COMPOSE_FILES -f docker-compose.sites.yml"
  [ -f "$WP_DOCKER_DIR/docker-compose.override.yml" ] && COMPOSE_FILES="$COMPOSE_FILES -f docker-compose.override.yml"
  cd "$WP_DOCKER_DIR" && docker compose $COMPOSE_FILES start "$CONTAINER"
fi

# 5. Wait for container to be healthy
log "Waiting for $CONTAINER to be healthy..."
healthy=false
for i in $(seq 1 20); do
  status=$(docker inspect --format='{{.State.Health.Status}}' "$CONTAINER" 2>/dev/null || echo "none")
  if [ "$status" = "healthy" ]; then
    healthy=true
    break
  fi
  printf "  (%d/20) status: %s\n" "$i" "$status"
  sleep 3
done
if [ "$healthy" = "false" ]; then
  printf "\033[0;31m✗ %s never became healthy (last status: %s)\033[0m\n" "$CONTAINER" "$status"
  exit 1
fi
ok "$CONTAINER is healthy"

# 6. Ensure plugin symlink exists (entrypoint can miss it on recreate)
if ! docker exec "$CONTAINER" sh -c "[ -e /var/www/html/wp-content/plugins/wpdatatables ]"; then
  log "Creating plugin symlink..."
  docker exec "$CONTAINER" sh -c "ln -sf /mnt/plugins/wpdatatables /var/www/html/wp-content/plugins/wpdatatables"
  ok "Plugin symlink created"
fi

# 7. Install Composer dependencies and build the scoped lib (needed for the plugin to load at all)
if ! docker exec "$CONTAINER" sh -c "[ -f /mnt/plugins/wpdatatables/lib/.wpdt-scoped ]"; then
  log "Installing Composer dependencies for wpdatatables..."
  docker exec -w /mnt/plugins/wpdatatables "$CONTAINER" composer install --no-dev
  log "Building scoped library (bin/build-scoped-lib.sh)..."
  docker exec -w /mnt/plugins/wpdatatables "$CONTAINER" bash bin/build-scoped-lib.sh
  docker exec "$CONTAINER" sh -c "touch /mnt/plugins/wpdatatables/lib/.wpdt-scoped"
  ok "Composer dependencies installed and scoped"
fi

# 8. Install WordPress if not already installed
if ! docker exec "$CONTAINER" sh -lc "wp --allow-root core is-installed" 2>/dev/null; then
  log "Installing WordPress on $SITE_NAME.test..."
  docker exec "$CONTAINER" sh -lc "wp --allow-root core install \
    --url=http://$SITE_NAME.test \
    --title='wpDataTables E2E' \
    --admin_user=$WP_ADMIN_USER \
    --admin_password=$WP_ADMIN_PASS \
    --admin_email=$WP_ADMIN_USER@$SITE_NAME.test \
    --skip-email"
  ok "WordPress installed"
else
  ok "WordPress already installed"
fi

# 9. Activate wpDataTables plugin
if ! docker exec "$CONTAINER" sh -lc "wp --allow-root plugin is-active wpdatatables" 2>/dev/null; then
  log "Activating wpdatatables plugin..."
  docker exec "$CONTAINER" sh -lc "wp --allow-root plugin activate wpdatatables"
  ok "wpdatatables plugin activated"
else
  ok "wpdatatables plugin already active"
fi

# 10. Copy JSON/XML e2e fixtures into wp-content/uploads directly.
# WordPress blocks .json/.xml uploads through the Media Library (upload_mimes),
# so these are served as plain static files instead of REST-uploaded attachments.
FIXTURES_DIR="$PLUGIN_DIR/e2e/tests/fixtures"
REMOTE_FIXTURES_DIR="/var/www/html/wp-content/uploads/e2e-fixtures"
if [ -d "$FIXTURES_DIR" ]; then
  log "Copying e2e fixture files into $REMOTE_FIXTURES_DIR..."
  docker exec "$CONTAINER" mkdir -p "$REMOTE_FIXTURES_DIR"
  for f in employees.json cars_dummy_db.xml nested-products.json; do
    if [ -f "$FIXTURES_DIR/$f" ]; then
      docker cp "$FIXTURES_DIR/$f" "$CONTAINER:$REMOTE_FIXTURES_DIR/$f"
    fi
  done
  ok "Fixture files copied"
fi

ok "Environment ready at http://$SITE_NAME.test"
