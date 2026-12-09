<?php
/**
 * Import the Store API snapshot (tools/data/*.json) into the local WooCommerce.
 * Run: tools/wp.sh eval-file /tools/import/import.php
 * Idempotent: every imported object keeps its live id in `_lc_src_id`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

const LC_DATA = '/tools/data/';

function lc_json( $name ) {
	return json_decode( file_get_contents( LC_DATA . $name . '.json' ), true );
}

function lc_log( $msg ) {
	WP_CLI::log( $msg );
}

/** Sideload an image once; cache attachment ids by source URL. */
function lc_image( $url, $alt = '' ) {
	if ( ! $url ) {
		return 0;
	}
	$found = get_posts( array(
		'post_type'   => 'attachment',
		'post_status' => 'any',
		'meta_key'    => '_lc_src_url',
		'meta_value'  => $url,
		'fields'      => 'ids',
		'numberposts' => 1,
	) );
	if ( $found ) {
		return (int) $found[0];
	}
	$id = media_sideload_image( $url, 0, $alt, 'id' );
	if ( is_wp_error( $id ) ) {
		lc_log( 'image failed: ' . $url . ' ' . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_lc_src_url', $url );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return (int) $id;
}

function lc_term_by_src( $taxonomy, $src_id ) {
	$terms = get_terms( array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'meta_key'   => '_lc_src_id',
		'meta_value' => $src_id,
		'fields'     => 'ids',
	) );
	return $terms ? (int) $terms[0] : 0;
}

/** Create or update terms (categories, brands) keeping hierarchy and images. */
function lc_import_terms( $taxonomy, $items ) {
	$map = array();
	usort( $items, fn( $a, $b ) => $a['parent'] <=> $b['parent'] );
	$pending = $items;
	for ( $pass = 0; $pending && $pass < 5; $pass++ ) {
		$next = array();
		foreach ( $pending as $t ) {
			if ( $t['parent'] && ! isset( $map[ $t['parent'] ] ) ) {
				$next[] = $t;
				continue;
			}
			$id = lc_term_by_src( $taxonomy, $t['id'] );
			$args = array(
				'slug'        => $t['slug'],
				'description' => $t['description'] ?? '',
				'parent'      => $t['parent'] ? $map[ $t['parent'] ] : 0,
			);
			if ( ! $id ) {
				$res = wp_insert_term( html_entity_decode( $t['name'] ), $taxonomy, $args );
				if ( is_wp_error( $res ) ) {
					lc_log( "term failed {$t['name']}: " . $res->get_error_message() );
					continue;
				}
				$id = $res['term_id'];
				update_term_meta( $id, '_lc_src_id', $t['id'] );
			} else {
				wp_update_term( $id, $taxonomy, $args );
			}
			if ( ! empty( $t['image']['src'] ) ) {
				$img = lc_image( $t['image']['src'], $t['name'] );
				if ( $img ) {
					update_term_meta( $id, 'thumbnail_id', $img );
				}
			}
			$map[ $t['id'] ] = $id;
		}
		$pending = $next;
	}
	lc_log( "$taxonomy: " . count( $map ) );
	return $map;
}

function lc_import_attributes( $attributes ) {
	$map = array();
	foreach ( $attributes as $a ) {
		$slug = preg_replace( '/^pa_/', '', $a['taxonomy'] );
		$id   = wc_attribute_taxonomy_id_by_name( $slug );
		if ( ! $id ) {
			$id = wc_create_attribute( array(
				'name'         => $a['name'],
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => $a['order'] ?? 'menu_order',
				'has_archives' => (bool) ( $a['has_archives'] ?? false ),
			) );
		}
		register_taxonomy( $a['taxonomy'], array( 'product' ), array( 'hierarchical' => false ) );
		foreach ( $a['terms'] as $t ) {
			if ( ! term_exists( $t['slug'], $a['taxonomy'] ) ) {
				wp_insert_term( html_entity_decode( $t['name'] ), $a['taxonomy'], array( 'slug' => $t['slug'] ) );
			}
		}
		$map[ $a['taxonomy'] ] = $id;
	}
	lc_log( 'attributes: ' . count( $map ) );
	return $map;
}

function lc_money( $prices, $key ) {
	$value = $prices[ $key ] ?? '';
	if ( '' === $value || null === $value ) {
		return '';
	}
	return (string) ( (int) $value / pow( 10, (int) $prices['currency_minor_unit'] ) );
}

/** Build WC_Product_Attribute list from Store API attributes. */
function lc_product_attributes( $p ) {
	$list = array();
	$pos  = 0;
	foreach ( $p['attributes'] as $a ) {
		$attr = new WC_Product_Attribute();
		if ( $a['taxonomy'] ) {
			$attr->set_id( wc_attribute_taxonomy_id_by_name( preg_replace( '/^pa_/', '', $a['taxonomy'] ) ) );
			$attr->set_name( $a['taxonomy'] );
			$ids = array();
			foreach ( $a['terms'] as $t ) {
				$term = get_term_by( 'slug', $t['slug'], $a['taxonomy'] );
				if ( $term ) {
					$ids[] = $term->term_id;
				}
			}
			$attr->set_options( $ids );
		} else {
			$attr->set_name( $a['name'] );
			$attr->set_options( wp_list_pluck( $a['terms'], 'name' ) );
		}
		$attr->set_position( $pos++ );
		$attr->set_visible( true );
		$attr->set_variation( (bool) $a['has_variations'] );
		$list[] = $attr;
	}
	return $list;
}

function lc_product_by_src( $src_id ) {
	$ids = get_posts( array(
		'post_type'   => array( 'product', 'product_variation' ),
		'post_status' => 'any',
		'meta_key'    => '_lc_src_id',
		'meta_value'  => $src_id,
		'fields'      => 'ids',
		'numberposts' => 1,
	) );
	return $ids ? (int) $ids[0] : 0;
}

function lc_set_prices( $product, $prices ) {
	$product->set_regular_price( lc_money( $prices, 'regular_price' ) );
	$sale = lc_money( $prices, 'sale_price' );
	$product->set_sale_price( $sale !== $product->get_regular_price() ? $sale : '' );
}

function lc_import_products( $products, $variations, $cat_map, $brand_map ) {
	$var_by_id = array();
	foreach ( $variations as $v ) {
		$var_by_id[ $v['id'] ] = $v;
	}
	$count = 0;
	foreach ( $products as $i => $p ) {
		$id      = lc_product_by_src( $p['id'] );
		$class   = 'variable' === $p['type'] ? 'WC_Product_Variable' : 'WC_Product_Simple';
		$product = $id ? wc_get_product( $id ) : new $class();
		if ( $id && ! is_a( $product, $class ) ) {
			$product = new $class( $id );
		}
		$product->set_name( html_entity_decode( $p['name'] ) );
		$product->set_slug( $p['slug'] );
		$product->set_status( 'publish' );
		$product->set_description( $p['description'] );
		$product->set_short_description( $p['short_description'] );
		$product->set_sku( $p['sku'] );
		$product->set_category_ids( array_values( array_filter( array_map( fn( $c ) => $cat_map[ $c['id'] ] ?? 0, $p['categories'] ) ) ) );
		$product->set_stock_status( $p['is_in_stock'] ? 'instock' : 'outofstock' );
		if ( 'simple' === $p['type'] ) {
			lc_set_prices( $product, $p['prices'] );
		}
		$product->set_attributes( lc_product_attributes( $p ) );

		$gallery = array();
		foreach ( array_slice( $p['images'], 0, 3 ) as $n => $img ) {
			$att = lc_image( $img['src'], $img['alt'] ?: $p['name'] );
			if ( $att && 0 === $n ) {
				$product->set_image_id( $att );
			} elseif ( $att ) {
				$gallery[] = $att;
			}
		}
		$product->set_gallery_image_ids( $gallery );
		// Synthetic but plausible signals so collections (bestsellers, featured) have data locally.
		$product->set_featured( $i % 9 === 0 );
		$product->set_average_rating( (float) $p['average_rating'] );
		$product->set_review_count( (int) $p['review_count'] );
		$product->set_total_sales( max( 0, 1000 - $i * 4 ) );
		// Store API has no dates; the snapshot starts with the newest products, so space them out by index.
		$product->set_date_created( time() - $i * 3 * DAY_IN_SECONDS );
		$id = $product->save();
		update_post_meta( $id, '_lc_src_id', $p['id'] );

		$brands = array_values( array_filter( array_map( fn( $b ) => $brand_map[ $b['id'] ] ?? 0, $p['brands'] ?? array() ) ) );
		wp_set_object_terms( $id, $brands, 'product_brand' );

		if ( 'variable' === $p['type'] ) {
			foreach ( $p['variations'] as $vref ) {
				$v = $var_by_id[ $vref['id'] ] ?? null;
				if ( ! $v ) {
					continue;
				}
				$vid       = lc_product_by_src( $v['id'] );
				$variation = $vid ? new WC_Product_Variation( $vid ) : new WC_Product_Variation();
				$variation->set_parent_id( $id );
				$attrs = array();
				foreach ( $vref['attributes'] as $va ) {
					$tax = $va['name'];
					foreach ( $p['attributes'] as $pa ) {
						if ( $pa['name'] === $va['name'] && $pa['taxonomy'] ) {
							$tax = $pa['taxonomy'];
						}
					}
					$key           = taxonomy_exists( $tax ) ? $tax : sanitize_title( $tax );
					$attrs[ $key ] = $va['value'];
				}
				$variation->set_attributes( $attrs );
				lc_set_prices( $variation, $v['prices'] );
				$variation->set_stock_status( $v['is_in_stock'] ? 'instock' : 'outofstock' );
				if ( ! empty( $v['images'][0]['src'] ) ) {
					$variation->set_image_id( lc_image( $v['images'][0]['src'], $v['name'] ) );
				}
				$vid = $variation->save();
				update_post_meta( $vid, '_lc_src_id', $v['id'] );
			}
			WC_Product_Variable::sync( $id );
		}
		$count++;
		if ( 0 === $count % 20 ) {
			lc_log( "products: $count" );
		}
	}
	lc_log( "products done: $count" );
}

update_option( 'woocommerce_currency', 'BYR' );
// Same price format as the live store (Store API: prefix "Br ", 2 decimals, "." and ",").
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'woocommerce_currency_pos', 'left_space' );
update_option( 'woocommerce_price_decimal_sep', '.' );
update_option( 'woocommerce_price_thousand_sep', ',' );
update_option( 'woocommerce_default_country', 'BY' );

$cat_map   = lc_import_terms( 'product_cat', lc_json( 'categories' ) );
$brand_map = lc_import_terms( 'product_brand', lc_json( 'brands' ) );
lc_import_attributes( lc_json( 'attributes' ) );
lc_import_products( lc_json( 'products' ), lc_json( 'variations' ), $cat_map, $brand_map );
wc_delete_product_transients();
