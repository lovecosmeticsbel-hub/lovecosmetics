#!/usr/bin/env bash
# Puts the plugin and the LoveCosmetics design on a WordPress site, from this repository checkout.
#   tools/deploy/deploy.sh <path to WordPress> full     plugin, theme, design images, brand texts, pages, menus, settings
#   tools/deploy/deploy.sh <path to WordPress> plugin   only the plugin code (for later updates)
# Products, orders, customers and shop settings are not touched. Take a backup before the first full run.
set -euo pipefail

REPO="$(cd "$(dirname "$0")/../.." && pwd)"
WP_PATH="${1:?Укажите путь к WordPress}"
MODE="${2:-plugin}"
PLUGIN_DIR="$WP_PATH/wp-content/plugins/lovecosmetics-widgets"

wp() { command wp --path="$WP_PATH" "$@"; }

ADMIN="$(wp user list --role=administrator --field=ID --number=1)"
[ -n "$ADMIN" ] || { echo "Нет администратора на сайте" >&2; exit 1; }

echo "== Плагин → $PLUGIN_DIR"
mkdir -p "$PLUGIN_DIR"
rsync -a --delete --exclude graphify-out "$REPO/plugin/lovecosmetics-widgets/" "$PLUGIN_DIR/"
wp plugin activate lovecosmetics-widgets

if [ "$MODE" = "full" ]; then
	echo "== Тема Hello Elementor"
	wp theme is-installed hello-elementor || wp theme install hello-elementor
	wp theme activate hello-elementor
	echo "== Картинки макета и тексты брендов"
	wp eval-file "$REPO/tools/import/design-media.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/import/brand-profiles.php" --user="$ADMIN"
	echo "== Страницы, меню, настройки"
	wp eval-file "$REPO/tools/deploy/site.php" --user="$ADMIN"
fi

wp elementor flush-css >/dev/null 2>&1 || true
wp cache flush >/dev/null
echo "== Готово: $(wp option get home)"
