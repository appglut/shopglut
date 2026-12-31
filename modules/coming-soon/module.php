<?php
/**
 * Coming Soon: show visitors a coming-soon or maintenance page while store managers keep working on the site.
 *
 * Logged-in users who can manage WooCommerce see the normal site. wp-admin, login, REST, AJAX and cron keep
 * working. Maintenance mode sends 503 + Retry-After so search engines come back later.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Coming_Soon class.
 */
class ShopGlut_Module_Coming_Soon extends ShopGlut_Module {

	use ShopGlut_Kit_Module;

	/** Option with the collected email addresses: address => time. */
	const LIST_OPTION = 'shopglut_coming_soon_subscribers';

	const COOKIE = 'sg_preview';

	public function id() {
		return 'coming-soon';
	}

	public function info() {
		return array(
			'title'        => __( 'Coming Soon & Maintenance', 'shopglut' ),
			'description'  => __( 'A coming-soon or maintenance page for visitors while you build or fix the store.', 'shopglut' ),
			'icon'         => 'faBullhorn',
			'category'     => 'engagement',
			'layouts'      => true,
			'single_design' => true,
			'wide_cards'   => true,
			'layout_label' => __( 'Template', 'shopglut' ),
			'layouts_label' => __( 'Templates', 'shopglut' ),
			'order'        => 120,
			'default_on'   => false,
			'features'     => array(
				__( 'Coming soon or maintenance (503) mode with a start and an end time', 'shopglut' ),
				__( '15 free templates (20 more in Pro), logo, picture, video or gradient background, countdown, progress bar and social links', 'shopglut' ),
			__( 'Close the whole site or only the shop; contact form', 'shopglut' ),
				__( 'Email sign-up with a list you can download', 'shopglut' ),
				__( 'Preview link, user roles and pages that stay open', 'shopglut' ),
			),
		);
	}

	private function opt( $key, $default = '' ) {
		return shopglut_get_module_setting( 'coming-soon', $key, $default );
	}

	public function boot() {
		$this->kit()->boot();
		if ( is_admin() ) {
			require_once $this->dir . 'includes/class-admin.php';
			new ShopGlut_Coming_Soon_Admin( $this );
		}
		if ( 'off' !== $this->opt( 'mode', 'off' ) ) {
			add_action( 'template_redirect', array( $this, 'maybe_show' ), 1 );
			add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
		}
	}

	/** Remind managers that visitors do not see the site. */
	public function admin_bar( $bar ) {
		if ( current_user_can( 'manage_woocommerce' ) && $this->active() ) {
			$bar->add_node( array( 'id' => 'sg-coming-soon', 'title' => esc_html__( 'Visitors see the Coming Soon page', 'shopglut' ), 'href' => admin_url( 'admin.php?page=shopglut' ), 'meta' => array( 'class' => 'sg-coming-soon-on' ) ) );
		}
	}

	/** Timestamp of a "Y-m-d H:i" setting in the store's time zone, or 0. */
	public function time_of( $key ) {
		$value = trim( (string) $this->opt( $key ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}([ T]\d{1,2}:\d{2})?$/', $value ) ) {
			return 0;
		}
		$date = date_create_immutable( $value, wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	/** Whether the mode is in force now. */
	public function active( $now = 0 ) {
		$now = $now ? $now : time();
		if ( 'off' === $this->opt( 'mode', 'off' ) ) {
			return false;
		}
		$end = $this->time_of( 'date' );
		$on  = ! ( $end && $now >= $end && $this->opt( 'auto_open', 0 ) );
		/**
		 * Whether the Coming Soon page is in force. Pro adds a start time.
		 *
		 * @param bool $on  In force.
		 * @param int  $now Time.
		 */
		return (bool) apply_filters( 'shopglut_coming_soon_active', $on, $now );
	}

	/** The key that lets someone see the site, made on first use. */
	public static function preview_key() {
		$key = (string) get_option( 'shopglut_coming_soon_key' );
		if ( strlen( $key ) < 20 ) {
			$key = wp_generate_password( 24, false );
			update_option( 'shopglut_coming_soon_key', $key, false );
		}
		return $key;
	}

	/**
	 * Whether an address stays open: each line is a path; a "*" at the end covers what follows.
	 *
	 * @param string $path  Path of the request, without the site's folder.
	 * @param string $lines Lines.
	 * @return bool
	 */
	public static function path_listed( $path, $lines ) {
		$path = '/' . trim( $path, '/' );
		foreach ( preg_split( '/\R/', (string) $lines ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$wild = '*' === substr( $line, -1 );
			$want = '/' . trim( rtrim( $line, '*' ), '/' );
			if ( $wild ? ( '/' === $want || 0 === strpos( $path . '/', $want . '/' ) ) : $path === $want ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether this request gets the page.
	 *
	 * @return bool
	 */
	public function applies() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! $this->active() ) {
			return false;
		}
		if ( is_user_logged_in() ) {
			$roles = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $this->opt( 'bypass_roles' ) ) ) ) );
			if ( current_user_can( 'manage_woocommerce' ) || ( $roles && array_intersect( $roles, wp_get_current_user()->roles ) ) ) {
				return false;
			}
		}
		$key = self::preview_key();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET[ self::COOKIE ] ) && hash_equals( $key, sanitize_text_field( wp_unslash( $_GET[ self::COOKIE ] ) ) ) ) {
			if ( ! headers_sent() ) {
				setcookie( self::COOKIE, wp_hash( $key ), time() + DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			}
			return false;
		}
		if ( isset( $_COOKIE[ self::COOKIE ] ) && hash_equals( wp_hash( $key ), sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) ) ) {
			return false;
		}
		// "Only the shop": the blog and other pages stay open.
		if ( 'shop' === $this->opt( 'scope', 'site' ) && ! ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() ) ) ) {
			return false;
		}
		$path = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) ) : '/';
		$home = rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		// Only these exact files and folders, so an address cannot slip past by merely containing a name.
		if ( preg_match( '#^/(wp-login\.php|wp-admin(/|$)|wp-json(/|$)|robots\.txt$|(wp-)?sitemap[\w-]*\.(xml|xsl)$|favicon\.ico$)#', $path ) ) {
			return false;
		}
		return ! self::path_listed( $path, $this->opt( 'open_paths' ) );
	}

	public function maybe_show() {
		if ( ! apply_filters( 'shopglut_coming_soon_applies', $this->applies() ) ) {
			return;
		}
		$maintenance = 'maintenance' === $this->opt( 'mode', 'off' );
		$message     = $this->subscribe();
		$message     = $message ? $message : $this->contact();
		status_header( $maintenance ? 503 : 200 );
		if ( $maintenance ) {
			$end = $this->time_of( 'date' );
			header( 'Retry-After: ' . ( $end > time() ? $end - time() : 3600 ) );
		}
		nocache_headers();
		/**
		 * The whole page, if something else draws it. It must print and return true.
		 *
		 * @param bool $drawn Drawn.
		 */
		if ( ! apply_filters( 'shopglut_coming_soon_draw', false ) ) {
			echo $this->page( $message ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in page().
		}
		exit;
	}

	/**
	 * Store a sign-up from the page's form.
	 *
	 * @return string Message to show ('' when nothing was sent).
	 */
	public function subscribe() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- a public sign-up on a page that is never signed in.
		if ( ! $this->opt( 'subscribe', 0 ) || ! isset( $_POST['sg_cs_email'] ) ) {
			return '';
		}
		$email = sanitize_email( wp_unslash( $_POST['sg_cs_email'] ) );
		if ( ! empty( $_POST['sg_cs_site'] ) ) {
			return '';
		}
		// phpcs:enable
		if ( ! is_email( $email ) ) {
			return __( 'Please enter a valid email address.', 'shopglut' );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $this->opt( 'consent_required', 0 ) && $this->opt( 'consent' ) && empty( $_POST['sg_cs_consent'] ) ) {
			return __( 'Please tick the box to sign up.', 'shopglut' );
		}
		$list = (array) get_option( self::LIST_OPTION, array() );
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key  = 'sg_cs_' . substr( wp_hash( $ip ), 0, 16 );
		if ( count( $list ) < 20000 && (int) get_transient( $key ) < 5 ) {
			set_transient( $key, 1 + (int) get_transient( $key ), HOUR_IN_SECONDS );
			if ( ! isset( $list[ strtolower( $email ) ] ) ) {
				$list[ strtolower( $email ) ] = time();
				update_option( self::LIST_OPTION, $list, false );
				do_action( 'shopglut_coming_soon_subscribed', strtolower( $email ) );
			}
		}
		// The same answer either way, so the form does not tell who has signed up.
		return __( 'Thank you! We will tell you when we open.', 'shopglut' );
	}

	/**
	 * A message from the page's contact form, mailed to the store.
	 *
	 * @return string Message to show ('' when nothing was sent).
	 */
	public function contact() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- a public form for signed-out visitors.
		if ( ! $this->opt( 'contact_form', 0 ) || ! isset( $_POST['sg_cs_message'] ) ) {
			return '';
		}
		if ( ! empty( $_POST['sg_cs_site'] ) ) {
			return '';
		}
		$from = isset( $_POST['sg_cs_from'] ) ? sanitize_email( wp_unslash( $_POST['sg_cs_from'] ) ) : '';
		$text = trim( sanitize_textarea_field( wp_unslash( $_POST['sg_cs_message'] ) ) );
		// phpcs:enable
		if ( ! is_email( $from ) || '' === $text ) {
			return __( 'Please enter your email address and a message.', 'shopglut' );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'sg_csm_' . substr( wp_hash( $ip ), 0, 16 );
		if ( (int) get_transient( $key ) >= 3 ) {
			return __( 'Please try again later.', 'shopglut' );
		}
		set_transient( $key, 1 + (int) get_transient( $key ), HOUR_IN_SECONDS );
		$to = sanitize_email( (string) $this->opt( 'contact_to' ) );
		/* translators: %s: site name */
		$sent = wp_mail( $to ? $to : get_option( 'admin_email' ), sprintf( __( 'Message from the %s coming soon page', 'shopglut' ), get_bloginfo( 'name' ) ), $from . "\n\n" . mb_substr( $text, 0, 3000 ), array( 'Reply-To: ' . $from ) );
		return $sent ? __( 'Thank you! Your message was sent.', 'shopglut' ) : __( 'Your message could not be sent. Please try again later.', 'shopglut' );
	}

	/**
	 * Styles of the layouts, the countdown and the template's box.
	 *
	 * @param string $layout Layout.
	 * @param string $count  Style of the countdown.
	 * @param string $accent Accent color.
	 * @param string $behind Background color when the words are in a box of the same color, else ''.
	 * @return string
	 */
	private static function more_css( $layout, $count, $accent, $behind ) {
		$css = 'h1{font-family:var(--k-font,inherit);font-size:var(--k-heading,clamp(28px,6vw,44px))}'
			. 'main.sgk.sgk{padding:var(--k-pad,40px 32px);margin:20px}main.sgk.is-open.is-open{background:none;border:0;border-radius:0;box-shadow:none;margin:0;clip-path:none;-webkit-mask:none;mask:none}main.sgk.is-open::before{display:none}main.sgk-notebook.is-boxed{padding-left:56px}'
			. '.sgk button{border-radius:min(var(--k-radius,8px),24px)}.sgk .count span{border-color:var(--k-line,currentColor);border-radius:min(var(--k-radius,10px),18px);background:var(--k-soft,transparent)}'
			. 'body.is-frame main.sgk{outline:1px solid var(--k-line,currentColor);outline-offset:8px}';
		$counts = array(
			'plain' => '.count.is-plain span{border:0;background:none;padding:0 6px}.count.is-plain b{font-size:clamp(34px,7vw,56px);line-height:1}',
			'solid' => '.count.is-solid span{border:0;background:' . $accent . ';color:var(--k-on,#fff)}',
			'line'  => '.count.is-line{gap:0}.count.is-line span{border:0;border-radius:0;background:none;padding:2px 16px;border-left:1px solid var(--k-line,currentColor)}.count.is-line span:first-child{border-left:0}',
		);
		$css   .= $counts[ $count ] ?? '';
		$css   .= $behind ? 'body{background:color-mix(in srgb,' . $accent . ' 16%,' . $behind . ')}' : '';
		if ( 'bottom' === $layout ) {
			$css .= 'body{align-items:flex-end;justify-content:flex-start;text-align:left}main{max-width:900px;padding:48px 6vw!important}h1{font-size:var(--k-heading,clamp(36px,8vw,76px));line-height:1.05}.count,form,.social{justify-content:flex-start}';
		} elseif ( 'columns' === $layout ) {
			$css .= '@media (min-width:800px){main{max-width:1060px;width:100%;box-sizing:border-box;text-align:left;display:grid;grid-template-columns:1.1fr 1fr;column-gap:60px;align-items:center}main>*{grid-column:2}main>:is(img,strong,h1,h1+p){grid-column:1}main>:is(img,strong){justify-self:start}.count,form,.social{justify-content:flex-start}h1{font-size:var(--k-heading,clamp(34px,5vw,58px))}}';
		} elseif ( 'split' === $layout ) {
			// Without a picture the other half has the accent color.
			$css .= 'body{justify-content:flex-end}body::before{content:"";position:fixed;left:0;top:0;bottom:0;width:50%;background:radial-gradient(circle at 30% 30%,rgba(255,255,255,.22),transparent 45%),' . $accent . '}main{width:50%;max-width:none;box-sizing:border-box;padding:32px 6vw!important}@media (max-width:760px){body::before{width:100%;height:26vh;bottom:auto}main{width:100%;padding-top:30vh!important}}';
		}
		return $css;
	}

	/**
	 * The page HTML.
	 *
	 * @param string $notice Message after a sign-up.
	 * @return string
	 */
	public function page( $notice = '' ) {
		$bg     = sanitize_hex_color( $this->opt( 'background', '#111827' ) ) ?: '#111827';
		$fg     = sanitize_hex_color( $this->opt( 'text_color', '#ffffff' ) ) ?: '#ffffff';
		$accent = sanitize_hex_color( $this->opt( 'accent', '#2563eb' ) ) ?: '#2563eb';
		$layout = (string) $this->opt( 'layout', 'center' );
		$layout = in_array( $layout, array( 'center', 'card', 'left', 'frame', 'split', 'bottom', 'columns' ), true ) ? $layout : 'center';
		$count  = (string) $this->opt( 'count_style', 'boxes' );
		$count  = in_array( $count, array( 'boxes', 'plain', 'solid', 'line' ), true ) ? $count : 'boxes';
		$skin   = $this->kit()->classes();
		$boxed  = in_array( $layout, array( 'card', 'frame' ), true );
		$bg2    = sanitize_hex_color( (string) $this->opt( 'background2' ) );
		$video  = esc_url( (string) $this->opt( 'video' ) );
		$image  = esc_url( (string) $this->opt( 'image' ) );
		$end    = $this->time_of( 'date' );
		$name   = get_bloginfo( 'name' );
		$logo   = (string) $this->opt( 'logo' );
		$logo   = $logo ? $logo : ( get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'medium' ) : '' );
		$title  = (string) $this->opt( 'seo_title' );
		$desc   = (string) $this->opt( 'seo_description' );
		$html   = '<!doctype html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width,initial-scale=1">';
		$html  .= '<title>' . esc_html( $title ? $title : $this->opt( 'heading', '' ) . ' – ' . $name ) . '</title>';
		$html  .= $desc ? '<meta name="description" content="' . esc_attr( $desc ) . '">' : '';
		$html  .= $this->opt( 'noindex', 0 ) ? '<meta name="robots" content="noindex,nofollow">' : '';
		$css    = 'body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:' . $bg . ';color:' . $fg . ';font:16px/1.6 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;text-align:center}'
			. ( $image ? 'body{background:linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,.45)),url("' . str_replace( array( '"', '<', '>', '\\' ), '', $image ) . '") center/cover fixed ' . $bg . '}' : '' )
			. 'main{max-width:560px;padding:32px 20px}h1{font-size:clamp(28px,6vw,44px);margin:.4em 0;line-height:1.2}img{max-height:80px;width:auto;max-width:100%}.date{opacity:.85;font-weight:600}a{color:inherit;opacity:.8;font-size:14px}'
			. '.count{display:flex;gap:10px;justify-content:center;margin:20px 0}.count span{min-width:64px;padding:10px 4px;border:1px solid currentColor;border-radius:10px}.count b{display:block;font-size:26px;line-height:1.2}.count small{opacity:.75}main{overflow-wrap:break-word}'
			. '@media(max-width:480px){main{box-sizing:border-box;min-width:0}.count{gap:6px!important}.count span{min-width:0!important;flex:1;padding-inline:4px!important}.count b{font-size:24px!important}main.sgk.sgk.is-boxed{margin:12px;padding-inline:22px;width:calc(100% - 24px)}}'
			. 'form{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;margin:20px 0}input[type=email]{flex:1;min-width:220px;padding:11px 14px;border-radius:8px;border:1px solid rgba(127,127,127,.5);font:inherit}button{padding:11px 20px;border:0;border-radius:8px;background:' . $accent . ';color:var(--k-on,#fff);font:inherit;font-weight:600;cursor:pointer}.trap{position:absolute;left:-9999px}.social{display:flex;gap:16px;justify-content:center;flex-wrap:wrap;margin:18px 0}';
		if ( $bg2 && ! $image ) {
			$css .= 'body{background:linear-gradient(135deg,' . $bg . ',' . $bg2 . ')}';
		}
		$css .= '.progress{height:10px;border-radius:99px;background:rgba(127,127,127,.35);overflow:hidden;margin:18px 0}.progress b{display:block;height:100%;background:' . $accent . '}'
			. '.video{position:fixed;inset:0;width:100%;height:100%;object-fit:cover;z-index:-1;filter:brightness(.55)}.contact{flex-direction:column;align-items:stretch}.contact textarea,.contact input{padding:11px 14px;border-radius:8px;border:1px solid rgba(127,127,127,.5);font:inherit}';
		$css .= self::more_css( $layout, $count, $accent, $skin && $boxed && ! $image && ! $bg2 ? $bg : '' );
		if ( 'frame' === $layout && ! $skin ) {
			$css .= 'main{border:2px solid currentColor;margin:20px;padding:40px 32px}';
		} elseif ( 'split' === $layout && $image ) {
			// The picture on one half, the words on the other.
			$css .= 'body{background:' . $bg . ';justify-content:flex-end}body::before{content:"";position:fixed;left:0;top:0;bottom:0;width:50%;background:url("' . str_replace( array( '"', '<', '>', '\\' ), '', $image ) . '") center/cover}main{width:50%;max-width:none;box-sizing:border-box;padding:32px 6vw}@media(max-width:700px){body{display:block}body::before{display:block;position:static;width:100%;height:40vh}main{width:auto}}';
		}
		if ( 'card' === $layout && ! $skin ) {
			$css .= 'main{background:' . $bg . ';border-radius:18px;box-shadow:0 20px 60px rgba(0,0,0,.35);margin:20px;padding:40px 32px}';
		} elseif ( 'left' === $layout ) {
			$css .= 'body{justify-content:flex-start;text-align:left}main{padding:40px 8vw}.count,form,.social{justify-content:flex-start}';
		}
		$own  = trim( wp_strip_all_tags( (string) $this->opt( 'custom_css' ) ) );
		$ga   = strtoupper( trim( (string) $this->opt( 'analytics_id' ) ) );
		if ( preg_match( '/^G-[A-Z0-9]{4,20}$/', $ga ) ) {
			// The page is printed on its own, without wp_head(), so the tags are built here. Only when an ID is saved.
			$html .= wp_get_script_tag( array( 'src' => 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $ga ), 'async' => true ) )
				. wp_get_inline_script_tag( 'window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config",' . wp_json_encode( $ga ) . ');' );
		}
		if ( $skin ) {
			ob_start();
			wp_styles()->do_items( array_filter( array( 'shopglut-kit', 'shopglut-pro-kit' ), 'wp_style_is' ) );
			$html .= ob_get_clean();
		}
		$html .= '<style>' . $css . $own . '</style></head><body class="is-' . $layout . '">';
		if ( $video && preg_match( '~\.(mp4|webm)(\?|$)~i', $video ) ) {
			$html .= '<video class="video" src="' . $video . '" autoplay muted loop playsinline aria-hidden="true"></video>';
		}
		$html .= '<main ' . ( $skin ? $this->kit()->attr( $boxed ? 'is-boxed' : 'is-open' ) : '' ) . '>';
		$html .= $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $name ) . '">' : '<strong>' . esc_html( $name ) . '</strong>';
		$html .= '<h1>' . esc_html( $this->opt( 'heading', __( 'We are opening soon', 'shopglut' ) ) ) . '</h1>';
		$html .= wpautop( esc_html( $this->opt( 'message', '' ) ) );
		if ( $end > time() && $this->opt( 'countdown', 1 ) ) {
			$html .= '<div class="count is-' . $count . '" id="sg-count" data-end="' . (int) $end . '" role="timer">';
			foreach ( array( __( 'days', 'shopglut' ), __( 'hours', 'shopglut' ), __( 'min', 'shopglut' ), __( 'sec', 'shopglut' ) ) as $label ) {
				$html .= '<span><b>0</b><small>' . esc_html( $label ) . '</small></span>';
			}
			$html .= '</div><script>(function(){var e=document.getElementById("sg-count"),b=e.querySelectorAll("b");function t(){var s=Math.max(0,Math.floor(e.getAttribute("data-end")-Date.now()/1000));[Math.floor(s/86400),Math.floor(s%86400/3600),Math.floor(s%3600/60),s%60].forEach(function(v,i){b[i].textContent=v})}t();setInterval(t,1000)})();</script>';
		} elseif ( $end > time() ) {
			$html .= '<p class="date">' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end ) ) . '</p>';
		}
		$progress = (int) $this->opt( 'progress', 0 );
		if ( $progress > 0 ) {
			$progress = min( 100, $progress );
			$html    .= '<div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $progress . '"><b style="width:' . $progress . '%"></b></div><p><small>' . esc_html( $progress . '%' ) . '</small></p>';
		}
		if ( $notice && ! $this->opt( 'subscribe', 0 ) ) {
			$html .= '<p role="status"><strong>' . esc_html( $notice ) . '</strong></p>';
		}
		if ( $this->opt( 'subscribe', 0 ) ) {
			$html .= $notice ? '<p role="status"><strong>' . esc_html( $notice ) . '</strong></p>' : '';
			$html .= '<form method="post"><input type="email" name="sg_cs_email" required placeholder="' . esc_attr__( 'Your email', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Your email', 'shopglut' ) . '"><span class="trap" aria-hidden="true"><input type="text" name="sg_cs_site" tabindex="-1" autocomplete="off"></span><button type="submit">' . esc_html( $this->opt( 'subscribe_button', __( 'Tell me', 'shopglut' ) ) ) . '</button>';
			$consent = (string) $this->opt( 'consent' );
			if ( $consent && $this->opt( 'consent_required', 0 ) ) {
				$html .= '<label style="flex-basis:100%"><small><input type="checkbox" name="sg_cs_consent" value="1" required> ' . esc_html( $consent ) . '</small></label></form>';
			} else {
				$html .= '</form>' . ( $consent ? '<p><small>' . esc_html( $consent ) . '</small></p>' : '' );
			}
		}
		if ( $this->opt( 'contact_form', 0 ) ) {
			$html .= '<details><summary style="cursor:pointer">' . esc_html__( 'Contact us', 'shopglut' ) . '</summary><form method="post" class="contact"><input type="email" name="sg_cs_from" required placeholder="' . esc_attr__( 'Your email', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Your email', 'shopglut' ) . '"><textarea name="sg_cs_message" rows="4" required maxlength="3000" placeholder="' . esc_attr__( 'Your message', 'shopglut' ) . '" aria-label="' . esc_attr__( 'Your message', 'shopglut' ) . '"></textarea><span class="trap" aria-hidden="true"><input type="text" name="sg_cs_site" tabindex="-1" autocomplete="off"></span><button type="submit">' . esc_html__( 'Send', 'shopglut' ) . '</button></form></details>';
		}
		$links = '';
		foreach ( preg_split( '/\R/', (string) $this->opt( 'social' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( isset( $parts[1] ) && esc_url( $parts[1], array( 'http', 'https', 'mailto', 'tel' ) ) ) {
				$links .= '<a href="' . esc_url( $parts[1], array( 'http', 'https', 'mailto', 'tel' ) ) . '" rel="noopener">' . esc_html( $parts[0] ) . '</a>';
			}
		}
		$html .= $links ? '<div class="social">' . $links . '</div>' : '';
		/** More HTML at the end of the page; the callback escapes it. */
		$html .= apply_filters( 'shopglut_coming_soon_more', '' );
		$html .= $this->opt( 'show_login', 1 ) ? '<p><a href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Log in', 'shopglut' ) . '</a></p>' : '';
		return $html . '</main></body></html>';
	}
}

return 'ShopGlut_Module_Coming_Soon';
