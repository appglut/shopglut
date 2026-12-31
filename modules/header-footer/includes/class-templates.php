<?php
/**
 * Header, Footer & Mega Menu: the ready designs as templates (Templates tab). A template that is customized or
 * applied becomes a saved header or footer, which remembers the design it came from.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-starters.php';

/**
 * ShopGlut_Site_Templates class. The Templates screen calls card(), edit_url(), apply(), stop() and reset().
 */
class ShopGlut_Site_Templates {

	/** Design a saved part came from. */
	const META = '_sg_site_design';

	/** Address argument of the preview page. */
	const ARG = 'sghf_design';

	/** @var ShopGlut_Module_Header_Footer */
	private $module;

	/** @var array|null Design => post ID. */
	private $mine = null;

	/** @var int A part published in this request. */
	private $published = 0;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'template_redirect', array( $this, 'page' ), 0 );
		add_action( 'transition_post_status', array( $this, 'status' ), 10, 3 );
		// After the editor saved the part (10).
		add_action( 'save_post_' . ShopGlut_Site_Parts::POST_TYPE, array( $this, 'saved' ), 20 );
	}

	/** Cards for get_templates(). */
	public function templates() {
		$out   = array();
		$types = ShopGlut_Site_Parts::types() + array( 'panel' => __( 'Content of a mega menu', 'shopglut' ) );
		foreach ( ShopGlut_Site_Starters::all() as $key => $one ) {
			$pro         = ! isset( ShopGlut_Site_Starters::free()[ $key ] );
			$picture     = 'images/templates/' . sanitize_file_name( $key ) . '.webp';
			$out[ $key ] = array(
				'title'       => $one['name'],
				'description' => (string) ( ShopGlut_Site_Starters::texts()[ $key ] ?? '' ),
				'group'       => $types[ $one['type'] ] ?? '',
				'image'       => is_readable( $this->module->dir . $picture ) ? $this->module->url . $picture . '?v=1' : '',
				// Without ShopGlut Pro its designs cannot be drawn: the picture is shown.
				'preview'     => empty( $one['data'] ) ? '' : add_query_arg( self::ARG, $key, home_url( '/' ) ),
				'pro'         => $pro,
			);
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * The saved part of a template
	 * ------------------------------------------------------------------- */

	/** ID of the saved part of a design, 0 when there is none. */
	private function id( $design ) {
		if ( null === $this->mine ) {
			$this->mine = array();
			$posts      = get_posts( array( 'post_type' => ShopGlut_Site_Parts::POST_TYPE, 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => self::META ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin only, a handful of posts.
			foreach ( $posts as $post ) {
				$key = (string) get_post_meta( $post->ID, self::META, true );
				// One that is on the shop comes before a draft.
				if ( ! isset( $this->mine[ $key ] ) || 'publish' === $post->post_status ) {
					$this->mine[ $key ] = $post->ID;
				}
			}
		}
		return (int) ( $this->mine[ $design ] ?? 0 );
	}

	/** Clean data of a design as it comes. */
	private static function design( $key ) {
		$data = ShopGlut_Site_Starters::all()[ $key ]['data'] ?? null;
		if ( ! $data ) {
			throw new Exception( esc_html( __( 'This template needs ShopGlut Pro.', 'shopglut' ) ) );
		}
		return ShopGlut_Site_Parts::clean( $data );
	}

	private static function allow( $cap ) {
		$type = get_post_type_object( ShopGlut_Site_Parts::POST_TYPE );
		if ( ! $type || ! current_user_can( $type->cap->$cap ) ) {
			throw new Exception( esc_html( __( 'You are not allowed to do this.', 'shopglut' ) ) );
		}
	}

	/** The saved part of a design; makes a draft when there is none. */
	private function part( $key ) {
		self::allow( 'edit_others_posts' );
		$id = $this->id( $key );
		if ( $id ) {
			return $id;
		}
		$data = self::design( $key );
		$name = ShopGlut_Site_Starters::all()[ $key ]['name'];
		$id   = wp_insert_post( array( 'post_type' => ShopGlut_Site_Parts::POST_TYPE, 'post_status' => 'draft', 'post_title' => wp_slash( $name ) ) );
		if ( ! $id || is_wp_error( $id ) ) {
			throw new Exception( esc_html( __( 'Could not create the layout.', 'shopglut' ) ) );
		}
		update_post_meta( $id, ShopGlut_Site_Parts::META, wp_slash( $data ) );
		update_post_meta( $id, self::META, $key );
		$this->mine[ $key ] = $id;
		return $id;
	}

	/** Where a part shows, to find others for the same place. */
	private static function place( $data ) {
		$in = $data['in'];
		sort( $in );
		return wp_json_encode( array( $data['type'], $in, $data['in_ids'], $data['users'], array_filter( (array) $data['rules'] ) ) );
	}

	/** Published parts for the same place, in the order in which the shop picks them. */
	private static function rivals( $id ) {
		$data = ShopGlut_Site_Parts::get( $id );
		// Panels are picked in the menus, so several can be in use.
		if ( 'panel' === $data['type'] ) {
			return array();
		}
		$out = array();
		foreach ( get_posts( array( 'post_type' => ShopGlut_Site_Parts::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'DESC' ) ) ) as $post ) {
			if ( self::place( ShopGlut_Site_Parts::get( $post->ID ) ) === self::place( $data ) ) {
				$out[] = $post->ID;
			}
		}
		return $out;
	}

	/** What a template card shows. */
	public function card( $key ) {
		$id = $this->id( $key );
		if ( ! $id ) {
			return array( 'in_use' => false, 'in_part' => false, 'customized' => false, 'own_name' => '' );
		}
		$data   = ShopGlut_Site_Parts::get( $id );
		$rivals = 'publish' === get_post_status( $id ) ? self::rivals( $id ) : array();
		$used   = 'publish' === get_post_status( $id ) && ( ! $rivals || $rivals[0] === $id );
		$came   = ShopGlut_Site_Starters::all()[ $key ] ?? array();
		$name   = get_post_field( 'post_title', $id );
		$look   = static function ( $data ) {
			$data = ShopGlut_Site_Parts::clean( $data );
			return wp_json_encode( array( $data['type'], $data['rows'], $data['look'] ) );
		};
		return array(
			'in_use'     => $used,
			'in_part'    => $used && 'panel' !== $data['type'] && ( ! in_array( 'all', $data['in'], true ) || $data['users'] || array_filter( (array) $data['rules'] ) ),
			'customized' => ! empty( $came['data'] ) && $look( $data ) !== $look( $came['data'] ),
			'own_name'   => $name !== ( $came['name'] ?? '' ) ? $name : '',
		);
	}

	public function edit_url( $key ) {
		return admin_url( 'post.php?post=' . $this->part( $key ) . '&action=edit' );
	}

	/** Show a template on the shop. The one that was in its place becomes a draft. */
	public function apply( $key ) {
		self::allow( 'publish_posts' );
		$id = $this->part( $key );
		$off = count( array_diff( self::rivals( $id ), array( $id ) ) );
		// saved() makes the others drafts.
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		$this->alone( $id );
		return $off;
	}

	/** Take a template off the shop. It keeps its changes. */
	public function stop( $key ) {
		self::allow( 'edit_others_posts' );
		$id = $this->id( $key );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		}
	}

	/** Back to how the design came. It stays on the same pages. */
	public function reset( $key ) {
		self::allow( 'edit_others_posts' );
		$id = $this->id( $key );
		if ( $id ) {
			$new = self::design( $key );
			$now = ShopGlut_Site_Parts::get( $id );
			foreach ( array( 'in', 'in_ids', 'out', 'out_ids', 'users', 'rules' ) as $where ) {
				$new[ $where ] = $now[ $where ];
			}
			update_post_meta( $id, ShopGlut_Site_Parts::META, wp_slash( $new ) );
			delete_transient( 'sghf_d_' . get_current_user_id() . '_' . $id );
		}
	}

	/** Make drafts of the other parts for the same place. */
	private function alone( $id ) {
		foreach ( array_diff( self::rivals( $id ), array( $id ) ) as $other ) {
			wp_update_post( array( 'ID' => $other, 'post_status' => 'draft' ) );
		}
	}

	public function status( $new, $old, $post ) {
		if ( ShopGlut_Site_Parts::POST_TYPE === $post->post_type && 'publish' === $new && 'publish' !== $old ) {
			$this->published = $post->ID;
		}
	}

	/** A template published in the editor takes the place of the one before it, like the button Apply. */
	public function saved( $id ) {
		if ( $this->published === $id && ! wp_is_post_revision( $id ) && get_post_meta( $id, self::META, true ) ) {
			$this->published = 0;
			$this->alone( $id );
		}
	}

	/** Numbers for the dashboard: templates customized or used, and those in use. */
	public function counts() {
		$this->id( '' );
		return array( count( $this->mine ), count( array_filter( $this->mine, static function ( $id ) {
			return 'publish' === get_post_status( $id );
		} ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Preview page
	 * ------------------------------------------------------------------- */

	/** A design on a sample page, for shop managers. Nothing is saved. */
	public function page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$key = isset( $_GET[ self::ARG ] ) ? shopglut_sanitize_template( sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) ) : '';
		if ( '' === $key ) {
			return;
		}
		$data = current_user_can( ShopGlut_Admin::cap( 'module:header-footer' ) ) ? ( ShopGlut_Site_Starters::all()[ $key ]['data'] ?? null ) : null;
		if ( ! $data ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'shopglut' ), 403 );
		}
		nocache_headers();
		status_header( 200 );
		add_filter( 'show_admin_bar', '__return_false', 999 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		$render = $this->module->render;
		// The shop's own header and footer stay out of the sample.
		remove_action( 'wp_enqueue_scripts', array( $render, 'prepare' ), 30 );
		$before = array();
		add_action(
			'wp_enqueue_scripts',
			static function () use ( &$before ) {
				$before = wp_scripts()->queue;
			},
			9999
		);
		ob_start();
		wp_head();
		$head = ob_get_clean();
		$html = $render->sample( $data );
		$type = $data['type'];
		$over = 'header' === $type && ! empty( $data['look']['transparent'] );
		ob_start();
		wp_styles()->do_items( array_diff( wp_styles()->queue, wp_styles()->done ) );
		$head .= ob_get_clean();
		$cards = '<div class="sghfd-cards">' . str_repeat( '<div><i></i><b></b><s></s></div>', 4 ) . '</div>';
		$hero  = '<div class="sghfd-hero"><div><b></b><s></s><s></s><u></u></div><i></i></div>';
		$page  = array(
			'header' => $html . '<main>' . $hero . $cards . $cards . $cards . '</main>',
			'footer' => '<main>' . $cards . '</main>' . $html,
			'above'  => '<main>' . $cards . '</main>' . $html . '<div class="sghfd-end"><s></s><s></s><s></s></div>',
			'bar'    => '<main>' . $hero . $cards . '</main>' . $html,
			'panel'  => '<div class="sghfd-menu"><b></b><s class="is-on"></s><s></s><s></s><s></s></div><div class="sghf sghfd-panel">' . $html . '</div><main>' . $hero . '</main>',
		);
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php echo $head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_head() output. ?>
<style>
body.sghfd{margin:0;padding:0;min-height:100vh;display:flex;flex-direction:column;position:relative;background:var(--bg,#fff);--k:color-mix(in srgb,var(--ink,#16181d) 9%,transparent);--k2:color-mix(in srgb,var(--ink,#16181d) 17%,transparent)}
.sghfd>main{flex:1;width:100%}.sghfd :is(main,.sghfd-menu,.sghfd-end) :is(b,s,u,i){display:block;border-radius:5px;background:var(--k)}
.sghfd-hero{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center;max-width:var(--sghf-w,1280px);margin:0 auto;padding:44px 20px;box-sizing:border-box}
.sghfd-hero>div{display:grid;gap:14px}.sghfd-hero b{height:38px;width:80%;background:var(--k2)!important}.sghfd-hero s{height:12px}.sghfd-hero s+s{width:62%}.sghfd-hero u{height:42px;width:150px;background:var(--k2)!important}
.sghfd-hero>i{aspect-ratio:16/9}
.sghfd-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;max-width:var(--sghf-w,1280px);margin:0 auto;padding:30px 20px;box-sizing:border-box}
.sghfd-cards>div{display:grid;gap:10px;align-content:start}.sghfd-cards i{aspect-ratio:1.25}.sghfd-cards b{height:12px;width:75%}.sghfd-cards s{height:12px;width:38%;background:var(--k2)!important}
.sghfd-end,.sghfd-menu{display:flex;gap:26px;align-items:center;justify-content:center;padding:22px 20px;border-top:1px solid var(--k)}.sghfd-end s,.sghfd-menu s{height:11px;width:90px}
.sghfd-menu b{height:26px;width:130px;background:var(--k2)!important;margin-inline-end:auto}.sghfd-menu .is-on{background:var(--k2)!important}
.sghfd-panel{padding:26px max(20px,calc(50% - var(--sghf-w,1280px)/2));border-block:1px solid var(--k);box-shadow:0 14px 40px #0000001c}
.sghfd.is-over main{background:linear-gradient(120deg,#2b3a42,#5d6f68 55%,#a58b6a);--k:#ffffff24;--k2:#ffffff4d}.sghfd.is-over .sghfd-hero{padding-top:130px}
.sghfd.is-bar{max-width:390px;margin-inline:auto!important;padding-bottom:0;border-inline:1px solid var(--k2);min-height:100vh}
.sghfd.is-bar .sghfd-hero{grid-template-columns:1fr}.sghfd.is-bar .sghfd-cards{grid-template-columns:1fr 1fr}
body.sghfd.is-bar .sghf--bar.sghf{display:block!important;position:sticky;bottom:0}
html:has(.sghfd.is-bar){background:#e9eaed}
@media(max-width:700px){.sghfd-hero{grid-template-columns:1fr}.sghfd-cards{grid-template-columns:1fr 1fr}.sghfd-menu s:not(.is-on){display:none}}
</style>
</head>
<body class="<?php echo esc_attr( 'sghfd woocommerce is-' . $type . ( $over ? ' is-over' : '' ) ); ?>">
		<?php
		echo $page[ $type ] ?? $html, $render->drawers(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		ShopGlut_Design_Live::guard();
		if ( in_array( $type, array( 'footer', 'above' ), true ) ) {
			echo '<script>addEventListener("load",function(){document.querySelector("[data-part]").scrollIntoView({block:"end"})})</script>';
		}
		// Not wp_footer(): popups, carts and other extras of the shop do not belong here.
		wp_styles()->do_items( array_diff( wp_styles()->queue, wp_styles()->done ) );
		wp_scripts()->do_items( array_values( array_diff( wp_scripts()->queue, $before ) ) );
		?>
</body>
</html>
		<?php
		exit;
	}
}
