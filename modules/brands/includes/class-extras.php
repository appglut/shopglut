<?php
/**
 * Brands extras: breadcrumb, brand info shortcode, blocks, page builder elements and the tools on the
 * list of brands (brands page, export, import, sample brands).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Brands_Extras class.
 */
class ShopGlut_Brands_Extras {

	/** Term meta carried by export and import. */
	const META = array( 'sg_brand_url', 'sg_brand_banner_link', 'sg_brand_tooltip', 'sg_brand_featured' );

	/** Marks brands made by "Add sample brands", so they can be taken away again. */
	const SAMPLE = 'sg_brand_sample';

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_filter( 'woocommerce_get_breadcrumb', array( $this, 'breadcrumb' ), 20 );
		add_shortcode( 'shopglut_brand_info', array( $this, 'info' ) );
		add_action( 'init', array( $this, 'blocks' ), 30 );
		add_action( 'elementor/widgets/register', array( $this, 'elementor' ) );
		add_action( 'vc_before_init', array( $this, 'wpbakery' ) );
		add_action( 'et_builder_ready', array( $this, 'divi' ) );
		// Anything that changes what a brand list shows makes the remembered lists old.
		foreach ( array( 'created_term', 'edited_term', 'delete_term', 'set_object_terms', 'woocommerce_product_set_stock_status', 'save_post_product', 'deleted_post' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'clear_cache' ) );
		}
		if ( is_admin() ) {
			add_action( 'after-' . ShopGlut_Module_Brands::TAX . '-table', array( $this, 'tools' ) );
			add_action( 'admin_post_sg_brand_tool', array( $this, 'handle_tool' ) );
			add_action( 'admin_notices', array( $this, 'tool_notice' ) );
		}
	}

	public static function clear_cache() {
		update_option( 'sg_brands_cache', (int) get_option( 'sg_brands_cache', 0 ) + 1 );
	}

	/** The elements offered to blocks and builders: shortcode tag => title and attributes with defaults. */
	public static function elements() {
		return array(
			'shopglut_brands'         => array( 'title' => __( 'Brands grid or carousel', 'shopglut' ), 'atts' => array( 'columns' => '4', 'style' => 'grid', 'orderby' => 'name', 'limit' => '0', 'per_page' => '0', 'title' => 'after' ) ),
			'shopglut_brand_list'     => array( 'title' => __( 'Brands A–Z list', 'shopglut' ), 'atts' => array( 'group' => 'letter', 'tabs' => '0' ) ),
			'shopglut_brand_products' => array( 'title' => __( 'Products of a brand', 'shopglut' ), 'atts' => array( 'brand' => '', 'category' => '', 'limit' => '8', 'columns' => '4', 'style' => 'grid' ) ),
			'shopglut_product_brand'  => array( 'title' => __( 'Brand of a product', 'shopglut' ), 'atts' => array( 'id' => '', 'show' => 'logo' ) ),
			'shopglut_brand_info'     => array( 'title' => __( 'About a brand', 'shopglut' ), 'atts' => array( 'brand' => '' ) ),
		);
	}

	/** Run one of the element shortcodes with the given attributes. */
	public static function render( $tag, $values ) {
		global $shortcode_tags;
		$elements = self::elements();
		if ( ! isset( $elements[ $tag ], $shortcode_tags[ $tag ] ) ) {
			return '';
		}
		$atts = array_intersect_key( (array) $values, $elements[ $tag ]['atts'] );
		$atts = array_filter( array_map( 'sanitize_text_field', array_map( 'strval', $atts ) ), 'strlen' );
		return (string) call_user_func( $shortcode_tags[ $tag ], $atts, '', $tag );
	}

	/** [shopglut_brand_info brand="slug"]: logo, name, description and links of one brand. */
	public function info( $atts ) {
		$atts = shortcode_atts( array( 'brand' => '' ), $atts, 'shopglut_brand_info' );
		$tax  = $this->module->tax();
		$term = $atts['brand'] ? get_term_by( 'slug', sanitize_title( $atts['brand'] ), $tax ) : ( is_tax( $tax ) ? get_queried_object() : null );
		if ( ! $term instanceof WP_Term ) {
			return '';
		}
		$logo = $this->module->logo( $term, 'medium', true );
		$link = get_term_link( $term );
		$out  = '<div class="sg-brand-about"><h3>' . esc_html( $term->name ) . '</h3>';
		$out .= $logo ? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $term->name ) . '">' : '';
		$out .= wp_kses_post( wpautop( $term->description ) ) . '<p>';
		$out .= is_wp_error( $link ) ? '' : '<a href="' . esc_url( $link ) . '">' . esc_html__( 'See products', 'shopglut' ) . '</a> ';
		$out .= $this->module->website_link( $term );
		return $out . '</p></div>';
	}

	/** The brand before the product name; the brands page before a brand on brand pages. */
	public function breadcrumb( $crumbs ) {
		if ( ! $crumbs ) {
			return $crumbs;
		}
		$tax = $this->module->tax();
		if ( is_tax( $tax ) ) {
			$page = $this->module->brands_page();
			if ( $page ) {
				$names = array_map( static function ( $term ) use ( $tax ) {
					$found = get_term( $term, $tax );
					return $found instanceof WP_Term ? $found->name : '';
				}, array_merge( get_ancestors( get_queried_object_id(), $tax, 'taxonomy' ), array( get_queried_object_id() ) ) );
				foreach ( $crumbs as $at => $crumb ) {
					if ( in_array( html_entity_decode( $crumb[0] ), array_map( 'html_entity_decode', $names ), true ) ) {
						array_splice( $crumbs, $at, 0, array( array( get_the_title( $page ), get_permalink( $page ) ) ) );
						break;
					}
				}
			}
			return $crumbs;
		}
		if ( ! shopglut_get_module_setting( 'brands', 'breadcrumb', 0 ) || ! is_product() ) {
			return $crumbs;
		}
		$terms = $this->module->brands( get_queried_object_id() );
		$link  = $terms ? get_term_link( $terms[0] ) : null;
		if ( ! $terms || is_wp_error( $link ) ) {
			return $crumbs;
		}
		$crumb = array( $terms[0]->name, $link );
		/** ShopGlut Pro: put the brand where the categories are, instead of after them. */
		if ( apply_filters( 'shopglut_brand_breadcrumb_replace', false ) && count( $crumbs ) > 2 ) {
			return array( $crumbs[0], $crumb, end( $crumbs ) );
		}
		array_splice( $crumbs, -1, 0, array( $crumb ) );
		return $crumbs;
	}

	/** Server rendered blocks; the editor script needs no build step. */
	public function blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'sg-brand-blocks', '', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ), '1.0', true );
		$list = array();
		foreach ( self::elements() as $tag => $element ) {
			$name  = 'shopglut/' . str_replace( array( 'shopglut_', '_' ), array( '', '-' ), $tag );
			$attrs = array();
			foreach ( $element['atts'] as $key => $default ) {
				// "id" is a name blocks keep for themselves.
				$attrs[ 'id' === $key ? 'productId' : $key ] = array( 'type' => 'string', 'default' => $default );
			}
			register_block_type(
				$name,
				array(
					'api_version'     => 3,
					'attributes'      => $attrs,
					'editor_script'   => 'sg-brand-blocks',
					'render_callback' => static function ( $values ) use ( $tag ) {
						if ( isset( $values['productId'] ) ) {
							$values['id'] = $values['productId'];
						}
						return self::render( $tag, $values );
					},
				)
			);
			$list[] = array( 'name' => $name, 'title' => $element['title'], 'attributes' => $attrs );
		}
		$script = '(function(w,list){var el=w.element.createElement;list.forEach(function(b){w.blocks.registerBlockType(b.name,{apiVersion:3,title:b.title,icon:"tag",category:"widgets",attributes:b.attributes,edit:function(p){'
			. 'return el("div",w.blockEditor.useBlockProps(),el(w.blockEditor.InspectorControls,null,el(w.components.PanelBody,{title:b.title},Object.keys(b.attributes).map(function(k){return el(w.components.TextControl,{key:k,label:k,value:p.attributes[k],onChange:function(v){var c={};c[k]=v;p.setAttributes(c)}})}))),'
			. 'el(w.components.Disabled,null,el(w.serverSideRender,{block:b.name,attributes:p.attributes})))},save:function(){return null}})})})(window.wp,' . wp_json_encode( $list, JSON_HEX_TAG ) . ');';
		wp_add_inline_script( 'sg-brand-blocks', $script );
	}

	public function elementor( $manager ) {
		require_once __DIR__ . '/class-elementor.php';
		foreach ( array_keys( self::elements() ) as $tag ) {
			$manager->register( new ShopGlut_Brands_Elementor( array(), array( 'sg_tag' => $tag ) ) );
		}
	}

	public function wpbakery() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}
		foreach ( self::elements() as $tag => $element ) {
			$params = array();
			foreach ( $element['atts'] as $key => $default ) {
				$params[] = array( 'type' => 'textfield', 'heading' => $key, 'param_name' => $key, 'value' => $default );
			}
			vc_map( array( 'name' => $element['title'], 'base' => $tag, 'category' => 'ShopGlut', 'params' => $params ) );
		}
	}

	public function divi() {
		if ( class_exists( 'ET_Builder_Module' ) ) {
			require_once __DIR__ . '/class-divi.php';
		}
	}

	/** Forms under the brand table. */
	public function tools() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		echo '<div class="card"><h2>' . esc_html__( 'Brand tools', 'shopglut' ) . '</h2><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="sg_brand_tool">';
		wp_nonce_field( 'sg_brand_tool' );
		$buttons = array(
			'page'   => __( 'Create a brands page', 'shopglut' ),
			'export' => __( 'Export brands', 'shopglut' ),
			'sample' => __( 'Add sample brands', 'shopglut' ),
			'unsample' => __( 'Remove sample brands', 'shopglut' ),
			'cache'  => __( 'Clear remembered lists', 'shopglut' ),
		);
		foreach ( $buttons as $key => $label ) {
			echo '<button class="button" name="tool" value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</button> ';
		}
		echo '<p class="description">' . esc_html__( 'Sample brands are given to products that have no brand yet; removing them takes only the sample brands away.', 'shopglut' ) . '</p>';
		echo '<p><input type="file" name="file" accept=".json"> <button class="button" name="tool" value="import">' . esc_html__( 'Import brands', 'shopglut' ) . '</button></p></form>';
		echo '<h3>' . esc_html__( 'Status', 'shopglut' ) . '</h3><table class="widefat striped"><tbody>';
		foreach ( $this->status() as $label => $value ) {
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $value ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/** Facts that help with support. */
	public function status() {
		$tax   = ShopGlut_Module_Brands::TAX;
		$all   = (int) wp_count_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		$with  = count( (array) get_objects_in_term( get_terms( array( 'taxonomy' => $tax, 'fields' => 'ids', 'hide_empty' => false ) ), $tax ) );
		$theme = wp_get_theme();
		return array(
			__( 'Brands', 'shopglut' )                  => (string) $all,
			__( 'Featured brands', 'shopglut' )         => (string) count( $this->module->terms( array( 'featured' => 1 ) ) ),
			__( 'Product and brand links', 'shopglut' ) => (string) $with,
			__( 'Brands used on the site', 'shopglut' ) => $this->module->tax(),
			'WooCommerce'                               => defined( 'WC_VERSION' ) ? WC_VERSION : '-',
			'ShopGlut'                                  => SHOPGLUT_VERSION,
			__( 'Theme', 'shopglut' )                   => $theme->get( 'Name' ) . ( wp_is_block_theme() ? ' (block)' : '' ),
		);
	}

	public function tool_notice() {
		if ( isset( $_GET['sg_tool'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: number of items. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Done: %d.', 'shopglut' ), absint( $_GET['sg_tool'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
	}

	public function handle_tool() {
		check_admin_referer( 'sg_brand_tool' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot manage brands.', 'shopglut' ) );
		}
		$tool = isset( $_POST['tool'] ) ? sanitize_key( $_POST['tool'] ) : '';
		if ( 'export' === $tool ) {
			nocache_headers();
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="brands.json"' );
			echo wp_json_encode( $this->export() );
			exit;
		}
		$count = 0;
		if ( 'page' === $tool ) {
			$count = $this->create_page() ? 1 : 0;
		} elseif ( 'sample' === $tool ) {
			$count = $this->sample();
		} elseif ( 'unsample' === $tool ) {
			$count = $this->remove_samples();
		} elseif ( 'cache' === $tool ) {
			self::clear_cache();
			$count = 1;
		} elseif ( 'import' === $tool && ! empty( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && (int) $_FILES['file']['size'] <= MB_IN_BYTES ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$rows  = json_decode( (string) file_get_contents( $_FILES['file']['tmp_name'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.WP.AlternativeFunctions
			$count = is_array( $rows ) ? $this->import( $rows ) : 0;
		}
		wp_safe_redirect( admin_url( 'edit-tags.php?taxonomy=' . ShopGlut_Module_Brands::TAX . '&post_type=product&sg_tool=' . $count ) );
		exit;
	}

	/**
	 * Four sample brands, shared out among the products that have none.
	 *
	 * @return int Brands added.
	 */
	public function sample() {
		$tax  = ShopGlut_Module_Brands::TAX;
		$made = array();
		foreach ( array( 'Northwind', 'Bluepeak', 'Cedar & Co', 'Lumen' ) as $name ) {
			if ( get_term_by( 'name', $name, $tax ) ) {
				continue;
			}
			$term = wp_insert_term( wp_slash( $name ), $tax );
			if ( ! is_wp_error( $term ) ) {
				update_term_meta( $term['term_id'], self::SAMPLE, 1 );
				$made[] = (int) $term['term_id'];
			}
		}
		if ( $made ) {
			$products = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 100, 'fields' => 'ids' ) );
			$at       = 0;
			foreach ( $products as $id ) {
				if ( ! wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) ) ) {
					wp_set_object_terms( $id, array( $made[ $at++ % count( $made ) ] ), $tax );
				}
			}
		}
		return count( $made );
	}

	/** Delete the sample brands, and only those. */
	public function remove_samples() {
		$tax = ShopGlut_Module_Brands::TAX;
		$ids = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => self::SAMPLE, 'meta_value' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$ids = is_wp_error( $ids ) ? array() : $ids;
		foreach ( $ids as $id ) {
			wp_delete_term( $id, $tax );
		}
		return count( $ids );
	}

	/** A page with the brands grid and A–Z list; made once. */
	public function create_page() {
		$have = (int) get_option( 'sg_brands_page_id' );
		if ( $have && 'page' === get_post_type( $have ) && 'trash' !== get_post_status( $have ) ) {
			return 0;
		}
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Brands', 'shopglut' ), 'post_content' => "<!-- wp:shortcode -->[shopglut_brands]<!-- /wp:shortcode -->\n<!-- wp:shortcode -->[shopglut_brand_list]<!-- /wp:shortcode -->" ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'sg_brands_page_id', (int) $id, false );
			return (int) $id;
		}
		return 0;
	}

	/** All brands as plain rows. */
	public function export() {
		$terms = get_terms( array( 'taxonomy' => ShopGlut_Module_Brands::TAX, 'hide_empty' => false ) );
		$rows  = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$parent = $term->parent ? get_term( $term->parent, $term->taxonomy ) : null;
			$row    = array( 'name' => $term->name, 'slug' => $term->slug, 'description' => $term->description, 'parent' => $parent instanceof WP_Term ? $parent->slug : '' );
			foreach ( self::META as $key ) {
				$row[ $key ] = (string) get_term_meta( $term->term_id, $key, true );
			}
			foreach ( array( 'logo' => 'thumbnail_id', 'banner' => 'sg_brand_banner' ) as $column => $key ) {
				$picture        = (int) get_term_meta( $term->term_id, $key, true );
				$row[ $column ] = $picture ? (string) wp_get_attachment_url( $picture ) : '';
			}
			$rows[]      = $row;
		}
		return $rows;
	}

	/**
	 * Media library ID of a picture address, downloading it when it is new here. Only public web addresses of
	 * image files are fetched.
	 *
	 * @param string $url Address.
	 * @return int
	 */
	private function picture( $url ) {
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( ! $url ) {
			return 0;
		}
		$have = attachment_url_to_postid( $url );
		if ( $have || ! current_user_can( 'upload_files' ) || ! wp_http_validate_url( $url ) || ! preg_match( '/\.(jpe?g|png|gif|webp)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
			return $have;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$id = media_sideload_image( $url, 0, null, 'id' );
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/**
	 * Add the brands that are not there yet; existing ones are left alone. A logo or banner that is not in this
	 * site's media library is downloaded.
	 *
	 * @param array $rows Rows as export() makes them.
	 * @return int Brands added.
	 */
	public function import( $rows ) {
		$tax     = ShopGlut_Module_Brands::TAX;
		$added   = 0;
		$parents = array();
		foreach ( $rows as $row ) {
			$name = sanitize_text_field( is_array( $row ) ? (string) ( $row['name'] ?? '' ) : '' );
			$slug = sanitize_title( is_array( $row ) ? (string) ( $row['slug'] ?? $name ) : '' );
			if ( '' === $name || get_term_by( 'slug', $slug, $tax ) || get_term_by( 'name', $name, $tax ) ) {
				continue;
			}
			$made = wp_insert_term( wp_slash( $name ), $tax, array( 'slug' => $slug, 'description' => wp_slash( wp_kses_post( (string) ( $row['description'] ?? '' ) ) ) ) );
			if ( is_wp_error( $made ) ) {
				continue;
			}
			++$added;
			$id = (int) $made['term_id'];
			foreach ( self::META as $key ) {
				$value = sanitize_text_field( (string) ( $row[ $key ] ?? '' ) );
				if ( '' !== $value ) {
					update_term_meta( $id, $key, in_array( $key, array( 'sg_brand_url', 'sg_brand_banner_link' ), true ) ? esc_url_raw( $value, array( 'http', 'https' ) ) : $value );
				}
			}
			foreach ( array( 'logo' => 'thumbnail_id', 'banner' => 'sg_brand_banner' ) as $column => $key ) {
				$picture = empty( $row[ $column ] ) ? 0 : $this->picture( (string) $row[ $column ] );
				if ( $picture ) {
					update_term_meta( $id, $key, $picture );
				}
			}
			if ( ! empty( $row['parent'] ) ) {
				$parents[ $id ] = sanitize_title( (string) $row['parent'] );
			}
		}
		foreach ( $parents as $id => $slug ) {
			$parent = get_term_by( 'slug', $slug, $tax );
			if ( $parent ) {
				wp_update_term( $id, $tax, array( 'parent' => $parent->term_id ) );
			}
		}
		return $added;
	}
}
