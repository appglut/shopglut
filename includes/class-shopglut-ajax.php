<?php
/**
 * Admin AJAX endpoints of the React app (shopglut_{action}, nonce shopglut_admin).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Ajax class.
 */
class ShopGlut_Ajax {

	/**
	 * Single instance.
	 *
	 * @var ShopGlut_Ajax|null
	 */
	private static $instance = null;

	/**
	 * Action => capability context ('module' = the module named in the request).
	 *
	 * @var array
	 */
	private $actions = array(
		'get_dashboard'    => 'dashboard',
		'get_modules'      => 'modules',
		'get_pro_templates' => 'menu',
		'toggle_module'    => 'modules',
		'get_layouts'      => 'module',
		'apply_design'     => 'module',
		'customize_design' => 'module',
		'reset_template'   => 'module',
		'stop_template'    => 'module',
		'update_layout'    => 'module',
		'delete_layout'    => 'module',
		'duplicate_layout' => 'module',
		'bulk_layouts'     => 'module',
		'export_data'      => 'tools',
		'import_data'      => 'tools',
		'system_status'    => 'tools',
		'reset_data'       => 'tools',
		'get_templates'     => 'templates',
		'activate_theme'    => 'settings',
		'deactivate_theme'  => 'settings',
		'get_setup'         => 'templates',
		'choose_setup'      => 'settings',
		'get_presentation'  => 'presentation',
		'save_presentation' => 'presentation',
	);

	/**
	 * Get singleton instance.
	 *
	 * @return ShopGlut_Ajax
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		foreach ( array_keys( $this->actions ) as $action ) {
			add_action( 'wp_ajax_shopglut_' . $action, array( $this, 'dispatch' ) );
		}
	}

	/**
	 * Check nonce and capability, then run the handler.
	 *
	 * @return void
	 */
	public function dispatch() {
		$action = substr( current_action(), strlen( 'wp_ajax_shopglut_' ) );
		if ( ! check_ajax_referer( 'shopglut_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Reload the page.', 'shopglut' ) ), 403 );
		}

		$context = $this->actions[ $action ];
		if ( 'presentation' === $context ) {
			$context = 'settings';
			if ( 'layout' === $this->param( 'target' ) ) {
				$layout  = ShopGlut_Layouts::get( absint( $this->param( 'id' ) ) );
				$context = $layout ? 'module:' . $layout['module'] : 'settings';
			}
		}
		if ( 'module' === $context ) {
			$module  = $this->request_module();
			$context = 'module:' . $module->id();
		}
		if ( ! current_user_can( ShopGlut_Admin::cap( $context ) ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'shopglut' ) ), 403 );
		}

		try {
			wp_send_json_success( call_user_func( array( $this, $action ) ) );
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 400 );
		}
	}

	/**
	 * Request parameter.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed Unslashed raw value.
	 */
	private function param( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- Nonce checked in dispatch(); callers sanitize.
		return isset( $_REQUEST[ $key ] ) ? wp_unslash( $_REQUEST[ $key ] ) : $default;
	}

	/**
	 * Module named by `module`, or the module of the layout named by `id` / `ids`.
	 *
	 * @return ShopGlut_Module
	 */
	private function request_module() {
		$id = sanitize_key( $this->param( 'module' ) );
		if ( '' === $id ) {
			$layout_id = absint( $this->param( 'id' ) );
			if ( ! $layout_id ) {
				$ids       = array_filter( array_map( 'absint', explode( ',', (string) $this->param( 'ids' ) ) ) );
				$layout_id = $ids ? reset( $ids ) : 0;
			}
			$layout = $layout_id ? ShopGlut_Layouts::get( $layout_id ) : null;
			$id     = $layout ? $layout['module'] : '';
		}
		$module = ShopGlut_Modules::instance()->get( $id );
		if ( ! $module ) {
			wp_send_json_error( array( 'message' => __( 'Unknown module.', 'shopglut' ) ), 400 );
		}
		return $module;
	}

	/**
	 * A layout of the requested module, or an error.
	 *
	 * @param int $id Layout ID.
	 * @return array
	 */
	private function layout_or_fail( $id ) {
		$layout = ShopGlut_Layouts::get( $id );
		if ( ! $layout || $layout['module'] !== $this->request_module()->id() ) {
			wp_send_json_error( array( 'message' => __( 'This layout does not exist.', 'shopglut' ) ), 404 );
		}
		return $layout;
	}

	/**
	 * Layout row for the app.
	 *
	 * @param array           $row       Row.
	 * @param ShopGlut_Module $module    Module.
	 * @param array           $templates Module templates.
	 * @return array
	 */
	private function layout_to_array( $row, $module, $templates ) {
		$tpl = isset( $templates[ $row['template'] ] ) ? $templates[ $row['template'] ] : null;
		return array(
			'id'             => $row['id'],
			'name'           => $row['name'],
			'template'       => $row['template'],
			'template_title' => $tpl ? $tpl['title'] : $row['template'],
			'template_image' => $tpl ? $tpl['image'] : '',
			'locked'         => $tpl ? $tpl['locked'] : false,
			'removed'        => ! $tpl,
			'status'         => $row['status'],
			'priority'       => $row['priority'],
			'updated_at'     => mysql2date( 'c', $row['updated_at'] . ' UTC' ),
			'edit_url'       => ShopGlut_Admin::layout_url( $row ),
			'summary'        => (string) apply_filters( 'shopglut_layout_summary', '', $row, $module ),
			'module_areas'   => (bool) ShopGlut_Presentation::owned_areas( $row['module'] ),
			'modules_custom' => ShopGlut_Presentation::changed_by_layout( $row ),
		);
	}

	/* ── Dashboard & modules ───────────────────────────────────────────── */

	/**
	 * Dashboard data.
	 *
	 * @return array
	 */
	private function get_dashboard() {
		$registry = ShopGlut_Modules::instance();
		$modules  = array_values( array_map( array( $registry, 'to_array' ), $registry->all() ) );

		$enabled = count( array_filter( wp_list_pluck( $modules, 'enabled' ) ) );
		$layouts = array_sum( wp_list_pluck( $modules, 'layout_count' ) );
		$active  = array_sum( wp_list_pluck( $modules, 'active_count' ) );

		$products = wp_count_posts( 'product' );

		return array(
			'stats'   => array(
				'modules_enabled' => $enabled,
				'modules_total'   => count( $modules ),
				'layouts'         => $layouts,
				'layouts_active'  => $active,
				'products'        => $products ? (int) $products->publish : 0,
			),
			'modules' => $modules,
			'library' => current_user_can( ShopGlut_Admin::cap( 'templates' ) ) ? ShopGlut_Library::counts() : null,
			'designs' => ShopGlut_Designs::counts(),
			'wc'      => array(
				'version'  => defined( 'WC_VERSION' ) ? WC_VERSION : '',
				'currency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
			),
		);
	}

	/**
	 * Modules list.
	 *
	 * @return array
	 */
	private function get_modules() {
		$registry = ShopGlut_Modules::instance();
		return array( 'modules' => array_values( array_map( array( $registry, 'to_array' ), $registry->all() ) ) );
	}

	/**
	 * Switch a module on or off.
	 *
	 * @return array
	 */
	private function toggle_module() {
		$registry = ShopGlut_Modules::instance();
		$id       = sanitize_key( $this->param( 'id' ) );
		$module   = $registry->get( $id );
		if ( ! $module ) {
			throw new Exception( esc_html( __( 'Unknown module.', 'shopglut' ) ) );
		}
		if ( ! $registry->set_enabled( $id, (bool) absint( $this->param( 'enabled' ) ) ) ) {
			throw new Exception( esc_html( __( 'This module needs ShopGlut Pro.', 'shopglut' ) ) );
		}
		return array( 'module' => $registry->to_array( $module ) );
	}

	/* ── Layouts ───────────────────────────────────────────────────────── */

	/**
	 * Layouts of a module, with its templates and status counts.
	 *
	 * @return array
	 */
	private function get_layouts() {
		$module    = $this->request_module();
		$templates = $module->get_templates();
		$result    = ShopGlut_Layouts::query(
			$module->id(),
			array(
				'status'   => sanitize_key( $this->param( 'status' ) ),
				'search'   => sanitize_text_field( $this->param( 'search' ) ),
				'orderby'  => sanitize_key( $this->param( 'orderby', 'id' ) ),
				'order'    => sanitize_key( $this->param( 'order', 'desc' ) ),
				'per_page' => absint( $this->param( 'per_page', 20 ) ),
				'page'     => absint( $this->param( 'page', 1 ) ),
			)
		);

		$items = array();
		foreach ( $result['items'] as $row ) {
			$items[] = $this->layout_to_array( $row, $module, $templates );
		}

		return array(
			'items'     => $items,
			'total'     => $result['total'],
			'counts'    => array(
				'all'    => ShopGlut_Layouts::count( $module->id() ),
				'active' => ShopGlut_Layouts::count( $module->id(), 'active' ),
				'draft'  => ShopGlut_Layouts::count( $module->id(), 'draft' ),
			),
			'templates' => array_values( $templates ),
			'cards'     => $this->template_cards( $module, $templates ),
			'module'    => ShopGlut_Modules::instance()->to_array( $module ),
		);
	}

	/**
	 * The Pro templates of one module, and how many each module has, for the ShopGlut Pro page.
	 *
	 * Request: module (empty for the first one with Pro templates).
	 *
	 * @return array groups (id, title, count), module, cards.
	 */
	private function get_pro_templates() {
		$wanted = sanitize_key( $this->param( 'module' ) );
		$groups = array();
		$all    = array();
		foreach ( ShopGlut_Modules::instance()->all() as $id => $module ) {
			$pro = array_filter(
				$module->get_templates(),
				static function ( $tpl ) {
					return ! empty( $tpl['pro'] );
				}
			);
			if ( $pro ) {
				$all[ $id ] = $pro;
				$groups[]   = array(
					'id'    => $id,
					'title' => $module->get_info()['title'],
					'count' => count( $pro ),
				);
			}
		}
		$current = isset( $all[ $wanted ] ) ? $wanted : (string) array_key_first( $all );
		$cards   = array();
		foreach ( $all[ $current ] ?? array() as $tpl ) {
			$cards[] = array(
				'id'          => $tpl['id'],
				'title'       => $tpl['title'],
				'theme'       => (string) ( $tpl['theme'] ?? '' ),
				'description' => $tpl['description'],
				'image'       => $tpl['image'],
				'preview'     => (string) ( $tpl['preview'] ?? '' ),
				'original'    => ShopGlut_Designs::original( $tpl ),
				'pro'         => true,
				'locked'      => $tpl['locked'],
			);
		}
		return array(
			'groups' => $groups,
			'module' => $current,
			'cards'  => $cards,
		);
	}

	/**
	 * The owner's name of a layout ('' while it has the template's).
	 *
	 * @param int    $id    Layout ID.
	 * @param string $title Template title.
	 * @return string
	 */
	private function own_name( $id, $title ) {
		$layout = $id ? ShopGlut_Layouts::get( $id ) : null;
		return $layout && $layout['name'] !== $title ? $layout['name'] : '';
	}

	/**
	 * Every template of a module, for its gallery.
	 *
	 * @param ShopGlut_Module $module    Module.
	 * @param array           $templates Templates.
	 * @return array
	 */
	private function template_cards( $module, $templates ) {
		$cards   = array();
		$builder = in_array( $module->id(), ShopGlut_Designs::builders(), true );
		$used    = $builder ? ShopGlut_Designs::in_use( $module ) : array_fill_keys( array_column( ShopGlut_Layouts::active( $module->id() ), 'template' ), 'all' );
		$mine    = ShopGlut_Designs::layouts_by_template( $module );
		$store   = $module->template_store();
		foreach ( $templates as $id => $tpl ) {
			$cards[] = array_merge(
				$tpl,
				array(
					'is_design' => ShopGlut_Designs::is_design( $id ),
					// What the card's Preview button opens.
					'original'  => ShopGlut_Designs::original( $tpl ),
					'in_use'    => isset( $used[ $id ] ),
					// Used for chosen products, categories or pages only.
					'in_part'   => isset( $used[ $id ] ) && 'some' === $used[ $id ],
					'customized' => $this->template_customized( $module, (string) $id, $mine ),
					// The name the owner gave it in the editor.
					'own_name'  => $this->own_name( $mine[ $id ] ?? 0, $tpl['title'] ),
				),
				$store ? $store->card( (string) $id ) : array()
			);
		}
		return $cards;
	}

	/**
	 * The template asked for, of a module that keeps its templates itself.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return string Template ID.
	 * @throws Exception When the template cannot be used.
	 */
	private function own_template( $module ) {
		$template  = shopglut_sanitize_template( $this->param( 'template' ) );
		$templates = $module->get_templates();
		if ( ! isset( $templates[ $template ] ) ) {
			throw new Exception( esc_html( __( 'Unknown template.', 'shopglut' ) ) );
		}
		if ( $templates[ $template ]['locked'] ) {
			throw new Exception( esc_html( __( 'This template needs ShopGlut Pro.', 'shopglut' ) ) );
		}
		return $template;
	}

	/**
	 * The layout a template card works on: the layout given, the one already made from the template, or a new
	 * draft. Every module has one layout per template: there is no list of layouts, only the templates.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @return array Layout.
	 * @throws Exception When the template cannot be used.
	 */
	private function template_layout( $module ) {
		$id = absint( $this->param( 'id' ) );
		if ( $id ) {
			$layout   = $this->layout_or_fail( $id );
			$template = $layout['template'];
		} else {
			$layout   = null;
			$template = shopglut_sanitize_template( $this->param( 'template' ) );
		}
		$templates = $module->get_templates();
		if ( ! isset( $templates[ $template ] ) ) {
			throw new Exception( esc_html( __( 'Unknown template.', 'shopglut' ) ) );
		}
		if ( $templates[ $template ]['locked'] ) {
			throw new Exception( esc_html( __( 'This template needs ShopGlut Pro.', 'shopglut' ) ) );
		}
		if ( $layout ) {
			return $layout;
		}
		$name = $templates[ $template ]['title'];
		if ( in_array( $module->id(), ShopGlut_Admin::TEMPLATE_PAGES, true ) && class_exists( 'ShopGlut_Swatches_Attributes' ) && ShopGlut_Swatches_Attributes::template_style( $template ) ) {
			// One adjusted copy per ready-made template: Customize opens it again, Reset empties it.
			return ShopGlut_Swatches_Attributes::template_style( $template );
		}
		$mine = ShopGlut_Designs::layouts_by_template( $module );
		if ( isset( $mine[ $template ] ) ) {
			return ShopGlut_Layouts::get( $mine[ $template ] );
		}
		$id = ShopGlut_Layouts::create(
			$module->id(),
			array(
				'name'     => $name,
				'template' => $template,
				'status'   => 'draft',
				'settings' => $this->new_settings( $module, $template ),
			)
		);
		if ( ! $id ) {
			throw new Exception( esc_html( __( 'Could not create the layout.', 'shopglut' ) ) );
		}
		return ShopGlut_Layouts::get( $id );
	}

	/**
	 * Whether a template was changed from how it came. Where it is shown (Display Rules) does not count.
	 *
	 * @param ShopGlut_Module $module   Module.
	 * @param string          $template Template ID.
	 * @param array           $mine     template => layout ID.
	 * @return bool
	 */
	private function template_customized( $module, $template, $mine ) {
		if ( in_array( $module->id(), ShopGlut_Admin::TEMPLATE_PAGES, true ) && class_exists( 'ShopGlut_Swatches_Attributes' ) ) {
			return (bool) ShopGlut_Swatches_Attributes::template_settings( $template );
		}
		$layout = isset( $mine[ $template ] ) ? ShopGlut_Layouts::get( $mine[ $template ] ) : null;
		if ( ! $layout ) {
			return false;
		}
		$now  = $layout['settings'];
		$came = $this->new_settings( $module, $template );
		unset( $now['display'], $came['display'] );
		return self::changes( $now ) != self::changes( $came ); // phpcs:ignore Universal.Operators.StrictComparisons -- Key order does not matter.
	}

	/**
	 * Settings without the ones that say nothing: empty fields, and values every design starts with. Saving
	 * the editor untouched stores those too.
	 *
	 * @param array $settings Layout settings.
	 * @return array
	 */
	private static function changes( $settings ) {
		foreach ( (array) $settings as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = self::changes( $value );
			}
			if ( '' === $value || null === $value || array() === $value
				|| ( 'show' === $key && $value ) || ( 'fonts' === $key && 'design' === $value ) ) {
				unset( $settings[ $key ] );
				continue;
			}
			$settings[ $key ] = $value;
		}
		return (array) $settings;
	}

	/**
	 * Settings a layout of a template starts with.
	 *
	 * @param ShopGlut_Module $module   Module.
	 * @param string          $template Template ID.
	 * @return array
	 */
	private function new_settings( $module, $template ) {
		return (array) apply_filters( 'shopglut_new_layout_settings', array(), $module, $template );
	}

	/**
	 * Put a customized template back to how it came. It stays in use, on the same pages.
	 *
	 * @return array
	 */
	private function reset_template() {
		$this->require_post();
		$module   = $this->request_module();
		if ( $module->template_store() ) {
			$template = $this->own_template( $module );
			$module->template_store()->reset( $template );
			return array( 'reset' => $template );
		}
		$template = shopglut_sanitize_template( $this->param( 'template' ) );
		if ( in_array( $module->id(), ShopGlut_Admin::TEMPLATE_PAGES, true ) && class_exists( 'ShopGlut_Swatches_Attributes' ) ) {
			$layout   = ShopGlut_Swatches_Attributes::template_style( $template );
			$settings = array();
		} else {
			$id = absint( $this->param( 'id' ) );
			if ( ! $id ) {
				$id = ShopGlut_Designs::layouts_by_template( $module )[ $template ] ?? 0;
			}
			$layout   = $id ? $this->layout_or_fail( $id ) : null;
			$settings = $layout ? $this->new_settings( $module, $layout['template'] ) : array();
			if ( isset( $layout['settings']['display'] ) ) {
				$settings['display'] = $layout['settings']['display'];
			}
		}
		if ( $layout ) {
			ShopGlut_Layouts::update( $layout['id'], array( 'settings' => $settings ) );
		}
		return array( 'reset' => $template );
	}

	/**
	 * Open the editor of a design.
	 *
	 * @return array
	 */
	private function customize_design() {
		$this->require_post();
		$module = $this->request_module();
		if ( $module->template_store() ) {
			return array( 'edit_url' => $module->template_store()->edit_url( $this->own_template( $module ) ) );
		}
		$layout = $this->template_layout( $module );
		// A ready-made template of a module with a templates page opens by its name, not by a number.
		if ( in_array( $module->id(), ShopGlut_Admin::TEMPLATE_PAGES, true ) && class_exists( 'ShopGlut_Swatches_Attributes' ) ) {
			$templates = $module->get_templates();
			if ( isset( $templates[ $layout['template'] ] ) ) {
				return array( 'edit_url' => ShopGlut_Swatches_Attributes::template_url( $templates[ $layout['template'] ]['title'] ) );
			}
		}
		return array( 'edit_url' => ShopGlut_Admin::layout_url( $layout ) );
	}

	/**
	 * Use a template on the store. A page design replaces the one in use; other templates are only switched on.
	 *
	 * @return array
	 */
	private function apply_design() {
		$this->require_post();
		$module = $this->request_module();
		if ( $module->template_store() ) {
			return array( 'switched_off' => $module->template_store()->apply( $this->own_template( $module ) ) );
		}
		$layout = $this->template_layout( $module );
		if ( ShopGlut_Designs::is_design( $layout['template'] ) ) {
			return array(
				'switched_off' => ShopGlut_Designs::apply( $module, $layout ),
				'in_part'      => ! ShopGlut_Designs::is_general( $layout ),
			);
		}
		ShopGlut_Layouts::update( $layout['id'], array( 'status' => 'active' ) );
		$off = $this->switch_off_others( $module, $layout );
		return array( 'switched_off' => $off );
	}

	/**
	 * Single design modules show one design at a time: switch off the one this replaces.
	 * Designs for chosen products or categories stay.
	 *
	 * @param ShopGlut_Module $module Module.
	 * @param array           $layout The layout switched on.
	 * @return int Layouts switched off.
	 */
	private function switch_off_others( $module, $layout ) {
		$off = 0;
		if ( empty( $module->get_info()['single_design'] ) || 0 !== ShopGlut_Layouts::specificity( $layout ) ) {
			return $off;
		}
		foreach ( ShopGlut_Layouts::active( $module->id() ) as $other ) {
			if ( (int) $other['id'] !== (int) $layout['id'] && 0 === ShopGlut_Layouts::specificity( $other ) ) {
				ShopGlut_Layouts::update( $other['id'], array( 'status' => 'draft' ) );
				++$off;
			}
		}
		return $off;
	}

	/**
	 * Stop using a template: its active layouts become drafts and keep their settings.
	 *
	 * @return array
	 */
	private function stop_template() {
		$this->require_post();
		$module   = $this->request_module();
		if ( $module->template_store() ) {
			$template = $this->own_template( $module );
			$module->template_store()->stop( $template );
			return array( 'stopped' => $template );
		}
		$template = shopglut_sanitize_template( $this->param( 'template' ) );
		foreach ( ShopGlut_Layouts::active( $module->id() ) as $layout ) {
			if ( $layout['template'] === $template ) {
				ShopGlut_Layouts::update( $layout['id'], array( 'status' => 'draft' ) );
			}
		}
		return array( 'stopped' => $template );
	}

	/**
	 * Rename, activate / deactivate or re-prioritise a layout.
	 *
	 * @return array
	 */
	private function update_layout() {
		$module = $this->request_module();
		$layout = $this->layout_or_fail( absint( $this->param( 'id' ) ) );
		$data   = array();

		if ( '' !== $this->param( 'name' ) ) {
			$data['name'] = sanitize_text_field( $this->param( 'name' ) );
		}
		if ( '' !== $this->param( 'status' ) ) {
			$data['status'] = 'active' === $this->param( 'status' ) ? 'active' : 'draft';
			$templates      = $module->get_templates();
			if ( 'active' === $data['status'] && ! isset( $templates[ $layout['template'] ] ) ) {
				throw new Exception( esc_html( __( 'The template of this layout was removed. Choose a page design instead.', 'shopglut' ) ) );
			}
			if ( 'active' === $data['status'] && $templates[ $layout['template'] ]['locked'] ) {
				throw new Exception( esc_html( __( 'This layout uses a Pro template. Activate ShopGlut Pro to use it.', 'shopglut' ) ) );
			}
		}
		if ( '' !== $this->param( 'priority' ) ) {
			$data['priority'] = (int) $this->param( 'priority' );
		}
		ShopGlut_Layouts::update( $layout['id'], $data );
		if ( isset( $data['status'] ) && 'active' === $data['status'] ) {
			if ( ShopGlut_Designs::is_design( $layout['template'] ) ) {
				ShopGlut_Designs::apply( $module, ShopGlut_Layouts::get( $layout['id'] ) );
			} else {
				$this->switch_off_others( $module, $layout );
			}
		}

		return array( 'layout' => $this->layout_to_array( ShopGlut_Layouts::get( $layout['id'] ), $module, $module->get_templates() ) );
	}

	/**
	 * Delete a layout.
	 *
	 * @return array
	 */
	private function delete_layout() {
		$layout = $this->layout_or_fail( absint( $this->param( 'id' ) ) );
		ShopGlut_Layouts::delete( $layout['id'] );
		return array( 'deleted' => $layout['id'] );
	}

	/**
	 * Copy a layout.
	 *
	 * @return array
	 */
	private function duplicate_layout() {
		$layout = $this->layout_or_fail( absint( $this->param( 'id' ) ) );
		return array( 'id' => ShopGlut_Layouts::duplicate( $layout['id'] ) );
	}

	/**
	 * Bulk activate / deactivate / delete.
	 *
	 * @return array
	 */
	private function bulk_layouts() {
		$module = $this->request_module();
		$action = sanitize_key( $this->param( 'bulk' ) );
		$ids    = array_filter( array_map( 'absint', explode( ',', (string) $this->param( 'ids' ) ) ) );
		$done   = 0;

		foreach ( $ids as $id ) {
			$layout = ShopGlut_Layouts::get( $id );
			if ( ! $layout || $layout['module'] !== $module->id() ) {
				continue;
			}
			if ( 'delete' === $action ) {
				ShopGlut_Layouts::delete( $id );
			} elseif ( in_array( $action, array( 'active', 'draft' ), true ) ) {
				ShopGlut_Layouts::update( $id, array( 'status' => $action ) );
			} else {
				continue;
			}
			++$done;
		}
		return array( 'done' => $done );
	}

	/* ── Modules per theme and page template ───────────────────────────── */

	/**
	 * What the "Modules" panel shows for the store theme or one page template.
	 *
	 * Request: target theme | layout, id (layout), page_type (limit the theme to the areas a page design has).
	 *
	 * @return array
	 */
	private function get_presentation() {
		$is_layout = 'layout' === $this->param( 'target' );
		$page_type = sanitize_key( $this->param( 'page_type' ) );
		$layout    = null;
		if ( $is_layout ) {
			$layout = ShopGlut_Layouts::get( absint( $this->param( 'id' ) ) );
			if ( ! $layout ) {
				throw new Exception( esc_html( __( 'This layout does not exist.', 'shopglut' ) ) );
			}
		}

		$theme   = ShopGlut_Presentation::theme();
		$modules = array();
		$targets = array();
		foreach ( ShopGlut_Presentation::modules() as $id => $def ) {
			$object = ShopGlut_Modules::instance()->get( $id );
			$info   = $object->get_info();
			$wanted = array_keys( $def['areas'] );
			if ( '' !== $page_type ) {
				$wanted = (array) ( $def['page_types'][ $page_type ] ?? array() );
				// Page templates that can set these areas, offered as other places to apply them.
				foreach ( $wanted as $area ) {
					foreach ( (array) ( $def['areas'][ $area ]['owners'] ?? array() ) as $owner ) {
						$targets[ $owner ] = true;
					}
				}
			}
			if ( $layout ) {
				$owned  = ShopGlut_Presentation::owned_areas( $layout['module'] );
				$wanted = array_values( array_intersect( $wanted, (array) ( $owned[ $id ] ?? array() ) ) );
			}

			$areas = array();
			foreach ( $wanted as $area ) {
				$areas[] = $this->presentation_area( $id, $def, $area, $layout, $theme );
			}
			if ( ! $areas ) {
				continue;
			}
			$modules[] = array(
				'id'      => $id,
				'title'   => $info['title'],
				'enabled' => shopglut_module_enabled( $id ),
				'areas'   => $areas,
			);
		}

		$layouts = array();
		foreach ( array_keys( $targets ) as $owner ) {
			$builder = ShopGlut_Modules::instance()->get( $owner );
			if ( ! $builder || ! shopglut_module_enabled( $owner ) || ! current_user_can( ShopGlut_Admin::cap( 'module:' . $owner ) ) ) {
				continue;
			}
			$info = $builder->get_info();
			foreach ( ShopGlut_Layouts::query( $owner, array( 'per_page' => 100 ) )['items'] as $row ) {
				$layouts[] = array(
					'id'     => (int) $row['id'],
					'name'   => $row['name'],
					'module' => $info['title'],
					'status' => $row['status'],
				);
			}
		}

		return array(
			'target'      => $layout ? array(
				'type' => 'layout',
				'id'   => (int) $layout['id'],
				'name' => $layout['name'],
			) : array( 'type' => 'theme' ),
			'design'      => array(
				'id'   => $theme['id'],
				'name' => $theme['name'],
			),
			'enabled'     => ShopGlut_Presentation::enabled(),
			'modules'     => $modules,
			'layouts'     => $layouts,
			'modules_url' => ShopGlut_Admin::url( 'shopglut-modules' ),
		);
	}

	/**
	 * One area of the panel: its fields, saved values and what each field inherits.
	 *
	 * @param string     $module Module ID.
	 * @param array      $def    Module definition.
	 * @param string     $area   Area.
	 * @param array|null $layout Layout being set, or null for the theme.
	 * @param array      $theme  Theme layer.
	 * @return array
	 */
	private function presentation_area( $module, $def, $area, $layout, $theme ) {
		$info   = $def['areas'][ $area ];
		$saved  = $theme['modules'][ $module ] ?? array();
		$parent = array();
		if ( ! empty( $info['fallback'] ) ) {
			$parent = ShopGlut_Presentation::sanitize_area( $info, $saved[ $info['fallback'] ] ?? array() );
		}
		if ( $layout ) {
			$values = ShopGlut_Presentation::layout_values( $layout, $module );
			$values = $values[ $area ] ?? array();
			$parent = array_merge( $parent, ShopGlut_Presentation::sanitize_area( $info, $saved[ $area ] ?? array() ) );
		} else {
			$values = $saved[ $area ] ?? array();
		}

		$fields = array();
		foreach ( $info['fields'] as $key => $field ) {
			$options = array();
			foreach ( (array) ( $field['options'] ?? array() ) as $value => $label ) {
				$options[] = array(
					'value' => (string) $value,
					'label' => $label,
				);
			}
			$from_theme = isset( $parent[ $key ] );
			$inherit    = $from_theme ? $parent[ $key ] : (string) ( $field['store'] ?? '' );
			if ( ! $from_theme && $layout && isset( $field['store_by_owner'][ $layout['module'] ] ) ) {
				$inherit = $field['store_by_owner'][ $layout['module'] ];
			}
			$label      = isset( $field['options'][ $inherit ] ) ? $field['options'][ $inherit ] : $inherit;
			if ( 'state' === $field['type'] ) {
				$label = 'on' === $inherit ? __( 'On', 'shopglut' ) : __( 'Off', 'shopglut' );
			}
			$fields[] = array(
				'key'           => $key,
				'label'         => $field['label'],
				'type'          => $field['type'],
				'options'       => $options,
				'inherit'       => $inherit,
				'inherit_label' => $label,
				'inherit_from'  => $from_theme ? 'theme' : 'store',
			);
		}

		// Page templates with their own settings for this area win over the theme.
		$own = array();
		if ( ! $layout ) {
			foreach ( (array) ( $info['owners'] ?? array() ) as $owner ) {
				foreach ( ShopGlut_Layouts::active( $owner ) as $row ) {
					$row_values = ShopGlut_Presentation::layout_values( $row, $module );
					if ( ! empty( $row_values[ $area ] ) ) {
						$own[] = array(
							'name' => $row['name'],
							'url'  => ShopGlut_Admin::url( 'shopglut-layout', array( 'layout_id' => $row['id'] ) ),
						);
					}
				}
			}
		}

		return array(
			'id'        => $area,
			'title'     => $info['title'],
			'desc'      => (string) ( $info['desc'] ?? '' ),
			'fields'    => $fields,
			'values'    => (object) ShopGlut_Presentation::sanitize_area( $info, $values ),
			'templates' => $own,
		);
	}

	/**
	 * Save module settings of the store theme or one page template.
	 *
	 * Request: target theme | layout, id (layout), changes JSON { module: { area: values } } (empty values reset
	 * an area), design JSON { id, name } (theme only, optional).
	 *
	 * @return array undo (send it back to this action to undo the save).
	 */
	private function save_presentation() {
		$changes = json_decode( (string) $this->param( 'changes' ), true );
		if ( ! is_array( $changes ) ) {
			throw new Exception( esc_html( __( 'Nothing to save.', 'shopglut' ) ) );
		}
		if ( 'layout' === $this->param( 'target' ) ) {
			$layout = ShopGlut_Layouts::get( absint( $this->param( 'id' ) ) );
			if ( ! $layout ) {
				throw new Exception( esc_html( __( 'This layout does not exist.', 'shopglut' ) ) );
			}
			return array( 'undo' => ShopGlut_Presentation::save_layout( $layout, $changes ) );
		}
		$design = json_decode( (string) $this->param( 'design' ), true );
		return array( 'undo' => ShopGlut_Presentation::save_theme( $changes, is_array( $design ) ? $design : null ) );
	}

	/* ── Tools ─────────────────────────────────────────────────────────── */

	/**
	 * Option names that hold ShopGlut settings.
	 *
	 * @return array
	 */
	private function setting_options() {
		$options = array( ShopGlut_Modules::OPTION, ShopGlut_Settings::OPTION, ShopGlut_Presentation::THEME, ShopGlut_Theme::OPTION );
		foreach ( array_keys( ShopGlut_Modules::instance()->all() ) as $id ) {
			$options[] = ShopGlut_Panels::module_option( $id );
		}
		return $options;
	}

	/**
	 * Export settings and / or layouts as JSON.
	 *
	 * @return array
	 */
	private function export_data() {
		$what = array_filter( explode( ',', sanitize_text_field( $this->param( 'what', 'settings,layouts' ) ) ) );
		$out  = array(
			'plugin'   => 'shopglut',
			'version'  => SHOPGLUT_VERSION,
			'exported' => gmdate( 'c' ),
		);
		if ( in_array( 'settings', $what, true ) ) {
			$out['settings'] = array();
			foreach ( $this->setting_options() as $option ) {
				$value = get_option( $option, null );
				if ( null !== $value ) {
					$out['settings'][ $option ] = $value;
				}
			}
		}
		if ( in_array( 'layouts', $what, true ) ) {
			$out['layouts'] = array();
			foreach ( array_keys( ShopGlut_Modules::instance()->all() ) as $id ) {
				foreach ( ShopGlut_Layouts::query( $id, array( 'per_page' => 200 ) )['items'] as $row ) {
					$out['layouts'][] = array_intersect_key( $row, array_flip( array( 'module', 'name', 'template', 'status', 'priority', 'settings' ) ) );
				}
			}
		}
		return array(
			'filename' => 'shopglut-export-' . gmdate( 'Y-m-d' ) . '.json',
			'data'     => $out,
		);
	}

	/**
	 * Import a JSON export. Layouts are added as drafts; settings replace the current ones.
	 *
	 * @return array
	 */
	private function import_data() {
		$data = json_decode( (string) $this->param( 'data' ), true );
		if ( ! is_array( $data ) || ( $data['plugin'] ?? '' ) !== 'shopglut' ) {
			throw new Exception( esc_html( __( 'This is not a ShopGlut export file.', 'shopglut' ) ) );
		}

		$settings = 0;
		$allowed  = $this->setting_options();
		foreach ( (array) ( $data['settings'] ?? array() ) as $option => $value ) {
			if ( in_array( $option, $allowed, true ) && is_array( $value ) ) {
				update_option( $option, AppGlut::sanitize_deep( $value ) );
				++$settings;
			}
		}

		$layouts  = 0;
		$registry = ShopGlut_Modules::instance();
		foreach ( (array) ( $data['layouts'] ?? array() ) as $row ) {
			if ( ! is_array( $row ) || ! $registry->get( (string) ( $row['module'] ?? '' ) ) ) {
				continue;
			}
			$row['status']   = 'draft';
			$row['settings'] = AppGlut::sanitize_deep( (array) ( $row['settings'] ?? array() ) );
			if ( ShopGlut_Layouts::create( $row['module'], $row ) ) {
				++$layouts;
			}
		}

		return array(
			'settings' => $settings,
			'layouts'  => $layouts,
		);
	}

	/**
	 * Environment report.
	 *
	 * @return array
	 */
	private function system_status() {
		global $wpdb;
		$table  = ShopGlut_DB::layouts_table();
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table; // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$theme = wp_get_theme();
		return array(
			'rows' => array(
				array( 'label' => 'ShopGlut', 'value' => SHOPGLUT_VERSION ),
				array( 'label' => 'ShopGlut Pro', 'value' => defined( 'SHOPGLUT_PRO_VERSION' ) ? SHOPGLUT_PRO_VERSION : __( 'Not active', 'shopglut' ) ),
				array( 'label' => 'AppGlut Framework', 'value' => defined( 'APPGLUT_VERSION' ) ? APPGLUT_VERSION : '' ),
				array( 'label' => 'WooCommerce', 'value' => defined( 'WC_VERSION' ) ? WC_VERSION : __( 'Not active', 'shopglut' ), 'ok' => defined( 'WC_VERSION' ) ),
				array( 'label' => 'WordPress', 'value' => get_bloginfo( 'version' ) ),
				array( 'label' => 'PHP', 'value' => PHP_VERSION, 'ok' => version_compare( PHP_VERSION, '7.4', '>=' ) ),
				array( 'label' => 'MySQL', 'value' => $wpdb->db_version() ),
				array( 'label' => __( 'Theme', 'shopglut' ), 'value' => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ),
				array( 'label' => __( 'Layouts table', 'shopglut' ), 'value' => $exists ? __( 'OK', 'shopglut' ) : __( 'Missing', 'shopglut' ), 'ok' => $exists ),
				array( 'label' => __( 'Database version', 'shopglut' ), 'value' => (string) get_option( 'shopglut_db_version' ) ),
				array( 'label' => __( 'Memory limit', 'shopglut' ), 'value' => WP_MEMORY_LIMIT ),
				array( 'label' => __( 'Debug mode', 'shopglut' ), 'value' => WP_DEBUG ? __( 'On', 'shopglut' ) : __( 'Off', 'shopglut' ) ),
			),
		);
	}

	/**
	 * Reset settings and / or delete all layouts.
	 *
	 * @return array
	 */
	private function reset_data() {
		$what = sanitize_key( $this->param( 'what' ) );
		if ( 'settings' === $what ) {
			foreach ( $this->setting_options() as $option ) {
				delete_option( $option );
			}
		} elseif ( 'layouts' === $what ) {
			global $wpdb;
			$wpdb->query( 'TRUNCATE TABLE ' . ShopGlut_DB::layouts_table() ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
			function_exists( 'wp_cache_flush_group' ) && function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ? wp_cache_flush_group( ShopGlut_Layouts::CACHE ) : wp_cache_flush();
		} else {
			throw new Exception( esc_html( __( 'Nothing to reset.', 'shopglut' ) ) );
		}
		return array( 'reset' => $what );
	}

	/**
	 * The template library list (loaded from appglut.com).
	 *
	 * @return array
	 */
	private function get_templates() {
		$data           = ShopGlut_Library::index( ! empty( $_REQUEST['refresh'] ) ); // phpcs:ignore WordPress.Security.NonceVerification -- Checked in dispatch().
		$data['active'] = ShopGlut_Theme::active();
		return $data;
	}

	/**
	 * Activate a Woo Theme.
	 *
	 * Request: id (theme), pages JSON { page type: chosen version (its preview path) }.
	 *
	 * @return array active.
	 * @throws Exception When the theme cannot be activated.
	 */
	private function activate_theme() {
		$this->require_post();
		$pages = json_decode( (string) $this->param( 'pages' ), true );
		return array( 'active' => ShopGlut_Theme::activate( sanitize_key( $this->param( 'id' ) ), is_array( $pages ) ? $pages : array() ) );
	}

	/**
	 * Deactivate the active Woo Theme.
	 *
	 * @return array active (null).
	 * @throws Exception When not sent as a POST.
	 */
	private function deactivate_theme() {
		$this->require_post();
		ShopGlut_Theme::deactivate();
		return array( 'active' => null );
	}

	/**
	 * Store setup: the choice and what draws each Woo page.
	 *
	 * @return array
	 */
	private function get_setup() {
		return ShopGlut_Setup::status();
	}

	/**
	 * Use ShopGlut's default Woo pages, or keep the theme's own.
	 *
	 * Request: mode (default | keep).
	 *
	 * @return array Status.
	 * @throws Exception When it cannot be applied.
	 */
	private function choose_setup() {
		$this->require_post();
		return ShopGlut_Setup::choose( sanitize_key( $this->param( 'mode' ) ) );
	}

	/**
	 * Changes to the storefront must come as a POST.
	 *
	 * @return void
	 * @throws Exception Otherwise.
	 */
	private function require_post() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'POST' !== $method ) {
			throw new Exception( esc_html( __( 'This request is not allowed.', 'shopglut' ) ) );
		}
	}
}
