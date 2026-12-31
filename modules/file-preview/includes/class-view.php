<?php
/**
 * File Preview markup: the file list, the gallery and the card button. Everything is escaped here.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_File_Preview_View class.
 */
class ShopGlut_File_Preview_View {

	/** Looks of the file list: id => array( label, layout, open mode it needs ). */
	public static function list_looks() {
		return array(
			'classic' => array( __( 'List with icons', 'shopglut' ), 'list', '' ),
			'cards'   => array( __( 'Cards', 'shopglut' ), 'grid', '' ),
			'pills'   => array( __( 'Pill buttons', 'shopglut' ), 'buttons', '' ),
			'hero'    => array( __( 'Viewer first, files under it', 'shopglut' ), 'buttons', 'inline' ),
			'sidebar' => array( __( 'Files on the left, viewer on the right', 'shopglut' ), 'list', 'inline' ),
			'lines'   => array( __( 'Lines between the files', 'shopglut' ), 'list', '' ),
			'tiles'   => array( __( 'Tiles with large icons', 'shopglut' ), 'grid', '' ),
		);
	}

	/** Looks of the gallery with pictures and files: id => label. */
	public static function gallery_looks() {
		return array(
			'below' => __( 'Thumbnails below, with a caption', 'shopglut' ),
			'left'  => __( 'Thumbnails on the left, with file badges', 'shopglut' ),
			'right' => __( 'Thumbnails on the right, with buttons', 'shopglut' ),
			'grid'  => __( 'Photos and files in two groups', 'shopglut' ),
			'dots'  => __( 'Slider with arrows and dots', 'shopglut' ),
		);
	}

	/** Looks of the card button: id => array( label, kind ). */
	public static function button_looks() {
		return array(
			'solid'   => array( __( 'Filled button', 'shopglut' ), 'button' ),
			'outline' => array( __( 'Outline button', 'shopglut' ), 'button' ),
			'icon'    => array( __( 'Round icon', 'shopglut' ), 'icon' ),
			'link'    => array( __( 'Text link', 'shopglut' ), 'link' ),
			'block'   => array( __( 'Full width button', 'shopglut' ), 'button' ),
		);
	}

	/** File type icon. */
	private static function icon( $group, $ext ) {
		return '<span class="sgfp-icon sgfp-icon-' . esc_attr( $group ) . '" aria-hidden="true"><svg viewBox="0 0 32 40" width="28" height="35"><path d="M4 0h17l11 11v25a4 4 0 0 1-4 4H4a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4z" fill="currentColor"/><path d="M21 0v7a4 4 0 0 0 4 4h7z" fill="#fff" opacity=".45"/></svg><span class="sgfp-icon-ext">' . esc_html( strtoupper( substr( $ext, 0, 4 ) ) ) . '</span></span>';
	}

	/** "PDF · 2 MB". */
	private static function meta( $file, $size = true ) {
		return strtoupper( $file['ext'] ) . ( $size && $file['size'] ? ' · ' . $file['size'] : '' );
	}

	/**
	 * The file list, with the viewer under it when files open in the page.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $files   Viewer files.
	 * @param array      $args    look, mode (inline | modal), heading, icons, sizes.
	 * @return string
	 */
	public static function section( $product, $files, $args ) {
		$looks = self::list_looks();
		$id    = isset( $looks[ $args['look'] ] ) ? $args['look'] : 'classic';
		$look  = $looks[ $id ];
		$mode  = $look[2] ? $look[2] : ( 'modal' === $args['mode'] ? 'modal' : 'inline' );
		$items = '';
		foreach ( $files as $i => $file ) {
			$items .= '<li><button type="button" class="sgfp-file" data-key="' . esc_attr( $file['key'] ) . '" data-group="' . esc_attr( $file['group'] ) . '" aria-pressed="false">'
				. ( $args['icons'] && 'buttons' !== $look[1] ? self::icon( $file['group'], $file['ext'] ) : '' )
				. '<span class="sgfp-file-main"><span class="sgfp-file-label">' . esc_html( $file['label'] ) . '</span><span class="sgfp-file-meta">' . esc_html( self::meta( $file, $args['sizes'] ) ) . '</span></span>'
				. '<span class="sgfp-file-action">' . esc_html__( 'Preview', 'shopglut' ) . '</span></button></li>';
		}
		return '<div ' . ShopGlut_Kit::box( 'file-preview', 'sgfp sgfp-section sgfp-tpl-' . $id . ' sgfp-layout-' . $look[1] . ' sgfp-mode-' . $mode ) . ' data-sgfp-product="' . (int) $product->get_id() . '" data-mode="' . esc_attr( $mode ) . '">'
			. ( '' !== $args['heading'] ? '<h3 class="sgfp-heading">' . esc_html( $args['heading'] ) . '</h3>' : '' )
			. '<ul class="sgfp-files" role="list">' . $items . '</ul>'
			. ( 'inline' === $mode ? '<div class="sgfp-stage" hidden></div>' : '' ) . '</div>';
	}

	/**
	 * One gallery with the product pictures and the files.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $files   Viewer files.
	 * @param string     $look    Look.
	 * @param bool       $first   Files before the pictures.
	 * @return string
	 */
	public static function gallery( $product, $files, $look, $first ) {
		$look   = array_key_exists( $look, self::gallery_looks() ) ? $look : 'below';
		$photos = '';
		foreach ( array_unique( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) ) ) as $id ) {
			$src = (string) wp_get_attachment_image_url( $id, 'woocommerce_single' );
			if ( ! $src ) {
				continue;
			}
			$alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$label   = '' !== $alt ? $alt : get_the_title( $id );
			$thumb   = (string) wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' );
			$photos .= '<li class="sgfp-li-image"><button type="button" class="sgfp-thumb sgfp-thumb-image" data-key="img-' . (int) $id . '" data-group="image" data-src="' . esc_url( $src ) . '" data-zoom="' . esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ) . '" data-label="' . esc_attr( $label ) . '" data-meta="' . esc_attr__( 'Photo', 'shopglut' ) . '" aria-pressed="false" aria-label="' . esc_attr( $label ) . '"><img src="' . esc_url( $thumb ? $thumb : $src ) . '" alt="" loading="lazy"></button></li>';
		}
		$docs = '';
		$exts = array();
		foreach ( $files as $file ) {
			$exts[ strtoupper( substr( $file['ext'], 0, 4 ) ) ] = $file['group'];
			$docs .= '<li class="sgfp-li-file"><button type="button" class="sgfp-thumb sgfp-thumb-file" data-key="' . esc_attr( $file['key'] ) . '" data-group="' . esc_attr( $file['group'] ) . '" data-label="' . esc_attr( $file['label'] ) . '" data-meta="' . esc_attr( self::meta( $file ) ) . '" aria-pressed="false" aria-label="' . esc_attr( $file['label'] . ' · ' . strtoupper( $file['ext'] ) ) . '" title="' . esc_attr( $file['label'] ) . '">' . self::icon( $file['group'], $file['ext'] ) . '</button></li>';
		}
		if ( $photos ) {
			$photos = '<li class="sgfp-g-group" aria-hidden="true">' . esc_html__( 'Photos', 'shopglut' ) . '</li>' . $photos;
			$docs   = '<li class="sgfp-g-group" aria-hidden="true">' . esc_html__( 'Files', 'shopglut' ) . '</li>' . $docs;
		}
		/* translators: %d: number of files */
		$badges = '<span class="sgfp-g-badge">' . esc_html( sprintf( _n( '%d file', '%d files', count( $files ), 'shopglut' ), count( $files ) ) ) . '</span>';
		foreach ( array_slice( $exts, 0, 4, true ) as $ext => $group ) {
			$badges .= '<span class="sgfp-chip sgfp-chip-' . esc_attr( $group ) . '">' . esc_html( $ext ) . '</span>';
		}
		return '<div ' . ShopGlut_Kit::box( 'file-preview', 'sgfp sgfp-section sgfp-gallery sgfp-gtpl-' . $look ) . ' data-sgfp-product="' . (int) $product->get_id() . '" data-mode="inline">'
			. '<div class="sgfp-g-badges" aria-hidden="true">' . $badges . '</div><div class="sgfp-stage"></div>'
			. '<div class="sgfp-g-caption"><b class="sgfp-g-title"></b><span class="sgfp-g-meta"></span></div>'
			. '<div class="sgfp-g-actions"><button type="button" class="sgfp-g-act" data-act="full">' . esc_html__( 'Full screen', 'shopglut' ) . '</button><button type="button" class="sgfp-g-act" data-act="open">' . esc_html__( 'Open in new tab', 'shopglut' ) . '</button></div>'
			. '<div class="sgfp-g-progress" aria-hidden="true"><i></i></div>'
			. '<ul class="sgfp-thumbs" role="list">' . ( $first ? $docs . $photos : $photos . $docs ) . '</ul></div>';
	}

	/**
	 * The button that opens the popup.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $look    Look.
	 * @param string     $text    Text.
	 * @return string
	 */
	public static function button( $product, $look, $text ) {
		$looks = self::button_looks();
		$look  = isset( $looks[ $look ] ) ? $look : 'solid';
		$kind  = $looks[ $look ][1];
		$text  = '' !== $text ? $text : __( 'Preview', 'shopglut' );
		$eye   = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M12 5C6.5 5 2.7 9.3 1.5 11.4a1.2 1.2 0 0 0 0 1.2C2.7 14.7 6.5 19 12 19s9.3-4.3 10.5-6.4a1.2 1.2 0 0 0 0-1.2C21.3 9.3 17.5 5 12 5zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9zm0-2.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>';
		/* translators: 1: button text, 2: product name */
		$label = sprintf( __( '%1$s: %2$s', 'shopglut' ), $text, $product->get_name() );
		return '<span class="sgfp sgfp-card sgfp-ctpl-' . esc_attr( $look ) . '"><button type="button" class="sgfp-btn sgfp-btn-' . esc_attr( $kind ) . '" data-sgfp-open="modal" data-sgfp-product="' . (int) $product->get_id() . '" aria-haspopup="dialog" aria-label="' . esc_attr( $label ) . '">'
			. ( 'link' === $kind ? '' : $eye ) . ( 'icon' === $kind ? '' : '<span>' . esc_html( $text ) . '</span>' ) . '</button></span>';
	}
}
