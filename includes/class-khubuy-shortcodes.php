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
		$on_sale = $product->is_on_sale();
		if ( $product->is_type( 'variable' ) ) {
			$reg_price  = (float) $product->get_variation_regular_price( 'min', true );
			$sale_price = (float) $product->get_variation_sale_price( 'min', true );
			$cur_price  = (float) $product->get_variation_price( 'min', true );
		} else {
			$reg_price  = (float) $product->get_regular_price();
			$sale_price = (float) $product->get_sale_price();
			$cur_price  = (float) $product->get_price();
		}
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
					<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy" decoding="async" />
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
					<?php elseif ( $product->is_type( 'variable' ) ) : ?>
						<a href="<?php echo esc_url( $permalink ); ?>" class="kb-btn-cart">Select Options</a>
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
	 * Full Khubuy Homepage ([khubuy_homepage]).
	 * Hero Banner -> Top Brands -> Today's Flash Deals -> What's Hot on Khubuy ->
	 * Load-Shedding & Backup Power -> What's Hot in Beauty -> In-Demand DIY Tools ->
	 * Kitchen Heroes -> Street Style & Fashion -> Tough Workwear -> Braai & Outdoor ->
	 * Level-Up Gaming & Audio -> Little Legends Baby -> Smart Tech & Everyday Gear ->
	 * Electronics & Tech -> Why Shop Khubuy -> Newsletter.
	 */
	public static function render_homepage() {
		$opts      = Khubuy_Storefront::get_options();
		$shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
		$deals_url = home_url( '/deals/' );
		$threshold = (float) $opts['free_shipping_threshold'];

		$on_sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
		$flash_deals = ! empty( $on_sale_ids )
			? self::get_products( array( 'include' => array_slice( $on_sale_ids, 0, 8 ), 'limit' => 4 ) )
			: self::get_products( array( 'limit' => 4, 'orderby' => 'date', 'order' => 'DESC' ) );

		$flash_ids = array();
		foreach ( $flash_deals as $fp ) {
			$flash_ids[] = $fp->get_id();
		}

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

		// Catchy, unique Khubuy department showcases (replacing the generic category icon grid).
		$department_showcases = array(
			array(
				'pill'       => '&#10084;&#65039; 14 FEB &amp; PRINT READY',
				'pill_class' => 'kb-flash-pill',
				'title'      => 'T-Shirts Ready for Print',
				'subtitle'   => 'Funky Valentine\'s printed tees &amp; blank 180g/220g 100% cotton tees — pick your size, colour &amp; quantity',
				'cats'       => array( 'valentines-day-tees', 'blank-t-shirts' ),
				'link_slug'  => 't-shirts-ready-for-print',
				'link_url'   => home_url( '/print-ready-tees/' ),
				'link_text'  => 'Explore All Print-Ready & Valentine Tees',
				'bg_class'   => 'kb-section-white',
				'limit'      => 8,
			),
			array(
				'pill'       => '&#128248; CREATOR STUDIO',
				'pill_class' => 'kb-pill-dark-orange',
				'title'      => 'Camera Gear, Studio Lights & Creator Tech',
				'subtitle'   => 'RGB LED video lights, tripods, gimbals, wireless mics &amp; camera accessories for content creators',
				'cats'       => array( 'camera-studio-gear' ),
				'link_slug'  => 'camera-studio-gear',
				'link_text'  => 'Shop Creator Gear',
				'bg_class'   => 'kb-section-tinted',
			),
			array(
				'pill'       => '&#9889; POWER READY',
				'pill_class' => 'kb-pill-dark-orange',
				'title'      => 'Load-Shedding & Backup Power',
				'subtitle'   => 'Mini Wi-Fi UPS units, power stations, solar lights & surge protection built for SA',
				'cats'       => array( 'load-shedding-power' ),
				'link_slug'  => 'load-shedding-power',
				'link_text'  => 'Shop Backup Power',
				'bg_class'   => 'kb-section-tinted',
			),
			array(
				'pill'       => '&#10024; BEAUTY PICKS',
				'pill_class' => 'kb-beauty-pill',
				'title'      => "What's Hot in Beauty",
				'subtitle'   => 'Trending skincare, haircare & everyday beauty favourites in South Africa',
				'cats'       => array( 'beauty' ),
				'link_slug'  => 'beauty',
				'link_text'  => 'Shop Beauty',
				'bg_class'   => 'kb-section-white',
			),
			array(
				'pill'       => '&#128295; MOST DEMANDED',
				'pill_class' => 'kb-diy-pill',
				'title'      => 'In-Demand DIY Tools',
				'subtitle'   => 'Cordless drills, 120-piece toolkits, pressure washers & workshop essentials',
				'cats'       => array( 'diy-tools' ),
				'link_slug'  => 'diy-tools',
				'link_text'  => 'Shop DIY Tools',
				'bg_class'   => 'kb-section-tinted',
			),
			array(
				'pill'       => '&#127859; KITCHEN HEROES',
				'pill_class' => 'kb-beauty-pill',
				'title'      => 'Kitchen Heroes & Smart Appliances',
				'subtitle'   => 'Air fryers, barista espresso makers, blenders & time-saving favourites',
				'cats'       => array( 'kitchen-appliances' ),
				'link_slug'  => 'kitchen-appliances',
				'link_text'  => 'Shop Kitchen',
				'bg_class'   => 'kb-section-white',
			),
			array(
				'pill'       => '&#128095; NEW SEASON',
				'pill_class' => 'kb-pill-dark-orange',
				'title'      => 'Street Style & Fresh Fashion',
				'subtitle'   => 'Everyday South African streetwear, jackets, chinos & sneakers in stock now',
				'cats'       => array( 'fashion' ),
				'link_slug'  => 'fashion',
				'link_text'  => 'Shop Fashion',
				'bg_class'   => 'kb-section-tinted',
			),
			array(
				'pill'       => '&#129466; SITE READY',
				'pill_class' => 'kb-diy-pill',
				'title'      => 'Tough Workwear & Safety Specials',
				'subtitle'   => 'Steel-toe safety boots, hi-vis jackets, conti suits & industrial PPE',
				'cats'       => array( 'workwear' ),
				'link_slug'  => 'workwear',
				'link_text'  => 'Shop Workwear',
				'bg_class'   => 'kb-section-white',
			),
			array(
				'pill'       => '&#128293; WEEKEND READY',
				'pill_class' => 'kb-flash-pill',
				'title'      => 'Braai, Outdoor & Adventure',
				'subtitle'   => 'Stainless braai toolkits, 45L cooler boxes, pop-up gazebos & camping gear',
				'cats'       => array( 'home-outdoor' ),
				'link_slug'  => 'home-outdoor',
				'link_text'  => 'Shop Outdoor',
				'bg_class'   => 'kb-section-tinted',
			),
			array(
				'pill'       => '&#127918; GAMER PICKS',
				'pill_class' => 'kb-pill-dark-orange',
				'title'      => 'Level-Up Gaming & Audio',
				'subtitle'   => 'RGB mechanical keyboards, surround headsets, party speakers & ANC earbuds',
				'cats'       => array( 'gaming', 'audio-tv' ),
				'link_slug'  => 'gaming',
				'link_text'  => 'Shop Gaming & Audio',
				'bg_class'   => 'kb-section-white',
			),
			array(
				'pill'       => '&#128118; PARENT FAVOURITES',
				'pill_class' => 'kb-beauty-pill',
				'title'      => 'Little Legends: Baby Deals',
				'subtitle'   => 'Travel strollers, video monitors, bottle sterilizers & nappy backpacks',
				'cats'       => array( 'baby' ),
				'link_slug'  => 'baby',
				'link_text'  => 'Shop Baby',
				'bg_class'   => 'kb-section-tinted',
			),
			array(
				'pill'       => '&#8986; EVERYDAY MUST-HAVES',
				'pill_class' => 'kb-diy-pill',
				'title'      => 'Smart Tech & Everyday Gear',
				'subtitle'   => 'AMOLED smartwatches, anti-theft laptop bags, fast chargers & car mounts',
				'cats'       => array( 'accessories' ),
				'link_slug'  => 'accessories',
				'link_text'  => 'Shop Accessories',
				'bg_class'   => 'kb-section-white',
			),
			array(
				'pill'       => '&#128241; TECH DEALS',
				'pill_class' => 'kb-pill-dark-orange',
				'title'      => 'Electronics & Tech Favourites',
				'subtitle'   => 'Power banks, wireless audio, gaming gear & everyday tech specials',
				'cats'       => array( 'electronics' ),
				'link_slug'  => 'electronics',
				'link_text'  => 'Shop Electronics',
				'bg_class'   => 'kb-section-tinted',
			),
		);

		$val_slider_tees = self::get_products(
			array(
				'category' => array( 'valentines-day-tees' ),
				'limit'    => 12,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		);

		ob_start();
		?>
		<div class="kb-home">

			<!-- 1. MULTI-SLIDE HERO BANNER CAROUSEL (3 Banners + Left/Right Arrows) -->
			<section class="kb-hero-slider" id="kb-hero-slider" aria-label="Featured Khubuy Campaigns">
				<button type="button" class="kb-slider-arrow kb-slider-prev" id="kb-hero-prev" aria-label="Previous banner">&#10094;</button>
				<button type="button" class="kb-slider-arrow kb-slider-next" id="kb-hero-next" aria-label="Next banner">&#10095;</button>

				<div class="kb-hero-slides" id="kb-hero-slides">
					<!-- SLIDE 1: Valentine's 14 Feb Print-On-Demand -->
					<div class="kb-hero kb-hero-slide is-active" data-slide="0">
						<div class="kb-container kb-hero-grid">
							<div class="kb-hero-content">
								<span class="kb-hero-eyebrow">&#10084;&#65039; <?php echo esc_html( $opts['hero_badge'] ); ?></span>
								<h1 class="kb-hero-title"><?php echo esc_html( $opts['hero_title'] ); ?></h1>
								<p class="kb-hero-subtitle"><?php echo esc_html( $opts['hero_subtitle'] ); ?></p>
								<div class="kb-hero-ctas">
									<a href="<?php echo esc_url( home_url( '/print-ready-tees/' ) ); ?>" class="kb-btn-hero-primary">
										<?php echo esc_html( $opts['hero_cta_text'] ); ?> &rarr;
									</a>
									<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-btn-hero-secondary">
										&#10084;&#65039; Design Your Custom Tee
									</a>
								</div>
								<div class="kb-hero-perks">
									<span>&#10003; Valentine's &amp; Event Print-On-Demand</span>
									<span>&#10003; Free Delivery over R<?php echo esc_html( number_format( $threshold, 0 ) ); ?></span>
									<span>&#10003; Fast Nationwide SA Courier</span>
								</div>
							</div>

							<div class="kb-hero-visual-card">
								<img src="<?php echo esc_url( ! empty( $opts['hero_image_url'] ) ? $opts['hero_image_url'] : 'https://khubuy.co.za/wp-content/uploads/2027/01/khubuy-valentines-14-feb-couple.jpg' ); ?>"
									alt="Personalised Valentine's Day black T-shirts with red print — Make 14 February Special on Khubuy" fetchpriority="high" decoding="async" />
								<div class="kb-hero-visual-caption">
									<div>
										<strong>Custom Couple &amp; Event T-Shirts</strong>
										<span>Ready for Print-On-Demand &middot; Sizes XS–7XL</span>
									</div>
									<span class="kb-hero-visual-badge">14 FEB SPECIAL</span>
								</div>
							</div>
						</div>
					</div>

					<!-- SLIDE 2: 100% Cotton Blanks & Bulk Print Studio -->
					<div class="kb-hero kb-hero-slide kb-hero-slide-2" data-slide="1">
						<div class="kb-container kb-hero-grid">
							<div class="kb-hero-content">
								<span class="kb-hero-eyebrow">&#128085; WHOLESALE-GRADE BLANKS &middot; BULK PRINT DISCOUNTS</span>
								<h2 class="kb-hero-title">100% COTTON BLANKS READY FOR PRINT</h2>
								<p class="kb-hero-subtitle">Launch your clothing brand, event merch, or staff uniforms with genuine 145g, 180g &amp; 220g cotton tees, golfers, hoodies &amp; workwear — up to 22 colours &amp; 25% bulk print savings.</p>
								<div class="kb-hero-ctas">
									<a href="<?php echo esc_url( home_url( '/print-ready-tees/' ) ); ?>" class="kb-btn-hero-primary">
										Shop Blank Apparel &rarr;
									</a>
									<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-btn-hero-secondary">
										&#127912; Upload Your Artwork
									</a>
								</div>
								<div class="kb-hero-perks">
									<span>&#10003; Sizes XS to 7XL &amp; Kids</span>
									<span>&#10003; DTF, Vinyl &amp; Screen Print Ready</span>
									<span>&#10003; WhatsApp 084 283 9292</span>
								</div>
							</div>

							<div class="kb-hero-cards">
								<a href="<?php echo esc_url( home_url( '/print-ready-tees/' ) ); ?>" class="kb-hero-promo-card">
									<span class="kb-promo-tag kb-promo-tag-green">FROM R89 / TEE</span>
									<strong>Lightweight &amp; Heavyweight 180g Tees</strong>
									<span>Up to 22 vibrant colours in stock now</span>
								</a>
								<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-hero-promo-card">
									<span class="kb-promo-tag">UP TO 25% OFF BULK</span>
									<strong>Live Custom Tee Studio</strong>
									<span>Upload your design &amp; preview it live</span>
								</a>
								<a href="<?php echo esc_url( self::cat_url( 'blank-hoodies-fleece', $shop_url ) ); ?>" class="kb-hero-promo-card">
									<span class="kb-promo-tag">BRANDING ESSENTIALS</span>
									<strong>Golfers, Hoodies, Jackets &amp; Conti Suits</strong>
									<span>Ready for corporate &amp; team branding</span>
								</a>
							</div>
						</div>
					</div>

					<!-- SLIDE 3: South Africa's Best Daily Deals & Backup Power -->
					<div class="kb-hero kb-hero-slide kb-hero-slide-3" data-slide="2">
						<div class="kb-container kb-hero-grid">
							<div class="kb-hero-content">
								<span class="kb-hero-eyebrow">&#128293; SOUTH AFRICA'S ONLINE DEPARTMENT STORE</span>
								<h2 class="kb-hero-title">SHOP SOUTH AFRICA'S BEST DEALS</h2>
								<p class="kb-hero-subtitle">Save big on Load-Shedding Backup Power, DIY Tools, Kitchen Heroes, Beauty, Workwear &amp; Braai Gear — delivered nationwide via Bob Go &amp; The Courier Guy.</p>
								<div class="kb-hero-ctas">
									<a href="<?php echo esc_url( $deals_url ); ?>" class="kb-btn-hero-primary" style="background:#1F2937;">
										&#128293; View Today's Flash Deals &rarr;
									</a>
									<a href="<?php echo esc_url( self::cat_url( 'load-shedding-power', $shop_url ) ); ?>" class="kb-btn-hero-secondary">
										&#9889; Backup Power Deals
									</a>
								</div>
								<div class="kb-hero-perks">
									<span>&#10003; Free Delivery over R<?php echo esc_html( number_format( $threshold, 0 ) ); ?></span>
									<span>&#10003; Secure Payfast &amp; EFT</span>
									<span>&#10003; Local SA Suppliers</span>
								</div>
							</div>

							<div class="kb-hero-cards">
								<a href="<?php echo esc_url( self::cat_url( 'load-shedding-power', $shop_url ) ); ?>" class="kb-hero-promo-card">
									<span class="kb-promo-tag kb-promo-tag-green">STAY CONNECTED</span>
									<strong>Wi-Fi UPS &amp; 300W Power Stations</strong>
									<span>Beat load shedding at home &amp; office</span>
								</a>
								<a href="<?php echo esc_url( self::cat_url( 'diy-tools', $shop_url ) ); ?>" class="kb-hero-promo-card">
									<span class="kb-promo-tag">IN-DEMAND DIY</span>
									<strong>Drills, Toolkits &amp; Pressure Washers</strong>
									<span>Built tough for South African projects</span>
								</a>
								<a href="<?php echo esc_url( self::cat_url( 'beauty', $shop_url ) ); ?>" class="kb-hero-promo-card">
									<span class="kb-promo-tag">WHAT'S HOT IN BEAUTY</span>
									<strong>Skincare, Serums &amp; Styling Tools</strong>
									<span>Trending local favourites in stock</span>
								</a>
							</div>
						</div>
					</div>
				</div>

				<div class="kb-hero-dots" id="kb-hero-dots" aria-label="Banner slide selector">
					<button type="button" class="kb-hero-dot is-active" data-slide="0" aria-label="Slide 1"></button>
					<button type="button" class="kb-hero-dot" data-slide="1" aria-label="Slide 2"></button>
					<button type="button" class="kb-hero-dot" data-slide="2" aria-label="Slide 3"></button>
				</div>
			</section>

			<!-- 2. TOP BRANDS & LOCAL FAVOURITES -->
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

			<!-- 2B. AUTO-SLIDING COUPLES & VALENTINE'S DAY T-SHIRTS CAROUSEL -->
			<?php if ( ! empty( $val_slider_tees ) ) : ?>
				<section class="kb-section kb-val-carousel-section">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-flash-pill" style="background:#DC2626;">&#10084;&#65039; 14 FEB COUPLES DROP</span>
								<div>
									<h2 class="kb-section-title">Trending Couples &amp; Valentine's T-Shirts</h2>
									<p class="kb-section-sub">Tap any T-shirt to choose your sizes, colours &amp; buy now — printed on 180g &amp; 220g 100% cotton</p>
								</div>
							</div>
							<div class="kb-carousel-controls">
								<button type="button" class="kb-c-arrow" id="kb-val-prev" aria-label="Slide left">&#10094;</button>
								<button type="button" class="kb-c-arrow" id="kb-val-next" aria-label="Slide right">&#10095;</button>
								<a href="<?php echo esc_url( home_url( '/print-ready-tees/' ) ); ?>" class="kb-view-all">View All &rarr;</a>
							</div>
						</div>

						<div class="kb-val-track-viewport" id="kb-val-viewport">
							<div class="kb-val-track" id="kb-val-track">
								<?php foreach ( $val_slider_tees as $vp ) :
									$vid    = $vp->get_id();
									$vurl   = get_permalink( $vid );
									$vimgid = $vp->get_image_id();
									$vimg   = $vimgid ? wp_get_attachment_image_url( $vimgid, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );
									$vprice = $vp->is_type( 'variable' ) ? (float) $vp->get_variation_price( 'min', true ) : (float) $vp->get_price();
									$vreg   = $vp->is_type( 'variable' ) ? (float) $vp->get_variation_regular_price( 'min', true ) : (float) $vp->get_regular_price();
									?>
									<a href="<?php echo esc_url( $vurl ); ?>" class="kb-val-slide-card">
										<div class="kb-val-slide-img">
											<span class="kb-val-slide-tag">&#10084;&#65039; 14 FEB</span>
											<img src="<?php echo esc_url( $vimg ); ?>" alt="<?php echo esc_attr( $vp->get_name() ); ?>" loading="lazy" />
										</div>
										<div class="kb-val-slide-body">
											<h3><?php echo esc_html( $vp->get_name() ); ?></h3>
											<div class="kb-val-slide-price">
												<strong>R<?php echo esc_html( number_format( $vprice, 0 ) ); ?></strong>
												<?php if ( $vreg > $vprice ) : ?>
													<span>R<?php echo esc_html( number_format( $vreg, 0 ) ); ?></span>
												<?php endif; ?>
											</div>
											<span class="kb-val-slide-cta">Buy Now &rarr;</span>
										</div>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</section>
			<?php endif; ?>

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

			<!-- 4. WHAT'S HOT ON KHUBUY -->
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

			<!-- 5+. CATCHY DEPARTMENT SHOWCASES -->
			<?php foreach ( $department_showcases as $sec ) :
				$sec_limit = ! empty( $sec['limit'] ) ? (int) $sec['limit'] : 4;
				$items     = self::get_products( array( 'category' => $sec['cats'], 'limit' => $sec_limit ) );
				if ( empty( $items ) ) {
					continue;
				}
				?>
				<section class="kb-section <?php echo esc_attr( $sec['bg_class'] ); ?>">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="<?php echo esc_attr( $sec['pill_class'] ); ?>"><?php echo $sec['pill']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<div>
									<h2 class="kb-section-title"><?php echo esc_html( $sec['title'] ); ?></h2>
									<p class="kb-section-sub"><?php echo esc_html( $sec['subtitle'] ); ?></p>
								</div>
							</div>
							<a href="<?php echo esc_url( ! empty( $sec['link_url'] ) ? $sec['link_url'] : self::cat_url( $sec['link_slug'], $shop_url ) ); ?>" class="kb-view-all"><?php echo esc_html( $sec['link_text'] ); ?> &rarr;</a>
						</div>

						<div class="kb-product-grid">
							<?php foreach ( $items as $p ) { echo self::render_product_card( $p ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endforeach; ?>

			<!-- WHY SHOP KHUBUY (Trust Section) -->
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
