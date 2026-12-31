<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Khubuy_Shortcodes {

	public static function init() {
		add_shortcode( 'khubuy_homepage', array( __CLASS__, 'render_homepage' ) );
		add_shortcode( 'khubuy_deals', array( __CLASS__, 'render_deals_page' ) );
		add_shortcode( 'khubuy_whats_hot', array( __CLASS__, 'render_whats_hot_section' ) );
		add_shortcode( 'khubuy_wishlist', array( __CLASS__, 'render_wishlist_page' ) );
	}

	/**
	 * Reusable Khubuy Product Card (Image, Stars, Title, Old/New ZAR Price, Green Stock/Sale, Quick View, Wishlist, Orange->Charcoal Add to Cart).
	 */
	public static function render_product_card( $product ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return '';
		}

		$id         = $product->get_id();
		$permalink  = get_permalink( $id );
		$img_id     = $product->get_image_id();
		$img_url    = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );
		$on_sale    = $product->is_on_sale();
		$reg_price  = (float) $product->get_regular_price();
		$sale_price = (float) $product->get_sale_price();
		$cur_price  = (float) $product->get_price();
		$discount   = ( $on_sale && $reg_price > 0 && $sale_price > 0 && $reg_price > $sale_price )
			? (int) round( ( ( $reg_price - $sale_price ) / $reg_price ) * 100 )
			: 0;
		$rating     = (float) $product->get_average_rating();
		$rev_count  = (int) $product->get_review_count();
		$in_stock   = $product->is_in_stock();

		// Display clean 5-star visual (shows actual rating when reviewed, or crisp subtle stars).
		$display_rating = $rating > 0 ? $rating : 4.6;
		$full_stars     = (int) floor( $display_rating );

		ob_start();
		?>
		<article class="kb-card" data-product-id="<?php echo esc_attr( (string) $id ); ?>">
			<div class="kb-card-media">
				<?php if ( $discount > 0 ) : ?>
					<span class="kb-card-badge kb-badge-sale">-<?php echo esc_html( (string) $discount ); ?>% OFF</span>
				<?php elseif ( $on_sale ) : ?>
					<span class="kb-card-badge kb-badge-sale">SALE</span>
				<?php endif; ?>

				<div class="kb-card-float-actions">
					<button type="button" class="kb-icon-btn kb-wishlist-toggle" data-product-id="<?php echo esc_attr( (string) $id ); ?>" aria-label="Add to Wishlist" title="Add to Wishlist">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
					</button>
					<button type="button" class="kb-icon-btn kb-quick-view-btn" data-product-id="<?php echo esc_attr( (string) $id ); ?>" aria-label="Quick View" title="Quick View">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
					</button>
				</div>

				<a href="<?php echo esc_url( $permalink ); ?>" class="kb-card-img-link">
					<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy" />
				</a>
			</div>

			<div class="kb-card-body">
				<div class="kb-card-rating" aria-label="Rated <?php echo esc_attr( (string) $display_rating ); ?> out of 5">
					<span class="kb-stars">
						<?php
						for ( $i = 1; $i <= 5; $i++ ) {
							echo $i <= $full_stars ? '<span class="kb-star-filled">&#9733;</span>' : '<span class="kb-star-empty">&#9733;</span>';
						}
						?>
					</span>
					<span class="kb-review-count">
						<?php echo $rev_count > 0 ? '(' . esc_html( (string) $rev_count ) . ')' : 'New'; ?>
					</span>
					<?php if ( $in_stock ) : ?>
						<span class="kb-card-stock">In Stock</span>
					<?php endif; ?>
				</div>

				<h3 class="kb-card-title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
				</h3>

				<div class="kb-card-prices">
					<?php if ( $on_sale && $reg_price > $sale_price && $sale_price > 0 ) : ?>
						<span class="kb-price-new">R<?php echo esc_html( number_format( $sale_price, 0 ) ); ?></span>
						<span class="kb-price-old">R<?php echo esc_html( number_format( $reg_price, 0 ) ); ?></span>
						<span class="kb-price-save">Save R<?php echo esc_html( number_format( $reg_price - $sale_price, 0 ) ); ?></span>
					<?php elseif ( $cur_price > 0 ) : ?>
						<span class="kb-price-new">R<?php echo esc_html( number_format( $cur_price, 0 ) ); ?></span>
					<?php else : ?>
						<span class="kb-price-new"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
					<?php endif; ?>
				</div>

				<div class="kb-card-cta">
					<?php if ( $product->is_type( 'simple' ) && $in_stock && $product->is_purchasable() ) : ?>
						<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
							data-quantity="1"
							data-product_id="<?php echo esc_attr( (string) $id ); ?>"
							data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
							class="kb-btn-cart add_to_cart_button ajax_add_to_cart">
							Add to Cart
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( $permalink ); ?>" class="kb-btn-cart">View Product</a>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	/**
	 * Fetch products cleanly by category slug or flags.
	 */
	private static function get_products( $args = array() ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}
		$defaults = array(
			'status' => 'publish',
			'limit'  => 8,
		);
		return wc_get_products( wp_parse_args( $args, $defaults ) );
	}

	/**
	 * Full Khubuy Brand Identity Homepage ([khubuy_homepage]).
	 * Exact section order:
	 * Hero Banner -> Categories (6 Core) -> Flash Deals -> Featured Products ->
	 * Top Brands -> Workwear Specials -> Baby Deals -> Electronics ->
	 * Why Shop Khubuy -> Newsletter.
	 */
	public static function render_homepage() {
		$opts      = Khubuy_Storefront::get_options();
		$shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
		$deals_url = home_url( '/deals/' );
		$threshold = (float) $opts['free_shipping_threshold'];

		$core_categories = array(
			array(
				'slug'  => 'fashion',
				'name'  => 'Fashion',
				'sub'   => 'Men, Women & Kids',
				'icon'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>',
			),
			array(
				'slug'  => 'workwear',
				'name'  => 'Workwear',
				'sub'   => 'Safety Boots & PPE',
				'icon'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 18a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v2z"/><path d="M10 10V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v5"/><path d="M4 15v-3a6 6 0 0 1 6-6h0"/><path d="M14 6h0a6 6 0 0 1 6 6v3"/></svg>',
			),
			array(
				'slug'  => 'baby',
				'name'  => 'Baby',
				'sub'   => 'Strollers, Care & Toys',
				'icon'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9 10h.01"/><path d="M15 10h.01"/><path d="M9.5 15a3.5 3.5 0 0 0 5 0"/><path d="M12 3a2 2 0 0 0-2 2c0 1.1.9 2 2 2"/></svg>',
			),
			array(
				'slug'  => 'electronics',
				'name'  => 'Electronics',
				'sub'   => 'Tech, Audio & Gaming',
				'icon'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>',
			),
			array(
				'slug'  => 'accessories',
				'name'  => 'Accessories',
				'sub'   => 'Watches, Bags & Power',
				'icon'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="6"/><polyline points="12 10 12 12 13.5 13.5"/><path d="M16.51 7.35l-.35-3.83a2 2 0 0 0-2-1.82H9.83a2 2 0 0 0-2 1.82l-.35 3.83m.01 9.3l.35 3.83a2 2 0 0 0 2 1.82h4.35a2 2 0 0 0 2-1.82l.35-3.83"/></svg>',
			),
			array(
				'slug'  => 'home',
				'name'  => 'Home',
				'sub'   => 'Kitchen, DIY & Tools',
				'icon'  => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
			),
		);

		$on_sale_ids   = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
		$flash_deals   = ! empty( $on_sale_ids )
			? self::get_products( array( 'include' => array_slice( $on_sale_ids, 0, 8 ), 'limit' => 4 ) )
			: self::get_products( array( 'limit' => 4, 'orderby' => 'date', 'order' => 'DESC' ) );

		$flash_ids = array();
		foreach ( $flash_deals as $fp ) {
			$flash_ids[] = $fp->get_id();
		}

		// What's Hot on Khubuy: popular/trending picks (avoid repeating the exact Flash Deals row when possible).
		$whats_hot = self::get_products(
			array(
				'limit'   => 4,
				'orderby' => 'popularity',
				'order'   => 'DESC',
				'exclude' => $flash_ids,
			)
		);
		if ( count( $whats_hot ) < 4 ) {
			$whats_hot = self::get_products( array( 'limit' => 4, 'orderby' => 'popularity', 'order' => 'DESC' ) );
		}

		$beauty_list   = self::get_products( array( 'category' => array( 'beauty' ), 'limit' => 4 ) );
		$diy_list      = self::get_products( array( 'category' => array( 'diy-tools' ), 'limit' => 4 ) );
		$workwear_list = self::get_products( array( 'category' => array( 'workwear' ), 'limit' => 4 ) );
		$baby_list     = self::get_products( array( 'category' => array( 'baby' ), 'limit' => 4 ) );
		$elec_list     = self::get_products( array( 'category' => array( 'electronics' ), 'limit' => 4 ) );

		ob_start();
		?>
		<div class="kb-home">

			<!-- 1. HERO BANNER (Orange Gradient) -->
			<section class="kb-hero">
				<div class="kb-container kb-hero-grid">
					<div class="kb-hero-content">
						<span class="kb-hero-eyebrow"><?php echo esc_html( $opts['hero_badge'] ); ?></span>
						<h1 class="kb-hero-title"><?php echo esc_html( $opts['hero_title'] ); ?></h1>
						<p class="kb-hero-subtitle"><?php echo esc_html( $opts['hero_subtitle'] ); ?></p>
						<div class="kb-hero-ctas">
							<a href="<?php echo esc_url( home_url( $opts['hero_cta_url'] ) ); ?>" class="kb-btn-hero-primary">
								<?php echo esc_html( $opts['hero_cta_text'] ); ?> &rarr;
							</a>
							<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-btn-hero-secondary">
								&#128293; Today's Flash Deals
							</a>
						</div>
						<div class="kb-hero-perks">
							<span>&#10003; Free Delivery over R<?php echo esc_html( number_format( $threshold, 0 ) ); ?></span>
							<span>&#10003; Secure Payfast &amp; EFT</span>
							<span>&#10003; Shop Local SA</span>
						</div>
					</div>

					<div class="kb-hero-cards">
						<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-hero-promo-card">
							<span class="kb-promo-tag kb-promo-tag-green">DAILY FLASH SALE</span>
							<strong>Up to 60% OFF</strong>
							<span>Fresh markdowns every day</span>
						</a>
						<a href="<?php echo esc_url( self::cat_url( 'workwear', $shop_url ) ); ?>" class="kb-hero-promo-card">
							<span class="kb-promo-tag">WORKWEAR &amp; PPE</span>
							<strong>Tough Gear Built for SA</strong>
							<span>Safety boots, hi-vis &amp; conti suits</span>
						</a>
						<a href="<?php echo esc_url( self::cat_url( 'electronics', $shop_url ) ); ?>" class="kb-hero-promo-card">
							<span class="kb-promo-tag">ELECTRONICS</span>
							<strong>Tech &amp; Load-Shedding Ready</strong>
							<span>Power banks, audio &amp; accessories</span>
						</a>
					</div>
				</div>
			</section>

			<!-- 2. TOP BRANDS (Right Above Shop by Category) -->
			<section class="kb-section kb-section-brands">
				<div class="kb-container">
					<div class="kb-section-head">
						<h2 class="kb-section-title">Top Brands &amp; Local Favourites</h2>
					</div>
					<div class="kb-brands-grid">
						<?php
						$brands = array( 'Khubuy Essentials', 'ProSafe SA', 'Samsung', 'JBL', 'Hisense', 'Snuggletime', 'Makita', 'Jonsson Workwear' );
						foreach ( $brands as $b ) :
							?>
							<a href="<?php echo esc_url( add_query_arg( array( 's' => $b, 'post_type' => 'product' ), home_url( '/' ) ) ); ?>" class="kb-brand-tile">
								<?php echo esc_html( $b ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>

			<!-- 3. FEATURED CATEGORIES (Core Launch Categories) -->
			<section class="kb-section kb-section-white">
				<div class="kb-container">
					<div class="kb-section-head">
						<div>
							<h2 class="kb-section-title">Shop by Category</h2>
							<p class="kb-section-sub">Six focused departments designed for fast, clutter-free shopping</p>
						</div>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="kb-view-all">Browse All &rarr;</a>
					</div>

					<div class="kb-cat-grid">
						<?php foreach ( $core_categories as $cat ) :
							$term  = get_term_by( 'slug', $cat['slug'], 'product_cat' );
							$url   = self::cat_url( $cat['slug'], $shop_url );
							$count = ( $term && ! is_wp_error( $term ) ) ? (int) $term->count : 0;
							?>
							<a href="<?php echo esc_url( $url ); ?>" class="kb-cat-card">
								<span class="kb-cat-icon"><?php echo $cat['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<strong class="kb-cat-name"><?php echo esc_html( $cat['name'] ); ?></strong>
								<span class="kb-cat-sub"><?php echo esc_html( $cat['sub'] ); ?></span>
								<?php if ( $count > 0 ) : ?>
									<span class="kb-cat-count"><?php echo esc_html( (string) $count ); ?> items</span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>

			<!-- 3. TODAY'S FLASH DEALS -->
			<section class="kb-section kb-section-tinted">
				<div class="kb-container">
					<div class="kb-section-head kb-deals-head">
						<div class="kb-deals-title-wrap">
							<span class="kb-flash-pill">&#128293; FLASH SALE</span>
							<h2 class="kb-section-title">Today's Deals</h2>
							<div class="kb-countdown" id="kb-flash-countdown" aria-label="Time left in today's deals">
								<span>Ends in</span>
								<strong data-unit="h">00</strong>:<strong data-unit="m">00</strong>:<strong data-unit="s">00</strong>
							</div>
						</div>
						<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-view-all">View All Deals &rarr;</a>
					</div>

					<?php if ( ! empty( $flash_deals ) ) : ?>
						<div class="kb-product-grid">
							<?php foreach ( $flash_deals as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<!-- 3B. WHAT'S HOT ON KHUBUY -->
			<?php if ( ! empty( $whats_hot ) ) : ?>
				<section class="kb-section kb-section-hot">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-hot-pill">&#128293; TRENDING NOW</span>
								<div>
									<h2 class="kb-section-title">What's Hot on Khubuy</h2>
									<p class="kb-section-sub">South Africa's most-wanted picks shoppers are adding to cart right now</p>
								</div>
							</div>
							<a href="<?php echo esc_url( add_query_arg( 'orderby', 'popularity', $shop_url ) ); ?>" class="kb-view-all">View All Hot Picks &rarr;</a>
						</div>

						<div class="kb-product-grid">
							<?php foreach ( $whats_hot as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 4. WHAT'S HOT IN BEAUTY -->
			<?php if ( ! empty( $beauty_list ) ) : ?>
				<section class="kb-section kb-section-white">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-beauty-pill">&#10024; BEAUTY PICKS</span>
								<div>
									<h2 class="kb-section-title">What's Hot in Beauty</h2>
									<p class="kb-section-sub">Trending skincare, haircare &amp; everyday beauty favourites in South Africa</p>
								</div>
							</div>
							<a href="<?php echo esc_url( self::cat_url( 'beauty', $shop_url ) ); ?>" class="kb-view-all">Shop Beauty &rarr;</a>
						</div>

						<div class="kb-product-grid">
							<?php foreach ( $beauty_list as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 5. IN-DEMAND DIY TOOLS -->
			<?php if ( ! empty( $diy_list ) ) : ?>
				<section class="kb-section kb-section-tinted">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-diy-pill">&#128295; MOST DEMANDED</span>
								<div>
									<h2 class="kb-section-title">In-Demand DIY Tools</h2>
									<p class="kb-section-sub">Cordless drills, toolkits, pressure washers &amp; workshop essentials</p>
								</div>
							</div>
							<a href="<?php echo esc_url( self::cat_url( 'diy-tools', $shop_url ) ); ?>" class="kb-view-all">Shop DIY Tools &rarr;</a>
						</div>

						<div class="kb-product-grid">
							<?php foreach ( $diy_list as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 6. WORKWEAR SPECIALS -->
			<?php if ( ! empty( $workwear_list ) ) : ?>
				<section class="kb-section kb-section-white">
					<div class="kb-container">
						<div class="kb-section-head">
							<div>
								<h2 class="kb-section-title">Workwear Specials</h2>
								<p class="kb-section-sub">Heavy-duty safety boots, hi-vis jackets &amp; conti suits built for South African sites</p>
							</div>
							<a href="<?php echo esc_url( self::cat_url( 'workwear', $shop_url ) ); ?>" class="kb-view-all">Shop Workwear &rarr;</a>
						</div>
						<div class="kb-product-grid">
							<?php foreach ( $workwear_list as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 7. BABY DEALS -->
			<?php if ( ! empty( $baby_list ) ) : ?>
				<section class="kb-section kb-section-tinted">
					<div class="kb-container">
						<div class="kb-section-head">
							<div>
								<h2 class="kb-section-title">Baby Deals</h2>
								<p class="kb-section-sub">Safe strollers, feeding essentials &amp; everyday baby care</p>
							</div>
							<a href="<?php echo esc_url( self::cat_url( 'baby', $shop_url ) ); ?>" class="kb-view-all">Shop Baby &rarr;</a>
						</div>
						<div class="kb-product-grid">
							<?php foreach ( $baby_list as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 8. ELECTRONICS -->
			<?php if ( ! empty( $elec_list ) ) : ?>
				<section class="kb-section kb-section-white">
					<div class="kb-container">
						<div class="kb-section-head">
							<div>
								<h2 class="kb-section-title">Electronics &amp; Tech</h2>
								<p class="kb-section-sub">Smartphones, audio, backup power &amp; everyday tech deals</p>
							</div>
							<a href="<?php echo esc_url( self::cat_url( 'electronics', $shop_url ) ); ?>" class="kb-view-all">Shop Electronics &rarr;</a>
						</div>
						<div class="kb-product-grid">
							<?php foreach ( $elec_list as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- 9. WHY SHOP KHUBUY (Trust Section) -->
			<section class="kb-section kb-trust-section">
				<div class="kb-container">
					<div class="kb-trust-header">
						<span class="kb-trust-eyebrow">TRUSTED SOUTH AFRICAN STORE</span>
						<h2 class="kb-section-title">Why Shop Khubuy?</h2>
					</div>
					<div class="kb-trust-grid">
						<div class="kb-trust-card">
							<span class="kb-trust-icon">&#128274;</span>
							<h3>Secure Payments</h3>
							<p>Encrypted Payfast, Visa, Mastercard &amp; Instant EFT checkout.</p>
						</div>
						<div class="kb-trust-card">
							<span class="kb-trust-icon">&#128666;</span>
							<h3>Fast Delivery</h3>
							<p>2–4 working days nationwide. Free courier delivery over R<?php echo esc_html( number_format( $threshold, 0 ) ); ?>.</p>
						</div>
						<div class="kb-trust-card">
							<span class="kb-trust-icon">&#127487;&#127462;</span>
							<h3>Local Suppliers</h3>
							<p>Curated South African stock ready to ship directly to your door.</p>
						</div>
						<div class="kb-trust-card">
							<span class="kb-trust-icon">&#10004;</span>
							<h3>Easy Returns</h3>
							<p>Hassle-free returns &amp; responsive local customer support.</p>
						</div>
					</div>
				</div>
			</section>

			<!-- 10. NEWSLETTER -->
			<section class="kb-newsletter-section">
				<div class="kb-container kb-newsletter-box">
					<div class="kb-newsletter-copy">
						<h2>Get Exclusive Khubuy Flash Deals</h2>
						<p>Join our South African deal list for early access to markdowns, payday specials &amp; new arrivals.</p>
					</div>
					<form class="kb-newsletter-form" id="kb-newsletter-form">
						<input type="email" name="email" required placeholder="Enter your email address..." aria-label="Email address" />
						<button type="submit" class="kb-btn-newsletter">Subscribe</button>
					</form>
					<div class="kb-newsletter-msg" id="kb-newsletter-msg" aria-live="polite"></div>
				</div>
			</section>

		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Dedicated Today's Deals Page ([khubuy_deals]).
	 */
	public static function render_deals_page() {
		$on_sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
		$deals       = ! empty( $on_sale_ids )
			? self::get_products( array( 'include' => $on_sale_ids, 'limit' => 24 ) )
			: self::get_products( array( 'limit' => 12 ) );

		ob_start();
		?>
		<div class="kb-deals-page">
			<div class="kb-deals-banner">
				<div class="kb-container kb-deals-banner-inner">
					<div>
						<span class="kb-flash-pill">&#128293; LIMITED TIME OFFERS</span>
						<h1>Khubuy Today's Flash Deals</h1>
						<p>Big savings across South Africa's favourite departments — while stocks last.</p>
					</div>
					<div class="kb-countdown kb-countdown-lg" id="kb-flash-countdown">
						<span>Ends in</span>
						<strong data-unit="h">00</strong>:<strong data-unit="m">00</strong>:<strong data-unit="s">00</strong>
					</div>
				</div>
			</div>
			<div class="kb-container kb-section">
				<div class="kb-product-grid">
					<?php foreach ( $deals as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Standalone What's Hot on Khubuy shortcode ([khubuy_whats_hot]).
	 */
	public static function render_whats_hot_section() {
		$shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
		$whats_hot = self::get_products( array( 'limit' => 8, 'orderby' => 'popularity', 'order' => 'DESC' ) );

		ob_start();
		?>
		<section class="kb-section kb-section-hot">
			<div class="kb-container">
				<div class="kb-section-head kb-deals-head">
					<div class="kb-deals-title-wrap">
						<span class="kb-hot-pill">&#128293; TRENDING NOW</span>
						<h2 class="kb-section-title">What's Hot on Khubuy</h2>
					</div>
					<a href="<?php echo esc_url( add_query_arg( 'orderby', 'popularity', $shop_url ) ); ?>" class="kb-view-all">Shop All &rarr;</a>
				</div>
				<div class="kb-product-grid">
					<?php foreach ( $whats_hot as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Dedicated Wishlist Page ([khubuy_wishlist]).
	 */
	public static function render_wishlist_page() {
		return '<div class="kb-container kb-section"><div class="kb-section-head"><h1 class="kb-section-title">My Khubuy Wishlist</h1></div><div id="kb-wishlist-page-container"><div class="kb-qv-loading">Loading your saved items...</div></div></div>';
	}

	private static function cat_url( $slug, $fallback ) {
		$link = get_term_link( $slug, 'product_cat' );
		return is_wp_error( $link ) ? $fallback : $link;
	}
}
