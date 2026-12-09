<?php
/**
 * Elementor control "lcw-search": a Select2 with AJAX search over products or terms.
 * Elementor Free has no Query control (it is Pro-only), so we provide our own.
 *
 * Usage: 'type' => 'lcw-search', 'search_type' => 'product'|'product_cat'|'product_brand'|'product_tag'|'pa_term'
 */

namespace LoveCosmetics\Widgets\Controls;

use LoveCosmetics\Widgets\Rest\Search_Controller;

defined( 'ABSPATH' ) || exit;

final class Search_Select_Control extends \Elementor\Control_Select2 {

	public const TYPE = 'lcw-search';

	public function get_type() {
		return self::TYPE;
	}

	protected function get_default_settings() {
		return array_merge(
			parent::get_default_settings(),
			array(
				'multiple'    => true,
				'search_type' => 'product',
				'options'     => array(),
			)
		);
	}

	public function enqueue() {
		wp_enqueue_script(
			'lcw-search-control',
			LCW_URL . 'assets/js/editor-search-control.js',
			array( 'jquery' ),
			LCW_VERSION,
			true
		);
		wp_localize_script(
			'lcw-search-control',
			'lcwSearch',
			array(
				'url'   => esc_url_raw( rest_url( Search_Controller::NAMESPACE . '/search' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array( 'hint' => __( 'Начните вводить название…', 'lovecosmetics-widgets' ) ),
			)
		);
	}
}
