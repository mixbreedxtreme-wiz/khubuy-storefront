<?php
/**
 * Plugin Name: Khubuy Storefront
 * Plugin URI:  https://khubuy.co.za
 * Description: Complete Khubuy Brand Identity UI/UX storefront for WooCommerce — sticky search header, Takealot-style homepage sections, product cards, quick view, wishlist, SA delivery estimator, and Buy Now checkout flow.
 * Version:     2.2.0
 * Author:      Khubuy
 * Text Domain: khubuy-storefront
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KHUBUY_SF_VERSION', '2.2.0' );
define( 'KHUBUY_SF_PATH', plugin_dir_path( __FILE__ ) );
define( 'KHUBUY_SF_URL', plugin_dir_url( __FILE__ ) );

require_once KHUBUY_SF_PATH . 'includes/class-khubuy-shortcodes.php';
require_once KHUBUY_SF_PATH . 'includes/class-khubuy-custom-tees.php';
require_once KHUBUY_SF_PATH . 'includes/class-khubuy-updater.php';

class Khubuy_Storefront {

	/**
	 * Default plugin options.
	 */
	public static function get_options() {
		$defaults = array(
			'replace_header_footer'   => '1',
			'free_shipping_threshold' => 1000,
			'announcement_text'       => "Valentine's Day Ready (14 Feb)  •  Custom Print-On-Demand & Blank Tees  •  Free Delivery over R1,000",
			'hero_badge'              => "VALENTINE'S DAY · 14 FEBRUARY SPECIAL",
			'hero_title'              => "MAKE 14 FEBRUARY SPECIAL",
			'hero_subtitle'           => "Personalised Print-On-Demand T-Shirts for your Valentine, couple sets, or upcoming event — or shop premium blank print-ready tees nationwide. Free Delivery over R1,000.",
			'hero_cta_text'           => 'Shop Print-Ready Tees',
			'hero_cta_url'            => '/print-ready-tees/',
			'hero_image_url'          => 'https://khubuy.co.za/wp-content/uploads/2027/01/khubuy-valentines-14-feb-couple.jpg',
			'whatsapp_number'         => '27842839292',
			'whatsapp_display'        => '084 283 9292',
			'whatsapp_popup_delay'    => 15,
		);
		$saved = get_option( 'khubuy_sf_options', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $defaults );
	}

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'optimize_frontend_requests' ), 120 );
		add_action( 'wp_head', array( __CLASS__, 'render_perf_hints' ), 1 );
		add_action( 'init', array( __CLASS__, 'trim_wp_bloat' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_classes' ) );

		// Header & Footer injection.
		add_action( 'wp_body_open', array( __CLASS__, 'render_header' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'render_footer_and_modals' ), 10 );

		// WooCommerce Product Page & Cart Enhancements.
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_single_product_stock_and_delivery' ), 25 );
		add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'render_buy_now_button' ), 15 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_single_product_trust' ), 35 );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_buy_now_redirect' ), 20 );

		// Free shipping progress bar on Cart & Checkout.
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'render_free_shipping_bar' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'render_free_shipping_bar' ), 5 );

		// Cart fragments for live header count.
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_count_fragment' ) );

		// AJAX endpoints (public + logged in).
		add_action( 'wp_ajax_khubuy_live_search', array( __CLASS__, 'ajax_live_search' ) );
		add_action( 'wp_ajax_nopriv_khubuy_live_search', array( __CLASS__, 'ajax_live_search' ) );

		add_action( 'wp_ajax_khubuy_quick_view', array( __CLASS__, 'ajax_quick_view' ) );
		add_action( 'wp_ajax_nopriv_khubuy_quick_view', array( __CLASS__, 'ajax_quick_view' ) );

		add_action( 'wp_ajax_khubuy_wishlist_items', array( __CLASS__, 'ajax_wishlist_items' ) );
		add_action( 'wp_ajax_nopriv_khubuy_wishlist_items', array( __CLASS__, 'ajax_wishlist_items' ) );

		add_action( 'wp_ajax_khubuy_newsletter_subscribe', array( __CLASS__, 'ajax_newsletter_subscribe' ) );
		add_action( 'wp_ajax_nopriv_khubuy_newsletter_subscribe', array( __CLASS__, 'ajax_newsletter_subscribe' ) );

		// Shortcodes & 1-click native GitHub Release updater.
		Khubuy_Shortcodes::init();
		Khubuy_Custom_Tees::init();
		Khubuy_Updater::init( __FILE__ );

		// Admin settings page.
		add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function body_classes( $classes ) {
		$opts = self::get_options();
		$classes[] = 'khubuy-brand';
		if ( ! empty( $opts['replace_header_footer'] ) && '1' === (string) $opts['replace_header_footer'] ) {
			$classes[] = 'khubuy-ui-active';
		}
		return $classes;
	}

	public static function enqueue_assets() {
		wp_enqueue_style(
			'khubuy-google-fonts',
			'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap',
			array(),
			null
		);

		$css_rel = file_exists( KHUBUY_SF_PATH . 'assets/css/khubuy-storefront.min.css' )
			? 'assets/css/khubuy-storefront.min.css'
			: 'assets/css/khubuy-storefront.css';
		$js_rel  = file_exists( KHUBUY_SF_PATH . 'assets/js/khubuy-storefront.min.js' )
			? 'assets/js/khubuy-storefront.min.js'
			: 'assets/js/khubuy-storefront.js';

		wp_enqueue_style(
			'khubuy-storefront',
			KHUBUY_SF_URL . $css_rel,
			array( 'khubuy-google-fonts' ),
			KHUBUY_SF_VERSION
		);

		wp_enqueue_script(
			'khubuy-storefront',
			KHUBUY_SF_URL . $js_rel,
			array( 'jquery' ),
			KHUBUY_SF_VERSION,
			true
		);

		$opts = self::get_options();
		wp_localize_script(
			'khubuy-storefront',
			'KhubuyConfig',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'khubuy_sf_nonce' ),
				'shopUrl'      => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ),
				'cartUrl'      => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
				'checkoutUrl'  => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ),
				'wishlistUrl'  => home_url( '/wishlist/' ),
				'currency'     => 'R',
				'freeShipMin'  => (float) $opts['free_shipping_threshold'],
				'waNumber'     => preg_replace( '/[^0-9]/', '', (string) $opts['whatsapp_number'] ),
				'waDelaySec'   => (int) $opts['whatsapp_popup_delay'],
			)
		);
	}

	/**
	 * Performance: Preconnect hints for faster Google Fonts delivery.
	 */
	public static function render_perf_hints() {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
		echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	}

	/**
	 * Performance: Strip unnecessary WordPress core emoji & head bloat (reduces HTTP requests).
	 */
	public static function trim_wp_bloat() {
		if ( is_admin() ) {
			return;
		}
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'wp_generator' );
	}

	/**
	 * Performance: Dequeue unused frontend stylesheets/scripts for guests (reduces HTTP requests).
	 */
	public static function optimize_frontend_requests() {
		if ( is_admin() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_deregister_style( 'dashicons' );
		}
		// On custom Khubuy landing pages, dequeue unused Gutenberg block styles to cut HTTP requests.
		if ( is_front_page() || is_page( array( 'print-ready-tees', 'design-your-tee', 'deals', 'wishlist' ) ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'global-styles' );
			wp_dequeue_style( 'classic-theme-styles' );
		}
		wp_dequeue_script( 'wp-embed' );
	}

	/**
	 * Render crisp Khubuy SVG Logo.
	 */
	public static function get_logo_svg( $light = false ) {
		$word_color = $light ? '#FFFFFF' : '#1F2937';
		$sub_color  = $light ? '#CBD5E1' : '#6B7280';
		return '<span class="kb-logo-wrap" aria-label="Khubuy">'
			. '<svg class="kb-logo-mark" width="36" height="36" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
			. '<rect width="40" height="40" rx="10" fill="#F97316"/>'
			. '<path d="M13 15.5C13 11.9101 16.134 9 20 9C23.866 9 27 11.9101 27 15.5" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>'
			. '<path d="M12 15.5H28L29.5 30.5C29.6 31.6 28.7 32.5 27.6 32.5H12.4C11.3 32.5 10.4 31.6 10.5 30.5L12 15.5Z" fill="#FFFFFF" fill-opacity="0.16" stroke="#FFFFFF" stroke-width="2.2" stroke-linejoin="round"/>'
			. '<path d="M16.5 20.5V28M16.5 24.4L21.5 20.5M18.4 23.1L22.5 28" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
			. '</svg>'
			. '<span class="kb-logo-text">'
			. '<span class="kb-logo-name" style="color:' . esc_attr( $word_color ) . '">Khu<span class="kb-logo-accent">buy</span></span>'
			. '<span class="kb-logo-sub" style="color:' . esc_attr( $sub_color ) . '">.co.za</span>'
			. '</span>'
			. '</span>';
	}

	/**
	 * Render Sticky Khubuy Header & Department Nav.
	 */
	public static function render_header() {
		$opts = self::get_options();
		if ( empty( $opts['replace_header_footer'] ) || '1' !== (string) $opts['replace_header_footer'] ) {
			return;
		}

		$cart_count   = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
		$account_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
		$login_url    = add_query_arg( 'kb_auth', 'login', $account_url );
		$register_url = add_query_arg( 'kb_auth', 'register', $account_url ) . '#kb-register';
		$logout_url   = function_exists( 'wc_logout_url' ) ? wc_logout_url() : wp_logout_url( home_url( '/' ) );
		$orders_url   = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : $account_url;
		$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
		$shop_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
		$wishlist_url = home_url( '/wishlist/' );
		$deals_url    = home_url( '/deals/' );
		$search_query = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$logged_in    = is_user_logged_in();
		$current_user = $logged_in ? wp_get_current_user() : null;

		$nav_categories = array(
			array( 'label' => 'Print-Ready Tees', 'slug' => 't-shirts-ready-for-print' ),
			array( 'label' => 'Camera & Studio', 'slug' => 'camera-studio-gear' ),
			array( 'label' => 'Backup Power', 'slug' => 'load-shedding-power' ),
			array( 'label' => 'Electronics', 'slug' => 'electronics' ),
			array( 'label' => 'Beauty', 'slug' => 'beauty' ),
			array( 'label' => 'DIY Tools', 'slug' => 'diy-tools' ),
			array( 'label' => 'Kitchen', 'slug' => 'kitchen-appliances' ),
			array( 'label' => 'Fashion', 'slug' => 'fashion' ),
			array( 'label' => 'Workwear', 'slug' => 'workwear' ),
			array( 'label' => 'Braai & Outdoor', 'slug' => 'home-outdoor' ),
			array( 'label' => 'Baby', 'slug' => 'baby' ),
		);

		$mega_departments = array(
			array(
				'label' => 'T-Shirts Ready for Print',
				'slug'  => 't-shirts-ready-for-print',
				'subs'  => array(
					'valentines-day-tees'  => "Valentine's Day Printed Tees",
					'blank-t-shirts'       => 'Blank T-Shirts (145g–220g)',
					'blank-golfers'        => 'Blank Golfers & Polos',
					'blank-hoodies-fleece' => 'Blank Hoodies & Fleece',
					'blank-jackets'        => 'Blank Jackets',
					'kids-blank-apparel'   => 'Kids Print-Ready Apparel',
				),
			),
			array(
				'label' => 'Camera & Studio Gear',
				'slug'  => 'camera-studio-gear',
				'subs'  => array(
					'studio-led-lights'   => 'Studio & LED Lights',
					'tripods-gimbals'     => 'Tripods, Mounts & Gimbals',
					'creator-microphones' => 'Microphones & Creator Audio',
					'camera-accessories'  => 'Camera & Video Accessories',
				),
			),
			array(
				'label' => 'Electronics',
				'slug'  => 'electronics',
				'subs'  => array(
					'cellphones-tablets' => 'Cellphones & Tablets',
					'computers-laptops'  => 'Computers & Laptops',
					'audio-tv'           => 'Audio & TV',
					'gaming'             => 'Gaming',
				),
			),
			array(
				'label' => 'Fashion',
				'slug'  => 'fashion',
				'subs'  => array(
					't-shirts-ready-for-print' => 'T-Shirts Ready for Print',
					'mens-fashion'             => "Men's Fashion",
					'womens-fashion'           => "Women's Fashion",
					'kids-footwear'            => 'Kids & Footwear',
				),
			),
			array(
				'label' => 'Workwear',
				'slug'  => 'workwear',
				'subs'  => array(
					'safety-boots'         => 'Safety Boots',
					'hi-vis-ppe'           => 'Hi-Vis & PPE',
					'overalls-conti-suits' => 'Overalls & Conti Suits',
				),
			),
			array(
				'label' => 'Baby',
				'slug'  => 'baby',
				'subs'  => array(
					'strollers-car-seats' => 'Strollers & Car Seats',
					'feeding-care'        => 'Feeding & Care',
					'baby-clothing-toys'  => 'Baby Clothing & Toys',
				),
			),
			array(
				'label' => 'Accessories',
				'slug'  => 'accessories',
				'subs'  => array(
					'watches-bags'      => 'Watches & Bags',
					'phone-accessories' => 'Phone Accessories',
					'chargers-cables'   => 'Chargers & Cables',
				),
			),
			array(
				'label' => 'Home',
				'slug'  => 'home',
				'subs'  => array(
					'kitchen-appliances' => 'Kitchen & Appliances',
					'diy-tools'          => 'DIY & Tools',
					'home-outdoor'       => 'Home & Outdoor',
				),
			),
			array(
				'label' => 'Beauty',
				'slug'  => 'beauty',
				'subs'  => array(
					'skincare-serums'  => 'Skincare & Serums',
					'haircare-styling' => 'Haircare & Styling',
					'makeup-grooming'  => 'Makeup & Grooming',
				),
			),
			array(
				'label' => 'Backup Power',
				'slug'  => 'load-shedding-power',
				'subs'  => array(
					'load-shedding-power' => 'Wi-Fi UPS & Power Stations',
					'chargers-cables'     => 'Power Banks & Chargers',
					'home-outdoor'        => 'Solar & Camping Lights',
				),
			),
		);
		?>
		<div class="kb-announcement-bar">
			<div class="kb-container kb-announcement-inner">
				<span class="kb-announcement-msg">
					<span class="kb-dot-green"></span>
					<?php echo esc_html( $opts['announcement_text'] ); ?>
				</span>
				<div class="kb-announcement-links">
					<a href="<?php echo esc_url( home_url( '/shipping-delivery/' ) ); ?>">Delivery Info</a>
					<a href="<?php echo esc_url( home_url( '/returns-refunds/' ) ); ?>">Easy Returns</a>
					<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Help</a>
					<span class="kb-top-divider" aria-hidden="true">|</span>
					<?php if ( $logged_in ) : ?>
						<a href="<?php echo esc_url( $orders_url ); ?>" class="kb-top-auth-link">Orders</a>
						<a href="<?php echo esc_url( $account_url ); ?>" class="kb-top-auth-link kb-top-auth-accent">My Account</a>
						<a href="<?php echo esc_url( $logout_url ); ?>" class="kb-top-auth-link">Logout</a>
					<?php else : ?>
						<a href="<?php echo esc_url( $login_url ); ?>" class="kb-top-auth-link">Login</a>
						<a href="<?php echo esc_url( $register_url ); ?>" class="kb-top-auth-link kb-top-auth-accent">Register</a>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<header class="kb-header" id="kb-sticky-header" role="banner">
			<div class="kb-header-main">
				<div class="kb-container kb-header-row">
					<button type="button" class="kb-mobile-toggle" id="kb-mobile-open" aria-label="Open menu">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
					</button>

					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="kb-brand-link">
						<?php echo self::get_logo_svg( false ); ?>
					</a>

					<form class="kb-search-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" autocomplete="off">
						<input type="hidden" name="post_type" value="product" />
						<select name="product_cat" class="kb-search-cat" aria-label="Filter by department">
							<option value="">All Departments</option>
							<option value="t-shirts-ready-for-print">T-Shirts Ready for Print</option>
							<option value="camera-studio-gear">Camera &amp; Studio Gear</option>
							<option value="load-shedding-power">Backup Power</option>
							<option value="electronics">Electronics</option>
							<option value="beauty">Beauty</option>
							<option value="diy-tools">DIY Tools</option>
							<option value="kitchen-appliances">Kitchen &amp; Appliances</option>
							<option value="fashion">Fashion</option>
							<option value="workwear">Workwear</option>
							<option value="home-outdoor">Braai &amp; Outdoor</option>
							<option value="baby">Baby</option>
							<option value="accessories">Accessories</option>
							<option value="home">Home</option>
						</select>
						<input type="search" name="s" class="kb-search-input" id="kb-live-search-input" placeholder="Search for products, brands, workwear, electronics..." value="<?php echo esc_attr( $search_query ); ?>" />
						<button type="submit" class="kb-search-btn" aria-label="Search">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
							<span class="kb-search-btn-label">Search</span>
						</button>
						<div class="kb-search-results" id="kb-live-search-results" aria-live="polite"></div>
					</form>

					<div class="kb-header-actions">
						<?php if ( $logged_in ) : ?>
							<a href="<?php echo esc_url( $account_url ); ?>" class="kb-action-link kb-action-account">
								<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
								<span><?php echo esc_html( $current_user && $current_user->first_name ? 'Hi, ' . $current_user->first_name : 'My Account' ); ?></span>
							</a>
						<?php else : ?>
							<div class="kb-auth-buttons">
								<a href="<?php echo esc_url( $login_url ); ?>" class="kb-action-link kb-btn-login">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
									<span>Login</span>
								</a>
								<a href="<?php echo esc_url( $register_url ); ?>" class="kb-btn-register">
									Register
								</a>
							</div>
						<?php endif; ?>

						<a href="<?php echo esc_url( $wishlist_url ); ?>" class="kb-action-link kb-action-wishlist" aria-label="Wishlist">
							<span class="kb-icon-badge-wrap">
								<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
								<span class="kb-badge kb-wishlist-count" id="kb-header-wishlist-count">0</span>
							</span>
							<span>Wishlist</span>
						</a>

						<a href="<?php echo esc_url( $cart_url ); ?>" class="kb-action-link kb-action-cart" aria-label="Shopping Cart">
							<span class="kb-icon-badge-wrap">
								<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
								<span class="kb-badge kb-cart-count"><?php echo esc_html( (string) $cart_count ); ?></span>
							</span>
							<span>Cart</span>
						</a>
					</div>
				</div>
			</div>

			<nav class="kb-dept-bar" aria-label="Shop by department">
				<div class="kb-container kb-dept-row">
					<div class="kb-dept-dropdown" id="kb-dept-dropdown">
						<button type="button" class="kb-dept-all" id="kb-dept-trigger" aria-expanded="false" aria-haspopup="true" aria-controls="kb-mega-menu">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
							<span>All Departments</span>
							<svg class="kb-dept-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
						</button>

						<div class="kb-mega-menu" id="kb-mega-menu" role="menu">
							<div class="kb-mega-grid">
								<?php foreach ( $mega_departments as $dept ) :
									$dept_link = get_term_link( $dept['slug'], 'product_cat' );
									$dept_url  = is_wp_error( $dept_link ) ? $shop_url : $dept_link;
									?>
									<div class="kb-mega-col">
										<a href="<?php echo esc_url( $dept_url ); ?>" class="kb-mega-heading">
											<?php echo esc_html( $dept['label'] ); ?>
										</a>
										<ul class="kb-mega-sublist">
											<?php foreach ( $dept['subs'] as $sub_slug => $sub_label ) :
												$sub_link = get_term_link( $sub_slug, 'product_cat' );
												$sub_url  = is_wp_error( $sub_link ) ? $dept_url : $sub_link;
												?>
												<li><a href="<?php echo esc_url( $sub_url ); ?>"><?php echo esc_html( $sub_label ); ?></a></li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endforeach; ?>
							</div>
							<div class="kb-mega-footer">
								<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-mega-deals-link">&#128293; Shop Today's Flash Deals</a>
								<a href="<?php echo esc_url( $shop_url ); ?>" class="kb-mega-all-link">Browse All Products &rarr;</a>
							</div>
						</div>
					</div>

					<div class="kb-dept-links">
						<a href="<?php echo esc_url( home_url( '/print-ready-tees/' ) ); ?>" class="kb-dept-link kb-dept-val">&#10084;&#65039; 14 Feb &amp; Print-Ready Tees</a>
						<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-dept-link">&#127912; Design Your Tee</a>
						<?php foreach ( $nav_categories as $cat ) :
							if ( 't-shirts-ready-for-print' === $cat['slug'] ) { continue; }
							$term_link = get_term_link( $cat['slug'], 'product_cat' );
							$url       = is_wp_error( $term_link ) ? $shop_url : $term_link;
							?>
							<a href="<?php echo esc_url( $url ); ?>" class="kb-dept-link"><?php echo esc_html( $cat['label'] ); ?></a>
						<?php endforeach; ?>
						<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-dept-link kb-dept-deals">
							<span class="kb-deals-flame">&#128293;</span> Today's Deals
						</a>
					</div>
				</div>
			</nav>
		</header>

		<!-- Mobile Slide-out Drawer -->
		<div class="kb-drawer-backdrop" id="kb-drawer-backdrop" aria-hidden="true"></div>
		<aside class="kb-mobile-drawer" id="kb-mobile-drawer" aria-label="Mobile Navigation">
			<div class="kb-drawer-head">
				<?php echo self::get_logo_svg( true ); ?>
				<button type="button" class="kb-drawer-close" id="kb-mobile-close" aria-label="Close menu">&times;</button>
			</div>
			<div class="kb-drawer-body">
				<p class="kb-drawer-section-title">Shop by Department</p>
				<a href="<?php echo esc_url( $shop_url ); ?>" class="kb-drawer-link">All Products</a>
				<?php foreach ( $nav_categories as $cat ) :
					$term_link = get_term_link( $cat['slug'], 'product_cat' );
					$url       = is_wp_error( $term_link ) ? $shop_url : $term_link;
					?>
					<a href="<?php echo esc_url( $url ); ?>" class="kb-drawer-link"><?php echo esc_html( $cat['label'] ); ?></a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-drawer-link kb-drawer-deals">&#128293; Today's Flash Deals</a>

				<p class="kb-drawer-section-title">Your Account</p>
				<?php if ( $logged_in ) : ?>
					<a href="<?php echo esc_url( $account_url ); ?>" class="kb-drawer-link">My Account</a>
					<a href="<?php echo esc_url( $orders_url ); ?>" class="kb-drawer-link">My Orders</a>
					<a href="<?php echo esc_url( $logout_url ); ?>" class="kb-drawer-link">Logout</a>
				<?php else : ?>
					<a href="<?php echo esc_url( $login_url ); ?>" class="kb-drawer-link">Login</a>
					<a href="<?php echo esc_url( $register_url ); ?>" class="kb-drawer-link kb-drawer-deals">Create Account (Register)</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( $wishlist_url ); ?>" class="kb-drawer-link">My Wishlist</a>
				<a href="<?php echo esc_url( $cart_url ); ?>" class="kb-drawer-link">Shopping Cart</a>

				<p class="kb-drawer-section-title">Help &amp; Policies</p>
				<a href="<?php echo esc_url( home_url( '/shipping-delivery/' ) ); ?>" class="kb-drawer-link">Shipping &amp; Delivery</a>
				<a href="<?php echo esc_url( home_url( '/returns-refunds/' ) ); ?>" class="kb-drawer-link">Returns &amp; Refunds</a>
				<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>" class="kb-drawer-link">Contact Us</a>
			</div>
		</aside>
		<?php
	}

	/**
	 * Render Khubuy Charcoal Footer + Quick View Modal.
	 */
	public static function render_footer_and_modals() {
		$opts     = self::get_options();
		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

		if ( ! empty( $opts['replace_header_footer'] ) && '1' === (string) $opts['replace_header_footer'] ) :
			?>
			<footer class="kb-footer" role="contentinfo">
				<div class="kb-container kb-footer-grid">
					<div class="kb-footer-brand">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="kb-brand-link">
							<?php echo self::get_logo_svg( true ); ?>
						</a>
						<p class="kb-footer-about">
							South Africa's trusted online retail store for everyday essentials, workwear, baby gear, fashion, electronics, and home deals — delivered fast nationwide.
						</p>
						<div class="kb-footer-trust-pills">
							<span class="kb-trust-pill">Payfast Secured</span>
							<span class="kb-trust-pill">Visa / Mastercard</span>
							<span class="kb-trust-pill">Instant EFT</span>
							<span class="kb-trust-pill">SSL Protected</span>
						</div>
					</div>

					<div class="kb-footer-col">
						<h4>Shop Departments</h4>
						<ul>
							<?php
							$footer_cats = array(
								'fashion'     => 'Fashion',
								'workwear'    => 'Workwear & Safety',
								'baby'        => 'Baby & Nursery',
								'electronics' => 'Electronics',
								'accessories' => 'Accessories',
								'home'        => 'Home & Tools',
							);
							foreach ( $footer_cats as $slug => $label ) :
								$link = get_term_link( $slug, 'product_cat' );
								$url  = is_wp_error( $link ) ? $shop_url : $link;
								?>
								<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>

					<div class="kb-footer-col">
						<h4>Customer Care</h4>
						<ul>
							<li><a href="<?php echo esc_url( home_url( '/shipping-delivery/' ) ); ?>">Shipping &amp; Delivery</a></li>
							<li><a href="<?php echo esc_url( home_url( '/returns-refunds/' ) ); ?>">Returns &amp; Refunds</a></li>
							<li><a href="<?php echo esc_url( home_url( '/my-account/' ) ); ?>">Track Your Order</a></li>
							<li><a href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>">My Wishlist</a></li>
							<li><a href="<?php echo esc_url( home_url( '/deals/' ) ); ?>">Today's Deals</a></li>
							<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact Support</a></li>
						</ul>
					</div>

					<div class="kb-footer-col">
						<h4>Company &amp; Legal</h4>
						<ul>
							<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">About Khubuy</a></li>
							<li><a href="<?php echo esc_url( home_url( '/terms-and-conditions/' ) ); ?>">Terms &amp; Conditions</a></li>
							<li><a href="<?php echo esc_url( home_url( '/privacy-policy-khubuy/' ) ); ?>">Privacy Policy (POPIA)</a></li>
							<li><a href="<?php echo esc_url( $shop_url ); ?>">Browse All Products</a></li>
						</ul>
					</div>
				</div>

				<div class="kb-footer-bottom">
					<div class="kb-container kb-footer-bottom-inner">
						<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Khubuy (khubuy.co.za). All rights reserved. Prices in South African Rand (ZAR).</span>
						<span>Free Delivery Nationwide over R<?php echo esc_html( number_format( (float) $opts['free_shipping_threshold'], 0 ) ); ?></span>
					</div>
				</div>
			</footer>
			<?php
		endif;
		?>

		<!-- Quick View Modal -->
		<div class="kb-modal-backdrop" id="kb-qv-modal" aria-hidden="true" role="dialog" aria-modal="true">
			<div class="kb-modal-card">
				<button type="button" class="kb-modal-close" id="kb-qv-close" aria-label="Close Quick View">&times;</button>
				<div class="kb-modal-body" id="kb-qv-content">
					<div class="kb-qv-loading">Loading product details...</div>
				</div>
			</div>
		</div>

		<!-- Toast Notification -->
		<div class="kb-toast" id="kb-toast" role="status" aria-live="polite"></div>

		<!-- Floating WhatsApp Widget + 15-Second Auto Popup (084 283 9292) -->
		<?php
		$wa_num  = preg_replace( '/[^0-9]/', '', (string) $opts['whatsapp_number'] );
		$wa_disp = ! empty( $opts['whatsapp_display'] ) ? $opts['whatsapp_display'] : '084 283 9292';
		if ( ! empty( $wa_num ) ) :
			?>
			<div class="kb-wa-widget" id="kb-wa-widget">
				<div class="kb-wa-popup" id="kb-wa-popup" aria-hidden="true" role="dialog" aria-label="Chat with Khubuy on WhatsApp">
					<div class="kb-wa-head">
						<div class="kb-wa-head-info">
							<span class="kb-wa-avatar" aria-hidden="true">&#128172;</span>
							<div>
								<strong>Khubuy Support</strong>
								<span><span class="kb-wa-online-dot"></span> WhatsApp &middot; <?php echo esc_html( $wa_disp ); ?></span>
							</div>
						</div>
						<button type="button" class="kb-wa-close" id="kb-wa-close" aria-label="Close WhatsApp popup">&times;</button>
					</div>
					<div class="kb-wa-body">
						<div class="kb-wa-bubble">
							Hi there! &#128075; Need help with <strong>Valentine's 14 Feb couple tees</strong>, custom printing, or an order? Chat straight with us on WhatsApp!
						</div>
						<div class="kb-wa-quick-replies">
							<button type="button" class="kb-wa-chip" data-msg="Hi Khubuy! I want to order Valentine's 14 Feb Couple T-Shirts.">&#10084;&#65039; Valentine's Couple Tees</button>
							<button type="button" class="kb-wa-chip" data-msg="Hi Khubuy! I want a custom print or bulk blank T-shirt quote.">&#127912; Custom Print / Bulk Quote</button>
							<button type="button" class="kb-wa-chip" data-msg="Hi Khubuy! I need help with delivery or an order.">&#128230; Order &amp; Delivery Help</button>
						</div>
						<form class="kb-wa-form" id="kb-wa-form">
							<input type="text" id="kb-wa-input" placeholder="Type your message..." autocomplete="off" />
							<button type="submit" class="kb-wa-send-btn">Chat &rarr;</button>
						</form>
					</div>
				</div>

				<button type="button" class="kb-wa-fab" id="kb-wa-fab" aria-label="Chat on WhatsApp (<?php echo esc_attr( $wa_disp ); ?>)">
					<svg width="26" height="26" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.01 3.2C8.94 3.2 3.2 8.94 3.2 16c0 2.26.59 4.46 1.71 6.4L3.1 28.9l6.67-1.75A12.76 12.76 0 0 0 16.01 28.8c7.07 0 12.8-5.74 12.8-12.8 0-7.06-5.73-12.8-12.8-12.8zm0 23.43c-1.97 0-3.9-.53-5.58-1.53l-.4-.24-3.96 1.04 1.06-3.86-.26-.41a10.56 10.56 0 0 1-1.63-5.63c0-5.86 4.77-10.63 10.64-10.63 5.86 0 10.63 4.77 10.63 10.63 0 5.87-4.77 10.63-10.5 10.63zm5.84-7.95c-.32-.16-1.89-.93-2.18-1.04-.29-.11-.5-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.22-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.73-.98-2.37-.26-.62-.52-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.66s1.15 3.09 1.31 3.3c.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.67.77.24 1.46.21 2.01.13.61-.09 1.89-.77 2.15-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37z"/></svg>
					<span class="kb-wa-fab-label">WhatsApp Us</span>
				</button>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * WooCommerce Cart Fragment to keep header cart count synced.
	 */
	public static function cart_count_fragment( $fragments ) {
		$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
		$fragments['span.kb-cart-count'] = '<span class="kb-badge kb-cart-count">' . esc_html( (string) $count ) . '</span>';
		return $fragments;
	}

	/**
	 * Single Product Page: Green In Stock badge + South Africa Delivery Estimate.
	 */
	public static function render_single_product_stock_and_delivery() {
		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}
		$opts      = self::get_options();
		$threshold = (float) $opts['free_shipping_threshold'];
		$price     = (float) $product->get_price();
		$in_stock  = $product->is_in_stock();
		$free_ship = $price >= $threshold;
		?>
		<div class="kb-pdp-delivery-box">
			<div class="kb-pdp-stock-row">
				<?php if ( $in_stock ) : ?>
					<span class="kb-stock-pill kb-stock-in">
						<span class="kb-dot-green"></span> In Stock — Ready to Dispatch
					</span>
				<?php else : ?>
					<span class="kb-stock-pill kb-stock-out">Currently Out of Stock</span>
				<?php endif; ?>
				<?php if ( $product->get_sku() ) : ?>
					<span class="kb-pdp-sku">SKU: <?php echo esc_html( $product->get_sku() ); ?></span>
				<?php endif; ?>
			</div>

			<div class="kb-pdp-delivery-details">
				<div class="kb-pdp-delivery-item">
					<strong>Estimated Delivery:</strong> 2–4 working days nationwide (South Africa)
				</div>
				<div class="kb-pdp-delivery-item">
					<?php if ( $free_ship ) : ?>
						<span class="kb-text-green"><strong>Qualifies for FREE Delivery!</strong></span>
					<?php else : ?>
						Standard Courier R99 &middot; <span class="kb-text-green"><strong>FREE Delivery</strong></span> on orders over R<?php echo esc_html( number_format( $threshold, 0 ) ); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Single Product Page: Buy Now Button next to Add to Cart.
	 */
	public static function render_buy_now_button() {
		global $product;
		if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}
		if ( $product->is_type( 'simple' ) ) {
			echo '<button type="submit" name="khubuy_buy_now" value="' . esc_attr( (string) $product->get_id() ) . '" class="kb-btn-buy-now">Buy Now</button>';
		}
	}

	/**
	 * Handle Buy Now straight-to-checkout redirect.
	 */
	public static function handle_buy_now_redirect() {
		if ( empty( $_REQUEST['khubuy_buy_now'] ) || ! function_exists( 'WC' ) ) {
			return;
		}
		$product_id = absint( $_REQUEST['khubuy_buy_now'] );
		$qty        = isset( $_REQUEST['quantity'] ) ? max( 1, absint( $_REQUEST['quantity'] ) ) : 1;
		if ( $product_id > 0 && WC()->cart ) {
			WC()->cart->add_to_cart( $product_id, $qty );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}
	}

	/**
	 * Single Product Page: Trust Strip inside Buy Box.
	 */
	public static function render_single_product_trust() {
		?>
		<div class="kb-pdp-trust-strip">
			<div class="kb-pdp-trust-item">&#10003; Secure Payfast Checkout</div>
			<div class="kb-pdp-trust-item">&#10003; Trusted SA Suppliers</div>
			<div class="kb-pdp-trust-item">&#10003; Easy Hassle-Free Returns</div>
		</div>
		<?php
	}

	/**
	 * Cart & Checkout Free Delivery Progress Bar.
	 */
	public static function render_free_shipping_bar() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$opts      = self::get_options();
		$threshold = (float) $opts['free_shipping_threshold'];
		if ( $threshold <= 0 ) {
			return;
		}
		$subtotal = (float) WC()->cart->get_displayed_subtotal();
		$pct      = min( 100, round( ( $subtotal / $threshold ) * 100 ) );
		$remain   = max( 0, $threshold - $subtotal );
		?>
		<div class="kb-freeship-bar <?php echo $remain <= 0 ? 'kb-freeship-unlocked' : ''; ?>">
			<div class="kb-freeship-text">
				<?php if ( $remain <= 0 ) : ?>
					<strong>&#10003; Congratulations!</strong> You've unlocked <strong>FREE Nationwide Delivery</strong> on this order.
				<?php else : ?>
					Add <strong>R<?php echo esc_html( number_format( $remain, 2 ) ); ?></strong> more to unlock <strong>FREE Delivery</strong> (orders over R<?php echo esc_html( number_format( $threshold, 0 ) ); ?>)!
				<?php endif; ?>
			</div>
			<div class="kb-freeship-track">
				<div class="kb-freeship-fill" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX Live Product Search.
	 */
	public static function ajax_live_search() {
		$query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		$cat   = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : '';

		if ( strlen( $query ) < 2 ) {
			wp_send_json_success( array( 'items' => array() ) );
		}

		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			's'              => $query,
			'posts_per_page' => 6,
		);

		if ( ! empty( $cat ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'slug',
					'terms'    => $cat,
				),
			);
		}

		$q     = new WP_Query( $args );
		$items = array();

		if ( $q->have_posts() ) {
			while ( $q->have_posts() ) {
				$q->the_post();
				$product = wc_get_product( get_the_ID() );
				if ( ! $product ) {
					continue;
				}
				$img_id  = $product->get_image_id();
				$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
				$items[] = array(
					'id'      => $product->get_id(),
					'title'   => $product->get_name(),
					'url'     => get_permalink( $product->get_id() ),
					'image'   => $img_url,
					'price'   => wp_strip_all_tags( $product->get_price_html() ),
					'on_sale' => $product->is_on_sale(),
					'in_stock'=> $product->is_in_stock(),
				);
			}
			wp_reset_postdata();
		}

		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * AJAX Quick View Modal Content.
	 */
	public static function ajax_quick_view() {
		$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => 'Product not found.' ) );
		}

		$img_id  = $product->get_image_id();
		$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : wc_placeholder_img_src( 'woocommerce_single' );
		$short   = $product->get_short_description();
		if ( empty( $short ) ) {
			$short = wp_trim_words( wp_strip_all_tags( $product->get_description() ), 35 );
		}

		ob_start();
		?>
		<div class="kb-qv-grid">
			<div class="kb-qv-img-wrap">
				<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" />
			</div>
			<div class="kb-qv-info">
				<?php if ( $product->is_in_stock() ) : ?>
					<span class="kb-stock-pill kb-stock-in"><span class="kb-dot-green"></span> In Stock</span>
				<?php endif; ?>
				<h3 class="kb-qv-title"><?php echo esc_html( $product->get_name() ); ?></h3>
				<div class="kb-qv-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
				<div class="kb-qv-desc"><?php echo wp_kses_post( wpautop( $short ) ); ?></div>
				<div class="kb-qv-meta">
					<span>&#10003; 2–4 working days SA delivery</span>
					<span>&#10003; Free delivery over R1,000</span>
				</div>
				<div class="kb-qv-actions">
					<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
						data-quantity="1"
						data-product_id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
						class="kb-btn-primary add_to_cart_button ajax_add_to_cart">
						Add to Cart
					</a>
					<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" class="kb-btn-secondary">
						Full Details
					</a>
				</div>
			</div>
		</div>
		<?php
		$html = ob_get_clean();
		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * AJAX Render Wishlist Product Cards.
	 */
	public static function ajax_wishlist_items() {
		$raw_ids = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
		$ids     = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );

		if ( empty( $ids ) ) {
			wp_send_json_success( array( 'html' => '<div class="kb-empty-state"><h3>Your Wishlist is empty</h3><p>Tap the heart icon on any Khubuy product to save it for later.</p><a class="kb-btn-primary" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Explore Products</a></div>' ) );
		}

		$products = wc_get_products(
			array(
				'include' => array_slice( $ids, 0, 24 ),
				'status'  => 'publish',
				'limit'   => 24,
			)
		);

		if ( empty( $products ) ) {
			wp_send_json_success( array( 'html' => '<div class="kb-empty-state"><h3>No saved items found</h3><a class="kb-btn-primary" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Browse Shop</a></div>' ) );
		}

		ob_start();
		echo '<div class="kb-product-grid">';
		foreach ( $products as $product ) {
			echo Khubuy_Shortcodes::render_product_card( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}

	/**
	 * AJAX Newsletter Subscribe.
	 */
	public static function ajax_newsletter_subscribe() {
		check_ajax_referer( 'khubuy_sf_nonce', 'nonce' );
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ) );
		}

		$list = get_option( 'khubuy_newsletter_subscribers', array() );
		if ( ! is_array( $list ) ) {
			$list = array();
		}
		if ( ! in_array( strtolower( $email ), $list, true ) ) {
			$list[] = strtolower( $email );
			update_option( 'khubuy_newsletter_subscribers', $list, false );
		}

		wp_send_json_success( array( 'message' => "You're subscribed! Watch your inbox for Khubuy flash deals." ) );
	}

	/**
	 * Admin Settings Page (Settings -> Khubuy Storefront).
	 */
	public static function register_settings_page() {
		add_options_page(
			'Khubuy Storefront',
			'Khubuy Storefront',
			'manage_options',
			'khubuy-storefront',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings() {
		register_setting( 'khubuy_sf_group', 'khubuy_sf_options', array( __CLASS__, 'sanitize_options' ) );
	}

	public static function sanitize_options( $input ) {
		$clean                            = array();
		$clean['replace_header_footer']   = ! empty( $input['replace_header_footer'] ) ? '1' : '0';
		$clean['free_shipping_threshold'] = isset( $input['free_shipping_threshold'] ) ? absint( $input['free_shipping_threshold'] ) : 1000;
		$clean['announcement_text']       = isset( $input['announcement_text'] ) ? sanitize_text_field( $input['announcement_text'] ) : '';
		$clean['hero_badge']              = isset( $input['hero_badge'] ) ? sanitize_text_field( $input['hero_badge'] ) : '';
		$clean['hero_title']              = isset( $input['hero_title'] ) ? sanitize_text_field( $input['hero_title'] ) : '';
		$clean['hero_subtitle']           = isset( $input['hero_subtitle'] ) ? sanitize_text_field( $input['hero_subtitle'] ) : '';
		$clean['hero_cta_text']           = isset( $input['hero_cta_text'] ) ? sanitize_text_field( $input['hero_cta_text'] ) : 'Shop Print-Ready Tees';
		$clean['hero_cta_url']            = isset( $input['hero_cta_url'] ) ? esc_url_raw( $input['hero_cta_url'] ) : '/product-category/t-shirts-ready-for-print/';
		$clean['hero_image_url']          = isset( $input['hero_image_url'] ) ? esc_url_raw( $input['hero_image_url'] ) : '';
		$clean['whatsapp_number']         = isset( $input['whatsapp_number'] ) ? preg_replace( '/[^0-9]/', '', (string) $input['whatsapp_number'] ) : '27842839292';
		$clean['whatsapp_display']        = isset( $input['whatsapp_display'] ) ? sanitize_text_field( $input['whatsapp_display'] ) : '084 283 9292';
		$clean['whatsapp_popup_delay']    = isset( $input['whatsapp_popup_delay'] ) ? absint( $input['whatsapp_popup_delay'] ) : 15;
		return $clean;
	}

	public static function render_settings_page() {
		$opts = self::get_options();
		$subs = get_option( 'khubuy_newsletter_subscribers', array() );
		?>
		<div class="wrap">
			<h1>Khubuy Storefront Settings</h1>
			<p>Control your Khubuy sticky header, hero banner, and free-delivery threshold. Shortcodes available: <code>[khubuy_homepage]</code>, <code>[khubuy_deals]</code>, <code>[khubuy_wishlist]</code>.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'khubuy_sf_group' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row">Enable Khubuy Sticky Header &amp; Footer</th>
						<td>
							<label>
								<input type="checkbox" name="khubuy_sf_options[replace_header_footer]" value="1" <?php checked( $opts['replace_header_footer'], '1' ); ?> />
								Use the custom Khubuy sticky search header &amp; charcoal footer (hides default Avada header/footer)
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">Free Delivery Threshold (ZAR)</th>
						<td><input type="number" name="khubuy_sf_options[free_shipping_threshold]" value="<?php echo esc_attr( (string) $opts['free_shipping_threshold'] ); ?>" class="small-text" /></td>
					</tr>
					<tr>
						<th scope="row">Top Announcement Bar</th>
						<td><input type="text" name="khubuy_sf_options[announcement_text]" value="<?php echo esc_attr( $opts['announcement_text'] ); ?>" class="large-text" /></td>
					</tr>
					<tr>
						<th scope="row">Hero Eyebrow Badge</th>
						<td><input type="text" name="khubuy_sf_options[hero_badge]" value="<?php echo esc_attr( $opts['hero_badge'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row">Hero Main Headline</th>
						<td><input type="text" name="khubuy_sf_options[hero_title]" value="<?php echo esc_attr( $opts['hero_title'] ); ?>" class="large-text" /></td>
					</tr>
					<tr>
						<th scope="row">Hero Subtitle</th>
						<td><input type="text" name="khubuy_sf_options[hero_subtitle]" value="<?php echo esc_attr( $opts['hero_subtitle'] ); ?>" class="large-text" /></td>
					</tr>
					<tr>
						<th scope="row">Hero CTA Button Text &amp; URL</th>
						<td>
							<input type="text" name="khubuy_sf_options[hero_cta_text]" value="<?php echo esc_attr( $opts['hero_cta_text'] ); ?>" class="regular-text" />
							<input type="text" name="khubuy_sf_options[hero_cta_url]" value="<?php echo esc_attr( $opts['hero_cta_url'] ); ?>" class="regular-text" />
						</td>
					</tr>
					<tr>
						<th scope="row">Hero Campaign Image URL</th>
						<td>
							<input type="url" name="khubuy_sf_options[hero_image_url]" value="<?php echo esc_attr( $opts['hero_image_url'] ); ?>" class="large-text" placeholder="https://khubuy.co.za/wp-content/uploads/..." />
							<p class="description">Swap this image URL anytime to launch a new seasonal campaign banner.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">WhatsApp Number &amp; Popup Delay</th>
						<td>
							<input type="text" name="khubuy_sf_options[whatsapp_number]" value="<?php echo esc_attr( $opts['whatsapp_number'] ); ?>" class="regular-text" placeholder="27842839292" />
							<input type="text" name="khubuy_sf_options[whatsapp_display]" value="<?php echo esc_attr( $opts['whatsapp_display'] ); ?>" class="regular-text" placeholder="084 283 9292" />
							<input type="number" name="khubuy_sf_options[whatsapp_popup_delay]" value="<?php echo esc_attr( (string) $opts['whatsapp_popup_delay'] ); ?>" class="small-text" /> sec delay
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<hr />
			<h2>Custom Tee &amp; Print-On-Demand Requests</h2>
			<?php
			$pod_reqs = get_option( 'khubuy_custom_tee_requests', array() );
			if ( ! empty( $pod_reqs ) && is_array( $pod_reqs ) ) :
				?>
				<table class="widefat striped" style="margin-bottom:24px;">
					<thead>
						<tr>
							<th>Ref / Date</th>
							<th>Customer</th>
							<th>Garment &amp; Specs</th>
							<th>Custom Text / Notes</th>
							<th>Artwork File</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $pod_reqs as $req ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $req['ref'] ?? '' ); ?></strong><br/><small><?php echo esc_html( $req['created_at'] ?? '' ); ?></small></td>
								<td><?php echo esc_html( $req['name'] ?? '' ); ?><br/><?php echo esc_html( $req['phone'] ?? '' ); ?><br/><small><?php echo esc_html( $req['email'] ?? '' ); ?> (<?php echo esc_html( $req['city'] ?? '' ); ?>)</small></td>
								<td><strong><?php echo esc_html( (string) ( $req['qty'] ?? 1 ) ); ?>x <?php echo esc_html( $req['garment'] ?? '' ); ?></strong><br/>Colour: <?php echo esc_html( $req['colour'] ?? '' ); ?> | Size: <?php echo esc_html( $req['size'] ?? '' ); ?><br/>Placement: <?php echo esc_html( $req['placement'] ?? '' ); ?></td>
								<td>Text: <em><?php echo esc_html( $req['text'] ?? '' ); ?></em><br/>Occasion: <?php echo esc_html( $req['occasion'] ?? '' ); ?> (<?php echo esc_html( $req['needed_by'] ?? '' ); ?>)<br/><small><?php echo esc_html( $req['notes'] ?? '' ); ?></small></td>
								<td><?php if ( ! empty( $req['design_url'] ) ) : ?><a href="<?php echo esc_url( $req['design_url'] ); ?>" target="_blank" class="button button-small">Download Artwork</a><?php else : ?><em>Text / Brief only</em><?php endif; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p>No custom tee design requests submitted yet. Form lives at <code>/design-your-tee/</code>.</p>
			<?php endif; ?>
			<hr />
			<h2>Newsletter Subscribers (<?php echo esc_html( (string) count( (array) $subs ) ); ?>)</h2>
			<?php if ( ! empty( $subs ) ) : ?>
				<textarea rows="5" class="large-text" readonly><?php echo esc_textarea( implode( "\n", (array) $subs ) ); ?></textarea>
			<?php else : ?>
				<p>No newsletter subscribers yet.</p>
			<?php endif; ?>
		</div>
		<?php
	}
}

add_action( 'plugins_loaded', array( 'Khubuy_Storefront', 'init' ) );
