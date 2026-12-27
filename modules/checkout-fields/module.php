<?php
/**
 * Checkout Field Editor: edit, reorder, hide and add checkout fields (classic and block checkout).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Checkout_Fields class.
 */
class ShopGlut_Module_Checkout_Fields extends ShopGlut_Module {

	/**
	 * Module ID.
	 *
	 * @return string
	 */
	public function id() {
		return 'checkout-fields';
	}

	/**
	 * Module info.
	 *
	 * @return array
	 */
	public function info() {
		return array(
			'title'        => __( 'Checkout Field Editor', 'shopglut' ),
			'description'  => __( 'Edit, reorder, hide and add billing, shipping and order fields on classic and block checkout.', 'shopglut' ),
			'icon'         => 'faListCheck',
			'category'     => 'cart',
			'order'        => 40,
			'features'     => array(
				__( 'Change label, placeholder, width, required and order of core fields', 'shopglut' ),
				__( 'Add text, textarea, select, radio, tick boxes, date, time, number, web address, hidden, heading and paragraph fields', 'shopglut' ),
				__( 'Help text, limits for numbers, text and dates, confirm email', 'shopglut' ),
				__( 'Classic and block checkout support', 'shopglut' ),
				__( 'Custom fields shown in orders and emails', 'shopglut' ),
			),
			'pro_features' => array(
				__( 'Conditional fields (show / hide by other fields, cart contents, role)', 'shopglut' ),
				__( 'Fields that add a fee to the order', 'shopglut' ),
				__( 'File upload, own checks, more places on the checkout, My Account fields', 'shopglut' ),
			),
		);
	}

	/**
	 * Fields of a custom checkout field list (billing, shipping, order).
	 *
	 * @return array
	 */
	private function field_editor() {
		/**
		 * Settings of one checkout field. Pro adds conditions and fees.
		 *
		 * @param array $fields Settings fields.
		 */
		return apply_filters( 'shopglut_checkout_field_editor', array(
			array(
				'id'    => 'label',
				'type'  => 'text',
				'title' => __( 'Label', 'shopglut' ),
				'col'   => 6,
			),
			array(
				'id'    => 'name',
				'type'  => 'text',
				'title' => __( 'Name (meta key)', 'shopglut' ),
				'desc'  => __( 'Lowercase letters, numbers and underscores. Core fields keep their name, e.g. billing_phone. Left empty, it is made from the label.', 'shopglut' ),
				'col'   => 6,
			),
			array(
				'id'      => 'type',
				'type'    => 'select',
				'title'   => __( 'Type', 'shopglut' ),
				'desc'    => __( 'WooCommerce\'s own fields keep their type.', 'shopglut' ),
				'options' => array(
					'text'     => __( 'Text', 'shopglut' ),
					'textarea' => __( 'Textarea', 'shopglut' ),
					'email'    => __( 'Email', 'shopglut' ),
					'tel'      => __( 'Phone', 'shopglut' ),
					'number'   => __( 'Number', 'shopglut' ),
					'select'   => __( 'Select', 'shopglut' ),
					'radio'    => __( 'Radio', 'shopglut' ),
					'checkbox' => __( 'Checkbox', 'shopglut' ),
					'date'     => __( 'Date', 'shopglut' ),
					'time'     => __( 'Time', 'shopglut' ),
					'url'      => __( 'Web address', 'shopglut' ),
					'toggle'   => __( 'Switch', 'shopglut' ),
					'multiselect' => __( 'Multiple select', 'shopglut' ),
					'datetime-local' => __( 'Date and time', 'shopglut' ),
					'month'    => __( 'Month', 'shopglut' ),
					'week'     => __( 'Week', 'shopglut' ),
					'color'    => __( 'Colour', 'shopglut' ),
					'country'  => __( 'Country', 'shopglut' ),
					'image'    => __( 'Picture (address in default value)', 'shopglut' ),
					'hidden'   => __( 'Hidden (saves the default value)', 'shopglut' ),
					'checkboxes' => __( 'Several tick boxes', 'shopglut' ),
					'heading'  => __( 'Heading (text only)', 'shopglut' ),
					'paragraph' => __( 'Paragraph (text only)', 'shopglut' ),
				),
				'default' => 'text',
				'col'     => 4,
			),
			array(
				'id'      => 'width',
				'type'    => 'button_set',
				'title'   => __( 'Width', 'shopglut' ),
				'options' => array(
					'form-row-wide'  => __( 'Full', 'shopglut' ),
					'form-row-first' => __( 'Half (left)', 'shopglut' ),
					'form-row-last'  => __( 'Half (right)', 'shopglut' ),
				),
				'default' => 'form-row-wide',
				'col'     => 8,
			),
			array(
				'id'    => 'placeholder',
				'type'  => 'text',
				'title' => __( 'Placeholder', 'shopglut' ),
				'col'   => 6,
			),
			array(
				'id'    => 'default',
				'type'  => 'text',
				'title' => __( 'Default value', 'shopglut' ),
				'col'   => 6,
			),
			array(
				'id'         => 'options',
				'type'       => 'textarea',
				'title'      => __( 'Options', 'shopglut' ),
				'desc'       => __( 'One per line: value | Label', 'shopglut' ),
				'dependency' => array( 'type', 'any', 'select,radio,checkboxes,multiselect' ),
			),
			array(
				'id'    => 'description',
				'type'  => 'text',
				'title' => __( 'Help text under the field (the text of a paragraph)', 'shopglut' ),
				'desc'  => __( 'Links and bold text (HTML) are allowed.', 'shopglut' ),
				'allow_html' => true,
			),
			array(
				'id'    => 'min',
				'type'  => 'text',
				'title' => __( 'Smallest number, shortest text, or first date (2026-12-01 or +1 for tomorrow)', 'shopglut' ),
				'col'   => 6,
			),
			array(
				'id'    => 'max',
				'type'  => 'text',
				'title' => __( 'Largest number, longest text, or last date (+30 for 30 days ahead)', 'shopglut' ),
				'col'   => 6,
			),
			array(
				'id'      => 'required',
				'type'    => 'switcher',
				'title'   => __( 'Required', 'shopglut' ),
				'default' => false,
				'col'     => 4,
			),
			array(
				'id'      => 'enabled',
				'type'    => 'switcher',
				'title'   => __( 'Show on checkout', 'shopglut' ),
				'default' => true,
				'col'     => 4,
			),
			array(
				'id'      => 'show_in_order',
				'type'    => 'switcher',
				'title'   => __( 'Show in order & emails', 'shopglut' ),
				'default' => true,
				'col'     => 4,
			),
			array(
				'id'      => 'show_in_email',
				'type'    => 'switcher',
				'title'   => __( 'In emails to the customer', 'shopglut' ),
				'default' => true,
				'col'     => 6,
			),
			array(
				'id'      => 'show_customer',
				'type'    => 'switcher',
				'title'   => __( 'On the thank you and My Account order pages', 'shopglut' ),
				'default' => true,
				'col'     => 6,
			),
			array(
				'id'      => 'validate',
				'type'    => 'select',
				'title'   => __( 'Check the answer as', 'shopglut' ),
				'options' => array( '' => __( 'Anything', 'shopglut' ), 'email' => __( 'Email address', 'shopglut' ), 'phone' => __( 'Phone number', 'shopglut' ), 'postcode' => __( 'Postcode', 'shopglut' ), 'digits' => __( 'Digits only', 'shopglut' ), 'letters' => __( 'Letters only', 'shopglut' ) ),
				'default' => '',
			),
			array(
				'id'    => 'class',
				'type'  => 'text',
				'title' => __( 'Extra CSS class', 'shopglut' ),
			),
		) );
	}

	/**
	 * Repeater of fields for one checkout section.
	 *
	 * @param string $id    Field ID.
	 * @param string $title Title.
	 * @return array
	 */
	private function section_fields( $id, $title ) {
		$link = static function ( $do, $text ) {
			return ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=shopglut_checkout_tool&do=' . $do ), 'shopglut_checkout_tool' ) ) . '">' . esc_html( $text ) . '</a>';
		};
		return array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => $this->block_note() . __( 'Drag to reorder. Add a row with the name of a core field (e.g. billing_company) to change or hide it; any other name adds a new field.', 'shopglut' )
					. $link( 'add', __( 'Add WooCommerce\'s fields to the lists', 'shopglut' ) ) . ' ·' . $link( 'reset', __( 'Reset all lists', 'shopglut' ) ),
			),
			array(
				'id'           => $id,
				'type'         => 'group',
				'title'        => $title,
				'button_title' => __( 'Add field', 'shopglut' ),
				'title_field'  => 'label',
				'item_title'   => __( 'Field', 'shopglut' ),
				'fields'       => $this->field_editor(),
			),
		);
	}

	/**
	 * What does not work on the store's checkout page, when that page uses WooCommerce's checkout block.
	 *
	 * @return string
	 */
	private function block_note() {
		if ( ! is_admin() || ! class_exists( 'ShopGlut_Checkout_Fields' ) || ! ShopGlut_Checkout_Fields::uses_block() ) {
			return '';
		}
		$text   = __( 'Your checkout page uses WooCommerce\'s checkout block, which allows less than the classic checkout. There, new fields are text boxes, lists and tick boxes, with their checks, default values and "show in" switches. Label, required and hidden changes work on address fields and count for both addresses. These have no effect there: headings, paragraphs, pictures, file uploads, hidden fields, several tick boxes, multiple select, help text, placeholders, width, place, rules and fees.', 'shopglut' );
		$option = (array) get_option( ShopGlut_Panels::module_option( 'checkout-fields' ), array() );
		$gone   = array();
		foreach ( array_keys( ShopGlut_Checkout_Fields::LISTS ) as $list ) {
			foreach ( (array) ( $option[ $list ] ?? array() ) as $row ) {
				if ( in_array( $row['type'] ?? '', ShopGlut_Checkout_Fields::NOT_IN_BLOCKS, true ) && ( ! isset( $row['enabled'] ) || $row['enabled'] ) ) {
					$gone[] = (string) ( ! empty( $row['label'] ) ? $row['label'] : $row['name'] );
				}
			}
		}
		if ( $gone ) {
			/* translators: %s: list of field labels. */
			$text .= ' <strong>' . sprintf( __( 'Not shown on your checkout: %s.', 'shopglut' ), esc_html( implode( ', ', $gone ) ) ) . '</strong>';
		}
		/* translators: %s: shortcode. */
		return $text . ' ' . sprintf( __( 'For every option, use a design of the Checkout Page Builder or the shortcode %s.', 'shopglut' ), '<code>[woocommerce_checkout]</code>' ) . '<br><br>';
	}

	/**
	 * Settings panel.
	 *
	 * @return array
	 */
	public function settings_sections() {
		return array(
			array(
				'id'     => 'billing',
				'title'  => __( 'Billing Fields', 'shopglut' ),
				'icon'   => 'dashicons-id',
				'fields' => $this->section_fields( 'billing_fields', __( 'Billing fields', 'shopglut' ) ),
			),
			array(
				'id'     => 'shipping',
				'title'  => __( 'Shipping Fields', 'shopglut' ),
				'icon'   => 'dashicons-car',
				'fields' => $this->section_fields( 'shipping_fields', __( 'Shipping fields', 'shopglut' ) ),
			),
			array(
				'id'     => 'order',
				'title'  => __( 'Order Fields', 'shopglut' ),
				'icon'   => 'dashicons-clipboard',
				'fields' => $this->section_fields( 'order_fields', __( 'Additional order fields', 'shopglut' ) ),
			),
			array(
				'id'     => 'general',
				'title'  => __( 'Options', 'shopglut' ),
				'icon'   => 'dashicons-admin-settings',
				'fields' => array(
					array(
						'id'      => 'enable_label_override',
						'type'    => 'switcher',
						'title'   => __( 'Apply label changes to core fields', 'shopglut' ),
						'default' => true,
					),
					array(
						'id'      => 'enable_placeholder_override',
						'type'    => 'switcher',
						'title'   => __( 'Apply placeholder changes to core fields', 'shopglut' ),
						'default' => true,
					),
					array(
						'id'      => 'enable_class_override',
						'type'    => 'switcher',
						'title'   => __( 'Apply width / class changes to core fields', 'shopglut' ),
						'default' => true,
					),
					array(
						'id'      => 'enable_priority_override',
						'type'    => 'switcher',
						'title'   => __( 'Apply the order of the lists to core fields', 'shopglut' ),
						'default' => true,
					),
					array(
						'id'      => 'enable_required_override',
						'type'    => 'switcher',
						'title'   => __( 'Apply required changes to core fields', 'shopglut' ),
						'default' => true,
					),
					array(
						'id'      => 'confirm_email',
						'type'    => 'switcher',
						'title'   => __( 'Ask for the email address twice (classic checkout)', 'shopglut' ),
						'default' => false,
					),
					array(
						'id'      => 'force_shipping',
						'type'    => 'switcher',
						'title'   => __( 'Always ask for the shipping address (classic checkout)', 'shopglut' ),
						'default' => false,
					),
					array(
						'id'      => 'force_account',
						'type'    => 'switcher',
						'title'   => __( 'Customers must create an account', 'shopglut' ),
						'default' => false,
					),
					array(
						'id'      => 'remove_notes',
						'type'    => 'switcher',
						'title'   => __( 'Remove the order notes box (classic checkout)', 'shopglut' ),
						'default' => false,
					),
					array(
						'id'    => 'message_before',
						'type'  => 'textarea',
						'title' => __( 'Message above the checkout form (classic)', 'shopglut' ),
						'desc'  => __( 'Links and bold text (HTML) are allowed.', 'shopglut' ),
						'allow_html' => true,
					),
					array(
						'id'    => 'message_after',
						'type'  => 'textarea',
						'title' => __( 'Message under the checkout form (classic)', 'shopglut' ),
						'allow_html' => true,
					),
					array(
						'id'      => 'block_checkout',
						'type'    => 'switcher',
						'title'   => __( 'Add custom fields to the block checkout', 'shopglut' ),
						'default' => true,
					),
				),
			),
		);
	}

	/**
	 * Rows for WooCommerce's own fields that a list does not hold yet, with their present settings, so that
	 * adding them changes nothing at the checkout.
	 *
	 * @param array $options Module options.
	 * @return array
	 */
	public static function with_core_rows( $options ) {
		$countries = WC()->countries;
		$core      = array(
			'billing_fields'  => $countries->get_address_fields( $countries->get_base_country(), 'billing_' ),
			'shipping_fields' => $countries->get_address_fields( $countries->get_base_country(), 'shipping_' ),
			'order_fields'    => array( 'order_comments' => array( 'type' => 'textarea', 'label' => __( 'Order notes', 'shopglut' ) ) ),
		);
		foreach ( $core as $list => $fields ) {
			$rows = isset( $options[ $list ] ) && is_array( $options[ $list ] ) ? array_values( $options[ $list ] ) : array();
			$have = array_map( 'strval', wp_list_pluck( $rows, 'name' ) );
			$new = array();
			foreach ( $fields as $name => $field ) {
				if ( in_array( $name, $have, true ) ) {
					continue;
				}
				$width  = array_values( array_intersect( (array) ( $field['class'] ?? array() ), array( 'form-row-wide', 'form-row-first', 'form-row-last' ) ) );
				$new[] = array(
					'name'        => $name,
					'label'       => (string) ( $field['label'] ?? '' ),
					'type'        => (string) ( $field['type'] ?? 'text' ),
					'width'       => $width[0] ?? 'form-row-wide',
					'placeholder' => (string) ( $field['placeholder'] ?? '' ),
					'required'    => ! empty( $field['required'] ),
					'enabled'     => true,
				);
			}
			// Into an empty or all-new list, WooCommerce's fields go first, as they show at the checkout.
			$options[ $list ] = array_intersect( $have, array_keys( $fields ) ) ? array_merge( $rows, $new ) : array_merge( $new, $rows );
		}
		return $options;
	}

	/** The two links above the lists. */
	public function tool() {
		check_admin_referer( 'shopglut_checkout_tool' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopglut' ) );
		}
		$name    = ShopGlut_Panels::module_option( 'checkout-fields' );
		$options = (array) get_option( $name, array() );
		$do      = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		if ( 'add' === $do ) {
			update_option( $name, self::with_core_rows( $options ) );
		} elseif ( 'reset' === $do ) {
			unset( $options['billing_fields'], $options['shipping_fields'], $options['order_fields'] );
			update_option( $name, $options );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=shopglut-checkout-fields' ) );
		exit;
	}

	/**
	 * Front end: classic checkout fields, block checkout fields, order display.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'admin_post_shopglut_checkout_tool', array( $this, 'tool' ) );
		require_once $this->dir . 'frontend/class-shopglut-checkout-fields.php';
		new ShopGlut_Checkout_Fields();
		add_filter( 'appglut_' . ShopGlut_Panels::module_option( 'checkout-fields' ) . '_save', array( 'ShopGlut_Checkout_Fields', 'name_rows' ) );
	}
}

return 'ShopGlut_Module_Checkout_Fields';
