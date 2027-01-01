<?php
/**
 * Khubuy Print-On-Demand Custom Tee Designer Form ([khubuy_custom_tee_form])
 * & Dedicated Print-Ready / Valentine's Tees Showcase Page ([khubuy_print_ready_shop]).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Khubuy_Custom_Tees {

	public static function init() {
		add_shortcode( 'khubuy_custom_tee_form', array( __CLASS__, 'render_custom_tee_form' ) );
		add_shortcode( 'khubuy_print_ready_shop', array( __CLASS__, 'render_print_ready_shop' ) );
		add_shortcode( 'khubuy_contact_form', array( __CLASS__, 'render_contact_form' ) );

		add_action( 'wp_ajax_khubuy_submit_custom_tee', array( __CLASS__, 'ajax_submit_custom_tee' ) );
		add_action( 'wp_ajax_nopriv_khubuy_submit_custom_tee', array( __CLASS__, 'ajax_submit_custom_tee' ) );

		add_action( 'wp_ajax_khubuy_submit_contact', array( __CLASS__, 'ajax_submit_contact' ) );
		add_action( 'wp_ajax_nopriv_khubuy_submit_contact', array( __CLASS__, 'ajax_submit_contact' ) );
	}

	/**
	 * Render [khubuy_custom_tee_form] — Interactive Live Mockup + Design Upload & Order Form.
	 */
	public static function render_custom_tee_form() {
		ob_start();
		?>
		<div class="kb-pod-wrap">
			<section class="kb-pod-hero">
				<div class="kb-container">
					<span class="kb-hero-eyebrow">&#10084;&#65039; VALENTINE'S 14 FEB &amp; CUSTOM EVENT STUDIO</span>
					<h1>Design Your Custom T-Shirt</h1>
					<p>Upload your own artwork or type your Valentine's message, preview it live on our 100% cotton print-ready tees, pick your sizes, colours &amp; quantity, and send your custom print order straight to the Khubuy studio.</p>
				</div>
			</section>

			<section class="kb-container kb-pod-grid">
				<!-- LIVE INTERACTIVE T-SHIRT MOCKUP STUDIO -->
				<div class="kb-pod-preview-col">
					<div class="kb-pod-stage">
						<div class="kb-pod-stage-head">
							<strong>Live Tee Preview</strong>
							<span class="kb-stock-pill kb-stock-in"><span class="kb-dot-green"></span> 100% Cotton Print-Ready</span>
						</div>

						<div class="kb-tee-canvas" id="kb-tee-canvas">
							<!-- Crisp Scalable Vector T-Shirt Base (color updates live!) -->
							<svg class="kb-tee-svg" viewBox="0 0 400 440" xmlns="http://www.w3.org/2000/svg" aria-label="Live custom T-shirt preview">
								<defs>
									<filter id="kbTeeShadow" x="-10%" y="-10%" width="120%" height="120%">
										<feDropShadow dx="0" dy="14" stdDeviation="12" flood-color="#111827" flood-opacity="0.22"/>
									</filter>
								</defs>
								<path id="kb-tee-fill-path"
									d="M140 34 C160 56, 240 56, 260 34 L318 54 L380 132 L322 174 L296 142 L296 406 L104 406 L104 142 L78 174 L20 132 L82 54 Z"
									fill="#111827"
									stroke="#374151"
									stroke-width="2"
									filter="url(#kbTeeShadow)" />
								<!-- Collar rib detail -->
								<path d="M140 34 C160 66, 240 66, 260 34" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="5" stroke-linecap="round"/>
								<path d="M148 39 C165 62, 235 62, 252 39" fill="none" stroke="rgba(0,0,0,0.35)" stroke-width="2"/>
							</svg>

							<!-- Live Print Area Overlay -->
							<div class="kb-tee-print-zone" id="kb-tee-print-zone">
								<img id="kb-tee-upload-preview" src="" alt="Uploaded artwork preview" style="display:none;" />
								<div id="kb-tee-text-preview" class="kb-tee-text-preview" style="color:#EF4444;">
									MY VALENTINE<br/>&#10084;
								</div>
							</div>
						</div>

						<!-- Colour Quick Swatches -->
						<div class="kb-pod-swatches-wrap">
							<span class="kb-pod-label">Tap to preview shirt colour:</span>
							<div class="kb-pod-swatches" id="kb-pod-swatches">
								<button type="button" class="kb-swatch is-active" data-color="Jet Black" data-hex="#111827" style="background:#111827;" title="Jet Black"></button>
								<button type="button" class="kb-swatch" data-color="Crisp White" data-hex="#F9FAFB" style="background:#F9FAFB;border:1px solid #D1D5DB;" title="Crisp White"></button>
								<button type="button" class="kb-swatch" data-color="Charcoal" data-hex="#374151" style="background:#374151;" title="Charcoal"></button>
								<button type="button" class="kb-swatch" data-color="Navy Blue" data-hex="#1E3A8A" style="background:#1E3A8A;" title="Navy Blue"></button>
								<button type="button" class="kb-swatch" data-color="Crimson Red" data-hex="#B91C1C" style="background:#B91C1C;" title="Crimson Red"></button>
								<button type="button" class="kb-swatch" data-color="Bottle Green" data-hex="#064E3B" style="background:#064E3B;" title="Bottle Green"></button>
								<button type="button" class="kb-swatch" data-color="Khubuy Orange" data-hex="#EA580C" style="background:#EA580C;" title="Khubuy Orange"></button>
							</div>
						</div>

						<!-- Live Price Estimator -->
						<div class="kb-pod-estimator" id="kb-pod-estimator">
							<div class="kb-est-row">
								<span>Estimated Price per Tee:</span>
								<strong id="kb-est-unit">R189</strong>
							</div>
							<div class="kb-est-row kb-est-total">
								<span>Estimated Total (<span id="kb-est-qty-label">1</span> item):</span>
								<strong id="kb-est-total">R189</strong>
							</div>
							<div class="kb-est-note" id="kb-est-note">Bulk discounts: 10% off 5+ &middot; 15% off 10+ &middot; 25% off 25+ &middot; Free SA Delivery over R1,000!</div>
						</div>
					</div>
				</div>

				<!-- CUSTOM TEE ORDER & DESIGN UPLOAD FORM -->
				<div class="kb-pod-form-col">
					<form class="kb-pod-form" id="kb-custom-tee-form" enctype="multipart/form-data">
						<h2>1. Choose Garment &amp; Specs</h2>

						<div class="kb-form-grid-2">
							<label class="kb-field">
								<span>Base Garment (100% Cotton / Print-Ready) *</span>
								<select name="garment" id="kb-pod-garment" required>
									<option value="Heavyweight 180g 100% Cotton Tee" data-price="115" selected>Heavyweight 180g 100% Cotton Crew Neck (R115 base)</option>
									<option value="Premium 220g Boxy Heavyweight Cotton Tee" data-price="179">Premium 220g Boxy Street-Fit Cotton (R179 base)</option>
									<option value="Lightweight 145g Cotton Tee" data-price="89">Lightweight 145g Everyday Cotton Tee (R89 base)</option>
									<option value="Womens Fitted Cotton Tee" data-price="99">Women's Fitted 100% Cotton Tee (R99 base)</option>
									<option value="Mens Dry-Fit Sports Tee" data-price="139">Breathable Dry-Fit Performance Tee (R139 base)</option>
									<option value="Kids 100% Cotton Tee" data-price="89">Kids 100% Cotton Crew Neck Tee (R89 base)</option>
									<option value="Blank Golfer / Polo Shirt" data-price="159">Blank Golfer / Polo Shirt (R159 base)</option>
									<option value="Heavy Fleece Pullover Hoodie" data-price="459">Heavy Fleece Pullover Hoodie (R459 base)</option>
								</select>
							</label>

							<label class="kb-field">
								<span>Print Placement &amp; Style *</span>
								<select name="placement" id="kb-pod-placement" required>
									<option value="Front Chest Print" data-add="74" selected>Front Chest Print (+R74)</option>
									<option value="Back Print Only" data-add="74">Full Back Print (+R74)</option>
									<option value="Front + Back Print" data-add="124">Front &amp; Back Print (+R124)</option>
									<option value="Left Chest Logo + Full Back" data-add="134">Left Chest Logo + Full Back (+R134)</option>
									<option value="Valentine Couple Set (2 Printed Tees)" data-add="65">Valentine's Couple Deal (+R65/tee when ordering 2+)</option>
								</select>
							</label>
						</div>

						<div class="kb-form-grid-3">
							<label class="kb-field">
								<span>Shirt Colour *</span>
								<input type="text" name="colour" id="kb-pod-colour" value="Jet Black" required />
							</label>

							<label class="kb-field">
								<span>Size(s) *</span>
								<select name="size" id="kb-pod-size" required>
									<option value="XS">XS</option>
									<option value="S">S</option>
									<option value="M">M</option>
									<option value="L" selected>L</option>
									<option value="XL">XL</option>
									<option value="2XL">2XL</option>
									<option value="3XL">3XL</option>
									<option value="4XL">4XL</option>
									<option value="5XL">5XL</option>
									<option value="Couple / Mixed Sizes (Specify in notes)">Couple / Mixed Sizes (Specify below)</option>
								</select>
							</label>

							<label class="kb-field">
								<span>Quantity *</span>
								<input type="number" name="quantity" id="kb-pod-qty" min="1" max="500" value="2" required />
							</label>
						</div>

						<h2>2. Upload Your Design or Enter Custom Text</h2>

						<div class="kb-form-grid-2">
							<label class="kb-field">
								<span>Custom Print Text (Previews Live!)</span>
								<input type="text" name="custom_text" id="kb-pod-text" value="MY VALENTINE ❤️" placeholder="e.g. FOREVER YOURS ❤️ / Event Name" />
							</label>

							<label class="kb-field">
								<span>Text / Print Ink Colour</span>
								<select name="ink_colour" id="kb-pod-ink">
									<option value="#EF4444" selected>Valentine Red</option>
									<option value="#FFFFFF">Pure White</option>
									<option value="#F97316">Khubuy Orange</option>
									<option value="#FACC15">Metallic Gold</option>
									<option value="#111827">Jet Black</option>
									<option value="Full Colour">Full Colour Artwork (DTF)</option>
								</select>
							</label>
						</div>

						<div class="kb-upload-dropzone" id="kb-upload-dropzone">
							<input type="file" name="design_file" id="kb-pod-file" accept=".png,.jpg,.jpeg,.webp,.svg,.pdf" />
							<div class="kb-upload-prompt">
								<span class="kb-upload-icon">&#128228;</span>
								<strong>Upload Your Logo or Custom Design</strong>
								<span>PNG (transparent preferred), JPG, WEBP, SVG or PDF · Max 10MB</span>
								<span class="kb-upload-filename" id="kb-upload-filename"></span>
							</div>
						</div>

						<div class="kb-form-grid-2">
							<label class="kb-field">
								<span>Occasion / Campaign</span>
								<select name="occasion">
									<option value="Valentine's Day (14 Feb)" selected>Valentine's Day (14 February)</option>
									<option value="Couple Matching Set">Couple Matching Set</option>
									<option value="Birthday / Party / Event">Birthday / Party / Event</option>
									<option value="Clothing Brand / Bulk Merch">Clothing Brand / Bulk Merch</option>
									<option value="Corporate / Workwear Branding">Corporate / Workwear Branding</option>
								</select>
							</label>

							<label class="kb-field">
								<span>Date Needed By</span>
								<input type="date" name="needed_by" value="2027-02-14" />
							</label>
						</div>

						<label class="kb-field">
							<span>Size Breakdown &amp; Design Instructions</span>
							<textarea name="notes" rows="3" placeholder="e.g. 1x Black XL with 'MY VALENTINE ❤️' in Red + 1x Black M with 'FOREVER YOURS ❤️' in Red..."></textarea>
						</label>

						<h2>3. Your Details for Proof &amp; Payment Link</h2>

						<div class="kb-form-grid-2">
							<label class="kb-field">
								<span>Full Name *</span>
								<input type="text" name="customer_name" required placeholder="Your full name" />
							</label>
							<label class="kb-field">
								<span>WhatsApp / Mobile Number *</span>
								<input type="tel" name="customer_phone" required placeholder="e.g. 082 123 4567" />
							</label>
						</div>

						<div class="kb-form-grid-2">
							<label class="kb-field">
								<span>Email Address *</span>
								<input type="email" name="customer_email" required placeholder="you@example.co.za" />
							</label>
							<label class="kb-field">
								<span>Delivery Suburb &amp; City *</span>
								<input type="text" name="delivery_city" required placeholder="e.g. Cape Town / Johannesburg" />
							</label>
						</div>

						<button type="submit" class="kb-btn-primary kb-pod-submit" id="kb-pod-submit-btn">
							&#10084;&#65039; Submit Custom Tee Design &amp; Get Instant Confirmation
						</button>

						<div class="kb-pod-feedback" id="kb-pod-feedback" aria-live="polite"></div>
					</form>
				</div>
			</section>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render [khubuy_print_ready_shop] — Creative, Funky Dedicated Print-Ready & Valentine's Tees Showcase Page.
	 */
	public static function render_print_ready_shop() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}

		$val_tees = wc_get_products(
			array(
				'status'   => 'publish',
				'category' => array( 'valentines-day-tees' ),
				'limit'    => 12,
			)
		);

		$blank_tees = wc_get_products(
			array(
				'status'   => 'publish',
				'category' => array( 'blank-t-shirts' ),
				'limit'    => 20,
			)
		);

		$other_blanks = wc_get_products(
			array(
				'status'   => 'publish',
				'category' => array( 'blank-golfers', 'blank-hoodies-fleece', 'blank-jackets' ),
				'limit'    => 20,
			)
		);

		ob_start();
		?>
		<div class="kb-pr-page">
			<!-- Creative Hero Header -->
			<section class="kb-pr-hero">
				<div class="kb-container kb-pr-hero-inner">
					<div>
						<span class="kb-hero-eyebrow">&#10084;&#65039; 14 FEB READY &middot; PRINT-ON-DEMAND &amp; 100% COTTON BLANKS</span>
						<h1>Print-Ready &amp; Valentine's Tees</h1>
						<p>Rock funky, hip Valentine's Day designs printed on heavyweight 100% South African cotton — or grab blank print-ready tees, golfers, and hoodies in every size &amp; colour for your own brand or event.</p>
						<div class="kb-pr-hero-actions">
							<a href="#kb-val-collection" class="kb-btn-hero-primary">&#10084;&#65039; Shop Valentine's Printed Tees</a>
							<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-btn-hero-secondary">&#127912; Upload Your Own Design &rarr;</a>
						</div>
					</div>
					<div class="kb-pr-hero-pills">
						<div class="kb-pr-pill-box"><strong>180g &amp; 220g Cotton</strong><span>Pre-shrunk, double-stitched crew necks</span></div>
						<div class="kb-pr-pill-box"><strong>Up to 22 Colours</strong><span>Sizes XS–7XL &amp; Kids 3–14 available</span></div>
						<div class="kb-pr-pill-box"><strong>Fast SA Courier</strong><span>Free nationwide delivery over R1,000</span></div>
					</div>
				</div>
			</section>

			<!-- Filter Bar -->
			<div class="kb-pr-filter-bar">
				<div class="kb-container kb-pr-tabs" role="tablist">
					<button type="button" class="kb-pr-tab is-active" data-filter="all">All Collections</button>
					<button type="button" class="kb-pr-tab" data-filter="valentines">&#10084;&#65039; Valentine's Funky Tees (<?php echo esc_html( (string) count( $val_tees ) ); ?>)</button>
					<button type="button" class="kb-pr-tab" data-filter="blanks">&#128085; Blank Cotton Tees (<?php echo esc_html( (string) count( $blank_tees ) ); ?>)</button>
					<button type="button" class="kb-pr-tab" data-filter="apparel">&#129509; Golfers, Hoodies &amp; Jackets (<?php echo esc_html( (string) count( $other_blanks ) ); ?>)</button>
				</div>
			</div>

			<!-- SECTION 1: VALENTINE'S DAY FUNKY PRINTED TEES -->
			<?php if ( ! empty( $val_tees ) ) : ?>
				<section class="kb-section kb-section-hot kb-pr-group" data-group="valentines" id="kb-val-collection">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-flash-pill">&#10084;&#65039; 14 FEB DROP</span>
								<div>
									<h2 class="kb-section-title">Funky &amp; Hip Valentine's Day Printed Tees</h2>
									<p class="kb-section-sub">Design-ready streetwear &amp; couple tees printed on 180g–220g heavyweight 100% cotton — pick your size, colour &amp; quantity</p>
								</div>
							</div>
							<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-view-all">Want Custom Text? Design Yours &rarr;</a>
						</div>
						<div class="kb-pr-rich-grid">
							<?php foreach ( $val_tees as $p ) { echo self::render_rich_tee_card( $p, true ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- SECTION 2: BLANK PRINT-READY COTTON TEES (VICBAY RANGE) -->
			<?php if ( ! empty( $blank_tees ) ) : ?>
				<section class="kb-section kb-section-white kb-pr-group" data-group="blanks" id="kb-blank-tees">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-diy-pill">&#128085; READY FOR PRINT</span>
								<div>
									<h2 class="kb-section-title">Blank 100% Cotton &amp; Dry-Fit T-Shirts</h2>
									<p class="kb-section-sub">Lightweight, Heavyweight 180g, Premium 220g, Platinum, Long Sleeve, V-Neck &amp; Kids blanks ready for DTF, vinyl &amp; screen print</p>
								</div>
							</div>
						</div>
						<div class="kb-pr-rich-grid">
							<?php foreach ( $blank_tees as $p ) { echo self::render_rich_tee_card( $p, false ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- SECTION 3: BLANK GOLFERS, HOODIES & JACKETS -->
			<?php if ( ! empty( $other_blanks ) ) : ?>
				<section class="kb-section kb-section-tinted kb-pr-group" data-group="apparel">
					<div class="kb-container">
						<div class="kb-section-head kb-deals-head">
							<div class="kb-deals-title-wrap">
								<span class="kb-pill-dark-orange">&#129509; BRANDING ESSENTIALS</span>
								<div>
									<h2 class="kb-section-title">Blank Golfers, Hoodies, Sweaters &amp; Jackets</h2>
									<p class="kb-section-sub">Premium blank fleece, polo golfers &amp; Oxford jackets ready for custom printing or embroidery</p>
								</div>
							</div>
						</div>
						<div class="kb-pr-rich-grid">
							<?php foreach ( $other_blanks as $p ) { echo self::render_rich_tee_card( $p, false ); } // phpcs:ignore ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- BOTTOM CUSTOM DESIGN CTA -->
			<section class="kb-newsletter-section">
				<div class="kb-container kb-newsletter-box">
					<div class="kb-newsletter-copy">
						<h2>Have Your Own Valentine's, Event or Brand Design?</h2>
						<p>Upload your artwork, preview it live on a black, white, or coloured cotton tee, and get bulk print discounts up to 25% OFF.</p>
					</div>
					<a href="<?php echo esc_url( home_url( '/design-your-tee/' ) ); ?>" class="kb-btn-hero-primary">
						&#127912; Open Custom Tee Designer &rarr;
					</a>
				</div>
			</section>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Rich Tee Card with photo, price, sizes, colours count, and full cotton/design description.
	 */
	private static function render_rich_tee_card( $product, $is_valentine = false ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return '';
		}

		$id        = $product->get_id();
		$permalink = get_permalink( $id );
		$img_id    = $product->get_image_id();
		$img_url   = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : wc_placeholder_img_src( 'woocommerce_single' );
		$on_sale   = $product->is_on_sale();

		if ( $product->is_type( 'variable' ) ) {
			$reg_price  = (float) $product->get_variation_regular_price( 'min', true );
			$sale_price = (float) $product->get_variation_sale_price( 'min', true );
			$min_price  = (float) $product->get_variation_price( 'min', true );
			$max_price  = (float) $product->get_variation_price( 'max', true );
		} else {
			$reg_price  = (float) $product->get_regular_price();
			$sale_price = (float) $product->get_sale_price();
			$min_price  = (float) $product->get_price();
			$max_price  = $min_price;
		}

		$discount = ( $on_sale && $reg_price > 0 && $sale_price > 0 && $reg_price > $sale_price )
			? (int) round( ( ( $reg_price - $sale_price ) / $reg_price ) * 100 )
			: 0;

		$sizes   = array();
		$colours = array();
		foreach ( $product->get_attributes() as $attr ) {
			$aname = strtolower( $attr->get_name() );
			$opts  = $attr->is_taxonomy() ? wc_get_product_terms( $id, $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
			if ( false !== strpos( $aname, 'size' ) ) {
				$sizes = $opts;
			} elseif ( false !== strpos( $aname, 'colour' ) || false !== strpos( $aname, 'color' ) ) {
				$colours = $opts;
			}
		}

		$short = wp_strip_all_tags( $product->get_short_description() );
		if ( empty( $short ) ) {
			$short = wp_trim_words( wp_strip_all_tags( $product->get_description() ), 26 );
		}

		ob_start();
		?>
		<article class="kb-rich-card">
			<div class="kb-card-media">
				<?php if ( $is_valentine ) : ?>
					<span class="kb-card-badge kb-badge-val">&#10084;&#65039; 14 FEB PRINT<?php echo $discount > 0 ? ' &middot; -' . esc_html( (string) $discount ) . '%' : ''; ?></span>
				<?php elseif ( $discount > 0 ) : ?>
					<span class="kb-card-badge kb-badge-sale">-<?php echo esc_html( (string) $discount ); ?>% OFF</span>
				<?php else : ?>
					<span class="kb-card-badge kb-badge-cotton">100% PRINT-READY</span>
				<?php endif; ?>

				<div class="kb-card-float-actions">
					<button type="button" class="kb-icon-btn kb-wishlist-toggle" data-product-id="<?php echo esc_attr( (string) $id ); ?>" aria-label="Wishlist">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
					</button>
					<button type="button" class="kb-icon-btn kb-quick-view-btn" data-product-id="<?php echo esc_attr( (string) $id ); ?>" aria-label="Quick View">
						<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
					</button>
				</div>

				<a href="<?php echo esc_url( $permalink ); ?>" class="kb-card-img-link">
					<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy" />
				</a>
			</div>

			<div class="kb-rich-body">
				<div class="kb-rich-meta-pills">
					<span class="kb-card-stock" style="margin-left:0;">In Stock</span>
					<?php if ( ! empty( $colours ) ) : ?>
						<span class="kb-meta-chip"><?php echo esc_html( (string) count( $colours ) ); ?> Colours</span>
					<?php endif; ?>
					<?php if ( ! empty( $sizes ) ) : ?>
						<span class="kb-meta-chip"><?php echo esc_html( $sizes[0] . ' – ' . end( $sizes ) ); ?></span>
					<?php endif; ?>
				</div>

				<h3 class="kb-rich-title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
				</h3>

				<p class="kb-rich-desc"><?php echo esc_html( $short ); ?></p>

				<div class="kb-card-prices">
					<?php if ( $on_sale && $reg_price > $sale_price && $sale_price > 0 ) : ?>
						<span class="kb-price-new">R<?php echo esc_html( number_format( $sale_price, 0 ) ); ?></span>
						<span class="kb-price-old">R<?php echo esc_html( number_format( $reg_price, 0 ) ); ?></span>
						<span class="kb-price-save">Save R<?php echo esc_html( number_format( $reg_price - $sale_price, 0 ) ); ?></span>
					<?php elseif ( $max_price > $min_price && $min_price > 0 ) : ?>
						<span class="kb-price-new">R<?php echo esc_html( number_format( $min_price, 0 ) ); ?> – R<?php echo esc_html( number_format( $max_price, 0 ) ); ?></span>
					<?php elseif ( $min_price > 0 ) : ?>
						<span class="kb-price-new">R<?php echo esc_html( number_format( $min_price, 0 ) ); ?></span>
					<?php endif; ?>
				</div>

				<div class="kb-card-cta">
					<a href="<?php echo esc_url( $permalink ); ?>" class="kb-btn-cart">Select Size, Colour &amp; Qty &rarr;</a>
				</div>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	/**
	 * AJAX handler for [khubuy_custom_tee_form] submission + artwork file upload.
	 */
	public static function ajax_submit_custom_tee() {
		check_ajax_referer( 'khubuy_sf_nonce', 'nonce' );

		$name      = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
		$email     = isset( $_POST['customer_email'] ) ? sanitize_email( wp_unslash( $_POST['customer_email'] ) ) : '';
		$phone     = isset( $_POST['customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ) : '';
		$city      = isset( $_POST['delivery_city'] ) ? sanitize_text_field( wp_unslash( $_POST['delivery_city'] ) ) : '';
		$garment   = isset( $_POST['garment'] ) ? sanitize_text_field( wp_unslash( $_POST['garment'] ) ) : '';
		$placement = isset( $_POST['placement'] ) ? sanitize_text_field( wp_unslash( $_POST['placement'] ) ) : '';
		$colour    = isset( $_POST['colour'] ) ? sanitize_text_field( wp_unslash( $_POST['colour'] ) ) : '';
		$size      = isset( $_POST['size'] ) ? sanitize_text_field( wp_unslash( $_POST['size'] ) ) : '';
		$qty       = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;
		$text      = isset( $_POST['custom_text'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_text'] ) ) : '';
		$ink       = isset( $_POST['ink_colour'] ) ? sanitize_text_field( wp_unslash( $_POST['ink_colour'] ) ) : '';
		$occasion  = isset( $_POST['occasion'] ) ? sanitize_text_field( wp_unslash( $_POST['occasion'] ) ) : '';
		$needed_by = isset( $_POST['needed_by'] ) ? sanitize_text_field( wp_unslash( $_POST['needed_by'] ) ) : '';
		$notes     = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( empty( $name ) || ! is_email( $email ) || empty( $phone ) ) {
			wp_send_json_error( array( 'message' => 'Please fill in your Name, Email, and WhatsApp/Mobile number.' ) );
		}

		// Handle optional artwork upload safely into WordPress Media Library.
		$design_url = '';
		if ( ! empty( $_FILES['design_file']['name'] ) && 0 === (int) $_FILES['design_file']['error'] ) {
			$max_bytes = 10 * 1024 * 1024;
			if ( (int) $_FILES['design_file']['size'] > $max_bytes ) {
				wp_send_json_error( array( 'message' => 'Design file is too large (max 10MB). Please upload a smaller PNG, JPG, or PDF.' ) );
			}

			$allowed_ext = array( 'png', 'jpg', 'jpeg', 'webp', 'pdf', 'svg' );
			$ext         = strtolower( pathinfo( sanitize_file_name( $_FILES['design_file']['name'] ), PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, $allowed_ext, true ) ) {
				wp_send_json_error( array( 'message' => 'Unsupported file format. Please upload PNG, JPG, WEBP, SVG, or PDF.' ) );
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$uploaded = wp_handle_upload(
				$_FILES['design_file'],
				array(
					'test_form' => false,
					'mimes'     => array(
						'jpg|jpeg|jpe' => 'image/jpeg',
						'png'          => 'image/png',
						'webp'         => 'image/webp',
						'pdf'          => 'application/pdf',
						'svg'          => 'image/svg+xml',
					),
				)
			);

			if ( isset( $uploaded['error'] ) ) {
				wp_send_json_error( array( 'message' => 'Upload error: ' . $uploaded['error'] ) );
			}
			$design_url = ! empty( $uploaded['url'] ) ? esc_url_raw( $uploaded['url'] ) : '';
		}

		$ref_id = 'KB-POD-' . strtoupper( wp_generate_password( 6, false, false ) );
		$record = array(
			'ref'        => $ref_id,
			'created_at' => current_time( 'mysql' ),
			'name'       => $name,
			'email'      => $email,
			'phone'      => $phone,
			'city'       => $city,
			'garment'    => $garment,
			'placement'  => $placement,
			'colour'     => $colour,
			'size'       => $size,
			'qty'        => $qty,
			'text'       => $text,
			'ink'        => $ink,
			'occasion'   => $occasion,
			'needed_by'  => $needed_by,
			'notes'      => $notes,
			'design_url' => $design_url,
		);

		$requests = get_option( 'khubuy_custom_tee_requests', array() );
		if ( ! is_array( $requests ) ) {
			$requests = array();
		}
		array_unshift( $requests, $record );
		update_option( 'khubuy_custom_tee_requests', array_slice( $requests, 0, 200 ), false );

		// Notify Store Admin via email (uses GoSMTP).
		$admin_email = get_option( 'admin_email' );
		$subject     = "New Khubuy Custom Tee Request ($ref_id) — $name ($qty x $garment)";
		$msg         = "New Print-On-Demand Custom T-Shirt Request on Khubuy.co.za\n\n"
			. "Reference: $ref_id\n"
			. "Customer: $name\n"
			. "WhatsApp/Phone: $phone\n"
			. "Email: $email\n"
			. "Delivery City: $city\n\n"
			. "Garment: $garment\n"
			. "Placement: $placement\n"
			. "Colour: $colour | Size: $size | Qty: $qty\n"
			. "Custom Text: $text (Ink: $ink)\n"
			. "Occasion: $occasion | Needed By: $needed_by\n"
			. "Notes: $notes\n"
			. "Uploaded Artwork: " . ( $design_url ? $design_url : 'None uploaded (text/custom brief)' ) . "\n";

		wp_mail( $admin_email, $subject, $msg, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );

		// Send confirmation email to customer.
		$cust_subject = "We received your Khubuy Custom Tee Design ($ref_id)!";
		$cust_msg     = "Hi $name,\n\nThank you for designing your custom T-shirt with Khubuy! Our print studio has received your request ($ref_id) for $qty x $garment ($colour, $size).\n\nWe will review your artwork/text and reach out via WhatsApp ($phone) or email shortly with your print proof and Payfast checkout link.\n\nWarm regards,\nThe Khubuy Team\nhttps://khubuy.co.za";
		wp_mail( $email, $cust_subject, $cust_msg );

		wp_send_json_success(
			array(
				'ref'     => $ref_id,
				'message' => "Awesome! Your custom tee request ($ref_id) has been received. We'll WhatsApp/email your print proof & Payfast checkout link shortly!",
			)
		);
	}

	/**
	 * Render [khubuy_contact_form] on /contact/.
	 */
	public static function render_contact_form() {
		ob_start();
		?>
		<form class="kb-contact-form" id="kb-contact-form">
			<div class="kb-form-grid-2">
				<label class="kb-field">
					<span>Your Name *</span>
					<input type="text" name="name" required placeholder="Full name" />
				</label>
				<label class="kb-field">
					<span>WhatsApp / Phone *</span>
					<input type="tel" name="phone" required placeholder="e.g. 084 283 9292" />
				</label>
			</div>
			<div class="kb-form-grid-2">
				<label class="kb-field">
					<span>Email Address *</span>
					<input type="email" name="email" required placeholder="you@example.co.za" />
				</label>
				<label class="kb-field">
					<span>Topic</span>
					<select name="topic">
						<option value="Order / Delivery Enquiry">Order / Delivery Enquiry</option>
						<option value="Valentine's / Custom Tee Print">Valentine's / Custom Tee Print</option>
						<option value="Bulk Blank T-Shirt Quote">Bulk Blank T-Shirt Quote</option>
						<option value="Return / Exchange Request">Return / Exchange Request</option>
						<option value="Supplier / Reseller Partnership">Supplier / Reseller Partnership</option>
					</select>
				</label>
			</div>
			<label class="kb-field">
				<span>Message *</span>
				<textarea name="message" rows="4" required placeholder="Tell us your order number, sizing question, or how we can help..."></textarea>
			</label>
			<button type="submit" class="kb-btn-primary" id="kb-contact-submit">Send Message &rarr;</button>
			<div class="kb-pod-feedback" id="kb-contact-feedback" aria-live="polite"></div>
		</form>
		<?php
		return ob_get_clean();
	}

	/**
	 * AJAX handler for [khubuy_contact_form].
	 */
	public static function ajax_submit_contact() {
		check_ajax_referer( 'khubuy_sf_nonce', 'nonce' );

		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$topic = isset( $_POST['topic'] ) ? sanitize_text_field( wp_unslash( $_POST['topic'] ) ) : 'General Enquiry';
		$msg   = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		if ( empty( $name ) || ! is_email( $email ) || empty( $msg ) ) {
			wp_send_json_error( array( 'message' => 'Please enter your name, valid email, and message.' ) );
		}

		$admin_email = get_option( 'admin_email' );
		$subject     = "Khubuy Contact ($topic) — $name";
		$body        = "New message from khubuy.co.za/contact/\n\nName: $name\nWhatsApp/Phone: $phone\nEmail: $email\nTopic: $topic\n\nMessage:\n$msg\n";
		wp_mail( $admin_email, $subject, $body, array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );

		wp_send_json_success(
			array(
				'message' => 'Thank you! Your message has been sent to the Khubuy team. For urgent help, WhatsApp us anytime on 084 283 9292.',
			)
		);
	}
}
