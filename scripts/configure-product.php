<?php
/**
 * Configure demo product for NextXen Designer (run via: wp eval-file).
 *
 * Usage: wp eval-file /workspace/scripts/configure-product.php --allow-root
 */

if ( ! function_exists( 'nxde_save_product_settings' ) ) {
	WP_CLI::error( 'NextXen Designer is not active. Run: wp plugin activate nextxen-designer' );
}

$slug = getenv( 'DEMO_PRODUCT_SLUG' ) ?: 'futbolka-demo-vyshivki';
$mockup_path = getenv( 'MOCKUP_PATH' ) ?: '/workspace/assets/mockup/tshirt-front.png';

$products = get_posts(
	[
		'name'           => $slug,
		'post_type'      => 'product',
		'post_status'    => 'any',
		'posts_per_page' => 1,
	]
);

if ( empty( $products ) ) {
	WP_CLI::error( "Product with slug '{$slug}' not found." );
}

$product_id = (int) $products[0]->ID;

$mockup_id = 0;
if ( file_exists( $mockup_path ) ) {
	$existing = get_posts(
		[
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_nxde_demo_mockup',
			'meta_value'     => '1',
			'posts_per_page' => 1,
		]
	);

	if ( ! empty( $existing ) ) {
		$mockup_id = (int) $existing[0]->ID;
	} else {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_upload_bits( basename( $mockup_path ), null, file_get_contents( $mockup_path ) );
		if ( ! empty( $upload['error'] ) ) {
			WP_CLI::warning( 'Mockup upload failed: ' . $upload['error'] );
		} else {
			$attachment = [
				'post_mime_type' => 'image/png',
				'post_title'     => 'T-Shirt Mockup Front',
				'post_content'   => '',
				'post_status'    => 'inherit',
			];
			$mockup_id = wp_insert_attachment( $attachment, $upload['file'] );
			if ( ! is_wp_error( $mockup_id ) ) {
				wp_generate_attachment_metadata( $mockup_id, $upload['file'] );
				update_post_meta( $mockup_id, '_nxde_demo_mockup', '1' );
			}
		}
	}
}

nxde_save_product_settings(
	$product_id,
	[
		'enabled'         => true,
		'mockup_image_id' => $mockup_id,
		'canvas_width'    => 400,
		'canvas_height'   => 400,
		'design_required' => false,
	]
);

update_post_meta( $product_id, '_nxde_enabled', '1' );

WP_CLI::success(
	sprintf(
		'Product #%d configured. Mockup attachment: %d. URL: %s',
		$product_id,
		$mockup_id,
		get_permalink( $product_id )
	)
);
