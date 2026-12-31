<?php
/**
 * What a module needs to use the template kit. Its info() also has layouts, single_design and wide_cards on, and its
 * boot() calls $this->kit()->boot() first.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Kit_Module trait.
 */
trait ShopGlut_Kit_Module {

	/** @return ShopGlut_Kit */
	public function kit() {
		return ShopGlut_Kit::of( $this );
	}

	/** Every option of the module. The kit leaves only those of the store on the Settings tab. */
	public function settings_sections() {
		$this->kit();
		return $this->schema( $this->dir . 'settings/options.php', 'options' );
	}

	/** @return array */
	public function templates() {
		return $this->kit()->templates();
	}

	/** The Customize screen. */
	public function layout_sections( $template, $layout ) {
		return $this->kit()->sections( array( 'template' => $template ) + (array) $layout );
	}
}
