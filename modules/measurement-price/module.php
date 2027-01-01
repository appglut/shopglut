<?php
/**
 * Measurement Price: products sold by area (m², ft²) or length (m, ft). The customer enters width × length
 * (or length); the price is the price per unit × the measurement (with a minimum), set on the cart line, so
 * it works with classic and block cart / checkout.
 *
 * The module has two screens. Templates: choose one, and in its Customize screen everything about the calculators
 * (class-calculators.php) and how they look (class-templates.php). Settings: what belongs to the store.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Module_Measurement_Price class.
 */
class ShopGlut_Module_Measurement_Price extends ShopGlut_Module {

	/** Metres in one of each length unit. */
	const UNITS = array( 'mm' => 0.001, 'cm' => 0.01, 'm' => 1.0, 'in' => 0.0254, 'ft' => 0.3048, 'yd' => 0.9144, 'ac' => 63.614907, 'ha' => 100.0 );

	/** Grams in one of each weight unit. */
	const WEIGHTS = array( 'g' => 1.0, 'kg' => 1000.0, 't' => 1000000.0, 'oz' => 28.349523, 'lb' => 453.59237, 'ton' => 907184.74 );

	/** Millilitres in one of each liquid unit (US). */
	const LIQUIDS = array( 'ml' => 1.0, 'l' => 1000.0, 'floz' => 29.57353, 'cup' => 236.588, 'pt' => 473.176, 'qt' => 946.353, 'gal' => 3785.412 );

	/** Measuring modes: the inputs each one asks for, and the power of its unit. */
	const MODES = array(
		'area'      => array( array( 'width', 'length' ), 2 ),
		'length'    => array( array( 'length' ), 1 ),
		'volume'    => array( array( 'width', 'length', 'height' ), 3 ),
		'perimeter' => array( array( 'width', 'length' ), 1 ),
		'walls'     => array( array( 'width', 'length', 'height' ), 2 ),
		'amount'    => array( array( 'amount' ), 2 ),
		'weight'    => array( array( 'amount' ), 1 ),
		'liquid'    => array( array( 'amount' ), 1 ),
	);

	/** Units a mode is typed and priced in. */
	public static function units( $mode ) {
		return 'weight' === $mode ? self::WEIGHTS : ( 'liquid' === $mode ? self::LIQUIDS : self::UNITS );
	}

	/** Unit as shown: "m²", "ft", "kg". */
	public static function unit_label( $unit, $mode ) {
		return self::unit_name( $unit . ( in_array( $unit, array( 'ha', 'ac' ), true ) ? '' : self::sup( $mode ) ) );
	}

	/** The shop's own word for a unit as shown ("m = metre", "m² = sq. metre" lines), or the unit itself. */
	public static function unit_name( $unit ) {
		foreach ( preg_split( '/\r?\n/', (string) shopglut_get_module_setting( 'measurement-price', 'unit_names', '' ) ) as $line ) {
			$part = array_map( 'trim', explode( '=', $line, 2 ) );
			if ( 2 === count( $part ) && $part[0] === $unit && '' !== $part[1] ) {
				return $part[1];
			}
		}
		return $unit;
	}

	/** "²" or "³" for the mode. */
	public static function sup( $mode ) {
		$power = self::MODES[ $mode ][1] ?? 1;
		return 2 === $power ? '²' : ( 3 === $power ? '³' : '' );
	}

	public function id() {
		return 'measurement-price';
	}

	public function info() {
		return array(
			'title'       => __( 'Measurement Price Calculator', 'shopglut' ),
			'description' => __( 'Sell by area or length: customers enter the size and the price is calculated (tiles, fabric, glass, flooring).', 'shopglut' ),
			'icon'        => 'faScaleBalanced',
			'category'    => 'product',
			'order'       => 82,
			'layouts'       => true,
			'single_design' => true,
			'layout_label'  => __( 'Calculator template', 'shopglut' ),
			'layouts_label' => __( 'Calculator templates', 'shopglut' ),
			'features'    => array(
				__( 'Area, length, volume, weight, liquid, room edge or walls', 'shopglut' ),
				__( 'Price per unit, quantity tiers, size price table or your own formula', 'shopglut' ),
				__( 'Paid extras, ready sizes, variable products', 'shopglut' ),
				__( 'Type in mm to yards and price per another unit; size limits, waste and whole packs', 'shopglut' ),
				__( 'Live price on the product page', 'shopglut' ),
				__( 'Size saved on the order line', 'shopglut' ),
				__( '15 ready templates, with a live demo of your product page while you edit', 'shopglut' ),
			),
			'pro_features' => array(
				__( '20 more templates: blueprint, tape measure, live drawing, chalkboard, digital scale and others', 'shopglut' ),
				__( 'A different template for chosen products, categories or tags', 'shopglut' ),
				__( 'Fee per item, own limits for each size, pictures for choices, price bar, sales report', 'shopglut' ),
			),
		);
	}

	/**
	 * Templates, each with a picture of its look (images/previews).
	 *
	 * @return array
	 */
	public function templates() {
		require_once $this->dir . 'class-templates.php';
		$out = array();
		foreach ( ShopGlut_Measure_Templates::defs() as $n => $def ) {
			$out[ 'template' . $n ] = array(
				'title'       => $def[0],
				'description' => $def[1],
				'pro'         => $n > ShopGlut_Measure_Templates::FREE,
			);
		}
		return $out;
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		require_once $this->dir . 'class-templates.php';
		require_once $this->dir . 'class-calculators.php';
		require_once $this->dir . 'class-fields.php';
		return ShopGlut_Measure_Fields::sections( $layout );
	}

	/** Free: one template for all products. Pro adds products, categories and tags. */
	public function display_fields() {
		$free = array(
			array(
				'type'    => 'notice',
				'style'   => 'info',
				'content' => esc_html__( 'This template is used for all products sold by measurement; which products those are is chosen under Calculators and products. Applying another template replaces it. ShopGlut Pro can use different templates for chosen products, categories or tags.', 'shopglut' ),
			),
		);
		/**
		 * "Where to show" fields of a Measurement Price template.
		 *
		 * @param array $fields Fields.
		 */
		return (array) apply_filters( 'shopglut_measure_display_fields', $free );
	}

	/** Whether a template applies to a product. Without Pro only "all products" does. */
	public function layout_matches( $layout, $context ) {
		$rules   = isset( $layout['settings']['display'] ) ? (array) $layout['settings']['display'] : array();
		$matches = 'all' === ( $rules['apply_to'] ?? 'all' ) && empty( $rules['exclude'] );
		return (bool) apply_filters( 'shopglut_measure_layout_matches', $matches, $layout, $context );
	}

	public function settings_sections() {
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	public function boot() {
		require_once __DIR__ . '/class-calculators.php';
		require_once __DIR__ . '/class-templates.php';
		ShopGlut_Measure_Calculators::init();
		ShopGlut_Measure_Templates::init();
		add_action( 'init', array( 'ShopGlut_Measure_Templates', 'upgrade' ), 30 );
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'input' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 20, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_data' ), 20, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_prices' ), 25 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_meta' ), 20, 3 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'loop_url' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'no_ajax' ), 20, 3 );
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'quantity_args' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 20, 3 );
		add_shortcode( 'shopglut_measure_calculator', array( $this, 'shortcode' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'replace_edited' ), 20, 4 );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'edit_link' ), 20, 3 );
		require_once __DIR__ . '/class-more.php';
		new ShopGlut_Measure_More( $this );
		add_action( 'admin_menu', array( $this, 'products_menu' ) );
	}

	/** A calculator value of a product: its own, else its calculator's. */
	public function meta( $p, $key ) {
		return ShopGlut_Measure_Calculators::value( $p, $key );
	}

	public function mode( $p ) {
		if ( $p instanceof WC_Product && $p->is_type( 'variation' ) ) {
			$p = wc_get_product( $p->get_parent_id() );
		}
		$m = $p instanceof WC_Product && ( $p->is_type( 'simple' ) || $p->is_type( 'variable' ) ) ? (string) $this->meta( $p, '_sg_measure' ) : '';
		return isset( self::MODES[ $m ] ) ? $m : '';
	}

	/** The unit the customer types in. */
	private function unit( $p ) {
		$u = (string) $this->meta( $p, '_sg_measure_unit' );
		$units = self::units( $this->mode( $p ) );
		return isset( $units[ $u ] ) ? $u : (string) array_keys( $units )[ 'liquid' === $this->mode( $p ) || 'weight' === $this->mode( $p ) ? 1 : 2 ];
	}

	/** The unit the product's price is for. Empty (products set up earlier): the unit the customer types in. */
	private function price_unit( $p ) {
		$u = (string) $this->meta( $p, '_sg_measure_price_unit' );
		return isset( self::units( $this->mode( $p ) )[ $u ] ) ? $u : $this->unit( $p );
	}

	/** Calculator settings of a product. */
	public function config( $p ) {
		$n = function ( $key ) use ( $p ) {
			return max( 0, (float) $this->meta( $p, $key ) );
		};
		return array(
			'mode'       => $this->mode( $p ),
			'unit'       => $this->unit( $p ),
			'price_unit' => $this->price_unit( $p ),
			'min'        => $n( '_sg_measure_min' ),
			'dim_min'    => $n( '_sg_measure_dim_min' ),
			'dim_max'    => $n( '_sg_measure_dim_max' ),
			// An empty box takes the shop's own waste figure; 0 means none for this product.
			'waste'      => min( 100, '' === (string) $this->meta( $p, '_sg_measure_waste' ) ? max( 0, (float) $this->text( 'default_waste', 0 ) ) : $n( '_sg_measure_waste' ) ),
			'graduated'  => 'yes' === $this->meta( $p, '_sg_measure_graduated' ),
			'ftin'       => 'yes' === $this->meta( $p, '_sg_measure_ftin' ) && 'ft' === $this->unit( $p ),
			'fixed'      => array_filter( array( 'width' => $n( '_sg_measure_fixed_width' ), 'length' => $n( '_sg_measure_fixed_length' ), 'height' => $n( '_sg_measure_fixed_height' ) ) ),
			'fields'     => self::fields_of( $this->meta( $p, '_sg_measure_fields' ) ),
			'pack'       => $n( '_sg_measure_pack' ),
			'step'       => $n( '_sg_measure_step' ),
			'waste_ask'  => 'yes' === $this->meta( $p, '_sg_measure_waste_ask' ),
			'pack_name'  => (string) $this->meta( $p, '_sg_measure_pack_name' ),
			'min_price'  => $n( '_sg_measure_min_price' ),
			'formula'    => trim( wp_specialchars_decode( (string) $this->meta( $p, '_sg_measure_formula' ) ) ),
			'matrix'     => self::matrix( $this->meta( $p, '_sg_measure_matrix' ) ),
			'tiers'      => self::tiers( $this->meta( $p, '_sg_measure_bands' ) ),
			'extras'     => self::extras( $this->meta( $p, '_sg_measure_extras' ) ),
			'sizes'      => self::sizes( $this->meta( $p, '_sg_measure_sizes' ) ),
			'per_pack'   => 'yes' === $this->meta( $p, '_sg_measure_per_pack' ) && $n( '_sg_measure_pack' ) > 0,
			/** Own limits per size: name => array( min, max ). */
			'limits'     => (array) apply_filters( 'shopglut_measure_limits', array(), $p ),
		);
	}

	/** "100x200 = 45" lines: up to this width and length, this price. */
	public static function matrix( $text ) {
		preg_match_all( '/^\s*(\d+(?:\.\d+)?)\s*[x×*]\s*(\d+(?:\.\d+)?)\s*=\s*(\d+(?:\.\d+)?)\s*$/mu', (string) $text, $m, PREG_SET_ORDER );
		return array_map( static function ( $x ) {
			return array( (float) $x[1], (float) $x[2], (float) $x[3] );
		}, $m );
	}

	/** "20 = 5" lines: from this amount, this percent off. */
	public static function tiers( $text ) {
		preg_match_all( '/^\s*(\d+(?:\.\d+)?)\s*=\s*(\d+(?:\.\d+)?)\s*%?\s*$/m', (string) $text, $m, PREG_SET_ORDER );
		$out = array_map( static function ( $x ) {
			return array( (float) $x[1], min( 90.0, (float) $x[2] ) );
		}, $m );
		sort( $out );
		return $out;
	}

	/** "Gift wrap = 3" is a tick box; "Edge: Plain = 0, Bound = 8" is a list. */
	public static function extras( $text ) {
		$out = array();
		foreach ( preg_split( '/\r?\n/', (string) $text ) as $line ) {
			$list    = (bool) preg_match( '/^([^:=]+):(.+)$/', $line, $g );
			$choices = array();
			foreach ( $list ? explode( ',', $g[2] ) : array( $line ) as $part ) {
				if ( preg_match( '/^\s*(.+?)\s*=\s*(\d+(?:\.\d+)?)\s*$/', $part, $c ) ) {
					$choices[] = array( $c[1], (float) $c[2] );
				}
			}
			if ( $choices ) {
				$out[] = array( 'label' => $list ? trim( $g[1] ) : $choices[0][0], 'list' => $list, 'choices' => $choices );
			}
		}
		return $out;
	}

	/** "panels | Number of panels | 1" is a number usable in the formula; "text | Engraving" is a note. */
	public static function fields_of( $text ) {
		$out = array();
		foreach ( preg_split( '/\r?\n/', (string) $text ) as $line ) {
			$part = array_map( 'trim', explode( '|', $line ) );
			$name = strtolower( $part[0] );
			if ( count( $part ) < 2 || '' === $part[1] || ! preg_match( '/^[a-z_]{1,20}$/', $name ) || in_array( $name, array( 'width', 'length', 'height', 'amount', 'packs', 'price', 'round', 'ceil', 'floor', 'abs', 'min', 'max', 'if' ), true ) ) {
				continue;
			}
			$out[] = array( 'name' => 'text' === $name ? 'text_' . count( $out ) : $name, 'label' => $part[1], 'text' => 'text' === $name, 'default' => (float) ( $part[2] ?? 0 ) );
		}
		return $out;
	}

	/** Price for the amount by the tiers: the reached discount for all of it, or each slice at its own. */
	public static function after_tiers( $price, $amount, $tiers, $graduated ) {
		if ( ! $tiers || $amount <= 0 ) {
			return $price;
		}
		if ( ! $graduated ) {
			$off = 0;
			foreach ( $tiers as $tier ) {
				$off = $amount >= $tier[0] ? $tier[1] : $off;
			}
			return $price * ( 100 - $off ) / 100;
		}
		$from = 0;
		$off  = 0;
		$sum  = 0;
		foreach ( $tiers as $tier ) {
			if ( $amount <= $tier[0] ) {
				break;
			}
			$sum += ( $tier[0] - $from ) * ( 100 - $off ) / 100;
			$from = $tier[0];
			$off  = $tier[1];
		}
		$sum += ( $amount - $from ) * ( 100 - $off ) / 100;
		return $price * $sum / $amount;
	}

	/** "Door = 90x200" lines. */
	public static function sizes( $text ) {
		preg_match_all( '/^\s*([^=\r\n]+?)\s*=\s*([\d.]+(?:\s*[x×]\s*[\d.]+){0,2})\s*$/mu', (string) $text, $m, PREG_SET_ORDER );
		return array_map( static function ( $x ) {
			return array( $x[1], array_map( 'floatval', preg_split( '/\s*[x×]\s*/u', $x[2] ) ) );
		}, $m );
	}

	/**
	 * Own price formula: numbers, + - * / ( ), the variables given, and round ceil floor abs min max.
	 * Parsed here; nothing is ever evaluated as code.
	 *
	 * @return float|null Null when the formula is wrong.
	 */
	public static function formula( $formula, $vars ) {
		if ( strlen( $formula ) > 500 || ! preg_match_all( '/\d+(?:\.\d+)?|[a-z_]+|<=|>=|==|!=|[-+*\/(),<>]|\S/', strtolower( $formula ), $m ) ) {
			return null;
		}
		$t = $m[0];
		$i = 0;
		try {
			$out = self::compare( $t, $i, $vars, 0 );
		} catch ( \UnexpectedValueException $e ) {
			return null;
		}
		return $i === count( $t ) && is_finite( $out ) ? (float) $out : null;
	}

	/** "width > 100" is 1 when true, 0 when not. */
	private static function compare( $t, &$i, $vars, $depth ) {
		$v = self::sum( $t, $i, $vars, $depth );
		if ( isset( $t[ $i ] ) && in_array( $t[ $i ], array( '<', '>', '<=', '>=', '==', '!=' ), true ) ) {
			$op = $t[ $i++ ];
			$r  = self::sum( $t, $i, $vars, $depth );
			$d  = $v - $r;
			$eq = abs( $d ) < 0.0000001;
			$on = array( '<' => $d < 0 && ! $eq, '>' => $d > 0 && ! $eq, '<=' => $d < 0 || $eq, '>=' => $d > 0 || $eq, '==' => $eq, '!=' => ! $eq );
			$v  = $on[ $op ] ? 1.0 : 0.0;
		}
		return $v;
	}

	private static function sum( $t, &$i, $vars, $depth ) {
		$v = self::product_of( $t, $i, $vars, $depth );
		while ( isset( $t[ $i ] ) && ( '+' === $t[ $i ] || '-' === $t[ $i ] ) ) {
			$op = $t[ $i++ ];
			$r  = self::product_of( $t, $i, $vars, $depth );
			$v  = '+' === $op ? $v + $r : $v - $r;
		}
		return $v;
	}

	private static function product_of( $t, &$i, $vars, $depth ) {
		$v = self::value_of( $t, $i, $vars, $depth );
		while ( isset( $t[ $i ] ) && ( '*' === $t[ $i ] || '/' === $t[ $i ] ) ) {
			$op = $t[ $i++ ];
			$r  = self::value_of( $t, $i, $vars, $depth );
			$v  = '*' === $op ? $v * $r : ( 0.0 === (float) $r ? 0 : $v / $r );
		}
		return $v;
	}

	private static function value_of( $t, &$i, $vars, $depth ) {
		$x = $t[ $i++ ] ?? '';
		if ( $depth > 20 ) {
			throw new \UnexpectedValueException();
		}
		if ( is_numeric( $x ) ) {
			return (float) $x;
		}
		if ( '-' === $x ) {
			return -self::value_of( $t, $i, $vars, $depth + 1 );
		}
		if ( isset( $vars[ $x ] ) ) {
			return (float) $vars[ $x ];
		}
		$call = in_array( $x, array( 'round', 'ceil', 'floor', 'abs', 'min', 'max', 'if' ), true );
		if ( $call && '(' !== ( $t[ $i++ ] ?? '' ) ) {
			throw new \UnexpectedValueException();
		}
		if ( ! $call && '(' !== $x ) {
			throw new \UnexpectedValueException();
		}
		$args = array( self::compare( $t, $i, $vars, $depth + 1 ) );
		while ( $call && ',' === ( $t[ $i ] ?? '' ) ) {
			++$i;
			$args[] = self::compare( $t, $i, $vars, $depth + 1 );
		}
		if ( ')' !== ( $t[ $i++ ] ?? '' ) ) {
			throw new \UnexpectedValueException();
		}
		if ( ! $call ) {
			return $args[0];
		}
		if ( 'if' === $x ) {
			if ( 3 !== count( $args ) ) {
				throw new \UnexpectedValueException();
			}
			return $args[0] ? $args[1] : $args[2];
		}
		return in_array( $x, array( 'min', 'max' ), true ) ? ( 'min' === $x ? min( $args ) : max( $args ) ) : (float) $x( $args[0] );
	}

	/** The cheapest table row that covers the size, or null. */
	public static function matrix_price( $matrix, $width, $length ) {
		$fit = array();
		foreach ( $matrix as $row ) {
			if ( $width <= $row[0] && $length <= $row[1] ) {
				$fit[] = $row[2];
			}
		}
		return $fit ? min( $fit ) : null;
	}

	/** How many "price units" the typed unit's measure is. */
	public static function factor( $config ) {
		$units = self::units( $config['mode'] );
		return pow( $units[ $config['unit'] ] / $units[ $config['price_unit'] ], self::MODES[ $config['mode'] ][1] );
	}

	/**
	 * Work out a measurement.
	 *
	 * @param array $config Calculator settings.
	 * @param array $dims   Typed sizes: width, length, height.
	 * @return array|null|string The measurement; null when a size is missing; a message when a size is out of range.
	 */
	public function measure( $config, $dims ) {
		list( $need ) = self::MODES[ $config['mode'] ];
		$v = array();
		foreach ( array( 'width', 'length', 'height', 'amount' ) as $name ) {
			$v[ $name ] = in_array( $name, $need, true ) ? (float) ( $dims[ $name ] ?? 0 ) : 0;
			if ( ! in_array( $name, $need, true ) ) {
				continue;
			}
			if ( $v[ $name ] <= 0 || ! is_finite( $v[ $name ] ) || $v[ $name ] > 1000000 ) {
				return null;
			}
			$low  = $config['limits'][ $name ][0] ?? 0;
			$high = $config['limits'][ $name ][1] ?? 0;
			$low  = $low ? $low : $config['dim_min'];
			$high = $high ? $high : $config['dim_max'];
			if ( ( $low && $v[ $name ] < $low ) || ( $high && $v[ $name ] > $high ) ) {
				return __( 'A size is outside the range this product can be made in.', 'shopglut' );
			}
		}
		$raw = array(
			'area'      => $v['width'] * $v['length'],
			'length'    => $v['length'],
			'volume'    => $v['width'] * $v['length'] * $v['height'],
			'perimeter' => 2 * ( $v['width'] + $v['length'] ),
			'walls'     => 2 * ( $v['width'] + $v['length'] ) * $v['height'],
		);
		$needed = ( $raw[ $config['mode'] ] ?? $v['amount'] ) * self::factor( $config );
		// Waste the customer may tick is only added when they tick it.
		$waste  = ! empty( $config['waste_ask'] ) && empty( $dims['waste'] ) ? 0 : $config['waste'];
		$amount = max( $needed * ( 1 + $waste / 100 ), $config['min'] );
		if ( ! empty( $config['matrix'] ) && null === self::matrix_price( $config['matrix'], $v['width'], $v['length'] ) ) {
			return __( 'There is no price for a size this large.', 'shopglut' );
		}
		$packs  = 0;
		if ( $config['pack'] > 0 ) {
			// Whole packs only; the tiny allowance keeps 22.0000001 from becoming 23.
			$packs  = (int) ceil( $amount / $config['pack'] - 0.000001 );
			$amount = $packs * $config['pack'];
		}
		unset( $v['amount'] );
		$typed = (float) ( $dims['amount'] ?? 0 );
		return $v + array( 'typed' => $typed, 'pack_name' => (string) ( $config['pack_name'] ?? '' ), 'needed' => $needed, 'amount' => $amount, 'packs' => $packs, 'unit' => $config['unit'], 'price_unit' => $config['price_unit'], 'mode' => $config['mode'] );
	}

	/** Price of a measurement from the product's price per unit. */
	public function price_of( $product_id, $base, $measure ) {
		/**
		 * Price of a measured line. Pro applies quantity bands and a fixed fee.
		 *
		 * @param float $price      Price.
		 * @param int   $product_id Product.
		 * @param float $base       Price per unit.
		 * @param array $measure    Measurement.
		 */
		$c     = $this->config( wc_get_product( $product_id ) );
		// "Price is per pack": paint by the tin, flooring by the box.
		$price = $base * (float) ( $c['per_pack'] && $measure['packs'] ? $measure['packs'] : $measure['amount'] );
		if ( $c['matrix'] ) {
			$price = (float) self::matrix_price( $c['matrix'], $measure['width'], $measure['length'] );
		} elseif ( '' !== $c['formula'] ) {
			$out = self::formula( $c['formula'], array( 'width' => $measure['width'], 'length' => $measure['length'], 'height' => $measure['height'], 'amount' => $measure['amount'], 'packs' => $measure['packs'], 'price' => $base ) + (array) ( $measure['vars'] ?? array() ) );
			// A broken formula falls back to the price per unit, never to nothing.
			$price = null === $out ? $price : max( 0, $out );
		}
		$price = max( self::after_tiers( $price, $measure['amount'], $c['tiers'], $c['graduated'] ), $c['min_price'] );
		foreach ( (array) ( $measure['extras'] ?? array() ) as $extra ) {
			$price += (float) $extra[2];
		}
		return round( (float) apply_filters( 'shopglut_measure_price', $price, $product_id, $base, $measure ), wc_get_price_decimals() );
	}

	public function variation_data( $data, $product, $variation ) {
		if ( $this->mode( $product ) ) {
			$data['sg_pack'] = (float) $variation->get_meta( '_sg_measure_pack' );
		}
		return $data;
	}

	public function quantity_args( $args, $p ) {
		if ( ! $this->mode( $p ) ) {
			return $args;
		}
		$p = $p->is_type( 'variation' ) ? wc_get_product( $p->get_parent_id() ) : $p;
		foreach ( array( 'min_value' => '_sg_measure_qty_min', 'max_value' => '_sg_measure_qty_max', 'step' => '_sg_measure_qty_step' ) as $arg => $key ) {
			$n = (int) $this->meta( $p, $key );
			if ( $n > 0 ) {
				$args[ $arg ] = $n;
			}
		}
		return $args;
	}

	/** [shopglut_measure_calculator id=""]: the product's add to cart form with its calculator, anywhere. */
	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts );
		$p    = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : ( $GLOBALS['product'] ?? null );
		if ( ! $p instanceof WC_Product || ! $this->mode( $p ) || 'publish' !== $p->get_status() || post_password_required( $p->get_id() ) ) {
			return '';
		}
		$was                = $GLOBALS['product'] ?? null;
		$GLOBALS['product'] = $p;
		ob_start();
		echo '<div class="woocommerce product">';
		woocommerce_template_single_add_to_cart();
		echo '</div>';
		$GLOBALS['product'] = $was;
		return ob_get_clean();
	}

	/** Measurement from the request: array, null (missing) or an error message. */
	public function posted( $p ) {
		$dims = array();
		foreach ( array( 'width', 'length', 'height', 'amount', 'waste' ) as $name ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- add to cart form.
			$dims[ $name ] = isset( $_REQUEST[ 'sg_m_' . $name ] ) ? (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_REQUEST[ 'sg_m_' . $name ] ) ) ) : 0;
		}
		$config = $this->config( $p );
		if ( $config['ftin'] ) {
			foreach ( array( 'width', 'length', 'height' ) as $name ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$dims[ $name ] += isset( $_REQUEST[ 'sg_m_' . $name . '_in' ] ) ? max( 0, (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_REQUEST[ 'sg_m_' . $name . '_in' ] ) ) ) ) / 12 : 0;
			}
		}
		$dims = array_merge( $dims, $config['fixed'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$variation = isset( $_REQUEST['variation_id'] ) ? wc_get_product( absint( $_REQUEST['variation_id'] ) ) : null;
		if ( $variation && $variation->get_parent_id() === $p->get_id() && (float) $variation->get_meta( '_sg_measure_pack' ) > 0 ) {
			$config['pack'] = (float) $variation->get_meta( '_sg_measure_pack' );
		}
		$m = $this->measure( $config, $dims );
		if ( is_array( $m ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- each value is cleaned below.
			$typed = isset( $_REQUEST['sg_m_field'] ) ? (array) wp_unslash( $_REQUEST['sg_m_field'] ) : array();
			foreach ( $config['fields'] as $field ) {
				$value = is_scalar( $typed[ $field['name'] ] ?? '' ) ? sanitize_text_field( (string) ( $typed[ $field['name'] ] ?? '' ) ) : '';
				if ( ! $field['text'] ) {
					$m['vars'][ $field['name'] ] = '' === $value ? $field['default'] : max( 0, min( 1000000, (float) $value ) );
					$value                       = (string) $m['vars'][ $field['name'] ];
				}
				if ( '' !== $value ) {
					$m['notes'][] = array( $field['label'], mb_substr( $value, 0, 200 ) );
				}
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- only used as array indexes.
			$chosen = isset( $_REQUEST['sg_m_extra'] ) ? (array) wp_unslash( $_REQUEST['sg_m_extra'] ) : array();
			foreach ( $config['extras'] as $i => $extra ) {
				$pick = isset( $chosen[ $i ] ) ? (int) $chosen[ $i ] : ( $extra['list'] ? 0 : -1 );
				if ( isset( $extra['choices'][ $pick ] ) ) {
					$m['extras'][] = array( $extra['label'], $extra['choices'][ $pick ][0], $extra['choices'][ $pick ][1] );
				}
			}
		}
		return $m;
	}

	/** The calculator, inside the add to cart form. */
	public function input() {
		global $product;
		if ( ! $this->mode( $product ) ) {
			return;
		}
		ShopGlut_Measure_Templates::for_product(
			$product,
			function () use ( $product ) {
				$this->form( $product );
			}
		);
	}

	/** Styles and script; the CSS of the template in use goes with them. Printed at once for a popup that arrives by AJAX. */
	private function assets( $now ) {
		static $done = array();
		wp_enqueue_script( 'sg-measure', $this->url . 'calc.js', array(), (string) filemtime( __DIR__ . '/calc.js' ), true );
		$first = ! $done;
		$key   = $now ? $now[0] : 0;
		if ( isset( $done[ $key ] ) ) {
			return;
		}
		$done[ $key ] = true;
		$css          = $now ? ShopGlut_Measure_Templates::css( $now ) : '';
		// In the page itself: the calculator is printed after the head, and must not appear without its look.
		echo '<style>' . ( $first ? (string) file_get_contents( __DIR__ . '/measure.css' ) . ShopGlut_Measure_Templates::theme_color() : '' ) . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Our own local file; css() cleans colors, sizes and the shop's own CSS.
	}

	/** One labelled box. The unit is after the name or inside the box. */
	private function box( $label, $unit, $input, $class = '', $after = '' ) {
		$inside = 'inside' === $this->text( 'unit_place', 'label' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $input and $after are built and escaped by form().
		echo '<label class="sgm-f' . esc_attr( $class ? ' ' . $class : '' ) . '"><span class="sgm-l">' . esc_html( $label . ( $unit && ! $inside ? ' (' . $unit . ')' : '' ) ) . '</span> <span class="sgm-in">' . $input . ( $unit && $inside ? '<span class="sgm-u">' . esc_html( $unit ) . '</span>' : '' ) . '</span>' . $after . '</label> ';
	}

	private function form( $product ) {
		$c      = $this->config( $product );
		$labels = array(
			'width'  => $this->text( 'width_label', __( 'Width', 'shopglut' ) ),
			'length' => $this->text( 'length_label', __( 'Length', 'shopglut' ) ),
			'height' => $this->text( 'height_label', __( 'Height', 'shopglut' ) ),
			'amount' => 'weight' === $c['mode'] ? __( 'Weight', 'shopglut' ) : ( 'liquid' === $c['mode'] ? __( 'Volume', 'shopglut' ) : __( 'Area', 'shopglut' ) ),
		);
		/** Own names for the size boxes of one product. */
		$labels = (array) apply_filters( 'shopglut_measure_labels', $labels, $product );
		$tax    = static function ( $n ) use ( $product ) {
			return $n > 0 ? (float) wc_get_price_to_display( $product, array( 'price' => $n ) ) : 0;
		};
		$extras = $c['extras'];
		foreach ( $extras as &$extra ) {
			foreach ( $extra['choices'] as &$choice ) {
				$choice[1] = $tax( $choice[1] );
			}
		}
		unset( $extra, $choice );
		$data = array(
			'rate'      => (float) wc_get_price_to_display( $product ),
			'regular'   => $product->is_on_sale() && $product->is_type( 'simple' ) ? $tax( (float) $product->get_regular_price() ) : 0,
			'mode'      => $c['mode'],
			'factor'    => self::factor( $c ),
			'min'       => $c['min'],
			'minPrice'  => $tax( $c['min_price'] ),
			'waste'     => $c['waste'],
			'wasteAsk'  => $c['waste_ask'],
			'pack'      => $c['pack'],
			'unit'      => self::unit_label( $c['price_unit'], $c['mode'] ),
			'graduated' => $c['graduated'],
			'ftin'      => $c['ftin'],
			'stock'     => $c['pack'] > 0 && $product->is_type( 'simple' ) && $product->managing_stock() ? $product->get_stock_quantity() * $c['pack'] : 0,
			'prefill'   => $this->editing( $product ),
			'minNote'   => __( 'The smallest amount we charge is used.', 'shopglut' ),
			'lowNote'   => __( 'This is more than we have in stock.', 'shopglut' ),
			'lines'     => $this->text( 'breakdown', 0 ) ? array( 'base' => __( 'Material', 'shopglut' ), 'extras' => __( 'Extras', 'shopglut' ), 'fee' => __( 'Fee', 'shopglut' ) ) : null,
			// A formula or table price is shown as entered; the cart adds tax by the shop's own rules.
			'formula'   => $c['formula'],
			'matrix'    => $c['matrix'],
			'tiers'     => $c['tiers'],
			'extras'    => $extras,
			'symbol'    => html_entity_decode( get_woocommerce_currency_symbol() ),
			'pos'       => get_option( 'woocommerce_currency_pos' ),
			'dec'       => wc_get_price_decimals(),
			'packs'     => '%d × ' . ( $c['pack_name'] ? $c['pack_name'] : __( 'pack', 'shopglut' ) ),
			/* translators: %s: amount saved */
			'save'      => __( 'you save %s', 'shopglut' ),
			'perPack'   => $c['per_pack'],
			/* translators: 1: needed amount, 2: percent, 3: amount with waste. */
			'wasteLine' => __( '%1$s needed + %2$s%% waste = %3$s', 'shopglut' ),
		);
		if ( ShopGlut_Measure_Templates::preview() ) {
			// The demo beside the Customize screen starts with a size, so its price is seen.
			$low          = max( $c['dim_min'], 0.0 );
			$high         = $c['dim_max'] > $low ? $c['dim_max'] : max( 5, $low * 2 );
			$step         = $c['step'] > 0 ? $c['step'] : 0.1;
			$at           = static function ( $part ) use ( $low, $high, $step ) {
				return round( $low + floor( ( $high - $low ) * $part / $step ) * $step, 4 );
			};
			$data['demo'] = array( $at( 0.2 ), $at( 0.3 ), $at( 0.25 ), $at( 0.4 ) );
		}
		/** Calculator data for the live price. */
		$data = apply_filters( 'shopglut_measure_data', $data, $product );
		$now    = ShopGlut_Measure_Templates::current();
		$layout = (string) $this->text( 'layout', '' );
		$popup  = 'popup' === $layout;
		$this->assets( $now );
		if ( $popup ) {
			echo '<div class="sg-measure-pop"><button type="button" class="button sg-measure-open">' . esc_html( $this->text( 'popup_button', __( 'Enter your size', 'shopglut' ) ) ) . '</button><span class="sg-measure-chosen" aria-live="polite"></span><dialog class="sg-measure-dialog"><button type="button" class="sg-measure-close" aria-label="' . esc_attr__( 'Close', 'shopglut' ) . '">×</button>';
		}
		$class  = 'sg-measure sgm-l' . ( $now ? $now[0] : 0 ) . ' sgm-t' . ( $now ? $now[1] : 0 );
		$class .= $popup || 'stacked' === $layout ? ' is-stacked' : ( 'columns' === $layout ? ' is-columns' : '' );
		$class .= 'inside' === $this->text( 'unit_place', 'label' ) ? ' has-unit-in' : '';
		echo '<div class="' . esc_attr( $class ) . '" data-id="' . (int) $product->get_id() . '" data-calc="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( $data['prefill'] ) {
			echo '<input type="hidden" name="sg_edit" value="' . esc_attr( $data['prefill']['key'] ) . '">';
		}
		$title = trim( (string) $this->text( 'title', '' ) );
		if ( '' !== $title ) {
			echo '<div class="sgm-title">' . esc_html( $title ) . '</div>';
		}
		$note = trim( (string) $this->meta( $product, '_sg_measure_note' ) );
		if ( '' !== $note ) {
			echo '<div class="sg-measure-help">' . wp_kses_post( wpautop( $note ) ) . '</div>';
		}
		$total = '<p class="sg-measure-total" aria-live="polite"><span class="sgm-tl">' . esc_html( $this->text( 'price_label', __( 'Price:', 'shopglut' ) ) ) . '</span> <strong>—</strong></p>';
		$top   = 'top' === $this->text( 'total_place', 'bottom' );
		if ( $top ) {
			echo $total; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		if ( $c['sizes'] ) {
			if ( 'buttons' === $this->text( 'size_style', 'select' ) ) {
				echo '<div class="sgm-sizes" role="group" aria-label="' . esc_attr__( 'Ready size', 'shopglut' ) . '">';
				foreach ( $c['sizes'] as $size ) {
					echo '<button type="button" class="sg-m-pick" aria-pressed="false" data-size="' . esc_attr( implode( 'x', $size[1] ) ) . '">' . esc_html( $size[0] ) . '</button> ';
				}
				echo '</div>';
			} else {
				echo '<div class="sgm-sizes"><label class="sgm-f"><span class="sgm-l">' . esc_html__( 'Ready size', 'shopglut' ) . '</span> <select class="sg-m-size"><option value="">' . esc_html__( 'Own size', 'shopglut' ) . '</option>';
				foreach ( $c['sizes'] as $size ) {
					echo '<option value="' . esc_attr( implode( 'x', $size[1] ) ) . '">' . esc_html( $size[0] ) . '</option>';
				}
				echo '</select></label></div>';
			}
		}
		/**
		 * Before the size boxes of a calculator.
		 *
		 * @param WC_Product $product Product.
		 * @param array      $c       Calculator (see config()).
		 */
		do_action( 'shopglut_measure_before_fields', $product, $c );
		echo '<div class="sgm-fields">';
		foreach ( self::MODES[ $c['mode'] ][0] as $name ) {
			$unit  = 'amount' === $name ? self::unit_label( $c['unit'], $c['mode'] ) : self::unit_name( $c['unit'] );
			$fixed = $c['fixed'][ $name ] ?? 0;
			$low   = ! empty( $c['limits'][ $name ][0] ) ? $c['limits'][ $name ][0] : $c['dim_min'];
			$high  = ! empty( $c['limits'][ $name ][1] ) ? $c['limits'][ $name ][1] : $c['dim_max'];
			$step  = ! empty( $c['limits'][ $name ][2] ) ? $c['limits'][ $name ][2] : $c['step'];
			$slide = '';
			if ( ! $fixed && $high > $low && ! $c['ftin'] && $this->text( 'slider', 0 ) ) {
				/* translators: %s: name of the size. */
				$slide = '<input type="range" class="sg-m-slide" data-for="sg_m_' . esc_attr( $name ) . '" min="' . esc_attr( $low ) . '" max="' . esc_attr( $high ) . '" step="' . esc_attr( $step ? $step : 'any' ) . '" value="' . esc_attr( $low ) . '" aria-label="' . esc_attr( sprintf( __( '%s slider', 'shopglut' ), $labels[ $name ] ) ) . '">';
			}
			$this->box(
				$labels[ $name ],
				$unit,
				'<input type="number" step="' . esc_attr( $step ? $step : 'any' ) . '" min="' . esc_attr( $c['ftin'] ? 0 : $low ) . '"' . ( $high ? ' max="' . esc_attr( $high ) . '"' : '' ) . ' name="sg_m_' . esc_attr( $name ) . '"' . ( $fixed ? ' value="' . esc_attr( $fixed ) . '" readonly' : ' required' ) . '>',
				'sgm-dim',
				$slide
			);
			if ( $c['ftin'] && ! $fixed && 'amount' !== $name ) {
				$this->box( $labels[ $name ], 'in', '<input type="number" step="any" min="0" max="11.999" name="sg_m_' . esc_attr( $name ) . '_in">' );
			}
		}
		if ( 'amount' === $c['mode'] ) {
			if ( $c['pack'] > 0 ) {
				echo '<div class="sgm-f sgm-packs"><span class="sgm-l">' . esc_html( $c['pack_name'] ? $c['pack_name'] : __( 'Packs', 'shopglut' ) ) . '</span> <span class="sgm-step"><button type="button" class="sg-m-minus" aria-label="' . esc_attr__( 'One pack less', 'shopglut' ) . '">−</button> <input type="number" class="sg-m-packs" min="1" step="1" aria-label="' . esc_attr( $c['pack_name'] ? $c['pack_name'] : __( 'Packs', 'shopglut' ) ) . '"> <button type="button" class="sg-m-plus" aria-label="' . esc_attr__( 'One pack more', 'shopglut' ) . '">+</button></span></div>';
			}
			if ( $this->text( 'room_helper', 1 ) ) {
				echo '<details class="sg-m-room"><summary>' . esc_html__( 'Work it out from the room size', 'shopglut' ) . '</summary>';
				$this->box( $labels['width'], self::unit_name( $c['unit'] ), '<input type="number" step="any" min="0" class="sg-m-rw">' );
				$this->box( $labels['length'], self::unit_name( $c['unit'] ), '<input type="number" step="any" min="0" class="sg-m-rl">' );
				echo '</details>';
			}
		}
		echo '</div>';

		if ( $c['fields'] || $c['extras'] || ( $c['waste'] > 0 && $c['waste_ask'] ) ) {
			echo '<div class="sgm-more">';
			foreach ( $c['fields'] as $field ) {
				$this->box( $field['label'], '', '<input type="' . ( $field['text'] ? 'text' : 'number' ) . '"' . ( $field['text'] ? ' maxlength="200"' : ' step="any" min="0" data-var="' . esc_attr( $field['name'] ) . '" value="' . esc_attr( $field['default'] ) . '"' ) . ' name="sg_m_field[' . esc_attr( $field['name'] ) . ']">' );
			}
			/** "select", "radio" or "cards" for the lists of paid extras. */
			$style = (string) apply_filters( 'shopglut_measure_extra_style', $this->text( 'extra_style', 'select' ), $product );
			$cost  = static function ( $n ) use ( $tax ) {
				return $n ? ' (+' . html_entity_decode( wp_strip_all_tags( wc_price( $tax( $n ) ) ) ) . ')' : '';
			};
			foreach ( $c['extras'] as $i => $extra ) {
				if ( $extra['list'] && in_array( $style, array( 'radio', 'cards' ), true ) ) {
					echo '<fieldset class="sg-m-radios' . ( 'cards' === $style ? ' is-cards' : '' ) . '"><legend>' . esc_html( $extra['label'] ) . '</legend>';
					foreach ( $extra['choices'] as $j => $choice ) {
						$html = esc_html( $choice[0] . $cost( $choice[1] ) );
						/** A choice's label: add a picture or colour. Callbacks escape what they add. */
						$html = (string) apply_filters( 'shopglut_measure_choice_html', $html, $choice[0], $product );
						echo '<label class="sgm-choice"><input type="radio" name="sg_m_extra[' . (int) $i . ']" value="' . (int) $j . '"' . checked( 0, $j, false ) . '> <span>' . $html . '</span></label> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					echo '</fieldset>';
				} elseif ( $extra['list'] ) {
					echo '<label class="sgm-f"><span class="sgm-l">' . esc_html( $extra['label'] ) . '</span> <select name="sg_m_extra[' . (int) $i . ']">';
					foreach ( $extra['choices'] as $j => $choice ) {
						echo '<option value="' . (int) $j . '">' . esc_html( $choice[0] . $cost( $choice[1] ) ) . '</option>';
					}
					echo '</select></label> ';
				} else {
					echo '<label class="sgm-f is-check"><input type="checkbox" name="sg_m_extra[' . (int) $i . ']" value="0"> <span>' . esc_html( $extra['label'] . $cost( $extra['choices'][0][1] ) ) . '</span></label> ';
				}
			}
			if ( $c['waste'] > 0 && $c['waste_ask'] ) {
				/* translators: %s: percent. */
				echo '<label class="sgm-f is-check"><input type="checkbox" name="sg_m_waste" value="1"> <span>' . esc_html( sprintf( __( 'Add %s%% for cutting and waste', 'shopglut' ), (float) $c['waste'] ) ) . '</span></label>';
			}
			echo '</div>';
		}
		$info = array();
		if ( $c['waste'] > 0 && ! $c['waste_ask'] ) {
			/* translators: %s: percent. */
			$info[] = sprintf( __( 'Includes %s%% extra for cutting and waste.', 'shopglut' ), (float) $c['waste'] );
		}
		if ( $c['pack'] > 0 ) {
			$info[] = '1 ' . ( $c['pack_name'] ? $c['pack_name'] : __( 'pack', 'shopglut' ) ) . ' = ' . (float) $c['pack'] . ' ' . self::unit_label( $c['price_unit'], $c['mode'] );
			if ( $product->is_type( 'simple' ) && $product->managing_stock() ) {
				/* translators: %s: amount and unit. */
				$info[] = sprintf( __( '%s in stock', 'shopglut' ), round( $product->get_stock_quantity() * $c['pack'], 2 ) . ' ' . self::unit_label( $c['price_unit'], $c['mode'] ) );
			}
		}
		if ( $info ) {
			echo '<p class="sgm-info"><small>' . implode( '<br>', array_map( 'esc_html', $info ) ) . '</small></p>';
		}
		echo '<p class="sg-measure-note" role="status"></p><ul class="sg-measure-lines"></ul>';
		echo ( $top ? '' : $total ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		if ( $popup ) {
			echo '<button type="button" class="button alt sg-measure-done">' . esc_html__( 'Done', 'shopglut' ) . '</button></dialog></div>';
		}
	}

	/** The cart line being edited, only if it is in this visitor's cart and is this product. */
	public function editing( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reads the visitor's own cart.
		$key  = isset( $_GET['sg_edit'] ) ? sanitize_key( wp_unslash( $_GET['sg_edit'] ) ) : '';
		$item = $key && WC()->cart ? WC()->cart->get_cart_item( $key ) : array();
		if ( empty( $item['sg_measure'] ) || (int) $item['product_id'] !== $product->get_id() ) {
			return null;
		}
		$m = $item['sg_measure'];
		// The chosen extras (by their place in the list) and the typed fields come back too.
		$config = $this->config( $product );
		$picks  = array();
		foreach ( $config['extras'] as $i => $extra ) {
			foreach ( (array) ( $m['extras'] ?? array() ) as $chosen ) {
				if ( $chosen[0] !== $extra['label'] ) {
					continue;
				}
				foreach ( $extra['choices'] as $j => $choice ) {
					if ( $choice[0] === $chosen[1] ) {
						$picks[ $i ] = $j;
					}
				}
			}
		}
		$fields = array();
		foreach ( $config['fields'] as $field ) {
			foreach ( (array) ( $m['notes'] ?? array() ) as $note ) {
				if ( $note[0] === $field['label'] ) {
					$fields[ $field['name'] ] = $note[1];
				}
			}
		}
		return array( 'key' => $key, 'width' => $m['width'], 'length' => $m['length'], 'height' => $m['height'], 'amount' => $m['typed'], 'picks' => (object) $picks, 'fields' => (object) $fields, 'quantity' => (float) $item['quantity'] );
	}

	public function edit_link( $name, $item, $key ) {
		if ( isset( $item['sg_measure'] ) && is_cart() ) {
			$name .= ' <a class="sg-measure-edit" href="' . esc_url( add_query_arg( 'sg_edit', $key, get_permalink( $item['product_id'] ) ) ) . '">' . esc_html__( 'Edit size', 'shopglut' ) . '</a>';
		}
		return $name;
	}

	/** Adding from "Edit size" takes the place of the old line. */
	public function replace_edited( $new_key, $product_id, $quantity, $variation_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- add to cart form, visitor's own cart.
		$old  = isset( $_REQUEST['sg_edit'] ) ? sanitize_key( wp_unslash( $_REQUEST['sg_edit'] ) ) : '';
		$item = $old ? WC()->cart->get_cart_item( $old ) : array();
		if ( empty( $item['sg_measure'] ) || (int) $item['product_id'] !== (int) $product_id ) {
			return;
		}
		if ( $old === $new_key ) {
			// Nothing changed in the size: WooCommerce added to the same line, so set what was asked.
			WC()->cart->set_quantity( $old, $quantity );
		} else {
			WC()->cart->remove_cart_item( $old );
		}
	}

	/** A setting: of the template used for the product (else for the page's own), or of the store. */
	private function text( $key, $default, $product = null ) {
		if ( ! $product ) {
			return shopglut_get_module_setting( 'measurement-price', $key, $default );
		}
		return ShopGlut_Measure_Templates::for_product(
			$product,
			static function () use ( $key, $default ) {
				return shopglut_get_module_setting( 'measurement-price', $key, $default );
			}
		);
	}

	public function validate( $ok, $product_id ) {
		$p = wc_get_product( $product_id );
		if ( $this->mode( $p ) ) {
			$m = $this->posted( $p );
			if ( ! is_array( $m ) ) {
				wc_add_notice( $m ? $m : __( 'Please enter the size.', 'shopglut' ), 'error' );
				return false;
			}
		}
		return $ok;
	}

	public function cart_data( $data, $product_id ) {
		$p = wc_get_product( $product_id );
		$m = $this->mode( $p ) ? $this->posted( $p ) : null;
		if ( is_array( $m ) ) {
			$data['sg_measure'] = $m;
		}
		return $data;
	}

	public function set_prices( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( isset( $item['sg_measure'] ) && $item['data'] instanceof WC_Product ) {
				$base = (float) wc_get_product( $item['data']->get_id() )->get_price();
				$item['data']->set_price( $this->price_of( $item['product_id'], $base, $item['sg_measure'] ) );
			}
		}
	}

	private function label( $m ) {
		$sizes = array();
		foreach ( self::MODES[ $m['mode'] ][0] ?? array() as $name ) {
			$sizes[] = 'amount' === $name ? ( $m['typed'] ?? 0 ) : $m[ $name ];
		}
		$text  = count( $sizes ) > 1 ? implode( ' × ', $sizes ) . ' ' . $m['unit'] . ' = ' : '';
		$text .= round( $m['amount'], 3 ) . ' ' . self::unit_label( $m['price_unit'] ?? $m['unit'], $m['mode'] );
		$text .= ! empty( $m['packs'] ) ? ' (' . $m['packs'] . ' × ' . ( ! empty( $m['pack_name'] ) ? $m['pack_name'] : __( 'pack', 'shopglut' ) ) . ')' : '';
		foreach ( (array) ( $m['notes'] ?? array() ) as $note ) {
			$text .= ', ' . $note[0] . ': ' . $note[1];
		}
		foreach ( (array) ( $m['extras'] ?? array() ) as $extra ) {
			$text .= ', ' . $extra[0] . ( $extra[0] !== $extra[1] ? ': ' . $extra[1] : '' );
		}
		return $text;
	}

	public function item_data( $data, $item ) {
		if ( isset( $item['sg_measure'] ) ) {
			$data[] = array( 'key' => __( 'Size', 'shopglut' ), 'value' => esc_html( $this->label( $item['sg_measure'] ) ) );
		}
		return $data;
	}

	public function order_meta( $line, $key, $values ) {
		if ( isset( $values['sg_measure'] ) ) {
			$m = $values['sg_measure'];
			$line->add_meta_data( __( 'Size', 'shopglut' ), $this->label( $m ) );
			$line->add_meta_data( '_sg_measure_amount', (float) $m['amount'] );
			$line->add_meta_data( '_sg_measure_unit', self::unit_label( $m['price_unit'] ?? $m['unit'], $m['mode'] ) );
		}
	}

	public function price_html( $html, $p ) {
		if ( ! $this->mode( $p ) ) {
			return $html;
		}
		$c = $this->config( $p->is_type( 'variation' ) ? wc_get_product( $p->get_parent_id() ) : $p );
		// With a size table or a formula the price is not per unit.
		if ( $c['matrix'] || '' !== $c['formula'] ) {
			return $html;
		}
		$unit = self::unit_label( $c['price_unit'], $c['mode'] );
		$name = $c['pack_name'] ? $c['pack_name'] : __( 'pack', 'shopglut' );
		$html = $html . ' <small>/ ' . esc_html( $c['per_pack'] ? $name : $unit ) . '</small>';
		$base = $p->is_type( 'variable' ) ? 0 : (float) wc_get_price_to_display( $p );
		if ( $c['pack'] > 0 && $base > 0 && $this->text( 'pack_price', 1, $p ) ) {
			// The other price: per pack when sold by the unit, per unit when sold by the pack.
			$other = $c['per_pack'] ? $base / $c['pack'] : $base * $c['pack'];
			$html .= ' <small class="sg-measure-other">(' . wc_price( $other ) . ' / ' . esc_html( $c['per_pack'] ? $unit : $name ) . ')</small>';
		}
		return $html;
	}

	public function loop_url( $url, $p ) {
		return $this->mode( $p ) ? $p->get_permalink() : $url;
	}

	public function no_ajax( $supports, $feature, $p ) {
		return ( 'ajax_add_to_cart' === $feature && $this->mode( $p ) ) ? false : $supports;
	}

	public function products_menu() {
		ShopGlut_Admin::add_tab( 'measurement-price', __( 'Measured products', 'shopglut' ), 'edit_products', 'products', array( $this, 'products_screen' ) );
	}

	public function products_screen() {
		$pick  = isset( $_GET['of'] ) ? sanitize_key( wp_unslash( $_GET['of'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a list filter.
		$pick  = isset( self::MODES[ $pick ] ) ? $pick : '';
		$ids   = ShopGlut_Measure_Calculators::products( $pick );
		$modes = '<label class="sg-ui-field"><span>' . esc_html__( 'Measured by', 'shopglut' ) . '</span><select name="of"><option value="">' . esc_html__( 'Any', 'shopglut' ) . '</option>';
		foreach ( array_keys( self::MODES ) as $mode ) {
			$modes .= '<option value="' . esc_attr( $mode ) . '"' . selected( $pick, $mode, false ) . '>' . esc_html( ucfirst( $mode ) ) . '</option>';
		}
		ShopGlut_Screen::open( __( 'Measured products', 'shopglut' ), __( 'Products sold with a calculator.', 'shopglut' ) );
		ShopGlut_Screen::card();
		ShopGlut_Lists::show(
			array(
				'module' => 'measurement-price',
				'tab'    => 'products',
				'query'  => array( 'post__in' => $ids ? $ids : array( 0 ) ),
				'filter' => $modes . '</select></label>',
				'head'   => array( __( 'Product', 'shopglut' ), __( 'Measured by', 'shopglut' ) ),
				'row'    => function ( $product ) {
					$mode = $this->mode( $product );
					return array( ShopGlut_Lists::product_link( $product ), $mode ? esc_html( $mode . ' · ' . $this->price_unit( $product ) . self::sup( $mode ) ) : '—' );
				},
				'empty'  => __( 'No product is measured.', 'shopglut' ),
			)
		);
		ShopGlut_Screen::close();
	}
}

return 'ShopGlut_Module_Measurement_Price';
