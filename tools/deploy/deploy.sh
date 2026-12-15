#!/usr/bin/env bash
# Puts the plugin and the LoveCosmetics design on a WordPress site, from this repository checkout.
#   tools/deploy/deploy.sh <path to WordPress> full     plugin, theme, design images, category tree, gift certificates, checkout settings (countries, payment, Белпочта), journal, pages, menus, settings, Yoast SEO settings (when Yoast is active), demo cleanup
#   tools/deploy/deploy.sh <path to WordPress> plugin   only the plugin code (for later updates)
# Products (except the gift certificates it adds and the categories the tree moves them to), orders, customers and shop settings are not touched. Take a backup before the first full run.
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
	echo "== Плагины старой темы Sante (без неё падают): отключить, не удалять"
	for plugin in sante-core sante-membership qode-framework; do
		if wp plugin is-active "$plugin"; then wp plugin deactivate "$plugin"; fi
	done
	echo "== Elementor: контейнеры и разметка, как в локальной сборке"
	for feature in container nested-elements e_font_icon_svg e_optimized_markup additional_custom_breakpoints; do
		wp option update "elementor_experiment-$feature" active >/dev/null
	done
	echo "== Картинки макета и статьи журнала"
	wp eval-file "$REPO/tools/import/design-media.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/import/category-tree.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/import/category-images.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/import/product-brands.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/import/gift-cards.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/deploy/checkout-settings.php" --user="$ADMIN"
	wp eval-file "$REPO/tools/import/blog-posts.php" --user="$ADMIN"
	echo "== Страницы, меню, настройки"
	wp eval-file "$REPO/tools/deploy/site.php" --user="$ADMIN"
	if wp plugin is-active wordpress-seo; then
		echo "== Yoast SEO: шаблоны, организация, карта, llms.txt"
		wp eval-file "$REPO/tools/deploy/yoast-settings.php" --user="$ADMIN"
	fi
	echo "== Демо-контент старой темы в корзину, бренды — как были"
	wp eval-file "$REPO/tools/deploy/cleanup-demo.php" --user="$ADMIN"
fi

wp elementor flush-css >/dev/null 2>&1 || true
wp cache flush >/dev/null
echo "== Готово: $(wp option get home)"
