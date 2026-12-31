<?php
/**
 * Brands admin: banner and website on the brand screens, and a tool that copies brands made by other plugins
 * into WooCommerce brands.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Brands_Admin class.
 */
class ShopGlut_Brands_Admin {

	private $module;

	/** Brand taxonomies of other plugins: taxonomy => plugin name. */
	const SOURCES = array(
		'pwb-brand'          => 'Perfect Brands',
		'yith_product_brand' => 'YITH Brands',
		'berocket_brand'     => 'BeRocket Brands',
		'wpc-brand'          => 'WPC Brands',
	);

	public function __construct( $module ) {
		$this->module = $module;
		$tax          = ShopGlut_Module_Brands::TAX;
		add_action( $tax . '_add_form_fields', array( $this, 'add_fields' ), 20 );
		add_action( $tax . '_edit_form_fields', array( $this, 'edit_fields' ), 20 );
		add_action( 'created_' . $tax, array( $this, 'save' ) );
		add_action( 'edited_' . $tax, array( $this, 'save' ) );
		add_action( 'admin_notices', array( $this, 'import_notice' ) );
		add_action( 'admin_post_sg_brand_import', array( $this, 'handle_import' ) );
		add_filter( 'manage_edit-' . $tax . '_columns', array( $this, 'columns' ), 20 );
		add_filter( 'manage_' . $tax . '_custom_column', array( $this, 'column' ), 20, 3 );
		add_action( 'admin_post_sg_brand_feature', array( $this, 'handle_feature' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 98 );
	}

	/** The Settings tab opens the brands list, so WooCommerce's menu item for the same screen goes. */
	public function menu() {
		$tax  = get_taxonomy( ShopGlut_Module_Brands::TAX );
		$file = 'edit-tags.php?taxonomy=' . ShopGlut_Module_Brands::TAX . '&post_type=product';
		if ( ! $tax ) {
			return;
		}
		ShopGlut_Admin::add_list( 'brands', __( 'Brands', 'shopglut' ), $tax->cap->manage_terms, $file );
		ShopGlut_Admin::hide_tab( 'brands', ShopGlut_Module_Brands::TAX );
		// WordPress keeps this address with an escaped "&".
		remove_submenu_page( 'edit.php?post_type=product', str_replace( '&', '&amp;', $file ) );
		remove_submenu_page( 'edit.php?post_type=product', $file );
	}

	/** Top of the Settings tab: how many brands there are, and the screens that work with them. */
	public static function panel() {
		$tax   = ShopGlut_Module_Brands::TAX;
		$count = taxonomy_exists( $tax ) ? (int) wp_count_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) : 0;
		/**
		 * Links of the Brands Settings tab: address => label. ShopGlut Pro adds its sales report.
		 *
		 * @param array $links Links.
		 */
		$links = (array) apply_filters( 'shopglut_brands_settings_links', array( admin_url( 'edit-tags.php?taxonomy=' . $tax . '&post_type=product' ) => __( 'Add and edit brands', 'shopglut' ) ) );
		/* translators: %d: number of brands. */
		echo '<p>' . esc_html( sprintf( _n( 'Your store has %d brand.', 'Your store has %d brands.', $count, 'shopglut' ), $count ) ) . ' ' . esc_html__( 'Import, export and sample brands are under the list of brands.', 'shopglut' ) . '</p><p>';
		$first = true;
		foreach ( $links as $url => $label ) {
			echo '<a class="agf-btn ' . ( $first ? 'agf-btn-primary' : 'agf-btn-ghost' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a> ';
			$first = false;
		}
		echo '</p>';
	}

	/** The product and category pickers of the brand screens. */
	public function enqueue() {
		$screen = get_current_screen();
		if ( $screen && ShopGlut_Module_Brands::TAX === $screen->taxonomy ) {
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public function columns( $columns ) {
		$columns['sg_featured'] = '<span class="dashicons dashicons-star-filled" title="' . esc_attr__( 'Featured', 'shopglut' ) . '"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'shopglut' ) . '</span>';
		return $columns;
	}

	public function column( $content, $column, $term_id ) {
		if ( 'sg_featured' !== $column ) {
			return $content;
		}
		$on    = (bool) get_term_meta( $term_id, 'sg_brand_featured', true );
		$label = $on ? __( 'Featured: take the mark away', 'shopglut' ) : __( 'Mark as featured', 'shopglut' );
		return '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_feature&term=' . (int) $term_id ), 'sg_brand_feature_' . $term_id ) ) . '" title="' . esc_attr( $label ) . '"><span class="dashicons dashicons-star-' . ( $on ? 'filled' : 'empty' ) . '"></span><span class="screen-reader-text">' . esc_html( $label ) . '</span></a>';
	}

	public function handle_feature() {
		$term = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
		check_admin_referer( 'sg_brand_feature_' . $term );
		if ( ! current_user_can( 'manage_product_terms' ) || ! term_exists( $term, ShopGlut_Module_Brands::TAX ) ) {
			wp_die( esc_html__( 'You cannot manage brands.', 'shopglut' ) );
		}
		update_term_meta( $term, 'sg_brand_featured', get_term_meta( $term, 'sg_brand_featured', true ) ? '' : '1' );
		ShopGlut_Brands_Extras::clear_cache();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit-tags.php?taxonomy=' . ShopGlut_Module_Brands::TAX . '&post_type=product' ) );
		exit;
	}

	/** Banner link, categories and hand-picked products inputs. */
	private function more_inputs( $term_id ) {
		$cats = wp_parse_id_list( $term_id ? get_term_meta( $term_id, 'sg_brand_cats', true ) : array() );
		$pick = wp_parse_id_list( $term_id ? get_term_meta( $term_id, 'sg_brand_products', true ) : array() );
		$link = $term_id ? (string) get_term_meta( $term_id, 'sg_brand_banner_link', true ) : '';

		$cat_options = '';
		$terms       = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $cat ) {
			$cat_options .= '<option value="' . (int) $cat->term_id . '" ' . selected( in_array( (int) $cat->term_id, $cats, true ), true, false ) . '>' . esc_html( $cat->name ) . '</option>';
		}
		$product_options = '';
		foreach ( $pick as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$product_options .= '<option value="' . (int) $id . '" selected>' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>';
			}
		}
		return array(
			'sg_brand_banner_link' => '<input type="url" name="sg_brand_banner_link" id="sg_brand_banner_link" value="' . esc_attr( $link ) . '" placeholder="' . esc_attr__( 'Empty: the brand website', 'shopglut' ) . '">',
			'sg_brand_cats'        => '<select multiple class="wc-enhanced-select" style="width:95%" name="sg_brand_cats[]" id="sg_brand_cats">' . $cat_options . '</select>',
			'sg_brand_products'    => '<select multiple class="wc-product-search" style="width:95%" name="sg_brand_products[]" id="sg_brand_products" data-action="woocommerce_json_search_products" data-placeholder="' . esc_attr__( 'Search for products', 'shopglut' ) . '">' . $product_options . '</select>',
		);
	}

	/** Banner and website inputs. */
	private function inputs( $banner, $url, $tip = '', $featured = '' ) {
		$out = array(
			'sg_brand_url'    => '<input type="url" name="sg_brand_url" id="sg_brand_url" value="' . esc_attr( $url ) . '" placeholder="https://">',
			'sg_brand_banner' => '<input type="number" min="0" name="sg_brand_banner" id="sg_brand_banner" value="' . ( $banner ? (int) $banner : '' ) . '" placeholder="' . esc_attr__( 'Media ID', 'shopglut' ) . '"> <button type="button" class="button" onclick="var i=document.getElementById(\'sg_brand_banner\'),f=wp.media({library:{type:\'image\'}});f.on(\'select\',function(){i.value=f.state().get(\'selection\').first().id});f.open()">' . esc_html__( 'Choose banner', 'shopglut' ) . '</button>',
			'sg_brand_tooltip'  => '<input type="text" name="sg_brand_tooltip" id="sg_brand_tooltip" value="' . esc_attr( $tip ) . '">',
			'sg_brand_featured' => '<input type="checkbox" name="sg_brand_featured" id="sg_brand_featured" value="1" ' . checked( (bool) $featured, true, false ) . '>',
		);
		wp_enqueue_media();
		wp_nonce_field( 'sg_brand_fields', 'sg_brand_nonce' );
		return $out;
	}

	private function labels() {
		return array( 'sg_brand_banner_link' => __( 'Banner link', 'shopglut' ), 'sg_brand_cats' => __( 'Product categories of this brand', 'shopglut' ), 'sg_brand_products' => __( 'Products to show on the brand page', 'shopglut' ), 'sg_brand_url' => __( 'Brand website', 'shopglut' ), 'sg_brand_banner' => __( 'Brand page banner', 'shopglut' ), 'sg_brand_tooltip' => __( 'Tooltip text', 'shopglut' ), 'sg_brand_featured' => __( 'Featured brand', 'shopglut' ) );
	}

	public function add_fields() {
		$labels = $this->labels();
		foreach ( $this->inputs( 0, '' ) + $this->more_inputs( 0 ) as $key => $input ) {
			echo '<div class="form-field"><label for="' . esc_attr( $key ) . '">' . esc_html( $labels[ $key ] ) . '</label>' . $input . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inputs() escapes.
		}
	}

	public function edit_fields( $term ) {
		$labels = $this->labels();
		foreach ( $this->inputs( get_term_meta( $term->term_id, 'sg_brand_banner', true ), get_term_meta( $term->term_id, 'sg_brand_url', true ), get_term_meta( $term->term_id, 'sg_brand_tooltip', true ), get_term_meta( $term->term_id, 'sg_brand_featured', true ) ) + $this->more_inputs( $term->term_id ) as $key => $input ) {
			echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $labels[ $key ] ) . '</label></th><td>' . $input . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public function save( $term_id ) {
		if ( ! isset( $_POST['sg_brand_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sg_brand_nonce'] ), 'sg_brand_fields' ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		update_term_meta( $term_id, 'sg_brand_url', esc_url_raw( wp_unslash( $_POST['sg_brand_url'] ?? '' ), array( 'http', 'https' ) ) );
		update_term_meta( $term_id, 'sg_brand_banner', absint( $_POST['sg_brand_banner'] ?? 0 ) );
		update_term_meta( $term_id, 'sg_brand_tooltip', sanitize_text_field( wp_unslash( $_POST['sg_brand_tooltip'] ?? '' ) ) );
		update_term_meta( $term_id, 'sg_brand_featured', empty( $_POST['sg_brand_featured'] ) ? '' : '1' );
		update_term_meta( $term_id, 'sg_brand_banner_link', esc_url_raw( wp_unslash( $_POST['sg_brand_banner_link'] ?? '' ), array( 'http', 'https' ) ) );
		foreach ( array( 'sg_brand_cats', 'sg_brand_products' ) as $key ) {
			$ids = isset( $_POST[ $key ] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST[ $key ] ) ) ) : array();
			update_term_meta( $term_id, $key, implode( ',', $ids ) );
		}
	}

	/**
	 * Brand terms other plugins left in the database, even when those plugins are off.
	 *
	 * @return array taxonomy => number of brands.
	 */
	public function found() {
		global $wpdb;
		$out = array();
		foreach ( array_keys( self::SOURCES ) as $taxonomy ) {
			$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $taxonomy ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $count ) {
				$out[ $taxonomy ] = $count;
			}
		}
		return $out;
	}

	public function import_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-' . ShopGlut_Module_Brands::TAX !== $screen->id || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( isset( $_GET['sg_imported'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: number of brands. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( '%d brands copied.', 'shopglut' ), absint( $_GET['sg_imported'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$ultimate = $this->ultimate_logos();
		if ( $ultimate ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_import&from=ultimate' ), 'sg_brand_import' );
			/* translators: %d: number of logos. */
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( '%d brand logos from Ultimate WooCommerce Brands are not set here yet.', 'shopglut' ), count( $ultimate ) ) ) . ' <a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Copy them here', 'shopglut' ) . '</a></p></div>';
		}
		foreach ( $this->found() as $taxonomy => $count ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_import&from=' . $taxonomy ), 'sg_brand_import' );
			/* translators: 1: number of brands, 2: plugin name. */
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( '%1$d brands from %2$s are in your database.', 'shopglut' ), $count, self::SOURCES[ $taxonomy ] ) ) . ' <a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Copy them here', 'shopglut' ) . '</a> ' . esc_html__( 'Nothing is removed from the old brands.', 'shopglut' ) . '</p></div>';
		}
	}

	public function handle_import() {
		check_admin_referer( 'sg_brand_import' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot import brands.', 'shopglut' ) );
		}
		$from  = isset( $_GET['from'] ) ? sanitize_key( $_GET['from'] ) : '';
		if ( 'ultimate' === $from ) {
			$count = 0;
			foreach ( $this->ultimate_logos() as $term_id => $image ) {
				update_term_meta( $term_id, 'thumbnail_id', $image );
				++$count;
			}
		} else {
			$count = isset( self::SOURCES[ $from ] ) ? $this->import( $from ) : 0;
		}
		wp_safe_redirect( admin_url( 'edit-tags.php?taxonomy=' . ShopGlut_Module_Brands::TAX . '&post_type=product&sg_imported=' . $count ) );
		exit;
	}

	/**
	 * Ultimate WooCommerce Brands uses the same brand taxonomy but keeps each logo in an option.
	 *
	 * @return array term ID => attachment ID, for brands that have no logo here yet.
	 */
	public function ultimate_logos() {
		global $wpdb;
		$out  = array();
		$rows = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'tax\\_meta\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $rows as $name ) {
			$term_id = (int) substr( $name, 9 );
			$meta    = get_option( $name );
			$image   = isset( $meta['mgwb_image_brand_thumb']['id'] ) ? (int) $meta['mgwb_image_brand_thumb']['id'] : 0;
			if ( $image && term_exists( $term_id, ShopGlut_Module_Brands::TAX ) && ! get_term_meta( $term_id, 'thumbnail_id', true ) ) {
				$out[ $term_id ] = $image;
			}
		}
		return $out;
	}

	/**
	 * Copy the brands of a taxonomy, with their logos and products. Safe to run twice.
	 *
	 * @param string $from Taxonomy.
	 * @return int Brands handled.
	 */
	public function import( $from ) {
		global $wpdb;
		$to = ShopGlut_Module_Brands::TAX;
		if ( $from === $to ) {
			return 0;
		}
		// Read straight from the tables: the old plugin may be off, so its taxonomy is not registered.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, t.name, t.slug, x.term_taxonomy_id, x.description, x.parent FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} x ON x.term_id = t.term_id WHERE x.taxonomy = %s ORDER BY x.parent, t.term_id", $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$map  = array();
		foreach ( $rows as $row ) {
			$have = get_term_by( 'name', $row->name, $to );
			if ( $have ) {
				$new = (int) $have->term_id;
			} else {
				$made = wp_insert_term( wp_slash( $row->name ), $to, array( 'slug' => $row->slug, 'description' => wp_slash( $row->description ) ) );
				if ( is_wp_error( $made ) ) {
					continue;
				}
				$new = (int) $made['term_id'];
			}
			$map[ (int) $row->term_id ] = $new;
			if ( ! get_term_meta( $new, 'thumbnail_id', true ) ) {
				foreach ( array( 'thumbnail_id', 'pwb_brand_image', 'brand_image_url', 'wpcbr_logo' ) as $key ) {
					$value = get_term_meta( (int) $row->term_id, $key, true );
					$image = is_numeric( $value ) ? (int) $value : ( $value ? attachment_url_to_postid( $value ) : 0 );
					if ( $image ) {
						update_term_meta( $new, 'thumbnail_id', $image );
						break;
					}
				}
			}
			// Banner (picture) and website link, as Perfect Brands, WPC and BeRocket keep them.
			foreach ( array( 'pwb_brand_banner', 'wpcbr_banner', 'brand_banner_url' ) as $key ) {
				$value = get_term_meta( (int) $row->term_id, $key, true );
				$image = is_numeric( $value ) ? (int) $value : ( $value ? attachment_url_to_postid( $value ) : 0 );
				if ( $image && ! get_term_meta( $new, 'sg_brand_banner', true ) ) {
					update_term_meta( $new, 'sg_brand_banner', $image );
				}
			}
			foreach ( array( 'br_brand_url', 'pwb_brand_banner_link', 'wpcbr_banner_link' ) as $key ) {
				$value = esc_url_raw( (string) get_term_meta( (int) $row->term_id, $key, true ), array( 'http', 'https' ) );
				if ( $value && ! get_term_meta( $new, 'sg_brand_url', true ) ) {
					update_term_meta( $new, 'sg_brand_url', $value );
				}
			}
			$products = $wpdb->get_col( $wpdb->prepare( "SELECT r.object_id FROM {$wpdb->term_relationships} r JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE r.term_taxonomy_id = %d AND p.post_type = 'product'", $row->term_taxonomy_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( $products as $product_id ) {
				wp_set_object_terms( (int) $product_id, array( $new ), $to, true );
			}
		}
		foreach ( $rows as $row ) {
			if ( $row->parent && isset( $map[ (int) $row->term_id ], $map[ (int) $row->parent ] ) && $map[ (int) $row->term_id ] !== $map[ (int) $row->parent ] ) {
				wp_update_term( $map[ (int) $row->term_id ], $to, array( 'parent' => $map[ (int) $row->parent ] ) );
			}
		}
		return count( $map );
	}
}
