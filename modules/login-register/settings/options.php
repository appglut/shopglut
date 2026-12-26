<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- File-scope variables, included inside a function by the loader.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}
$SHOPGLUT_LOGIN_OPTIONS = 'shopglut_login_register_options';
ShopGlut_Schema::createOptions( $SHOPGLUT_LOGIN_OPTIONS, array( 'menu_slug' => 'shopglut_login_register_options', 'show_bar_menu' => false ) );
$sg_f = static function ( $type, $id, $title, $default = '', $extra = array() ) {
	return array( 'id' => $id, 'type' => $type, 'title' => $title, 'default' => $default ) + $extra;
};
$sg_secret = array( 'attributes' => array( 'type' => 'password', 'autocomplete' => 'off' ) );
$sg_after  = array( 'same' => __( 'Stay on the same page', 'shopglut' ), 'account' => __( 'My Account', 'shopglut' ), 'shop' => __( 'The shop', 'shopglut' ), 'home' => __( 'The front page', 'shopglut' ), 'url' => __( 'Another page of this site', 'shopglut' ) );

ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'Places', 'shopglut' ),
	'fields' => array(
		$sg_f( 'select', 'popup', __( 'Login box on every page', 'shopglut' ), 'popup', array( 'options' => array( 'popup' => __( 'Popup', 'shopglut' ), 'panel' => __( 'Side panel', 'shopglut' ), 'off' => __( 'None', 'shopglut' ) ), 'desc' => __( 'Opens from any link to #login or #register, and from the button [shopglut_login_button].', 'shopglut' ) ) ),
		$sg_f( 'switcher', 'intercept', __( 'Links to My Account open it for visitors', 'shopglut' ), 1, array( 'desc' => __( 'So "sign in to review", wishlist and checkout links open the box and people stay where they are.', 'shopglut' ) ) ),
		$sg_f( 'switcher', 'my_account', __( 'Use these forms on My Account', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'checkout', __( 'Login link at checkout', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'thankyou', __( 'Offer an account on the Thank You page', 'shopglut' ), 1, array( 'desc' => __( 'For people who bought without one. One click; the password link goes to the email address of the order.', 'shopglut' ) ) ),
		$sg_f( 'switcher', 'register', __( 'People can make an account', 'shopglut' ), 1, array( 'desc' => __( 'Used in place of WooCommerce\'s own setting while this module is on.', 'shopglut' ) ) ),
		$sg_f( 'switcher', 'email_first', __( 'Ask for the email address first', 'shopglut' ), 0, array( 'desc' => __( 'One field, then the login or the registration. This lets a visitor find out whether an address has an account here.', 'shopglut' ) ) ),
		$sg_f( 'text', 'track_url', __( 'Address of your order tracking page', 'shopglut' ), '', array( 'desc' => __( 'Shows a link for people who bought without an account. Empty: no link.', 'shopglut' ) ) ),
		$sg_f( 'content', 'codes', __( 'Shortcodes', 'shopglut' ), '', array( 'content' => '<p><code>[shopglut_login]</code> ' . esc_html__( 'the forms', 'shopglut' ) . ' · <code>[shopglut_login form="register" only="1"]</code> ' . esc_html__( 'one form', 'shopglut' ) . ' · <code>[shopglut_login_button]</code> ' . esc_html__( 'a button', 'shopglut' ) . ' · <code>[shopglut_account]</code> ' . esc_html__( 'account icon with a menu', 'shopglut' ) . '</p><p>' . esc_html__( 'In a menu, add custom links to #login, #register, #account or #logout. Each shows only when it makes sense.', 'shopglut' ) . '</p>' ) ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'Design', 'shopglut' ),
	'fields' => array(
		$sg_f( 'select', 'design', __( 'Design', 'shopglut' ), 'clean', array( 'options' => ShopGlut_Module_Login_Register::designs() ) ),
		$sg_f( 'color', 'accent', __( 'Button color', 'shopglut' ), '', array( 'desc' => __( 'Empty: the color of your ShopGlut theme.', 'shopglut' ) ) ),
		$sg_f( 'color', 'accent_text', __( 'Text on the button', 'shopglut' ), '' ),
		$sg_f( 'color', 'background', __( 'Background', 'shopglut' ), '' ),
		$sg_f( 'color', 'text', __( 'Text', 'shopglut' ), '' ),
		$sg_f( 'number', 'radius', __( 'Rounded corners, in pixels', 'shopglut' ), '' ),
		$sg_f( 'number', 'width', __( 'Width, in pixels', 'shopglut' ), '' ),
		$sg_f( 'text', 'image', __( 'Picture address for designs with a picture', 'shopglut' ), '' ),
		$sg_f( 'text', 'side_title', __( 'Heading of the side panel (Split design)', 'shopglut' ), '' ),
		$sg_f( 'textarea', 'side_text', __( 'Text of the side panel', 'shopglut' ), '' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'Words', 'shopglut' ),
	'fields' => array(
		$sg_f( 'content', 'words_note', '', '', array( 'content' => '<p>' . esc_html__( 'Leave a line empty to use the standard words.', 'shopglut' ) . '</p>' ) ),
		$sg_f( 'text', 'tab_login', __( 'Name of the login tab', 'shopglut' ), '' ),
		$sg_f( 'text', 'tab_register', __( 'Name of the registration tab', 'shopglut' ), '' ),
		$sg_f( 'text', 'title_start', __( 'Heading: email first', 'shopglut' ), '' ),
		$sg_f( 'text', 'title_login', __( 'Heading: log in', 'shopglut' ), '' ),
		$sg_f( 'textarea', 'text_login', __( 'Text under it', 'shopglut' ), '' ),
		$sg_f( 'text', 'button_login', __( 'Login button', 'shopglut' ), '' ),
		$sg_f( 'text', 'title_register', __( 'Heading: register', 'shopglut' ), '' ),
		$sg_f( 'textarea', 'text_register', __( 'Text under it', 'shopglut' ), '' ),
		$sg_f( 'text', 'button_register', __( 'Registration button', 'shopglut' ), '' ),
		$sg_f( 'text', 'title_lost', __( 'Heading: lost password', 'shopglut' ), '' ),
		$sg_f( 'text', 'msg_wrong', __( 'Message: wrong name or password', 'shopglut' ), '', array( 'desc' => __( 'One message for both, so nobody can find out which addresses have an account.', 'shopglut' ) ) ),
		$sg_f( 'text', 'msg_registered', __( 'Message: account made', 'shopglut' ), '' ),
		$sg_f( 'text', 'msg_lost', __( 'Message: password link sent', 'shopglut' ), '' ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'Afterwards', 'shopglut' ),
	'fields' => array(
		$sg_f( 'select', 'after_login', __( 'After logging in', 'shopglut' ), 'same', array( 'options' => $sg_after ) ),
		$sg_f( 'text', 'after_login_url', __( 'Address of that page', 'shopglut' ), '', array( 'dependency' => array( 'after_login', '==', 'url' ) ) ),
		$sg_f( 'select', 'after_register', __( 'After registering', 'shopglut' ), 'same', array( 'options' => $sg_after ) ),
		$sg_f( 'text', 'after_register_url', __( 'Address of that page', 'shopglut' ), '', array( 'dependency' => array( 'after_register', '==', 'url' ) ) ),
		$sg_f( 'select', 'after_logout', __( 'After logging out', 'shopglut' ), 'same', array( 'options' => array( 'same' => __( 'My Account', 'shopglut' ) ) + array_diff_key( $sg_after, array( 'account' => 1 ) ) ) ),
		$sg_f( 'text', 'after_logout_url', __( 'Address of that page', 'shopglut' ), '', array( 'dependency' => array( 'after_logout', '==', 'url' ) ) ),
		$sg_f( 'switcher', 'remember', __( '"Keep me signed in" is ticked at first', 'shopglut' ), 1 ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'Protection', 'shopglut' ),
	'fields' => array(
		$sg_f( 'switcher', 'limit', __( 'Limit wrong passwords', 'shopglut' ), 1, array( 'desc' => __( 'Also protects the WordPress login page.', 'shopglut' ) ) ),
		$sg_f( 'number', 'limit_tries', __( 'Tries before the lock', 'shopglut' ), 5 ),
		$sg_f( 'number', 'limit_minutes', __( 'Minutes of the lock', 'shopglut' ), 15 ),
		$sg_f( 'number', 'register_limit', __( 'New accounts an hour from one address', 'shopglut' ), 10 ),
		$sg_f( 'number', 'password_min', __( 'Characters of a new password, at least', 'shopglut' ), 8 ),
		$sg_f( 'switcher', 'confirm', __( 'New customers confirm their email address first', 'shopglut' ), 0, array( 'desc' => __( 'They get an email with a link and can log in after opening it. Accounts made at checkout are not held.', 'shopglut' ) ) ),
		$sg_f( 'select', 'captcha', __( 'CAPTCHA', 'shopglut' ), 'none', array( 'options' => array( 'none' => __( 'None', 'shopglut' ), 'turnstile' => 'Cloudflare Turnstile', 'recaptcha' => 'Google reCAPTCHA v2', 'hcaptcha' => 'hCaptcha' ), 'desc' => __( 'Loads the script of that company. Say so in your privacy policy.', 'shopglut' ) ) ),
		$sg_f( 'text', 'captcha_site', __( 'CAPTCHA site key', 'shopglut' ), '' ),
		$sg_f( 'text', 'captcha_secret', __( 'CAPTCHA secret key', 'shopglut' ), '', $sg_secret ),
		$sg_f( 'switcher', 'captcha_login', __( 'CAPTCHA when logging in', 'shopglut' ), 0 ),
		$sg_f( 'switcher', 'captcha_register', __( 'CAPTCHA when registering', 'shopglut' ), 1 ),
		$sg_f( 'switcher', 'captcha_lost', __( 'CAPTCHA for a lost password', 'shopglut' ), 1 ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'Google & Facebook', 'shopglut' ),
	'fields' => array(
		$sg_f( 'content', 'social_note', '', '', array( 'content' => '<p>' . esc_html__( 'Make an app at Google Cloud (OAuth client, type "Web application") or Meta for Developers (Facebook Login), and give it the return address below. A button shows once both keys are filled in.', 'shopglut' ) . '</p>' ) ),
		$sg_f( 'text', 'google_id', __( 'Google client ID', 'shopglut' ), '', array( 'desc' => __( 'Return address:', 'shopglut' ) . ' ' . ShopGlut_Login_Social::callback_url( 'google' ) ) ),
		$sg_f( 'text', 'google_secret', __( 'Google client secret', 'shopglut' ), '', $sg_secret ),
		$sg_f( 'text', 'facebook_id', __( 'Facebook app ID', 'shopglut' ), '', array( 'desc' => __( 'Return address:', 'shopglut' ) . ' ' . ShopGlut_Login_Social::callback_url( 'facebook' ) ) ),
		$sg_f( 'text', 'facebook_secret', __( 'Facebook app secret', 'shopglut' ), '', $sg_secret ),
	),
) );
ShopGlut_Schema::createSection( $SHOPGLUT_LOGIN_OPTIONS, array(
	'title'  => __( 'WordPress login page', 'shopglut' ),
	'fields' => array(
		$sg_f( 'switcher', 'wp_design', __( 'Use the colors of the store on wp-login.php', 'shopglut' ), 0 ),
		$sg_f( 'text', 'wp_logo', __( 'Logo picture address (empty = site logo)', 'shopglut' ), '' ),
		$sg_f( 'color', 'wp_background', __( 'Background color', 'shopglut' ), '#f3f4f6' ),
		$sg_f( 'text', 'wp_image', __( 'Background picture address', 'shopglut' ), '' ),
	),
) );
