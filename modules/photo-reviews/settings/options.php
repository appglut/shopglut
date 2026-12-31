<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_PHOTO_REVIEWS_OPTIONS = 'shopglut_photo_reviews_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_PHOTO_REVIEWS_OPTIONS, array( 'menu_slug' => 'shopglut_photo_reviews_options', 'show_bar_menu' => false ) );
ShopGlut_Schema::createSection( $SHOPGLUT_PHOTO_REVIEWS_OPTIONS, array(
	'title'  => __( 'Settings', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'max_photos', 'type' => 'number', 'title' => __( 'Most photos per review', 'shopglut' ), 'default' => 3 ),
		array( 'id' => 'max_mb', 'type' => 'number', 'title' => __( 'Largest photo (MB)', 'shopglut' ), 'default' => 4 ),
		array( 'id' => 'video', 'type' => 'switcher', 'title' => __( 'Videos on reviews (MP4, WebM, MOV)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'video_mb', 'type' => 'number', 'title' => __( 'Largest video (MB)', 'shopglut' ), 'default' => 20 ),
		array( 'id' => 'no_mobile', 'type' => 'switcher', 'title' => __( 'No uploads on phones and tablets', 'shopglut' ), 'default' => 0, 'desc' => __( 'With full-page caching, use a cache that keeps mobile pages apart.', 'shopglut' ) ),
		array( 'id' => 'verified_only', 'type' => 'switcher', 'title' => __( 'Only verified buyers can add photos', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'require_photo', 'type' => 'switcher', 'title' => __( 'A review needs at least one photo', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'gallery', 'type' => 'switcher', 'title' => __( 'Show a photo strip above the reviews', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'gallery_size', 'type' => 'number', 'title' => __( 'Most photos in the strip', 'shopglut' ), 'default' => 12 ),
		array( 'id' => 'summary', 'type' => 'switcher', 'title' => __( 'Rating bars that filter the reviews', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'votes', 'type' => 'switcher', 'title' => __( '"Helpful" votes on reviews', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'reminder', 'type' => 'switcher', 'title' => __( 'Ask for a review by email after an order is completed', 'shopglut' ), 'default' => 0, 'desc' => __( 'One email per order, with a link to stop them. Check the rules for such emails where your customers live.', 'shopglut' ) ),
		array( 'id' => 'reminder_days', 'type' => 'number', 'title' => __( 'Days after completion', 'shopglut' ), 'default' => 7 ),
		array( 'id' => 'reminder_subject', 'type' => 'text', 'title' => __( 'Email subject: {site}', 'shopglut' ), 'default' => 'How was your order from {site}?' ),
		array( 'id' => 'reminder_text', 'type' => 'textarea', 'title' => __( 'Email text: {name} {site}', 'shopglut' ), 'default' => 'Hi {name}, thank you for shopping at {site}. Would you tell other shoppers what you think?' ),
		array( 'id' => 'reminder_status', 'type' => 'select', 'title' => __( 'Ask after the order is', 'shopglut' ), 'default' => 'completed', 'options' => array( 'completed' => __( 'Completed', 'shopglut' ), 'processing' => __( 'Processing (paid)', 'shopglut' ) ) ),
		array( 'id' => 'order_page', 'type' => 'switcher', 'title' => __( 'Link to one review page for the whole order', 'shopglut' ), 'default' => 1, 'desc' => __( 'The customer reviews there without signing in.', 'shopglut' ) ),
		array( 'id' => 'exclude_products', 'type' => 'text', 'title' => __( 'Never ask about these products (IDs, comma separated)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'exclude_categories', 'type' => 'text', 'title' => __( 'Never ask about these categories (slugs, comma separated)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'only_categories', 'type' => 'text', 'title' => __( 'Ask only about these categories (slugs, empty = all)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'skip_free', 'type' => 'switcher', 'title' => __( 'Do not ask about free products', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'track_opens', 'type' => 'switcher', 'title' => __( 'Record when a request is opened', 'shopglut' ), 'default' => 0, 'desc' => __( 'Adds a tracking image to the email. Say so in your privacy policy.', 'shopglut' ) ),
		array( 'id' => 'platform_links', 'type' => 'textarea', 'title' => __( 'Other review sites, one "Google | https://…" per line', 'shopglut' ), 'default' => '', 'desc' => __( 'Every customer gets these links in the request email.', 'shopglut' ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PHOTO_REVIEWS_OPTIONS, array(
	'title'  => __( 'Review form', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'criteria', 'type' => 'textarea', 'title' => __( 'Also rate these, one per line (2; more with Pro)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'questions', 'type' => 'textarea', 'title' => __( 'Questions, one per line (3; more with Pro)', 'shopglut' ), 'default' => '', 'desc' => __( '"Where did you wear it?" for a text answer, or "Fit | Small, True to size, Large" for a choice.', 'shopglut' ) ),
		array( 'id' => 'recommend', 'type' => 'switcher', 'title' => __( 'Ask "Would you recommend it?"', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'resize', 'type' => 'switcher', 'title' => __( 'Shrink large photos in the browser before upload', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'consent', 'type' => 'switcher', 'title' => __( 'Ask for consent to publish', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'consent_text', 'type' => 'text', 'title' => __( 'Consent text', 'shopglut' ), 'default' => 'I agree that my review and photos are published on this site.' ),
		array( 'id' => 'who_can', 'type' => 'select', 'title' => __( 'Who may review', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'As WooCommerce sets it', 'shopglut' ), 'registered' => __( 'Signed-in customers', 'shopglut' ), 'buyers' => __( 'Customers who bought the product', 'shopglut' ) ) ),
		array( 'id' => 'review_statuses', 'type' => 'text', 'title' => __( 'Order statuses that count as bought (comma separated)', 'shopglut' ), 'default' => 'completed' ),
		array( 'id' => 'ajax_submit', 'type' => 'switcher', 'title' => __( 'Send reviews without reloading the page, with upload progress', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'default_stars', 'type' => 'select', 'title' => __( 'Stars chosen from the start', 'shopglut' ), 'default' => '0', 'desc' => __( 'A preset rating can sway customers; many shops leave this off.', 'shopglut' ), 'options' => array( '0' => __( 'None', 'shopglut' ), '5' => '5', '4' => '4', '3' => '3' ) ),
		array( 'id' => 'default_text', 'type' => 'text', 'title' => __( 'Text already in the review box', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'canned', 'type' => 'textarea', 'title' => __( 'Quick phrases the customer can tap, one per line', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'auto_tags', 'type' => 'text', 'title' => __( 'Tag reviews that contain these words (comma separated)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'captcha', 'type' => 'select', 'title' => __( 'Robot check (CAPTCHA)', 'shopglut' ), 'default' => '', 'desc' => __( 'Loads a script from the chosen company on review forms and sends it the check result.', 'shopglut' ), 'options' => array( '' => __( 'Off', 'shopglut' ), 'turnstile' => 'Cloudflare Turnstile', 'hcaptcha' => 'hCaptcha', 'recaptcha' => 'reCAPTCHA v2', 'recaptcha3' => 'reCAPTCHA v3' ) ),
		array( 'id' => 'captcha_site', 'type' => 'text', 'title' => __( 'Site key', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'captcha_secret', 'type' => 'text', 'title' => __( 'Secret key', 'shopglut' ), 'default' => '' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PHOTO_REVIEWS_OPTIONS, array(
	'title'  => __( 'Display', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'sorting', 'type' => 'switcher', 'title' => __( 'Sort menu and "verified buyers only" filter', 'shopglut' ), 'default' => 1 ),
		array( 'id' => 'default_sort', 'type' => 'select', 'title' => __( 'Order of reviews', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'As WordPress sets it', 'shopglut' ), 'newest' => __( 'Newest', 'shopglut' ), 'oldest' => __( 'Oldest', 'shopglut' ), 'highest' => __( 'Highest rating', 'shopglut' ), 'lowest' => __( 'Lowest rating', 'shopglut' ), 'helpful' => __( 'Most helpful', 'shopglut' ), 'photos' => __( 'Photos first', 'shopglut' ) ) ),
		array( 'id' => 'badge', 'type' => 'switcher', 'title' => __( '"Verified buyer" badge', 'shopglut' ), 'default' => 0, 'desc' => __( 'Turn off WooCommerce\'s own "verified owner" label to avoid showing both.', 'shopglut' ) ),
		array( 'id' => 'style', 'type' => 'select', 'title' => __( 'Review style', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'As the theme draws it', 'shopglut' ), 'cards' => __( 'Cards', 'shopglut' ), 'lines' => __( 'Lines between the reviews', 'shopglut' ), 'bubbles' => __( 'Speech bubbles', 'shopglut' ), 'columns' => __( 'Two columns', 'shopglut' ) ) ),
		array( 'id' => 'summary_style', 'type' => 'select', 'title' => __( 'Style of the rating summary', 'shopglut' ), 'default' => 'bars', 'options' => array( 'bars' => __( 'Bars', 'shopglut' ), 'number' => __( 'Large number over the bars', 'shopglut' ), 'columns' => __( 'Large number beside the bars', 'shopglut' ), 'chips' => __( 'Small buttons', 'shopglut' ) ) ),
		array( 'id' => 'color_mode', 'type' => 'select', 'title' => __( 'Dark colours', 'shopglut' ), 'default' => '', 'options' => array( '' => __( 'Off', 'shopglut' ), 'auto' => __( 'When the visitor\'s device is dark', 'shopglut' ), 'dark' => __( 'Always', 'shopglut' ) ) ),
		array( 'id' => 'initials', 'type' => 'switcher', 'title' => __( 'Initials instead of avatars', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'star_color', 'type' => 'color', 'title' => __( 'Star colour', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'bar_color', 'type' => 'color', 'title' => __( 'Rating bar colour', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'custom_css', 'type' => 'textarea', 'title' => __( 'Custom CSS', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'help', 'type' => 'content', 'content' => '<p><code>[shopglut_reviews layout="grid|list|masonry|slider" number="12" columns="3" product="" category="" rating="" photos="yes" sort="newest"]</code><br><code>[shopglut_review_form id=""]</code> · <code>[shopglut_trust_badge]</code> · <code>[shopglut_review_photos id=""]</code> · <code>[shopglut_shop_reviews number="10"]</code></p>' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PHOTO_REVIEWS_OPTIONS, array(
	'title'  => __( 'Coupons', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'coupon', 'type' => 'number', 'title' => __( 'Thank-you coupon for a published review: amount (0 = off)', 'shopglut' ), 'default' => 0, 'desc' => __( 'Given whatever the rating, and the review is marked as rewarded. Rewarding only good reviews is not allowed in many places.', 'shopglut' ) ),
		array( 'id' => 'coupon_photo', 'type' => 'number', 'title' => __( 'Higher amount for a review with a photo or video (0 = same)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'coupon_for', 'type' => 'select', 'title' => __( 'The coupon is for', 'shopglut' ), 'default' => 'photo', 'options' => array( 'photo' => __( 'Reviews with a photo', 'shopglut' ), 'any' => __( 'Every review by a verified buyer', 'shopglut' ) ) ),
		array( 'id' => 'coupon_type', 'type' => 'select', 'title' => __( 'Coupon type', 'shopglut' ), 'default' => 'percent', 'options' => array( 'percent' => __( 'Percent off', 'shopglut' ), 'fixed_cart' => __( 'Amount off the cart', 'shopglut' ) ) ),
		array( 'id' => 'coupon_days', 'type' => 'number', 'title' => __( 'Coupon valid for (days)', 'shopglut' ), 'default' => 30 ),
		array( 'id' => 'coupon_min', 'type' => 'number', 'title' => __( 'Coupon minimum spend (0 = none)', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'coupon_shipping', 'type' => 'switcher', 'title' => __( 'Coupon also gives free shipping', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'coupon_existing', 'type' => 'text', 'title' => __( 'Send this existing coupon code instead of making a new one', 'shopglut' ), 'default' => '' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_PHOTO_REVIEWS_OPTIONS, array(
	'title'  => __( 'Shop and sharing', 'shopglut' ),
	'fields' => array(
		array( 'id' => 'shop_rating', 'type' => 'switcher', 'title' => __( 'Ask for a review of the shop on the order\'s review page', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'post_types', 'type' => 'text', 'title' => __( 'Ratings and photos also on these post types (comma separated, e.g. post)', 'shopglut' ), 'default' => '' ),
		array( 'id' => 'identifiers', 'type' => 'switcher', 'title' => __( 'MPN and brand fields on products, and in search data', 'shopglut' ), 'default' => 0 ),
		array( 'id' => 'product_feed', 'type' => 'switcher', 'title' => __( 'Google Shopping product feed', 'shopglut' ), 'default' => 0, 'desc' => sprintf( /* translators: %s: address. */ __( 'Address: %s', 'shopglut' ), add_query_arg( 'sg_product_feed', 1, home_url( '/' ) ) ) ),
		array( 'id' => 'referrals', 'type' => 'switcher', 'title' => __( 'Referral links for signed-in customers', 'shopglut' ), 'default' => 0, 'desc' => __( 'Records which orders came through a link. Sets a 30-day cookie, so mention it in your cookie notice.', 'shopglut' ) ),
	),
) );
