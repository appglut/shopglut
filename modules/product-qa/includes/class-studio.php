<?php
/**
 * Product Q&A "FAQ studio": quick setup, shortcode builder with preview, help center builder and shortcode,
 * AI writing from a page or topic, test email, backup import with preview and undo, and ready page patterns.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Qa_Studio class.
 */
class ShopGlut_Product_Qa_Studio {

	const PAGE = 'sg-qa-studio';

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_shortcode( 'shopglut_help_center', array( $this, 'help_center' ) );
		add_action( 'init', array( $this, 'patterns' ), 20 );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( $this, 'menu' ), 62 );
		add_action( 'admin_post_sg_qa_studio', array( $this, 'handle' ) );
		add_filter( 'manage_edit-' . ShopGlut_Module_Product_Qa::FAQ . '_sortable_columns', array( $this, 'sortable' ) );
		add_filter( 'posts_clauses', array( $this, 'sort_clauses' ), 10, 2 );
	}

	/* ---------- Choices ---------- */

	public static function types() {
		return array(
			'faqs'        => __( 'FAQ list', 'shopglut' ),
			'help_center' => __( 'Help center', 'shopglut' ),
			'product_qa'  => __( 'Questions and FAQs of a product', 'shopglut' ),
			'qa_form'     => __( 'Question form of a product', 'shopglut' ),
			'qa_all'      => __( 'Answered questions from the shop', 'shopglut' ),
		);
	}

	public static function layouts() {
		$layouts = array( 'plain' => __( 'Lines', 'shopglut' ), 'boxed' => __( 'Boxed', 'shopglut' ), 'cards' => __( 'Cards', 'shopglut' ), 'minimal' => __( 'Minimal', 'shopglut' ), 'soft' => __( 'Soft', 'shopglut' ) );
		return apply_filters( 'shopglut_qa_layouts', $layouts );
	}

	public static function icons() {
		require_once __DIR__ . '/class-view.php';
		return apply_filters( 'shopglut_qa_icons', ShopGlut_Product_Qa_View::icons() );
	}

	/** Shortcode attributes each type understands. */
	private static function attributes( $type ) {
		$look = array( 'layout', 'icon', 'icon_side', 'q_color', 'a_color', 'accent_color', 'width' );
		$map  = array(
			'faqs'        => array_merge( array( 'category', 'ids', 'product', 'search', 'filter', 'limit', 'per_page', 'orderby', 'open' ), $look ),
			'help_center' => array_merge( array( 'categories', 'columns', 'search', 'contact' ), $look ),
			'product_qa'  => array_merge( array( 'id' ), $look ),
			'qa_form'     => array( 'id' ),
			'qa_all'      => array( 'products', 'limit' ),
		);
		return $map[ $type ];
	}

	/**
	 * A shortcode from chosen values.
	 *
	 * @param array $raw type plus attribute values.
	 * @return string
	 */
	public static function build( $raw ) {
		$type = isset( self::types()[ $raw['type'] ?? '' ] ) ? $raw['type'] : 'faqs';
		$tag  = array( 'faqs' => 'shopglut_faqs', 'help_center' => 'shopglut_help_center', 'product_qa' => 'shopglut_product_qa', 'qa_form' => 'shopglut_qa_form', 'qa_all' => 'shopglut_qa_all' )[ $type ];
		$out  = '[' . $tag;
		foreach ( self::attributes( $type ) as $key ) {
			$value = sanitize_text_field( (string) ( $raw[ $key ] ?? '' ) );
			// Brackets and quotes would break out of the shortcode.
			$value = str_replace( array( '"', '[', ']' ), '', $value );
			if ( '' !== $value && '0' !== $value ) {
				$out .= ' ' . $key . '="' . $value . '"';
			}
		}
		return $out . ']';
	}

	/* ---------- Help center ---------- */

	/** [shopglut_help_center categories="a,b" columns="list|sidebar|columns" search="yes" contact="URL"] */
	public function help_center( $atts ) {
		$atts  = shortcode_atts( array( 'categories' => '', 'columns' => 'list', 'search' => 'yes', 'contact' => '', 'layout' => '', 'icon' => '', 'icon_side' => '', 'q_color' => '', 'a_color' => '', 'accent_color' => '', 'width' => '' ), $atts );
		$kind  = in_array( $atts['columns'], array( 'list', 'sidebar', 'columns' ), true ) ? $atts['columns'] : 'list';
		$query = array( 'taxonomy' => 'sg_faq_cat', 'hide_empty' => true );
		if ( $atts['categories'] ) {
			$query['slug']    = array_map( 'sanitize_title', explode( ',', $atts['categories'] ) );
			$query['orderby'] = 'slug__in';
		}
		$terms  = taxonomy_exists( 'sg_faq_cat' ) ? get_terms( $query ) : array();
		$view   = $this->module->view();
		$groups = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$groups[] = array( $term->term_id, $term->name, $this->items( array( array( 'taxonomy' => 'sg_faq_cat', 'terms' => $term->term_id ) ) ) );
		}
		if ( ! $groups && ! $atts['categories'] ) {
			$groups[] = array( 0, __( 'Questions', 'shopglut' ), $this->items() );
		}
		$groups = array_filter( $groups, static function ( $group ) {
			return (bool) $group[2];
		} );
		if ( ! $groups ) {
			return '';
		}
		$this->module->enqueue();
		ob_start();
		echo '<div ' . $view->wrapper_attributes( $atts ) . ' data-per="0">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( 'yes' === $atts['search'] ) {
			$view->search_box();
		}
		echo '<div class="sg-qa-help-' . esc_attr( $kind ) . '">';
		if ( 'sidebar' === $kind ) {
			echo '<nav aria-label="' . esc_attr__( 'Topics', 'shopglut' ) . '">';
			foreach ( $groups as $group ) {
				echo '<a href="#sg-help-' . (int) $group[0] . '">' . esc_html( $group[1] ) . '</a>';
			}
			echo '</nav><div>';
		}
		$entries = array();
		foreach ( $groups as $group ) {
			echo '<section class="sg-qa-section" id="sg-help-' . (int) $group[0] . '"><h3>' . esc_html( $group[1] ) . '</h3>';
			$view->faq_list( $group[2] );
			echo '</section>';
			foreach ( $group[2] as $item ) {
				$entries[] = array( '@type' => 'Question', 'name' => $item['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $item['a'] ) ) );
			}
		}
		echo 'sidebar' === $kind ? '</div></div>' : '</div>';
		$contact = esc_url( $atts['contact'] );
		if ( $contact ) {
			echo '<p class="sg-qa-contact">' . esc_html__( 'Did not find your answer?', 'shopglut' ) . ' <a class="button" href="' . $contact . '">' . esc_html__( 'Contact us', 'shopglut' ) . '</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
		$view->schema( $entries );
		return ob_get_clean();
	}

	/** Published library FAQs as list items. */
	private function items( $tax_query = array() ) {
		$posts = get_posts( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'tax_query' => $tax_query, 'suppress_filters' => false ) ); // phpcs:ignore WordPress.DB.SlowDBQuery, WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- Translation plugins filter by language.
		return array_map( array( $this->module->view(), 'item' ), $posts );
	}

	/* ---------- Page patterns ---------- */

	/** Name => title and block content of the ready FAQ page sections. */
	public static function pattern_list() {
		require_once __DIR__ . '/class-tools.php';
		$h     = static function ( $text, $center = false ) {
			return '<!-- wp:heading' . ( $center ? ' {"textAlign":"center"}' : '' ) . ' --><h2 class="wp-block-heading' . ( $center ? ' has-text-align-center' : '' ) . '">' . esc_html( $text ) . '</h2><!-- /wp:heading -->';
		};
		$p     = static function ( $text, $center = false ) {
			return '<!-- wp:paragraph' . ( $center ? ' {"align":"center"}' : '' ) . ' --><p' . ( $center ? ' class="has-text-align-center"' : '' ) . '>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
		};
		$s     = static function ( $code ) {
			return '<!-- wp:shortcode -->' . $code . '<!-- /wp:shortcode -->';
		};
		$group = static function ( $inner, $style = '' ) {
			$attr = $style ? ' {"style":{"spacing":{"padding":{"top":"32px","bottom":"32px","left":"24px","right":"24px"}},"color":{"background":"' . $style . '"}}}' : '';
			$css  = $style ? ' style="background-color:' . $style . ';padding-top:32px;padding-right:24px;padding-bottom:32px;padding-left:24px"' : '';
			return '<!-- wp:group' . $attr . ' --><div class="wp-block-group' . ( $style ? ' has-background' : '' ) . '"' . $css . '>' . $inner . '</div><!-- /wp:group -->';
		};
		$cols  = static function ( $left, $right ) {
			return '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column {"width":"33.33%"} --><div class="wp-block-column" style="flex-basis:33.33%">' . $left . '</div><!-- /wp:column --><!-- wp:column {"width":"66.66%"} --><div class="wp-block-column" style="flex-basis:66.66%">' . $right . '</div><!-- /wp:column --></div><!-- /wp:columns -->';
		};
		$title = __( 'Frequently asked questions', 'shopglut' );
		$help  = __( 'How can we help?', 'shopglut' );
		$ask   = __( 'Still have a question? Contact us and we will answer.', 'shopglut' );
		$out   = array(
			'simple'     => array( __( 'FAQ: simple list', 'shopglut' ), $h( $title ) . $s( '[shopglut_faqs]' ) ),
			'boxed'      => array( __( 'FAQ: boxed with search', 'shopglut' ), $h( $title ) . $s( '[shopglut_faqs layout="boxed" search="yes" icon="chevron"]' ) ),
			'cards'      => array( __( 'FAQ: cards with category buttons', 'shopglut' ), $h( $title, true ) . $s( '[shopglut_faqs layout="cards" filter="yes" icon="chevron-circle"]' ) ),
			'minimal'    => array( __( 'FAQ: minimal', 'shopglut' ), $h( $title ) . $s( '[shopglut_faqs layout="minimal" icon="caret" icon_side="start"]' ) ),
			'soft'       => array( __( 'FAQ: soft, first one open', 'shopglut' ), $h( $title ) . $s( '[shopglut_faqs layout="soft" open="first" icon="solid"]' ) ),
			'split'      => array( __( 'FAQ: heading beside the list', 'shopglut' ), $cols( $h( $title ) . $p( $ask ), $s( '[shopglut_faqs icon="plus-close"]' ) ) ),
			'contact'    => array( __( 'FAQ: with a contact note', 'shopglut' ), $h( $title ) . $s( '[shopglut_faqs layout="boxed"]' ) . $group( $p( $ask, true ), '#f3f4f6' ) ),
			'help-side'  => array( __( 'Help center: topics at the side', 'shopglut' ), $h( $help ) . $s( '[shopglut_help_center columns="sidebar"]' ) ),
			'help-cols'  => array( __( 'Help center: topic columns', 'shopglut' ), $h( $help, true ) . $s( '[shopglut_help_center columns="columns" layout="cards"]' ) ),
			'help-list'  => array( __( 'Help center: one long page', 'shopglut' ), $h( $help ) . $s( '[shopglut_help_center layout="boxed"]' ) ),
			'top'        => array( __( 'FAQ: most opened', 'shopglut' ), $h( __( 'Popular questions', 'shopglut' ) ) . $s( '[shopglut_faqs orderby="views" limit="6" layout="cards"]' ) ),
			'newest'     => array( __( 'FAQ: newest', 'shopglut' ), $h( __( 'New answers', 'shopglut' ) ) . $s( '[shopglut_faqs orderby="newest" limit="6"]' ) ),
			'customers'  => array( __( 'Answered customer questions', 'shopglut' ), $h( __( 'What customers ask', 'shopglut' ) ) . $s( '[shopglut_qa_all limit="20"]' ) ),
			'banner'     => array( __( 'FAQ: tinted banner', 'shopglut' ), $group( $h( $help, true ) . $p( __( 'Search the answers below.', 'shopglut' ), true ), '#eef4ff' ) . $s( '[shopglut_faqs search="yes" per_page="8" layout="soft" accent_color="#1d4ed8"]' ) ),
		);
		$icons = array( 'shipping' => 'arrow-circle', 'returns' => 'chevron-solid', 'warranty' => 'square', 'sizing' => 'plus-close-circle', 'care' => 'circle', 'orders' => 'chevron-bold', 'digital' => 'switch' );
		foreach ( ShopGlut_Product_Qa_Tools::starters() as $key => $set ) {
			if ( isset( $icons[ $key ] ) ) {
				/* translators: %s: topic. */
				$out[ $key ] = array( sprintf( __( 'FAQ: %s', 'shopglut' ), $set[0] ), $h( $set[0] ) . $s( '[shopglut_faqs category="' . sanitize_title( $set[0] ) . '" layout="boxed" icon="' . $icons[ $key ] . '"]' ) );
			}
		}
		return $out;
	}

	public function patterns() {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		register_block_pattern_category( 'shopglut-faq', array( 'label' => __( 'ShopGlut FAQs', 'shopglut' ) ) );
		foreach ( self::pattern_list() as $name => $pattern ) {
			register_block_pattern( 'shopglut/faq-' . $name, array( 'title' => $pattern[0], 'categories' => array( 'shopglut-faq' ), 'content' => $pattern[1] ) );
		}
	}

	/* ---------- Sorting the FAQ list ---------- */

	public function sortable( $columns ) {
		return $columns + array( 'sg_views' => 'sg_views', 'sg_helpful' => 'sg_yes' );
	}

	/** Sort by a counter; FAQs without one count as zero. */
	public function sort_clauses( $clauses, $query ) {
		$by = $query->get( 'orderby' );
		$by = is_string( $by ) ? $by : '';
		if ( ! $query->is_main_query() || ShopGlut_Module_Product_Qa::FAQ !== $query->get( 'post_type' ) || ! in_array( $by, array( 'sg_views', 'sg_yes' ), true ) ) {
			return $clauses;
		}
		global $wpdb;
		$order              = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} sgsort ON sgsort.post_id = {$wpdb->posts}.ID AND sgsort.meta_key = %s", '_' . $by );
		$clauses['orderby'] = "COALESCE(sgsort.meta_value + 0, 0) $order, {$wpdb->posts}.post_title ASC";
		return $clauses;
	}

	/* ---------- Setup, writing, mail, import ---------- */

	/** Save the quick setup. */
	public function setup( $raw ) {
		$option   = ShopGlut_Panels::module_option( 'product-qa' );
		$settings = (array) get_option( $option, array() );
		$choices  = array(
			'position'   => array( 'tab', 'after_cart', 'after_meta', 'after_summary', 'after_product', 'none' ),
			'layout'     => array_keys( self::layouts() ),
			'icon'       => array_keys( self::icons() ),
			'ask_who'    => array( 'everyone', 'registered', 'nobody' ),
		);
		foreach ( $choices as $key => $allowed ) {
			if ( in_array( $raw[ $key ] ?? '', $allowed, true ) ) {
				$settings[ $key ] = $raw[ $key ];
			}
		}
		$settings['moderate']     = empty( $raw['moderate'] ) ? '0' : '1';
		$settings['accent_color'] = (string) sanitize_hex_color( $raw['accent_color'] ?? '' );
		update_option( $option, $settings );
		require_once __DIR__ . '/class-tools.php';
		$added = 0;
		foreach ( (array) ( $raw['sets'] ?? array() ) as $set ) {
			$added += count( ShopGlut_Product_Qa_Tools::add_starter( sanitize_key( $set ) ) );
		}
		if ( ! empty( $raw['help_page'] ) ) {
			ShopGlut_Product_Qa_Tools::help_page();
		}
		update_option( 'sg_qa_wizard_done', 1, false );
		return $added;
	}

	/**
	 * Draft FAQs written by AI from a page or a typed topic.
	 *
	 * @return int|WP_Error Drafts made.
	 */
	public static function write( $source, $count, $language, $focus, $category ) {
		require_once __DIR__ . '/class-tools.php';
		$count  = max( 1, min( 10, (int) $count ) );
		$source = trim( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $source ) ), 1500, '' ) );
		if ( '' === $source ) {
			return new WP_Error( 'sg_ai', __( 'Pick a page or type a topic first.', 'shopglut' ) );
		}
		$system = 'Write ' . $count . ' frequently asked questions with short answers for an online shop, based on the text or topic given. Never invent prices, policies or specifications; put what is unknown in [brackets] for the shop owner to fill in. ';
		$system .= $language ? 'Write in ' . $language . '. ' : 'Write in the language of the text. ';
		$system .= $focus ? 'Focus on: ' . $focus . '. ' : '';
		$text    = ShopGlut_Product_Qa_Tools::ai( $system . 'Reply with only a JSON array of objects with keys "q" and "a".', $source );
		if ( is_wp_error( $text ) ) {
			return $text;
		}
		$rows = preg_match( '/\[.*\]/s', $text, $m ) ? json_decode( $m[0], true ) : null;
		$made = 0;
		foreach ( array_slice( (array) $rows, 0, $count ) as $row ) {
			if ( empty( $row['q'] ) || empty( $row['a'] ) ) {
				continue;
			}
			$id = wp_insert_post( wp_slash( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'draft', 'post_title' => sanitize_text_field( $row['q'] ), 'post_content' => sanitize_textarea_field( $row['a'] ) ) ) );
			if ( $id ) {
				++$made;
				if ( $category ) {
					wp_set_object_terms( $id, $category, 'sg_faq_cat' );
				}
			}
		}
		return $made ? $made : new WP_Error( 'sg_ai', __( 'The AI reply could not be read. Try again.', 'shopglut' ) );
	}

	/**
	 * What a backup file would change.
	 *
	 * @return array|false settings (key => array( now, new )), faqs (titles to add).
	 */
	public static function preview( $data ) {
		if ( empty( $data['shopglut_qa'] ) ) {
			return false;
		}
		$now     = (array) get_option( ShopGlut_Panels::module_option( 'product-qa' ), array() );
		$changes = array();
		foreach ( (array) ( $data['settings'] ?? array() ) as $key => $value ) {
			$new = map_deep( $value, 'wp_kses_post' );
			if ( ( $now[ $key ] ?? null ) != $new ) { // phpcs:ignore Universal.Operators.StrictComparisons -- "1" and 1 are the same setting.
				$changes[ sanitize_key( $key ) ] = array( $now[ $key ] ?? '', $new );
			}
		}
		$have = wp_list_pluck( get_posts( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'any', 'numberposts' => -1 ) ), 'post_title' );
		$add  = array();
		foreach ( (array) ( $data['faqs'] ?? array() ) as $faq ) {
			$title = sanitize_text_field( $faq['title'] ?? '' );
			if ( '' !== $title && ! in_array( $title, $have, true ) ) {
				$add[] = $title;
			}
		}
		return array( 'settings' => $changes, 'faqs' => array_unique( $add ) );
	}

	/** Apply a backup and remember how to take it back. */
	public static function apply( $data ) {
		require_once __DIR__ . '/class-tools.php';
		$option = ShopGlut_Panels::module_option( 'product-qa' );
		$ids    = static function () {
			return get_posts( array( 'post_type' => ShopGlut_Module_Product_Qa::FAQ, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
		};
		$before = $ids();
		$undo   = array( 'settings' => get_option( $option, array() ) );
		$tools  = ( new ReflectionClass( 'ShopGlut_Product_Qa_Tools' ) )->newInstanceWithoutConstructor();
		$added  = $tools->restore( $data );
		if ( false !== $added ) {
			$undo['faqs'] = array_values( array_diff( $ids(), $before ) );
			update_option( 'sg_qa_undo', $undo, false );
		}
		return $added;
	}

	/** Put back the settings from before the last import and trash the FAQs it added. */
	public static function undo() {
		$undo = get_option( 'sg_qa_undo' );
		if ( ! $undo ) {
			return false;
		}
		update_option( ShopGlut_Panels::module_option( 'product-qa' ), $undo['settings'] );
		foreach ( $undo['faqs'] as $id ) {
			if ( ShopGlut_Module_Product_Qa::FAQ === get_post_type( $id ) ) {
				wp_trash_post( $id );
			}
		}
		delete_option( 'sg_qa_undo' );
		return true;
	}

	/* ---------- Admin screen ---------- */

	public function menu() {
		if ( class_exists( 'WooCommerce' ) ) {
			ShopGlut_Admin::add_page( 'product-qa', __( 'FAQ studio', 'shopglut' ), 'manage_woocommerce', self::PAGE, array( $this, 'page' ), 'faq-studio' );
		}
	}

	public function handle() {
		check_admin_referer( 'sg_qa_studio' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'shopglut' ) );
		}
		$post    = wp_unslash( $_POST );
		$do      = sanitize_key( $post['do'] ?? '' );
		$user    = get_current_user_id();
		$message = __( 'Nothing was changed.', 'shopglut' );
		if ( 'setup' === $do ) {
			/* translators: %d: number. */
			$message = sprintf( __( 'Setup saved. %d draft FAQs added.', 'shopglut' ), $this->setup( $post ) );
		} elseif ( 'help' === $do ) {
			$shortcode = self::build( array( 'type' => 'help_center', 'categories' => implode( ',', array_map( 'sanitize_title', (array) ( $post['cats'] ?? array() ) ) ) ) + $post );
			$title     = sanitize_text_field( $post['title'] ?? '' );
			if ( wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $title ? $title : __( 'Help center', 'shopglut' ), 'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->' ) ) ) ) {
				$message = __( 'The draft page was created under Pages.', 'shopglut' );
			}
		} elseif ( 'write' === $do ) {
			$page   = get_post( absint( $post['page_id'] ?? 0 ) );
			$source = $page && current_user_can( 'read_post', $page->ID ) ? $page->post_title . "\n" . $page->post_content : '';
			$source = trim( $source . "\n" . sanitize_textarea_field( $post['topic'] ?? '' ) );
			$made   = self::write( $source, $post['count'] ?? 5, sanitize_text_field( $post['language'] ?? '' ), sanitize_text_field( $post['focus'] ?? '' ), sanitize_text_field( $post['category'] ?? '' ) );
			/* translators: %d: number. */
			$message = is_wp_error( $made ) ? $made->get_error_message() : sprintf( __( '%d draft FAQs written. Check each one before publishing.', 'shopglut' ), $made );
		} elseif ( 'test' === $do ) {
			$to      = sanitize_email( $post['to'] ?? '' );
			$message = $to && $this->module->test_email( $to ) ? __( 'Test email sent.', 'shopglut' ) : __( 'The test email could not be sent.', 'shopglut' );
		} elseif ( 'preview' === $do ) {
			$file = isset( $_FILES['backup']['tmp_name'] ) ? sanitize_text_field( $_FILES['backup']['tmp_name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$data = $file && is_uploaded_file( $file ) && filesize( $file ) < 5 * MB_IN_BYTES ? json_decode( (string) file_get_contents( $file ), true ) : null;
			if ( is_array( $data ) && ! empty( $data['shopglut_qa'] ) ) {
				set_transient( 'sg_qa_import_' . $user, $data, HOUR_IN_SECONDS );
				$message = __( 'Check the changes below, then apply them.', 'shopglut' );
			} else {
				$message = __( 'That is not a Q&A backup file.', 'shopglut' );
			}
		} elseif ( 'apply' === $do ) {
			$added = self::apply( get_transient( 'sg_qa_import_' . $user ) );
			delete_transient( 'sg_qa_import_' . $user );
			/* translators: %d: number. */
			$message = false === $added ? __( 'The file has expired. Choose it again.', 'shopglut' ) : sprintf( __( 'Settings restored and %d FAQs added.', 'shopglut' ), $added );
		} elseif ( 'cancel' === $do ) {
			delete_transient( 'sg_qa_import_' . $user );
		} elseif ( 'undo' === $do && self::undo() ) {
			$message = __( 'The last import was taken back.', 'shopglut' );
		}
		set_transient( 'sg_qa_notice_' . $user, $message, 60 );
		wp_safe_redirect( ShopGlut_Admin::tab_url( 'product-qa', 'faq-studio' ) );
		exit;
	}

	private function form( $do ) {
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="sg_qa_studio"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'sg_qa_studio' );
	}

	private static function select( $name, $options, $value = '', $extra = '' ) {
		echo '<select name="' . esc_attr( $name ) . '"' . ( $extra ? ' data-attr="' . esc_attr( $extra ) . '"' : '' ) . '>';
		foreach ( $options as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '" ' . selected( (string) $key, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public function page() {
		require_once __DIR__ . '/class-tools.php';
		$user = get_current_user_id();
		ShopGlut_Screen::open( __( 'FAQ studio', 'shopglut' ), __( 'Set up product questions, build shortcodes and help pages, and write FAQs.', 'shopglut' ) );
		$notice = get_transient( 'sg_qa_notice_' . $user );
		if ( $notice ) {
			delete_transient( 'sg_qa_notice_' . $user );
			ShopGlut_Screen::note( $notice, 'info' );
		}
		$this->setup_section();
		$this->builder_section();
		$this->help_section();
		$this->write_section();

		ShopGlut_Screen::card( __( 'Send a test of the answer email', 'shopglut' ), '', 'is-half' );
		$this->form( 'test' );
		echo '<div class="sg-ui-row"><input type="email" name="to" aria-label="' . esc_attr__( 'Email address', 'shopglut' ) . '" required value="' . esc_attr( wp_get_current_user()->user_email ) . '"> <button class="button">' . esc_html__( 'Send test', 'shopglut' ) . '</button></div></form>';
		$this->import_section( $user );
		do_action( 'shopglut_qa_studio_page' );
		ShopGlut_Screen::close();
	}

	private function setup_section() {
		$done = get_option( 'sg_qa_wizard_done' );
		$now  = function ( $key, $default ) {
			return $this->module->setting( $key, $default );
		};
		ShopGlut_Screen::card( __( 'Quick setup', 'shopglut' ) );
		echo '<details' . ( $done ? '' : ' open' ) . '><summary>' . esc_html__( 'Place, style, who can ask and starter FAQs', 'shopglut' ) . '</summary>';
		$this->form( 'setup' );
		echo '<table class="form-table"><tr><th>' . esc_html__( 'Where on the product page', 'shopglut' ) . '</th><td>';
		self::select( 'position', array( 'tab' => __( 'Own tab', 'shopglut' ), 'after_cart' => __( 'After add to cart', 'shopglut' ), 'after_meta' => __( 'After meta', 'shopglut' ), 'after_summary' => __( 'Below the summary', 'shopglut' ), 'after_product' => __( 'End of the product', 'shopglut' ), 'none' => __( 'Only the block or shortcode', 'shopglut' ) ), $now( 'position', 'tab' ) );
		echo '</td></tr><tr><th>' . esc_html__( 'Style and icon', 'shopglut' ) . '</th><td>';
		self::select( 'layout', self::layouts(), $now( 'layout', 'plain' ) );
		echo ' ';
		self::select( 'icon', self::icons(), $now( 'icon', 'plus' ) );
		echo ' <input type="color" name="accent_color" value="' . esc_attr( $now( 'accent_color', '' ) ?: '#2271b1' ) . '" aria-label="' . esc_attr__( 'Accent colour', 'shopglut' ) . '"></td></tr><tr><th>' . esc_html__( 'Who can ask', 'shopglut' ) . '</th><td>';
		self::select( 'ask_who', array( 'everyone' => __( 'Anyone', 'shopglut' ), 'registered' => __( 'Signed-in customers', 'shopglut' ), 'nobody' => __( 'Nobody', 'shopglut' ) ), $now( 'ask_who', 'everyone' ) );
		echo ' <label><input type="checkbox" name="moderate" value="1" ' . checked( (bool) $now( 'moderate', 1 ), true, false ) . '> ' . esc_html__( 'Hold new questions until approved', 'shopglut' ) . '</label></td></tr><tr><th>' . esc_html__( 'Add starter FAQs as drafts', 'shopglut' ) . '</th><td><div class="sg-ui-checks">';
		foreach ( ShopGlut_Product_Qa_Tools::starters() as $key => $set ) {
			echo '<label><input type="checkbox" name="sets[]" value="' . esc_attr( $key ) . '"> ' . esc_html( $set[0] ) . '</label>';
		}
		echo '</div><p><label><input type="checkbox" name="help_page" value="1"> ' . esc_html__( 'Create a draft help center page', 'shopglut' ) . '</label></p></td></tr></table><p><button class="button button-primary">' . esc_html__( 'Save setup', 'shopglut' ) . '</button></p></form></details>';
	}

	private function builder_section() {
		$same = array( '' => __( 'As in the settings', 'shopglut' ) );
		$yes  = array( '' => __( 'No', 'shopglut' ), 'yes' => __( 'Yes', 'shopglut' ) );
		ShopGlut_Screen::card( __( 'Shortcode builder', 'shopglut' ), __( 'Choose what to show, preview it and copy the shortcode.', 'shopglut' ) );
		echo '<div id="sg-qa-builder">';
		$rows = array(
			array( __( 'Show', 'shopglut' ), 'type', self::types() ),
			array( __( 'Style', 'shopglut' ), 'layout', $same + self::layouts() ),
			array( __( 'Icon', 'shopglut' ), 'icon', $same + self::icons() ),
			array( __( 'Icon side', 'shopglut' ), 'icon_side', $same + array( 'start' => __( 'Before', 'shopglut' ), 'end' => __( 'After', 'shopglut' ) ) ),
			array( __( 'Order', 'shopglut' ), 'orderby', array( '' => __( 'My order', 'shopglut' ), 'newest' => __( 'Newest', 'shopglut' ), 'views' => __( 'Most opened', 'shopglut' ) ) ),
			array( __( 'Open', 'shopglut' ), 'open', array( '' => __( 'None', 'shopglut' ), 'first' => __( 'First', 'shopglut' ), 'all' => __( 'All', 'shopglut' ) ) ),
			array( __( 'Search box', 'shopglut' ), 'search', $yes ),
			array( __( 'Category buttons', 'shopglut' ), 'filter', $yes ),
			array( __( 'Help center shape', 'shopglut' ), 'columns', array( '' => __( 'One list', 'shopglut' ), 'sidebar' => __( 'Topics at the side', 'shopglut' ), 'columns' => __( 'Topic columns', 'shopglut' ) ) ),
		);
		echo '<div class="sg-ui-row">';
		foreach ( $rows as $row ) {
			echo '<label class="sg-ui-field"><span>' . esc_html( $row[0] ) . '</span>';
			self::select( 'b_' . $row[1], $row[2], '', $row[1] );
			echo '</label>';
		}
		foreach ( array( 'category' => __( 'FAQ category slugs', 'shopglut' ), 'categories' => __( 'Help center category slugs', 'shopglut' ), 'id' => __( 'Product ID', 'shopglut' ), 'limit' => __( 'Limit', 'shopglut' ), 'per_page' => __( 'Per "Show more"', 'shopglut' ), 'width' => __( 'Width in px', 'shopglut' ), 'accent_color' => __( 'Accent (#hex)', 'shopglut' ), 'contact' => __( 'Contact page URL', 'shopglut' ) ) as $attr => $label ) {
			echo '<label class="sg-ui-field"><span>' . esc_html( $label ) . '</span><input type="text" size="14" data-attr="' . esc_attr( $attr ) . '"></label>';
		}
		echo '</div><div class="sg-ui-row"><button type="button" class="button button-primary" id="sg-qa-build">' . esc_html__( 'Preview', 'shopglut' ) . '</button> <input type="text" readonly class="code" id="sg-qa-code" style="flex:1 1 280px" aria-label="' . esc_attr__( 'Shortcode', 'shopglut' ) . '"></div><div id="sg-qa-live" style="border:1px dashed #cbd5e1;border-radius:10px;padding:16px;min-height:56px"></div></div>';
	}

	private function help_section() {
		$terms = taxonomy_exists( 'sg_faq_cat' ) ? get_terms( array( 'taxonomy' => 'sg_faq_cat', 'hide_empty' => false ) ) : array();
		ShopGlut_Screen::card( __( 'Build a help center page', 'shopglut' ), __( 'No topic ticked: all of them.', 'shopglut' ), 'is-half' );
		$this->form( 'help' );
		echo '<label class="sg-ui-field"><span>' . esc_html__( 'Page title', 'shopglut' ) . '</span><input type="text" name="title" class="regular-text" placeholder="' . esc_attr__( 'Help center', 'shopglut' ) . '"></label><div class="sg-ui-checks">';
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			echo '<label><input type="checkbox" name="cats[]" value="' . esc_attr( $term->slug ) . '"> ' . esc_html( $term->name ) . '</label>';
		}
		echo '</div><div class="sg-ui-row">';
		self::select( 'columns', array( 'list' => __( 'One list', 'shopglut' ), 'sidebar' => __( 'Topics at the side', 'shopglut' ), 'columns' => __( 'Topic columns', 'shopglut' ) ) );
		echo ' ';
		self::select( 'layout', self::layouts() );
		echo ' <input type="url" name="contact" placeholder="' . esc_attr__( 'Contact page URL (optional)', 'shopglut' ) . '" class="regular-text"></div><button class="button">' . esc_html__( 'Create draft page', 'shopglut' ) . '</button></form>';
	}

	private function write_section() {
		ShopGlut_Screen::card( __( 'Write FAQs with AI from a page or a topic', 'shopglut' ), __( 'The answers are drafts. Check each one before publishing.', 'shopglut' ), 'is-half' );
		$this->form( 'write' );
		echo '<label class="sg-ui-field"><span>' . esc_html__( 'Page', 'shopglut' ) . '</span>';
		wp_dropdown_pages( array( 'name' => 'page_id', 'show_option_none' => esc_html__( '— none —', 'shopglut' ), 'option_none_value' => 0 ) );
		echo '</label><p><textarea name="topic" rows="3" class="large-text" placeholder="' . esc_attr__( 'Or type a topic or paste text', 'shopglut' ) . '"></textarea></p><div class="sg-ui-row"><input type="text" name="language" placeholder="' . esc_attr__( 'Language (optional)', 'shopglut' ) . '"> <input type="text" name="focus" placeholder="' . esc_attr__( 'Focus, e.g. delivery', 'shopglut' ) . '"> <input type="text" name="category" placeholder="' . esc_attr__( 'FAQ category (optional)', 'shopglut' ) . '"> <select name="count" aria-label="' . esc_attr__( 'How many', 'shopglut' ) . '"><option>3</option><option selected>5</option><option>10</option></select></div><button class="button">' . esc_html__( 'Write drafts', 'shopglut' ) . '</button></form>';
	}

	private function import_section( $user ) {
		ShopGlut_Screen::card( __( 'Import a settings and FAQ backup', 'shopglut' ), __( 'You see the changes before anything is saved.', 'shopglut' ), 'is-half' );
		$data = get_transient( 'sg_qa_import_' . $user );
		$plan = $data ? self::preview( $data ) : false;
		if ( $plan ) {
			$rows = array();
			foreach ( $plan['settings'] as $key => $pair ) {
				$rows[] = array( esc_html( $key ), esc_html( wp_trim_words( is_scalar( $pair[0] ) ? (string) $pair[0] : wp_json_encode( $pair[0] ), 20 ) ), esc_html( wp_trim_words( is_scalar( $pair[1] ) ? (string) $pair[1] : wp_json_encode( $pair[1] ), 20 ) ) );
			}
			ShopGlut_Screen::table( array( __( 'Setting', 'shopglut' ), __( 'Now', 'shopglut' ), __( 'In the file', 'shopglut' ) ), $rows, __( 'No setting would change.', 'shopglut' ) );
			echo '<p style="margin-top:16px">' . esc_html__( 'FAQs to add:', 'shopglut' ) . ' ' . esc_html( $plan['faqs'] ? implode( ' · ', array_slice( $plan['faqs'], 0, 30 ) ) . ' (' . count( $plan['faqs'] ) . ')' : '0' ) . '</p>';
			$this->form( 'apply' );
			echo '<button class="button button-primary">' . esc_html__( 'Apply', 'shopglut' ) . '</button></form>';
			$this->form( 'cancel' );
			echo '<button class="button-link">' . esc_html__( 'Cancel', 'shopglut' ) . '</button></form>';
		} else {
			$this->form( 'preview' );
			echo '<p><input type="file" name="backup" accept=".json,application/json" required aria-label="' . esc_attr__( 'Backup file', 'shopglut' ) . '"></p><button class="button">' . esc_html__( 'Preview', 'shopglut' ) . '</button></form>';
		}
		if ( get_option( 'sg_qa_undo' ) ) {
			$this->form( 'undo' );
			echo '<p><button class="button">' . esc_html__( 'Undo the last import', 'shopglut' ) . '</button></p></form>';
		}
	}
}
