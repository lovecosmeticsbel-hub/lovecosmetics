<?php
/**
 * Two-way sync between our tokens and the active Elementor kit (Site Settings):
 *  - tokens → kit: our colors/fonts appear as Elementor global colors / typography with fixed ids,
 *    so every Elementor control can pick them and Elementor prints them as --e-global-* variables;
 *  - kit → tokens: editing those globals in Site Settings updates our saved tokens.
 */

namespace LoveCosmetics\Widgets\Design_System;

defined( 'ABSPATH' ) || exit;

final class Kit_Sync {

	private static bool $pulling = false;

	public static function register_hooks(): void {
		add_action( 'elementor/document/after_save', array( self::class, 'pull_from_kit' ), 10, 2 );
	}

	public static function on_activation(): void {
		add_action( 'elementor/init', array( self::class, 'push_to_kit' ) );
		if ( did_action( 'elementor/loaded' ) ) {
			self::push_to_kit();
		}
	}

	private static function kit(): ?\Elementor\Core\Kits\Documents\Kit {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance->kits_manager ) ) {
			return null;
		}
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		return $kit && $kit->get_id() ? $kit : null;
	}

	/** Upsert our globals into the kit, keeping any user-created globals intact. */
	public static function push_to_kit( ?array $values = null ): void {
		$kit = self::kit();
		if ( ! $kit || self::$pulling ) {
			return;
		}
		$values = $values ?? Token_Schema::values();
		$fields = Token_Schema::fields();

		$colors = self::without_ours( (array) $kit->get_settings( 'custom_colors' ), $fields, 'color' );
		$type   = self::without_ours( (array) $kit->get_settings( 'custom_typography' ), $fields, 'font' );

		foreach ( $fields as $key => $field ) {
			if ( empty( $field['kit'] ) ) {
				continue;
			}
			$title = 'LC · ' . $field['label'];
			if ( 'color' === $field['type'] ) {
				$colors[] = array( '_id' => $field['kit'], 'title' => $title, 'color' => $values[ $key ] );
			} elseif ( 'font' === $field['type'] ) {
				$type[] = array(
					'_id'                    => $field['kit'],
					'title'                  => $title,
					'typography_typography'  => 'custom',
					'typography_font_family' => $values[ $key ],
				);
			}
		}

		$kit->update_settings( array( 'custom_colors' => $colors, 'custom_typography' => $type ) );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}

	/** Copy our globals back from the kit when Site Settings are saved. */
	public static function pull_from_kit( $document, $data = array() ): void {
		if ( ! $document instanceof \Elementor\Core\Kits\Documents\Kit ) {
			return;
		}
		$kit = self::kit();
		if ( ! $kit || $kit->get_id() !== $document->get_id() ) {
			return;
		}
		// The document object still holds pre-save settings here; the saved ones arrive in $data.
		$saved = (array) ( $data['settings'] ?? array() );
		$by_id = array();
		foreach ( (array) ( $saved['custom_colors'] ?? $document->get_settings( 'custom_colors' ) ) as $item ) {
			$by_id[ 'color:' . ( $item['_id'] ?? '' ) ] = $item['color'] ?? '';
		}
		foreach ( (array) ( $saved['custom_typography'] ?? $document->get_settings( 'custom_typography' ) ) as $item ) {
			$by_id[ 'font:' . ( $item['_id'] ?? '' ) ] = $item['typography_font_family'] ?? '';
		}

		$raw = get_option( Token_Schema::OPTION, array() );
		foreach ( Token_Schema::fields() as $key => $field ) {
			$k = $field['type'] . ':' . ( $field['kit'] ?? '' );
			if ( ! empty( $field['kit'] ) && ! empty( $by_id[ $k ] ) ) {
				$raw[ $key ] = $by_id[ $k ];
			}
		}
		self::$pulling = true;
		update_option( Token_Schema::OPTION, Token_Sanitizer::sanitize_all( $raw ) + $raw );
		self::$pulling = false;
	}

	private static function without_ours( array $items, array $fields, string $type ): array {
		$ours = array();
		foreach ( $fields as $field ) {
			if ( ! empty( $field['kit'] ) && $type === $field['type'] ) {
				$ours[] = $field['kit'];
			}
		}
		return array_values( array_filter( $items, static fn( $item ) => ! in_array( $item['_id'] ?? '', $ours, true ) ) );
	}
}
