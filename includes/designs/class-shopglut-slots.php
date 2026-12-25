<?php
/**
 * Module places on page designs.
 *
 * A page design has places ("slots") for module parts: the wishlist button, badges, the size chart, filters
 * and so on. While a design page is drawn, a module that fills places shows its part only there:
 *
 *   - the design asks for a place with ShopGlut_Slots::draw(), and the modules that fill it print their part;
 *   - the module's own WooCommerce hooks stay silent (held()), so nothing appears twice, in another spot,
 *     or on a design without a place for it;
 *   - where a design has a simple part of its own (sale flag, countdown, filter widgets), the module takes
 *     that place over as soon as it has something to show there (controls()).
 *
 * A module says what it fills with ShopGlut_Module::design_slots(). Pages that are not page designs are not
 * touched: there the module's own hooks work as usual.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Slots class.
 */
class ShopGlut_Slots {

	/**
	 * The design page being drawn.
	 *
	 * @var ShopGlut_Design_View|null
	 */
	private static $view = null;

	/**
	 * Modules that are drawing into a place right now.
	 *
	 * @var string[]
	 */
	private static $drawing = array();

	/**
	 * A design page starts drawing.
	 *
	 * @param ShopGlut_Design_View $view View.
	 * @return void
	 */
	public static function open( $view ) {
		self::$view = $view;
	}

	/**
	 * The design page is finished.
	 *
	 * @return void
	 */
	public static function close() {
		self::$view    = null;
		self::$drawing = array();
	}

	/**
	 * Whether a design page is being drawn.
	 *
	 * @return bool
	 */
	public static function is_open() {
		return null !== self::$view;
	}

	/**
	 * Let modules draw outside a design's places (a theme asked for them).
	 *
	 * @param string[] $modules  Module IDs.
	 * @param callable $callback Draws.
	 * @return mixed What the callback returns.
	 */
	public static function during( $modules, $callback ) {
		$before        = self::$drawing;
		self::$drawing = array_merge( $before, $modules );
		try {
			return call_user_func( $callback );
		} finally {
			self::$drawing = $before;
		}
	}

	/**
	 * Whether a module's own hooks must stay silent: a design page is being drawn and this output is not
	 * going into one of its places, or the theme places the module itself (ShopGlut_Theme_Hooks::placed()).
	 *
	 * @param string $module Module ID.
	 * @return bool
	 */
	public static function held( $module ) {
		if ( in_array( $module, self::$drawing, true ) ) {
			return false;
		}
		return null !== self::$view || ShopGlut_Theme_Hooks::placed( $module );
	}

	/**
	 * The enabled modules that fill a place.
	 *
	 * @param string $slot Slot.
	 * @return array module ID => array( module, callable ).
	 */
	private static function fillers( $slot ) {
		$out = array();
		foreach ( ShopGlut_Modules::instance()->all() as $id => $module ) {
			if ( ! shopglut_module_enabled( $id ) || ShopGlut_Design_Modules::hidden( $id ) ) {
				continue;
			}
			$slots = $module->design_slots();
			if ( isset( $slots[ $slot ] ) && is_callable( $slots[ $slot ] ) ) {
				$out[ $id ] = array( $module, $slots[ $slot ] );
			}
		}
		return $out;
	}

	/**
	 * Whether a module takes this place over, so the design leaves out its own simple version.
	 *
	 * @param string $slot Slot.
	 * @return bool
	 */
	public static function controls( $slot ) {
		if ( ! self::$view || ! self::$view->has_slot( $slot ) ) {
			return false;
		}
		foreach ( self::fillers( $slot ) as $filler ) {
			if ( $filler[0]->design_slot_ready( $slot ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * What the modules show in a place of the current design ('' when the design has no such place).
	 *
	 * @param string          $slot    Slot.
	 * @param WC_Product|null $product Product of the place, if it belongs to one.
	 * @param mixed           $part    Which spot of the place (a position name) or its subject (an order).
	 * @return string
	 */
	public static function draw( $slot, $product = null, $part = '' ) {
		$view = self::$view;
		if ( ! $view || ! $view->has_slot( $slot ) ) {
			return '';
		}
		$old = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		if ( $product ) {
			$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
		$out = '';
		foreach ( self::fillers( $slot ) as $id => $filler ) {
			self::$drawing[] = $id;
			ob_start();
			$returned = call_user_func( $filler[1], $product, $view, $part );
			$out     .= ob_get_clean() . ( is_string( $returned ) ? $returned : '' );
			array_pop( self::$drawing );
		}
		$GLOBALS['product'] = $old; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		return trim( $out );
	}
}
