<?php
/**
 * Plugin Name: VariantPix – Bulk Variation Images
 * Description: Assign one main image and multiple gallery images to all WooCommerce variations matching an attribute value.
 * Version: 1.5.13
 * Author: Riya Patel
 * Author URI: https://profiles.wordpress.org/riyapatelwork20/
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: variantpix-bulk-variation-images
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'WCBVI_Image_Only_Manager_153', false ) ) :
final class WCBVI_Image_Only_Manager_153 {
	const VERSION = '1.5.13';
	const NONCE = 'wcbvi153_nonce';
	const LEGACY_GALLERY_META = '_wcbvm_variation_gallery_ids';

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_wcbvi153_get_variations', array( $this, 'ajax_get_variations' ) );
		add_action( 'wp_ajax_wcbvi153_apply_images', array( $this, 'ajax_apply_images' ) );
	}

	private function is_product_editor() {
		if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) return false;
		$screen = get_current_screen();
		return $screen && 'product' === $screen->post_type && in_array( $screen->base, array( 'post', 'post-new' ), true );
	}

	public function enqueue_assets() {
		if ( ! $this->is_product_editor() || ! class_exists( 'WooCommerce' ) ) return;
		wp_enqueue_media();
		wp_enqueue_script( 'wcbvi153-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.js', array( 'jquery', 'media-editor' ), self::VERSION, true );
		wp_enqueue_style( 'wcbvi153-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), self::VERSION );
		wp_localize_script( 'wcbvi153-admin', 'WCBVI153', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( self::NONCE ),
			'strings' => array(
				'pending' => __( 'Unsaved changes', 'variantpix-bulk-variation-images' ),
                'noChanges' => __( 'No pending changes', 'variantpix-bulk-variation-images' ),
                'variations' => __( 'Variations:', 'variantpix-bulk-variation-images' ),
                'description' => __( 'Choose images for matching variations. Only explicitly changed fields are saved.', 'variantpix-bulk-variation-images' ),
				'mainTitle' => __( 'Select main image', 'variantpix-bulk-variation-images' ),
				'galleryTitle' => __( 'Select gallery images', 'variantpix-bulk-variation-images' ),
				'useMain' => __( 'Use this image', 'variantpix-bulk-variation-images' ),
				'useGallery' => __( 'Use selected images', 'variantpix-bulk-variation-images' ),
				'refresh' => __( 'Refresh variations', 'variantpix-bulk-variation-images' ),
				'discard' => __( 'Discard unsaved image selections?', 'variantpix-bulk-variation-images' ),
				'confirm' => __( 'Replace the selected image fields for all matching variations?', 'variantpix-bulk-variation-images' ),
				'mixed' => __( 'Mixed existing images', 'variantpix-bulk-variation-images' ),
				'clearMain' => __( 'Clear main image', 'variantpix-bulk-variation-images' ),
				'clearGallery' => __( 'Clear gallery images', 'variantpix-bulk-variation-images' ),
                'any' => __( 'Any', 'variantpix-bulk-variation-images' ),
				'title' => __( 'VariantPix – Bulk Variation Images', 'variantpix-bulk-variation-images' ),
				'loading' => __( 'Loading variations…', 'variantpix-bulk-variation-images' ),
				'noVariations' => __( 'No variations found. Create variations first, then refresh.', 'variantpix-bulk-variation-images' ),
				'chooseMain' => __( 'Select Main Image', 'variantpix-bulk-variation-images' ),
				'chooseGallery' => __( 'Select Gallery Images', 'variantpix-bulk-variation-images' ),
				'clear' => __( 'Clear', 'variantpix-bulk-variation-images' ),
				'galleryNone' => __( 'No gallery images selected', 'variantpix-bulk-variation-images' ),
				'galleryCount' => __( 'Gallery images:', 'variantpix-bulk-variation-images' ),
				'apply' => __( 'Apply Images to All Matching Variations', 'variantpix-bulk-variation-images' ),
				'applying' => __( 'Applying images…', 'variantpix-bulk-variation-images' ),
				'success' => __( 'Images have been assigned to all matching variations.', 'variantpix-bulk-variation-images' ),
				'error' => __( 'Could not apply images. Please try again.', 'variantpix-bulk-variation-images' ),
			),
		) );
	}

	private function verify_request() {
		if ( ! current_user_can( 'edit_products' ) ) wp_send_json_error( array( 'message' => __( 'You are not allowed to edit products.', 'variantpix-bulk-variation-images' ) ), 403 );
		if ( ! class_exists( 'WooCommerce' ) ) wp_send_json_error( array( 'message' => __( 'WooCommerce is not active.', 'variantpix-bulk-variation-images' ) ), 400 );
	}

	private function get_product() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$product_id = 0;
		if ( isset( $_POST['product_id'] ) && is_string( $_POST['product_id'] ) ) {
			$raw_id = sanitize_text_field( wp_unslash( $_POST['product_id'] ) );
			if ( ctype_digit( $raw_id ) ) {
				$product_id = absint( $raw_id );
			}
		}
		if ( ! $product_id ) {
			$this->invalid();
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'variable' ) ) wp_send_json_error( array( 'message' => __( 'Please select a variable product.', 'variantpix-bulk-variation-images' ) ), 400 );
		if ( ! current_user_can( 'edit_post', $product_id ) ) wp_send_json_error( array( 'message' => __( 'You cannot edit this product.', 'variantpix-bulk-variation-images' ) ), 403 );
		return $product;
	}

	public function ajax_get_variations() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$this->verify_request();
		$product = $this->get_product();
		$attributes = array();
		foreach ( $product->get_variation_attributes() as $attribute_name => $options ) {
			$label = wc_attribute_label( $attribute_name, $product );
			$normalized_key = preg_replace( '/^attribute_/', '', $attribute_name );
			$attributes[] = array( 'key' => $normalized_key, 'label' => $label ? $label : $normalized_key );
		}
		$variations = array();
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) || $variation->get_parent_id() !== $product->get_id() || ! current_user_can( 'edit_post', $variation_id ) ) continue;
			$values = array();
			foreach ( $variation->get_attributes() as $key => $value ) {
				$taxonomy = str_replace( 'attribute_', '', $key );
				$display = $value;
				if ( taxonomy_exists( $taxonomy ) && $value ) {
					$term = get_term_by( 'slug', $value, $taxonomy );
					if ( $term && ! is_wp_error( $term ) ) $display = $term->name;
				}
				$values[ $taxonomy ] = array( 'value' => (string) $value, 'label' => '' !== (string) $value ? $display : __( 'Any', 'variantpix-bulk-variation-images' ) );
			}
			$image_id = $variation->get_image_id( 'edit' );
			$gallery_ids = $this->gallery_ids( $variation );
			$variations[] = array(
				'id' => $variation_id,
				'attributes' => $values,
				'image_id' => $image_id,
				'image_url' => $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '',
				'gallery_urls' => array_map( static function ( $id ) { return wp_get_attachment_image_url( $id, 'thumbnail' ); }, array_slice( (array) $gallery_ids, 0, 5 ) ),
                'gallery_ids' => is_array( $gallery_ids ) ? array_values( array_map( 'absint', $gallery_ids ) ) : array(),
			);
		}
		wp_send_json_success( array( 'variations' => $variations, 'attributes' => $attributes ) );
	}

	private function gallery_ids( $variation ) {
		$legacy = get_post_meta( $variation->get_id(), self::LEGACY_GALLERY_META, true );
		$native = $this->native_gallery( $variation ) ? $variation->get_gallery_image_ids( 'edit' ) : array();
		return empty( $native ) && is_array( $legacy ) ? $legacy : $native;
	}

	private function native_gallery( $variation ) {
		return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '11.1', '>=' ) && method_exists( $variation, 'get_gallery_image_ids' ) && method_exists( $variation, 'set_gallery_image_ids' );
	}

	private function invalid() {
		wp_send_json_error( array( 'message' => __( 'Invalid image assignment data or insufficient permissions. Refresh and try again.', 'variantpix-bulk-variation-images' ) ), 400 );
	}

	private function image_id( $id, $allow_zero = false ) {
		if ( ! is_int( $id ) || $id < 0 ) { $this->invalid(); }
		if ( 0 === $id && $allow_zero ) { return 0; }
		if ( ! $id || ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) ) { $this->invalid(); }
		return $id;
	}

	public function ajax_apply_images() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$this->verify_request();
		$product = $this->get_product();
		// JSON preserves empty arrays and avoids PHP max_input_vars truncation.
		// JSON must remain intact: sanitizing the serialized string can alter attribute values.
		// Each decoded field is validated below against the expected schema and actual product variations.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Structured JSON is validated field by field before any write.
		$raw = isset( $_POST['groups'] ) && is_string( $_POST['groups'] ) ? wp_unslash( $_POST['groups'] ) : '';
		$groups = json_decode( $raw, true );
		$key = isset( $_POST['attribute_key'] ) && is_string( $_POST['attribute_key'] ) ? sanitize_text_field( wp_unslash( $_POST['attribute_key'] ) ) : '';
		$keys = array_keys( $product->get_variation_attributes() );
		if ( ! is_array( $groups ) || ! $groups || ! $key || ! in_array( $key, $keys, true ) ) { $this->invalid(); }
		$changes = array();
		foreach ( $groups as $group ) {
			if ( ! is_array( $group ) || ! isset( $group['value'] ) || ! is_string( $group['value'] ) ) { $this->invalid(); }
			if ( array_diff( array_keys( $group ), array( 'value', 'image_id', 'gallery_ids' ) ) ) { $this->invalid(); }
			$index = 'v:' . $group['value'];
			if ( isset( $changes[ $index ] ) ) { $this->invalid(); }
			$change = array();
			if ( array_key_exists( 'image_id', $group ) ) { $change['image_id'] = $this->image_id( $group['image_id'], true ); }
			if ( array_key_exists( 'gallery_ids', $group ) ) {
				if ( ! is_array( $group['gallery_ids'] ) ) { $this->invalid(); }
				$change['gallery_ids'] = array();
				foreach ( $group['gallery_ids'] as $id ) { $change['gallery_ids'][] = $this->image_id( $id ); }
				$change['gallery_ids'] = array_values( array_unique( $change['gallery_ids'] ) );
			}
			if ( ! $change ) { $this->invalid(); }
			$changes[ $index ] = $change;
		}
		$plan = array();
		$matched = array();
		foreach ( $product->get_children() as $id ) {
			$v = wc_get_product( $id );
			if ( ! $v || ! $v->is_type( 'variation' ) || $v->get_parent_id() !== $product->get_id() ) { continue; }
			$attrs = $v->get_attributes();
			$index = 'v:' . (string) ( $attrs[ $key ] ?? '' );
			if ( ! isset( $changes[ $index ] ) ) { continue; }
			if ( ! current_user_can( 'edit_post', $id ) ) { $this->invalid(); }
			$matched[ $index ] = true;
			$plan[ $id ] = $changes[ $index ];
		}
		if ( count( $matched ) !== count( $changes ) ) { $this->invalid(); }
		$updated = 0;
		try {
			foreach ( $plan as $id => $change ) {
				$v = wc_get_product( $id );
				if ( isset( $change['image_id'] ) ) { $v->set_image_id( $change['image_id'] ); }
				if ( isset( $change['gallery_ids'] ) && $this->native_gallery( $v ) ) { $v->set_gallery_image_ids( $change['gallery_ids'] ); }
				if ( ! $v->save() ) { throw new RuntimeException(); }
				if ( isset( $change['gallery_ids'] ) ) {
					if ( $this->native_gallery( $v ) ) { delete_post_meta( $id, self::LEGACY_GALLERY_META ); }
					else { update_post_meta( $id, self::LEGACY_GALLERY_META, $change['gallery_ids'] ); }
				}
				++$updated;
			}
		} catch ( Throwable $e ) {
			wc_delete_product_transients( $product->get_id() );
			/* translators: %d: number of completed variation updates. */
			wp_send_json_error( array( 'message' => sprintf( __( 'Save interrupted after %d completed updates. Some changes may have been saved. Refresh before retrying.', 'variantpix-bulk-variation-images' ), $updated ) ), 500 );
		}
		wc_delete_product_transients( $product->get_id() );
		/* translators: %d: number of variations updated. */
		wp_send_json_success( array( 'updated' => $updated, 'message' => sprintf( _n( 'Images applied to %d variation.', 'Images applied to %d variations.', $updated, 'variantpix-bulk-variation-images' ), $updated ) ) );
	}
}
new WCBVI_Image_Only_Manager_153();
endif;
