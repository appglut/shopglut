<?php
/**
 * The Values tab: what was filled in, by kind. Categories and brands (and with Pro customers) are edited
 * here; product, page and order values are only listed.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Field_Values_Screen class.
 */
class ShopGlut_Field_Values_Screen {

	const PER = 30;

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 100 );
		add_action( 'admin_post_sgcf_values', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ), 20 );
	}

	public function menu() {
		ShopGlut_Admin::add_tab( 'custom-fields', __( 'Values', 'shopglut' ), 'edit_products', 'values', array( $this, 'screen' ) );
	}

	public function assets() {
		if ( ShopGlut_Admin::is_tab( 'custom-fields', 'values' ) ) {
			ShopGlut_Field_Forms::enqueue();
		}
	}

	/**
	 * What can be looked at. Each: label, kind, type, edit (bool), items (callable: page, search; gives
	 * rows of ID and name, and the total), can (callable: may this person change that item).
	 *
	 * @return array[]
	 */
	public static function sources() {
		$out = array();
		foreach ( ShopGlut_Field_Groups::all() as $group ) {
			if ( 'term' === $group['on'] ) {
				foreach ( $group['on_types'] as $taxonomy ) {
					$tax = get_taxonomy( $taxonomy );
					if ( $tax ) {
						$out[ 'term-' . $taxonomy ] = array(
							'label' => $tax->labels->name,
							'kind'  => 'term',
							'type'  => $taxonomy,
							'edit'  => true,
							'items' => static function ( $paged, $search ) use ( $taxonomy ) {
								$ask   = array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'search' => $search );
								$terms = get_terms( $ask + array( 'number' => self::PER, 'offset' => self::PER * ( $paged - 1 ) ) );
								$rows  = array();
								foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
									$rows[ $term->term_id ] = $term->name;
								}
								return array( $rows, (int) wp_count_terms( $ask ) );
							},
							'can'   => static function ( $id ) use ( $taxonomy ) {
								$term = get_term( $id, $taxonomy );
								return $term && ! is_wp_error( $term ) && current_user_can( 'edit_term', $id );
							},
						);
					}
				}
			} elseif ( in_array( $group['on'], array( 'product', 'post' ), true ) && array_filter( array_column( $group['fields'], 'column' ) ) ) {
				foreach ( 'product' === $group['on'] ? array( 'product' ) : $group['on_types'] as $type ) {
					$object = get_post_type_object( $type );
					if ( $object ) {
						$out[ 'type-' . $type ] = array(
							'label' => $object->labels->name,
							'kind'  => $group['on'],
							'type'  => $type,
							'edit'  => false,
							'items' => static function ( $paged, $search ) use ( $type ) {
								$query = new WP_Query( array( 'post_type' => $type, 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 's' => $search, 'paged' => $paged, 'posts_per_page' => self::PER, 'orderby' => 'title', 'order' => 'ASC' ) );
								$rows  = array();
								foreach ( $query->posts as $post ) {
									$rows[ $post->ID ] = get_the_title( $post );
								}
								return array( $rows, (int) $query->found_posts );
							},
						);
					}
				}
			}
		}
		/** ShopGlut Pro adds customers and orders. */
		return (array) apply_filters( 'shopglut_field_value_sources', $out );
	}

	public function screen() {
		$sources = self::sources();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only chooses what is shown.
		$key    = isset( $_GET['of'] ) ? sanitize_key( wp_unslash( $_GET['of'] ) ) : '';
		$key    = isset( $sources[ $key ] ) ? $key : (string) key( $sources );
		$item   = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0;
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$search = isset( $_GET['sg_s'] ) ? sanitize_text_field( wp_unslash( $_GET['sg_s'] ) ) : '';
		$saved  = isset( $_GET['saved'] );
		// phpcs:enable
		ShopGlut_Screen::open( __( 'Values', 'shopglut' ), __( 'What is filled in for each item.', 'shopglut' ) );
		if ( $saved ) {
			ShopGlut_Screen::note( __( 'Saved.', 'shopglut' ) );
		}
		if ( ! $sources ) {
			ShopGlut_Screen::card();
			echo '<p class="sg-ui-nothing">' . esc_html__( 'Nothing to list yet. Make a field group for categories, or tick "Show in the Values list" on a product field.', 'shopglut' ) . '</p>';
			ShopGlut_Screen::close();
			return;
		}
		$source = $sources[ $key ];
		if ( $item && $source['edit'] && call_user_func( $source['can'], $item ) ) {
			$this->one( $key, $source, $item );
			ShopGlut_Screen::close();
			return;
		}

		ShopGlut_Screen::card();
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="shopglut-custom-fields"><input type="hidden" name="tab" value="values"><div class="sg-ui-row"><label class="sg-ui-field"><span>' . esc_html__( 'Show', 'shopglut' ) . '</span><select name="of">';
		foreach ( $sources as $id => $one ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $key, $id, false ) . '>' . esc_html( $one['label'] ) . '</option>';
		}
		echo '</select></label> <label class="sg-ui-field"><span>' . esc_html__( 'Search', 'shopglut' ) . '</span><input type="search" name="sg_s" value="' . esc_attr( $search ) . '"></label> <button class="button">' . esc_html__( 'Show', 'shopglut' ) . '</button></div></form>';

		$fields = ShopGlut_Field_Forms::column_fields( $source['kind'], $source['type'] );
		list( $items, $total ) = call_user_func( $source['items'], $paged, $search );
		$head = array( __( 'Name', 'shopglut' ) );
		foreach ( $fields as $field ) {
			$head[] = $field['label'];
		}
		$rows = array();
		foreach ( $items as $id => $name ) {
			$cells = array( $source['edit'] ? '<a href="' . esc_url( ShopGlut_Admin::tab_url( 'custom-fields', 'values', array( 'of' => $key, 'item' => $id ) ) ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name ) );
			foreach ( $fields as $field ) {
				$cells[] = ShopGlut_Field_Forms::cell( $field, ShopGlut_Fields::value( $field, $source['kind'], $id ) );
			}
			$rows[] = $cells;
		}
		ShopGlut_Screen::table( $head, $rows, __( 'Nothing found.', 'shopglut' ) );
		if ( $total > self::PER ) {
			echo '<p class="sg-ui-pages">' . wp_kses_post( (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => (int) ceil( $total / self::PER ) ) ) ) . '</p>';
		}
		ShopGlut_Screen::close();
	}

	/** The inputs of one item. */
	private function one( $key, $source, $id ) {
		$groups = ShopGlut_Field_Forms::possible( $source['kind'], $id, $source['type'] );
		ShopGlut_Screen::card( $source['label'] );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sgcf_values"><input type="hidden" name="of" value="' . esc_attr( $key ) . '"><input type="hidden" name="item" value="' . (int) $id . '">';
		wp_nonce_field( 'sgcf_values_' . $id );
		foreach ( $groups as $group ) {
			echo '<h3>' . esc_html( $group['name'] ) . '</h3>';
			ShopGlut_Field_Forms::render( $group, $source['kind'], $id );
		}
		if ( ! $groups ) {
			echo '<p class="sg-ui-nothing">' . esc_html__( 'No field group shows for this item.', 'shopglut' ) . '</p>';
		}
		echo '<p><button class="button button-primary">' . esc_html__( 'Save', 'shopglut' ) . '</button> ' . ShopGlut_Screen::button( ShopGlut_Admin::tab_url( 'custom-fields', 'values', array( 'of' => $key ) ), __( 'Back to the list', 'shopglut' ) ) . '</p></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- button() escapes.
	}

	public function save() {
		$id = isset( $_POST['item'] ) ? absint( $_POST['item'] ) : 0;
		check_admin_referer( 'sgcf_values_' . $id );
		$sources = self::sources();
		$key     = isset( $_POST['of'] ) ? sanitize_key( wp_unslash( $_POST['of'] ) ) : '';
		$source  = $sources[ $key ] ?? null;
		if ( ! $source || ! $source['edit'] || ! call_user_func( $source['can'], $id ) ) {
			wp_die( esc_html__( 'You cannot change these values.', 'shopglut' ) );
		}
		$posted = ShopGlut_Field_Forms::posted();
		if ( $posted ) {
			ShopGlut_Field_Forms::remember( ShopGlut_Field_Forms::save( $posted, $source['kind'], $id, $source['type'] ) );
		}
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'custom-fields', 'values', array( 'of' => $key, 'item' => $id, 'saved' => 1 ) ) );
		exit;
	}
}
