<?php
/**
 * Brand taglines and descriptions from tools/data/brand-profiles.json (slug => [tagline, description]).
 * Fills only empty fields, so texts edited in the admin are kept; pass --force via
 * `LCW_FORCE=1 tools/wp.sh eval-file …` to overwrite.
 *   tools/wp.sh eval-file /tools/import/brand-profiles.php
 */

use LoveCosmetics\Widgets\Brands\Brand_Profile;

defined( 'ABSPATH' ) || exit;

$lc_force    = (bool) getenv( 'LCW_FORCE' );
$lc_profiles = json_decode( (string) file_get_contents( __DIR__ . '/../data/brand-profiles.json' ), true );
$lc_done     = 0;

foreach ( (array) $lc_profiles as $slug => $profile ) {
	$term = get_term_by( 'slug', $slug, Brand_Profile::TAXONOMY );
	if ( ! $term ) {
		WP_CLI::warning( "brand {$slug} not found" );
		continue;
	}
	if ( $lc_force || '' === Brand_Profile::tagline( $term ) ) {
		Brand_Profile::save_tagline( $term->term_id, (string) $profile[0] );
	}
	if ( $lc_force || '' === trim( $term->description ) ) {
		wp_update_term( $term->term_id, Brand_Profile::TAXONOMY, array( 'description' => (string) $profile[1] ) );
	}
	++$lc_done;
}
WP_CLI::success( "{$lc_done} brands" );
