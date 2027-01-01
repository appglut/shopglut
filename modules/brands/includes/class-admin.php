<?php
/**
 * Brands admin: the tab where brands are added and edited, and a tool that copies brands made by other plugins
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
		add_action( 'admin_post_sg_brand_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_sg_brand_delete', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_sg_brand_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_sg_brand_feature', array( $this, 'handle_feature' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'admin_menu', array( $this, 'menu' ), 98 );
	}

	/** Brands are added and edited in a tab of the module. WooCommerce's own screen stays as it is. */
	public function menu() {
		ShopGlut_Admin::add_tab( 'brands', __( 'Brands', 'shopglut' ), 'manage_product_terms', 'list', array( $this, 'screen' ) );
	}

	/** Address of the tab. */
	public static function url( $args = array() ) {
		return ShopGlut_Admin::tab_url( 'brands', 'list', $args );
	}

	public function screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads what to show.
		$edit   = isset( $_GET['brand'] ) ? sanitize_key( wp_unslash( $_GET['brand'] ) ) : '';
		$search = isset( $_GET['sg_s'] ) ? sanitize_text_field( wp_unslash( $_GET['sg_s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$error  = isset( $_GET['sg_error'] ) ? sanitize_text_field( wp_unslash( $_GET['sg_error'] ) ) : '';
		$saved  = isset( $_GET['sg_saved'] );
		$copied = isset( $_GET['sg_imported'] ) ? absint( $_GET['sg_imported'] ) : null;
		$tool   = isset( $_GET['sg_tool'] ) ? absint( $_GET['sg_tool'] ) : null;
		// phpcs:enable
		$tax = $this->module->tax();

		if ( '' !== $edit ) {
			$term = 'new' === $edit ? null : get_term( absint( $edit ), $tax );
			if ( 'new' === $edit || ( $term && ! is_wp_error( $term ) ) ) {
				$this->form( $term, $error, $saved );
				return;
			}
		}

		ShopGlut_Screen::open( __( 'Brands', 'shopglut' ), '', ShopGlut_Screen::button( self::url( array( 'brand' => 'new' ) ), __( 'Add new brand', 'shopglut' ), true ) );
		if ( null !== $copied ) {
			/* translators: %d: number of brands. */
			ShopGlut_Screen::note( sprintf( __( '%d brands copied.', 'shopglut' ), $copied ) );
		}
		if ( null !== $tool ) {
			/* translators: %d: number of items. */
			ShopGlut_Screen::note( sprintf( __( 'Done: %d.', 'shopglut' ), $tool ) );
		}
		$this->import_offers();

		$ask   = array( 'taxonomy' => $tax, 'hide_empty' => false, 'search' => $search );
		$terms = get_terms( $ask + array( 'number' => ShopGlut_Lists::PER, 'offset' => ShopGlut_Lists::PER * ( $paged - 1 ) ) );
		$total = (int) wp_count_terms( $ask );
		$rows  = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$logo   = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$on     = (bool) get_term_meta( $term->term_id, 'sg_brand_featured', true );
			$label  = $on ? __( 'Featured: take the mark away', 'shopglut' ) : __( 'Mark as featured', 'shopglut' );
			$delete = ShopGlut_Module_Brands::TAX === $tax ? ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_delete&term=' . $term->term_id ), 'sg_brand_delete_' . $term->term_id ) ) . '" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Delete this brand? Its products stay.', 'shopglut' ) ) ) . ')">' . esc_html__( 'Delete', 'shopglut' ) . '</a>' : '';
			$rows[] = array(
				( $logo ? wp_get_attachment_image( $logo, array( 32, 32 ) ) . ' ' : '' ) . '<a href="' . esc_url( self::url( array( 'brand' => $term->term_id ) ) ) . '">' . esc_html( $term->name ) . '</a>',
				esc_html( $term->slug ),
				(int) $term->count,
				'<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_feature&term=' . $term->term_id ), 'sg_brand_feature_' . $term->term_id ) ) . '" title="' . esc_attr( $label ) . '"><span class="dashicons dashicons-star-' . ( $on ? 'filled' : 'empty' ) . '"></span><span class="screen-reader-text">' . esc_html( $label ) . '</span></a>',
				ShopGlut_Screen::button( self::url( array( 'brand' => $term->term_id ) ), __( 'Edit', 'shopglut' ) ) . $delete,
			);
		}
		ShopGlut_Screen::card();
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="' . esc_attr( ShopGlut_Admin::module_slug( 'brands' ) ) . '"><input type="hidden" name="tab" value="list"><div class="sg-ui-row"><label class="sg-ui-field"><span>' . esc_html__( 'Search', 'shopglut' ) . '</span><input type="search" name="sg_s" value="' . esc_attr( $search ) . '"></label> <button class="button">' . esc_html__( 'Show', 'shopglut' ) . '</button></div></form>';
		ShopGlut_Screen::table( array( __( 'Brand', 'shopglut' ), __( 'Slug', 'shopglut' ), __( 'Products', 'shopglut' ), __( 'Featured', 'shopglut' ), '' ), $rows, __( 'No brands yet.', 'shopglut' ), array( 2 ) );
		if ( $total > ShopGlut_Lists::PER ) {
			echo '<p class="sg-ui-pages">' . wp_kses_post( (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => (int) ceil( $total / ShopGlut_Lists::PER ) ) ) ) . '</p>';
		}
		ShopGlut_Screen::end_card();
		/** Brand tools and other parts of the screen. */
		do_action( 'shopglut_brands_screen' );
		ShopGlut_Screen::close();
	}

	/** The add and edit form. */
	private function form( $term, $error, $saved ) {
		$tax  = $this->module->tax();
		$id   = $term ? (int) $term->term_id : 0;
		$meta = static function ( $key ) use ( $id ) {
			return $id ? get_term_meta( $id, $key, true ) : '';
		};
		ShopGlut_Screen::open( $term ? $term->name : __( 'Add new brand', 'shopglut' ), '', ShopGlut_Screen::button( self::url(), __( 'All brands', 'shopglut' ) ) );
		if ( $saved ) {
			ShopGlut_Screen::note( __( 'Saved.', 'shopglut' ) );
		}
		if ( $error ) {
			ShopGlut_Screen::note( $error, 'error' );
		}
		ShopGlut_Screen::card();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sg_brand_save"><input type="hidden" name="term" value="' . (int) $id . '">';
		wp_nonce_field( 'sg_brand_save_' . $id );

		$parent = '';
		if ( is_taxonomy_hierarchical( $tax ) ) {
			$parent = (string) wp_dropdown_categories( array( 'taxonomy' => $tax, 'hide_empty' => 0, 'name' => 'parent', 'id' => 'sg_brand_parent', 'selected' => $term ? $term->parent : 0, 'exclude_tree' => $id ? $id : '', 'show_option_none' => __( 'None', 'shopglut' ), 'option_none_value' => 0, 'hierarchical' => 1, 'echo' => 0 ) );
		}
		$logo   = (int) $meta( 'thumbnail_id' );
		$labels = $this->labels();
		$fields = array(
			'sg_brand_name' => array( __( 'Name', 'shopglut' ), '<input type="text" name="name" id="sg_brand_name" required value="' . esc_attr( $term ? $term->name : '' ) . '">' ),
			'sg_brand_slug' => array( __( 'Slug', 'shopglut' ), '<input type="text" name="slug" id="sg_brand_slug" value="' . esc_attr( $term ? $term->slug : '' ) . '">' ),
		);
		if ( $parent ) {
			$fields['sg_brand_parent'] = array( __( 'Parent brand', 'shopglut' ), $parent );
		}
		$fields['sg_brand_description'] = array( __( 'Description', 'shopglut' ), '<textarea name="description" id="sg_brand_description" rows="5" style="width:95%">' . esc_textarea( $term ? $term->description : '' ) . '</textarea>' );
		$fields['sg_brand_logo']        = array( __( 'Logo', 'shopglut' ), $this->media_input( 'sg_brand_logo', $logo, __( 'Choose logo', 'shopglut' ) ) );
		foreach ( $this->inputs( $meta( 'sg_brand_banner' ), (string) $meta( 'sg_brand_url' ), (string) $meta( 'sg_brand_tooltip' ), $meta( 'sg_brand_featured' ) ) + $this->more_inputs( $id ) as $key => $input ) {
			$fields[ $key ] = array( $labels[ $key ], $input );
		}
		/**
		 * Fields of the brand form: id => array( label, input HTML ).
		 *
		 * @param array        $fields Fields.
		 * @param WP_Term|null $term   Brand, null for a new one.
		 */
		$fields = (array) apply_filters( 'shopglut_brand_form_fields', $fields, $term );

		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( $fields as $key => $field ) {
			echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label></th><td>' . $field[1] . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inputs are escaped where made.
		}
		echo '</tbody></table><p><button class="button button-primary">' . esc_html__( 'Save brand', 'shopglut' ) . '</button></p></form>';
		ShopGlut_Screen::close();
	}

	public function handle_save() {
		$id = isset( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
		check_admin_referer( 'sg_brand_save_' . $id );
		$tax = $this->module->tax();
		if ( ! current_user_can( 'manage_product_terms' ) || ( $id && ! term_exists( $id, $tax ) ) ) {
			wp_die( esc_html__( 'You cannot manage brands.', 'shopglut' ) );
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$args = array(
			'slug'        => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
			'description' => isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : '',
			'parent'      => isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0,
		);
		// The term functions expect slashed text.
		$done = $id ? wp_update_term( $id, $tax, wp_slash( array( 'name' => $name ) + $args ) ) : wp_insert_term( wp_slash( $name ), $tax, wp_slash( $args ) );
		if ( is_wp_error( $done ) ) {
			wp_safe_redirect( self::url( array( 'brand' => $id ? $id : 'new', 'sg_error' => rawurlencode( $done->get_error_message() ) ) ) );
			exit;
		}
		$id = (int) $done['term_id'];
		update_term_meta( $id, 'thumbnail_id', isset( $_POST['sg_brand_logo'] ) ? absint( $_POST['sg_brand_logo'] ) : 0 );
		$this->save( $id );
		do_action( 'shopglut_brand_saved', $id );
		ShopGlut_Brands_Extras::clear_cache();
		wp_safe_redirect( self::url( array( 'brand' => $id, 'sg_saved' => 1 ) ) );
		exit;
	}

	public function handle_delete() {
		$id = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
		check_admin_referer( 'sg_brand_delete_' . $id );
		if ( ! current_user_can( 'delete_product_terms' ) || ! term_exists( $id, ShopGlut_Module_Brands::TAX ) ) {
			wp_die( esc_html__( 'You cannot manage brands.', 'shopglut' ) );
		}
		wp_delete_term( $id, ShopGlut_Module_Brands::TAX );
		wp_safe_redirect( self::url() );
		exit;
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
		$links = (array) apply_filters( 'shopglut_brands_settings_links', array( self::url() => __( 'Add and edit brands', 'shopglut' ) ) );
		/* translators: %d: number of brands. */
		echo '<p>' . esc_html( sprintf( _n( 'Your store has %d brand.', 'Your store has %d brands.', $count, 'shopglut' ), $count ) ) . ' ' . esc_html__( 'Import, export and sample brands are under the list of brands.', 'shopglut' ) . '</p><p>';
		$first = true;
		foreach ( $links as $url => $label ) {
			echo '<a class="agf-btn ' . ( $first ? 'agf-btn-primary' : 'agf-btn-ghost' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a> ';
			$first = false;
		}
		echo '</p>';
	}

	/** The pickers of the brand form. */
	public function enqueue() {
		if ( ShopGlut_Admin::is_tab( 'brands', 'list' ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_style( 'woocommerce_admin_styles' );
		}
	}

	public function handle_feature() {
		$term = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
		check_admin_referer( 'sg_brand_feature_' . $term );
		if ( ! current_user_can( 'manage_product_terms' ) || ! term_exists( $term, $this->module->tax() ) ) {
			wp_die( esc_html__( 'You cannot manage brands.', 'shopglut' ) );
		}
		update_term_meta( $term, 'sg_brand_featured', get_term_meta( $term, 'sg_brand_featured', true ) ? '' : '1' );
		ShopGlut_Brands_Extras::clear_cache();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : self::url() );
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

	/** A picture from the Media Library, kept as its ID. */
	private function media_input( $id, $value, $button ) {
		return '<input type="number" min="0" name="' . esc_attr( $id ) . '" id="' . esc_attr( $id ) . '" value="' . ( $value ? (int) $value : '' ) . '" placeholder="' . esc_attr__( 'Media ID', 'shopglut' ) . '"> <button type="button" class="button" onclick="var i=document.getElementById(\'' . esc_attr( $id ) . '\'),f=wp.media({library:{type:\'image\'}});f.on(\'select\',function(){i.value=f.state().get(\'selection\').first().id});f.open()">' . esc_html( $button ) . '</button>';
	}

	/** Banner and website inputs. */
	private function inputs( $banner, $url, $tip = '', $featured = '' ) {
		$out = array(
			'sg_brand_url'    => '<input type="url" name="sg_brand_url" id="sg_brand_url" value="' . esc_attr( $url ) . '" placeholder="https://">',
			'sg_brand_banner' => $this->media_input( 'sg_brand_banner', $banner, __( 'Choose banner', 'shopglut' ) ),
			'sg_brand_tooltip'  => '<input type="text" name="sg_brand_tooltip" id="sg_brand_tooltip" value="' . esc_attr( $tip ) . '">',
			'sg_brand_featured' => '<input type="checkbox" name="sg_brand_featured" id="sg_brand_featured" value="1" ' . checked( (bool) $featured, true, false ) . '>',
		);
		$out['sg_brand_url'] .= wp_nonce_field( 'sg_brand_fields', 'sg_brand_nonce', true, false );
		return $out;
	}

	private function labels() {
		return array( 'sg_brand_banner_link' => __( 'Banner link', 'shopglut' ), 'sg_brand_cats' => __( 'Product categories of this brand', 'shopglut' ), 'sg_brand_products' => __( 'Products to show on the brand page', 'shopglut' ), 'sg_brand_url' => __( 'Brand website', 'shopglut' ), 'sg_brand_banner' => __( 'Brand page banner', 'shopglut' ), 'sg_brand_tooltip' => __( 'Tooltip text', 'shopglut' ), 'sg_brand_featured' => __( 'Featured brand', 'shopglut' ) );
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

	/** Brands of other plugins that can be copied here. */
	private function import_offers() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$ultimate = $this->ultimate_logos();
		if ( $ultimate ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_import&from=ultimate' ), 'sg_brand_import' );
			/* translators: %d: number of logos. */
			echo '<p class="sg-ui-note is-info">' . esc_html( sprintf( __( '%d brand logos from Ultimate WooCommerce Brands are not set here yet.', 'shopglut' ), count( $ultimate ) ) ) . ' <a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Copy them here', 'shopglut' ) . '</a></p>';
		}
		foreach ( $this->found() as $taxonomy => $count ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sg_brand_import&from=' . $taxonomy ), 'sg_brand_import' );
			/* translators: 1: number of brands, 2: plugin name. */
			echo '<p class="sg-ui-note is-info">' . esc_html( sprintf( __( '%1$d brands from %2$s are in your database.', 'shopglut' ), $count, self::SOURCES[ $taxonomy ] ) ) . ' <a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Copy them here', 'shopglut' ) . '</a> ' . esc_html__( 'Nothing is removed from the old brands.', 'shopglut' ) . '</p>';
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
		wp_safe_redirect( self::url( array( 'sg_imported' => $count ) ) );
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
