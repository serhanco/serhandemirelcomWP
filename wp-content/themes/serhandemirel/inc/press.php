<?php
/**
 * Press kit: a page with the bios and photos people may reuse when they
 * write about, invite or introduce Serhan. Create a page and pick the
 * "Press kit" template; photos come from Profile → Press photos.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Press photos from the profile, in order.
 *
 * @return array<int, array{id: int, full: string, large: string, alt: string, caption: string, width: int, height: int, size: string}>
 */
function sd_press_photos() {
	static $photos = null;
	if ( null !== $photos ) {
		return $photos;
	}
	$photos = array();
	if ( ! function_exists( 'sdc_get_profile' ) ) {
		return $photos;
	}
	$ids = array_filter( array_map( 'absint', explode( ',', (string) ( sdc_get_profile()['press_photos'] ?? '' ) ) ) );
	foreach ( $ids as $id ) {
		$full = wp_get_attachment_image_src( $id, 'full' );
		if ( ! $full || ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$file     = get_attached_file( $id );
		$photos[] = array(
			'id'      => $id,
			'full'    => $full[0],
			'large'   => (string) wp_get_attachment_image_url( $id, 'large' ),
			'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'caption' => (string) wp_get_attachment_caption( $id ),
			'width'   => (int) $full[1],
			'height'  => (int) $full[2],
			'size'    => $file && file_exists( $file ) ? size_format( filesize( $file ), 1 ) : '',
		);
	}
	return $photos;
}

/**
 * Link to the press kit page in the current language, or empty.
 *
 * @return string
 */
function sd_press_url() {
	static $url = null;
	if ( null !== $url ) {
		return $url;
	}
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one lookup per request.
			'meta_value'     => 'template-press.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one lookup per request.
		)
	);
	$url   = $pages ? sdc_translated_permalink( $pages[0] ) : '';
	return $url;
}

