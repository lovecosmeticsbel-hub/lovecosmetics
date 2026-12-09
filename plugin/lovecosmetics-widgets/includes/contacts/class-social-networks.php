<?php
/**
 * Social networks the store links to: key => name; the key is also the icon name.
 */

namespace LoveCosmetics\Widgets\Contacts;

use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

final class Social_Networks {

	private const NETWORKS = array(
		'instagram' => 'Instagram',
		'telegram'  => 'Telegram',
		'tiktok'    => 'TikTok',
		'vk'        => 'ВКонтакте',
		'viber'     => 'Viber',
	);

	public static function options(): array {
		return self::NETWORKS;
	}

	public static function name( string $key ): string {
		return self::NETWORKS[ $key ] ?? ucfirst( $key );
	}

	public static function icon( string $key ): string {
		return isset( self::NETWORKS[ $key ] ) ? Icons::svg( $key ) : Icons::svg( 'arrow-ur' );
	}

	/** Repeater default: every network with an empty link. */
	public static function default_rows(): array {
		return array_map( static fn( $key ) => array( 'network' => $key, 'url' => array( 'url' => '#' ) ), array_keys( self::NETWORKS ) );
	}
}
