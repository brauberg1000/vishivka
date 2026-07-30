#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [[ ! -f .env ]]; then
  cp .env.example .env
  echo "Created .env from .env.example"
fi

set -a
# shellcheck disable=SC1091
source .env
set +a

WP_URL="${WP_URL:-http://localhost:8081}"
WP_TITLE="${WP_TITLE:-Vishivka Demo}"
WP_ADMIN_USER="${WP_ADMIN_USER:-admin}"
WP_ADMIN_PASSWORD="${WP_ADMIN_PASSWORD:-admin123}"
WP_ADMIN_EMAIL="${WP_ADMIN_EMAIL:-admin@localhost.local}"
INSTALL_WOO="${INSTALL_WOO:-false}"
DEMO_SLUG="${DEMO_PRODUCT_SLUG:-futbolka-demo-vyshivki}"

wp() {
  docker compose run --rm wp-cli wp "$@" --allow-root
}

echo "==> Starting containers..."
docker compose up -d

echo "==> Waiting for database and WordPress files..."
for i in $(seq 1 90); do
  if docker compose exec -T wordpress test -f /var/www/html/wp-config.php 2>/dev/null; then
    break
  fi
  sleep 2
done

echo "==> Waiting for WP-CLI..."
for i in $(seq 1 30); do
  if wp cli version >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

if ! wp core is-installed 2>/dev/null; then
  echo "==> Installing WordPress..."
  wp core install \
    --url="$WP_URL" \
    --title="$WP_TITLE" \
    --admin_user="$WP_ADMIN_USER" \
    --admin_password="$WP_ADMIN_PASSWORD" \
    --admin_email="$WP_ADMIN_EMAIL" \
    --skip-email
fi

echo "==> Core options..."
wp option update blogdescription "Вышивка на одежде — заявки и расчёт стоимости" 2>/dev/null || true
wp rewrite structure '/%postname%/' --hard
wp rewrite flush --hard

if [[ -x "$ROOT/scripts/fetch-stock-images.sh" ]]; then
  echo "==> Theme images..."
  "$ROOT/scripts/fetch-stock-images.sh" || true
fi

echo "==> Activating Vishivka theme and plugin..."
wp plugin activate vishivka-core 2>/dev/null || true
wp theme activate vishivka

echo "==> Seeding pages, products, FAQ, menu..."
wp eval-file /workspace/scripts/seed-content.php

if [[ "$INSTALL_WOO" == "true" ]]; then
  echo "==> Optional: WooCommerce + NextXen..."
  wp plugin install woocommerce --activate 2>/dev/null || wp plugin activate woocommerce 2>/dev/null || true
  wp plugin install nextxen-designer --activate 2>/dev/null || wp plugin activate nextxen-designer 2>/dev/null || true
  wp wc tool run install_pages --user="$WP_ADMIN_USER" 2>/dev/null || true
  wp option update woocommerce_onboarding_profile_skipped yes 2>/dev/null || true
  wp option update woocommerce_default_country RU 2>/dev/null || true
  wp option update woocommerce_currency RUB 2>/dev/null || true

  PRODUCT_ID="$(wp post list --post_type=product --name="$DEMO_SLUG" --field=ID 2>/dev/null | head -1 || true)"
  if [[ -z "$PRODUCT_ID" ]]; then
    PRODUCT_ID="$(wp wc product create \
      --name='Футболка — демо вышивки' \
      --slug="$DEMO_SLUG" \
      --type=simple \
      --regular_price=1990 \
      --user="$WP_ADMIN_USER" \
      --porcelain 2>/dev/null || true)"
  fi
  if [[ -n "$PRODUCT_ID" && -f /workspace/scripts/configure-product.php ]]; then
    export DEMO_PRODUCT_SLUG="$DEMO_SLUG"
    export MOCKUP_PATH="/workspace/assets/mockup/tshirt-front.png"
    wp eval-file /workspace/scripts/configure-product.php 2>/dev/null || true
  fi
fi

echo ""
echo "=============================================="
echo "  Vishivka готов (формы + воронка)"
echo "=============================================="
echo "  Сайт:        $WP_URL"
echo "  Админка:     ${WP_URL}/wp-admin"
echo "  Заявки:      ${WP_URL}/wp-admin/edit.php?post_type=vishivka_lead"
echo "  Логин:       $WP_ADMIN_USER"
echo "  Пароль:      $WP_ADMIN_PASSWORD"
echo "  WooCommerce: $INSTALL_WOO (INSTALL_WOO=true для редактора)"
echo "=============================================="
echo ""
