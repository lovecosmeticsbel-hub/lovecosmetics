<?php
/**
 * Plugin bootstrap: checks dependencies and wires the modules together.
 */

namespace LoveCosmetics\Widgets;

use LoveCosmetics\Widgets\Design_System\Settings_Page;
use LoveCosmetics\Widgets\Design_System\Kit_Sync;
use LoveCosmetics\Widgets\Design_System\Token_Output;
use LoveCosmetics\Widgets\Rest\Search_Controller;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public const ELEMENTOR_CATEGORY = 'lovecosmetics';

	/** Widget registry: one line per widget. */
	private const WIDGETS = array(
		Widgets_Lib\Hero::class,
		Widgets_Lib\Product_Collection::class,
		Widgets_Lib\Categories::class,
		Widgets_Lib\Brands::class,
		Widgets_Lib\Brand_Showcase::class,
		Widgets_Lib\Promotions::class,
		Widgets_Lib\Deal::class,
		Widgets_Lib\Photo_Banners::class,
		Widgets_Lib\Features::class,
		Widgets_Lib\Posts::class,
		Widgets_Lib\Article::class,
		Widgets_Lib\Page_Head::class,
		Widgets_Lib\Catalog::class,
		Widgets_Lib\Text::class,
		Widgets_Lib\Product_Main::class,
		Widgets_Lib\Product_Tabs::class,
		Widgets_Lib\Product_Reviews::class,
		Widgets_Lib\Header::class,
		Widgets_Lib\Cart::class,
		Widgets_Lib\Checkout::class,
		Widgets_Lib\Split::class,
		Widgets_Lib\Stats::class,
		Widgets_Lib\Faq::class,
		Widgets_Lib\Info_Cards::class,
		Widgets_Lib\Table::class,
		Widgets_Lib\Certificates::class,
		Widgets_Lib\Footer::class,
		Widgets_Lib\Contacts::class,
		Widgets_Lib\Not_Found::class,
		Widgets_Lib\Account::class,
		Widgets_Lib\Wishlist::class,
		Widgets_Lib\Quick_Answer::class,
		Widgets_Lib\Author_Card::class,
		Widgets_Lib\Sources::class,
		Widgets_Lib\Expert_Tip::class,
		Widgets_Lib\Gift_Cards::class,
		Widgets_Lib\Gift_Promo::class,
	);

	private static ?Plugin $instance = null;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		load_plugin_textdomain( 'lovecosmetics-widgets', false, dirname( plugin_basename( LCW_FILE ) ) . '/languages' );

		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_dependencies_notice' ) );
			return;
		}

		Assets::register_hooks();
		Token_Output::register_hooks();
		Design_System\Woo_Skin::register_hooks();
		Settings_Page::register_hooks();
		Kit_Sync::register_hooks();
		Search_Controller::register_hooks();
		Cli\Page_Command::register();
		Cli\Product_Command::register();
		Shipping\Payment_Rules::register_hooks();
		Shipping\Package_Sum::register_hooks();
		Shipping\Free_Threshold_Setting::register_hooks();
		Evropochta\Evropochta::register_hooks();
		Telegram\Bot_Guard::register_hooks();
		Components\Cart_Count::register_hooks();
		Cart\Free_Shipping_Note::register_hooks();
		Cart\Buy_Link::register_hooks();
		Gift_Cards\Gift_Cards::register_hooks();
		Cart\Mini_Cart::register_hooks();
		Checkout\Page_Flags::register_hooks();
		Checkout\Rate_Note::register_hooks();
		Checkout\Templates::register_hooks();
		Checkout\Phone_Field::register_hooks();
		Checkout\Email_Field::register_hooks();
		Checkout\Address_Fields::register_hooks();
		Checkout\Callback_Note::register_hooks();
		Checkout\Profile_Fill::register_hooks();
		Emails\Emails::register_hooks();
		Site_Parts\Output::register_hooks();
		Site_Parts\Settings_Page::register_hooks();
		Archive_Pages\Router::register_hooks();
		Catalog\Shop_Redirect::register_hooks();
		Archive_Pages\Settings_Page::register_hooks();
		Brands\Brand_Fields::register_hooks();
		Blog\Article_Box::register_hooks();
		Newsletter\Subscribe_Controller::register_hooks();
		Forms\Contact_Controller::register_hooks();
		Not_Found\Not_Found::register_hooks();
		Not_Found\Settings_Page::register_hooks();
		Wishlist\Wishlist::register_hooks();
		Stock_Alerts\Stock_Alerts::register_hooks();
		Account\Page_Flag::register_hooks();
		Account\Profile_Form::register_hooks();
		Passwordless\Passwordless::register_hooks();
		Seo\Robots::register_hooks();
		Seo\Canonical::register_hooks();
		Seo\Sitemap::register_hooks();
		Seo\Schema_Currency::register_hooks();
		Seo\Image_Alt::register_hooks();
		Seo\Yoast::register_hooks();
		Analytics\Analytics::register_hooks();
		Variations\Attribute_Display_Field::register_hooks();
		Variations\Term_Swatch_Fields::register_hooks();
		Variations\Swatch_Seed::register_hooks();
		Characteristics\Registry::register_hooks();
		Product_Editor\Product_Editor::register_hooks();
		Product_Editor\Category_Attributes::register_hooks();
		Product_Editor\Missing_Filter::register_hooks();
		Product_Editor\Csv_Columns::register_hooks();
		add_filter( 'woocommerce_shipping_methods', array( $this, 'register_shipping_methods' ) );
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_payment_gateways' ) );

		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
	}

	public function missing_dependencies_notice(): void {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'LoveCosmetics Widgets требует активных Elementor и WooCommerce.', 'lovecosmetics-widgets' )
		);
	}

	public function register_category( \Elementor\Elements_Manager $manager ): void {
		$manager->add_category(
			self::ELEMENTOR_CATEGORY,
			array(
				'title' => esc_html__( 'LoveCosmetics', 'lovecosmetics-widgets' ),
				'icon'  => 'eicon-heart-o',
			)
		);
	}

	public function register_widgets( \Elementor\Widgets_Manager $manager ): void {
		foreach ( self::WIDGETS as $class ) {
			$manager->register( new $class() );
		}
	}

	public function register_shipping_methods( array $methods ): array {
		$methods[ Shipping\Tiered_Method::ID ] = Shipping\Tiered_Method::class;
		$methods[ Evropochta\Method::ID ]         = Evropochta\Method::class;
		$methods[ Evropochta\Courier_Method::ID ] = Evropochta\Courier_Method::class;
		return $methods;
	}

	public function register_payment_gateways( array $gateways ): array {
		$gateways[] = Checkout\Manager_Gateway::class;
		return $gateways;
	}

	public function register_controls( \Elementor\Controls_Manager $manager ): void {
		$manager->register( new Controls\Search_Select_Control() );
	}
}
