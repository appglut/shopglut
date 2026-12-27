<?php
/**
 * Wishlist settings saved by versions up to 2.8.0, brought up to date (see ShopGlut_Module_Wishlist::upgrade()).
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'shopglut_wishlist_upgrade_settings' ) ) {
	/**
	 * Bring saved settings up to date.
	 *
	 * @param array $saved Saved settings.
	 * @param array $icons Icons of the picker.
	 * @return array
	 */
	function shopglut_wishlist_upgrade_settings( $saved, $icons ) {
		$menu = 'wishlist-page-menu-';
		// Options that did nothing, with the default they were saved with.
		$idle = array(
			'wishlist-locked-background'                => '#dd3333',
			'wishlist-locked-font-color'                => '#fff',
			'wishlist-locked-icon-color'                => '#fff',
			'wishlist-page-body-color'                  => '#fff',
			'wishlist-page-body-hover-color'            => '#f1f1f1',
			'wishlist-page-body-odd-color'              => '#fff',
			'wishlist-page-body-even-color'             => '#fff',
			'wishlist-page-table-body-font-color'       => '#000',
			'social-share-container-margin'             => array( 'top' => 20, 'right' => 0, 'bottom' => 20, 'left' => 0 ),
			'social-share-container-padding'            => array( 'top' => 15, 'right' => 15, 'bottom' => 15, 'left' => 15 ),
			'social-share-title-color'                  => '#333333',
			'social-share-title-font-size'              => array( 'width' => 16 ),
			'social-share-button-size'                  => array( 'width' => 40, 'height' => 40 ),
			'social-share-button-spacing'               => array( 'width' => 8 ),
			'social-share-button-border-radius'         => array( 'width' => 5 ),
			'social-share-facebook-color'               => '#1877f2',
			'social-share-twitter-color'                => '#1da1f2',
			'social-share-whatsapp-color'               => '#25d366',
			'social-share-pinterest-color'              => '#bd081c',
			'social-share-linkedin-color'               => '#0077b5',
			'social-share-telegram-color'               => '#0088cc',
			'social-share-email-color'                  => '#666666',
			'social-share-icon-color'                   => '#ffffff',
			'social-share-button-hover-opacity'         => 80,
			$menu . 'button-text-color'                 => '#000000',
			$menu . 'button-icon-color'                 => '#000000',
			$menu . 'button-background-color'           => '#ffffff',
			$menu . 'button-text-margin'                => array( 'top' => 5, 'right' => 5, 'bottom' => 5, 'left' => 5 ),
			$menu . 'button-padding'                    => array( 'top' => 8, 'right' => 12, 'bottom' => 8, 'left' => 12 ),
			$menu . 'button-font-size'                  => 14,
			$menu . 'button-font-weight'                => '500',
			$menu . 'icon-size'                         => 16,
			$menu . 'button-border-radius'              => 4,
			$menu . 'button-border-width'               => 0,
			$menu . 'button-border-color'               => '#cccccc',
			$menu . 'elements-gap'                      => 8,
			$menu . 'button-hover-bg-color'             => '#f5f5f5',
			$menu . 'button-hover-text-color'           => '#000000',
			$menu . 'button-hover-icon-color'           => '#000000',
			$menu . 'button-transition-duration'        => 300,
			$menu . 'button-hover-transform'            => 1,
			$menu . 'counter-bubble-font-size'          => 12,
			$menu . 'counter-bubble-min-width'          => 18,
		);
		foreach ( array( 'product', 'shop', 'archive' ) as $context ) {
			$idle[ 'wishlist-' . $context . '-wishlist-button-width' ] = array( 'width' => 175 );
			$idle[ 'wishlist-' . $context . '-button-padding' ]        = array( 'top' => 15, 'right' => 20, 'bottom' => 15, 'left' => 20 );
			$idle[ 'wishlist-' . $context . '-button-margin' ]         = array( 'top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0 );
		}
		foreach ( $idle as $key => $default ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				continue;
			}
			$value = $saved[ $key ];
			if ( is_array( $default ) ) {
				$same = is_array( $value );
				foreach ( $default as $part => $number ) {
					$same = $same && (float) ( $value[ $part ] ?? 0 ) === (float) $number;
				}
			} else {
				$same = is_scalar( $value ) && strtolower( (string) $value ) === (string) $default;
			}
			if ( $same ) {
				unset( $saved[ $key ] );
			}
		}

		// The menu text was asked twice; the second one was used.
		if ( ! empty( $saved[ $menu . 'button-text' ] ) ) {
			$saved['wishlist-menu-btn-text'] = $saved[ $menu . 'button-text' ];
		}
		unset( $saved[ $menu . 'button-text' ], $saved['linkedin-share-title'], $saved['wishlist-page-subscription-btn-color'], $saved['wishlist-page-subscription-btn-font-color'] );

		$fields = array( 'wishlist-require-login-btn-icon' => 'lock', 'wishlist-menu-btn-icon' => 'heart' );
		foreach ( array( 'product', 'shop', 'archive' ) as $context ) {
			$fields[ 'wishlist-' . $context . '-icon' ]       = 'heart';
			$fields[ 'wishlist-' . $context . '-added-icon' ] = 'heart-solid';
		}
		require_once dirname( __DIR__ ) . '/frontend/class-shopglut-wishlist.php';
		foreach ( $fields as $key => $fallback ) {
			if ( isset( $saved[ $key ] ) && '' !== $saved[ $key ] ) {
				$saved[ $key ] = ShopGlut_Wishlist::icon_key( $saved[ $key ], $fallback, $icons );
			}
		}
		return $saved;
	}
}
