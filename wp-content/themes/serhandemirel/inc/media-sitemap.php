<?php
/**
 * /media-sitemap.xml: every image and video on the site with the page it
 * appears on, so image and video search can list them for the name
 * (https://developers.google.com/search/docs/crawling-indexing/sitemaps/image-sitemaps
 * and …/video-sitemaps). robots.txt points to it.
 *
 * Pages: the home page (profile photo, hero video), the About and press
 * kit pages (profile and press photos), projects (cover, gallery images
 * and videos), talks with a video and posts with a cover image.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the request is for /media-sitemap.xml at the site root.
 *
 * @return bool
 */
function sd_is_media_sitemap_request() {
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	$home = (string) wp_parse_url( get_option( 'home' ), PHP_URL_PATH );
	return trailingslashit( $home ) . 'media-sitemap.xml' === $path;
}

/**
 * Address of the media sitemap.
 *
 * @return string
 */
function sd_media_sitemap_url() {
	return home_url( '/media-sitemap.xml' );
}

/**
 * Pages with their images and videos.
 *
 * @return array<int, array{loc: string, images: array, videos: array}>
 */
function sd_media_sitemap_entries() {
	$profile = function_exists( 'sdc_get_profile' ) ? sdc_get_profile() : array();
	$name    = (string) ( $profile['full_name'] ?? get_bloginfo( 'name' ) );
	$photos  = array();
	if ( ! empty( $profile['headshot_url'] ) ) {
		$photos[] = array( 'loc' => $profile['headshot_url'] );
	}
	foreach ( sd_press_photos() as $photo ) {
		$photos[] = array( 'loc' => $photo['full'] );
	}
	$entries = array();

	// Home page: photos and the Signal hero video.
	$home  = array(
		'loc'    => home_url( '/' ),
		'images' => $photos,
		'videos' => array(),
	);
	$video = sd_parse_video_url( (string) sd_opt( 'signal_hero_video' ) );
	if ( $video ) {
		$poster = sdc_attachment_src( (int) sd_opt( 'signal_hero_poster' ), 'large' );
		$thumb  = $poster ? $poster : ( $video['thumb'] ? $video['thumb'] : (string) ( $profile['headshot_url'] ?? '' ) );
		if ( $thumb ) {
			$home['videos'][] = array(
				'thumb'       => $thumb,
				'title'       => $name,
				'description' => (string) ( $profile['short_bio'] ?? $name ),
				'player'      => 'file' === $video['provider'] ? '' : strtok( $video['embed'], '?' ),
				'content'     => 'file' === $video['provider'] ? $video['url'] : '',
			);
		}
	}
	$entries[] = $home;
	if ( function_exists( 'sd_index_front_only' ) && sd_index_front_only() ) {
		return $entries;
	}

	foreach ( array( sd_about_url(), sd_press_url() ) as $url ) {
		if ( $url && $photos ) {
			$entries[] = array(
				'loc'    => $url,
				'images' => $photos,
				'videos' => array(),
			);
		}
	}

	// Projects.
	$projects = get_posts( array( 'post_type' => 'sd_project', 'posts_per_page' => -1, 'lang' => '' ) );
	foreach ( $projects as $post ) {
		if ( function_exists( 'sdc_is_noindex' ) && sdc_is_noindex( $post->ID ) ) {
			continue;
		}
		$entry = array(
			'loc'    => get_permalink( $post ),
			'images' => array(),
			'videos' => array(),
		);
		$cover = get_the_post_thumbnail_url( $post, 'full' );
		if ( $cover ) {
			$entry['images'][] = array( 'loc' => $cover );
		}
		$summary = (string) sdc_get( $post->ID, 'summary' );
		$ids     = array_filter( array_map( 'absint', explode( ',', (string) sdc_get( $post->ID, 'gallery' ) ) ) );
		foreach ( sd_gallery_items( $ids ) as $item ) {
			if ( 'video' === $item['kind'] ) {
				$thumb = (string) get_the_post_thumbnail_url( $item['id'], 'large' );
				$thumb = $thumb ? $thumb : (string) $cover;
				if ( $thumb ) {
					$entry['videos'][] = array(
						'thumb'       => $thumb,
						'title'       => $item['caption'] ? $item['caption'] : ( $item['title'] ? $item['title'] : get_the_title( $post ) ),
						'description' => $summary ? $summary : get_the_title( $post ),
						'player'      => '',
						'content'     => $item['full'],
					);
				}
				continue;
			}
			$entry['images'][] = array( 'loc' => $item['full'] );
		}
		foreach ( sd_project_videos( $post->ID ) as $video ) {
			if ( ! $video['thumb'] ) {
				continue;
			}
			$entry['videos'][] = array(
				'thumb'       => $video['thumb'],
				'title'       => $video['title'],
				'description' => $summary ? $summary : $video['title'],
				'player'      => 'file' === $video['provider'] ? '' : strtok( $video['embed'], '?' ),
				'content'     => 'file' === $video['provider'] ? $video['url'] : '',
			);
		}
		if ( $entry['images'] || $entry['videos'] ) {
			$entries[] = $entry;
		}
	}

	// Talks with a recording: they show on the talks page.
	$talks_url = sd_archive_url_if_any( 'sd_appearance' );
	if ( $talks_url && function_exists( 'sdc_get_appearances' ) ) {
		$entry = array(
			'loc'    => $talks_url,
			'images' => array(),
			'videos' => array(),
		);
		foreach ( sdc_get_appearances() as $talk ) {
			$video = sd_parse_video_url( $talk['video_url'] );
			$thumb = $talk['image'] ? $talk['image'] : ( $video ? $video['thumb'] : '' );
			if ( ! $video || ! $thumb ) {
				continue;
			}
			$entry['videos'][] = array(
				'thumb'       => $thumb,
				'title'       => $talk['title'],
				'description' => $talk['excerpt'] ? $talk['excerpt'] : trim( $talk['title'] . ' · ' . $talk['event'], ' ·' ),
				'player'      => 'file' === $video['provider'] ? '' : strtok( $video['embed'], '?' ),
				'content'     => 'file' === $video['provider'] ? $video['url'] : '',
				'date'        => $talk['date'],
			);
		}
		if ( $entry['videos'] ) {
			$entries[] = $entry;
		}
	}

	// Articles with a cover image.
	foreach ( get_posts( array( 'posts_per_page' => 500, 'lang' => '' ) ) as $post ) {
		$cover = get_the_post_thumbnail_url( $post, 'full' );
		if ( $cover && ! ( function_exists( 'sdc_is_noindex' ) && sdc_is_noindex( $post->ID ) ) ) {
			$entries[] = array(
				'loc'    => get_permalink( $post ),
				'images' => array( array( 'loc' => $cover ) ),
				'videos' => array(),
			);
		}
	}

	return array_values( array_filter( $entries, function ( $e ) { return $e['images'] || $e['videos']; } ) );
}

/**
 * The sitemap as XML.
 *
 * @return string
 */
function sd_media_sitemap_xml() {
	$x   = function ( $text ) {
		return htmlspecialchars( wp_strip_all_tags( (string) $text ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	};
	$out = array( '<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' );
	foreach ( sd_media_sitemap_entries() as $entry ) {
		$out[] = '<url>';
		$out[] = '<loc>' . $x( $entry['loc'] ) . '</loc>';
		$seen  = array();
		foreach ( $entry['images'] as $image ) {
			if ( isset( $seen[ $image['loc'] ] ) ) {
				continue;
			}
			$seen[ $image['loc'] ] = true;
			$out[]                 = '<image:image><image:loc>' . $x( $image['loc'] ) . '</image:loc></image:image>';
		}
		foreach ( $entry['videos'] as $video ) {
			$out[] = '<video:video>';
			$out[] = '<video:thumbnail_loc>' . $x( $video['thumb'] ) . '</video:thumbnail_loc>';
			$out[] = '<video:title>' . $x( $video['title'] ) . '</video:title>';
			$out[] = '<video:description>' . $x( mb_substr( (string) $video['description'], 0, 2048 ) ) . '</video:description>';
			if ( $video['content'] ) {
				$out[] = '<video:content_loc>' . $x( $video['content'] ) . '</video:content_loc>';
			}
			if ( $video['player'] ) {
				$out[] = '<video:player_loc>' . $x( $video['player'] ) . '</video:player_loc>';
			}
			if ( ! empty( $video['date'] ) ) {
				$out[] = '<video:publication_date>' . $x( gmdate( 'c', strtotime( $video['date'] ) ) ) . '</video:publication_date>';
			}
			$out[] = '</video:video>';
		}
		$out[] = '</url>';
	}
	$out[] = '</urlset>';
	return implode( "\n", $out ) . "\n";
}

/**
 * Serve /media-sitemap.xml.
 */
function sd_serve_media_sitemap() {
	if ( ! sd_is_media_sitemap_request() ) {
		return;
	}
	if ( ! get_option( 'blog_public' ) ) {
		status_header( 404 );
		exit;
	}
	$xml = get_transient( 'sd_media_sitemap' );
	if ( ! is_string( $xml ) || '' === $xml ) {
		$xml = sd_media_sitemap_xml();
		set_transient( 'sd_media_sitemap', $xml, DAY_IN_SECONDS );
	}
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
	exit;
}
add_action( 'wp_loaded', 'sd_serve_media_sitemap' );

/**
 * Build it again when content, the profile or the theme settings change.
 */
function sd_media_sitemap_flush() {
	delete_transient( 'sd_media_sitemap' );
}
add_action( 'save_post', 'sd_media_sitemap_flush' );
add_action( 'deleted_post', 'sd_media_sitemap_flush' );
add_action( 'update_option_sdc_profile', 'sd_media_sitemap_flush' );
add_action( 'update_option_sd_theme_options', 'sd_media_sitemap_flush' );

/**
 * robots.txt: point to the media sitemap next to WordPress's own.
 *
 * @param string $output Robots.txt.
 * @param bool   $public Whether the site is visible to search engines.
 * @return string
 */
function sd_media_sitemap_robots( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	return rtrim( $output ) . "\nSitemap: " . sd_media_sitemap_url() . "\n";
}
add_filter( 'robots_txt', 'sd_media_sitemap_robots', 20, 2 );
