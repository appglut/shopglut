<?php
/**
 * Make a video from a product: the browser draws a template on a canvas, records it and uploads the file.
 * Nothing leaves the site. Also takes the cover pictures grabbed from video frames.
 *
 * @package ShopGlut
 */

defined( 'ABSPATH' ) || exit;

/**
 * ShopGlut_Product_Video_Studio class.
 */
class ShopGlut_Product_Video_Studio {

	private $module;

	public function __construct( $module ) {
		$this->module = $module;
		add_action( 'wp_ajax_sg_video_upload', array( $this, 'upload' ) );
		add_action( 'wp_ajax_sg_video_data', array( $this, 'data' ) );
		add_action( 'shopglut_video_admin_tab_maker', array( $this, 'page' ) );
	}

	/** Save a recorded video or a grabbed picture; with a product, add the video to it. */
	public function upload() {
		check_ajax_referer( 'sg_video_upload' );
		$product_id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
		if ( ! current_user_can( 'upload_files' ) || ( $product_id && ! current_user_can( 'edit_post', $product_id ) ) || empty( $_FILES['file'] ) ) {
			wp_send_json_error( null, 403 );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$id = media_handle_upload( 'file', $product_id, array(), array( 'test_form' => false, 'mimes' => array( 'jpg' => 'image/jpeg', 'webm' => 'video/webm', 'mp4' => 'video/mp4' ) ) );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( $id->get_error_message(), 400 );
		}
		wp_send_json_success( array( 'url' => self::attach( $product_id, $id ), 'id' => $id ) );
	}

	/**
	 * Add an uploaded video file to a product.
	 *
	 * @param int $product_id Product (0: none).
	 * @param int $id         Attachment.
	 * @return string The file's address.
	 */
	public static function attach( $product_id, $id ) {
		$url     = (string) wp_get_attachment_url( $id );
		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( $product && wp_attachment_is( 'video', $id ) ) {
			$videos   = ShopGlut_Module_Product_Video::stored( $product );
			$videos[] = array( 'url' => $url, 'title' => '', 'poster' => (string) wp_get_attachment_image_url( $product->get_image_id(), 'large' ) );
			$product->update_meta_data( '_sg_videos', $videos );
			$product->delete_meta_data( ShopGlut_Module_Product_Video::META );
			$product->save();
		}
		return $url;
	}

	/** What a template shows about a product. */
	public function data() {
		check_ajax_referer( 'sg_video_upload' );
		$product = wc_get_product( isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0 );
		if ( ! $product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
			wp_send_json_error( null, 403 );
		}
		$images = array();
		foreach ( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) as $id ) {
			$images[] = (string) wp_get_attachment_image_url( $id, 'large' );
		}
		$plain = static function ( $price ) {
			return '' === (string) $price ? '' : html_entity_decode( wp_strip_all_tags( wc_price( $price ) ), ENT_QUOTES );
		};
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		wp_send_json_success(
			array(
				'title'    => $product->get_name(),
				'text'     => wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 24 ),
				'price'    => $plain( $product->get_price() ),
				'regular'  => $product->is_on_sale() ? $plain( $product->get_regular_price() ) : '',
				'category' => $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '',
				'shop'     => get_bloginfo( 'name' ),
				'images'   => $images,
			)
		);
	}

	public function page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		wp_enqueue_script( 'sg-video-studio', $this->module->url . 'assets/studio.js', array( 'jquery' ), filemtime( $this->module->dir . 'assets/studio.js' ), true );
		wp_localize_script(
			'sg-video-studio',
			'sgStudio',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'sg_video_upload' ),
				'text'  => array(
					'pick'    => __( 'Choose a product first.', 'shopglut' ),
					'making'  => __( 'Making the video. Keep this tab in front.', 'shopglut' ),
					'done'    => __( 'Saved and added to the product:', 'shopglut' ),
					'fail'    => __( 'The video could not be made or saved.', 'shopglut' ),
					'support' => __( 'This browser cannot record a video. Use Chrome, Edge or Firefox.', 'shopglut' ),
				),
			)
		);
		ShopGlut_Screen::card( __( 'Make a video', 'shopglut' ), __( 'The video is drawn and recorded in your browser, saved to the Media Library and added to the product.', 'shopglut' ), 'is-half' );
		echo '<form id="sg-studio"><table class="form-table"><tr><th><label for="sg-studio-products">' . esc_html__( 'Product', 'shopglut' ) . '</label></th><td><select id="sg-studio-products">';
		foreach ( wc_get_products( array( 'limit' => 300, 'status' => array( 'publish', 'draft' ), 'orderby' => 'date' ) ) as $product ) {
			echo '<option value="' . (int) $product->get_id() . '">' . esc_html( $product->get_name() ) . '</option>';
		}
		echo '</select></td></tr><tr><th><label for="sg-studio-template">' . esc_html__( 'Template', 'shopglut' ) . '</label></th><td><select id="sg-studio-template"></select></td></tr>';
		echo '<tr><th><label for="sg-studio-size">' . esc_html__( 'Size', 'shopglut' ) . '</label></th><td><select id="sg-studio-size"><option value="1280x720">16:9, 720p</option><option value="1920x1080">16:9, 1080p</option><option value="1080x1080">1:1</option></select></td></tr>';
		echo '<tr><th><label for="sg-studio-color">' . esc_html__( 'Background', 'shopglut' ) . '</label></th><td><input type="color" id="sg-studio-color" value="#14213d"> <label>' . esc_html__( 'Accent', 'shopglut' ) . ' <input type="color" id="sg-studio-accent" value="#fca311"></label></td></tr>';
		do_action( 'shopglut_video_studio_fields' );
		echo '</table><div class="sg-ui-row"><button type="button" class="button" id="sg-studio-preview">' . esc_html__( 'Preview', 'shopglut' ) . '</button> <button type="button" class="button button-primary" id="sg-studio-make">' . esc_html__( 'Make video', 'shopglut' ) . '</button> <span id="sg-studio-status" role="status"></span></div></form>';
		ShopGlut_Screen::card( __( 'Preview', 'shopglut' ), '', 'is-half' );
		echo '<canvas id="sg-studio-canvas" width="1280" height="720" style="display:block;width:100%;border-radius:10px;background:#1a1a2e"></canvas>';
	}
}
