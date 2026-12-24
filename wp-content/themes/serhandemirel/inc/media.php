<?php
/**
 * Project media: videos from YouTube, Vimeo or the media library, gallery
 * items that may be images or videos, and the players that show them.
 *
 * Videos are not loaded until the visitor presses play (YouTube through
 * youtube-nocookie.com), so a page with many videos stays fast and sets
 * no third-party cookies before a click.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a video address points to.
 *
 * @param string $url YouTube, Vimeo or direct .mp4/.webm/.mov address.
 * @return array{provider: string, id: string, url: string, embed: string, thumb: string}|null
 */
function sd_parse_video_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return null;
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
		return array(
			'provider' => 'youtube',
			'id'       => $m[1],
			'url'      => 'https://www.youtube.com/watch?v=' . $m[1],
			'embed'    => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0',
			'thumb'    => 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg',
		);
	}
	if ( preg_match( '~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)~', $url, $m ) ) {
		return array(
			'provider' => 'vimeo',
			'id'       => $m[1],
			'url'      => 'https://vimeo.com/' . $m[1],
			'embed'    => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1',
			'thumb'    => '',
		);
	}
	if ( preg_match( '~\.(mp4|webm|mov|m4v)(\?.*)?$~i', $url ) ) {
		return array(
			'provider' => 'file',
			'id'       => '',
			'url'      => $url,
			'embed'    => $url,
			'thumb'    => '',
		);
	}
	return null;
}

/**
 * Videos of a project: the "Videos" lines, then the older single video field.
 *
 * Each line is "address | title". The project's featured image stands in
 * as the cover where the provider gives none (Vimeo, uploaded files).
 *
 * @param int $post_id Project ID.
 * @return array<int, array{provider: string, id: string, url: string, embed: string, thumb: string, title: string}>
 */
function sd_project_videos( $post_id ) {
	$lines = sdc_lines( (string) sdc_get( $post_id, 'videos' ) );
	$old   = trim( (string) sdc_get( $post_id, 'video_url' ) );
	if ( $old ) {
		array_unshift( $lines, $old );
	}
	$cover  = (string) get_the_post_thumbnail_url( $post_id, 'large' );
	$videos = array();
	$seen   = array();
	foreach ( $lines as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$video = sd_parse_video_url( $parts[0] );
		if ( ! $video || isset( $seen[ $video['url'] ] ) ) {
			continue;
		}
		$seen[ $video['url'] ] = true;
		$video['title']        = isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : get_the_title( $post_id );
		if ( ! $video['thumb'] ) {
			$video['thumb'] = $cover;
		}
		$videos[] = $video;
	}
	return $videos;
}

/**
 * Gallery attachments split into images and videos.
 *
 * @param int[] $ids Attachment IDs in gallery order.
 * @return array<int, array{id: int, kind: string, url: string, full: string, alt: string, caption: string, title: string, mime: string}>
 */
function sd_gallery_items( $ids ) {
	$items = array();
	foreach ( (array) $ids as $id ) {
		$id   = (int) $id;
		$mime = (string) get_post_mime_type( $id );
		if ( ! $mime ) {
			continue;
		}
		$kind = 0 === strpos( $mime, 'video/' ) ? 'video' : ( 0 === strpos( $mime, 'image/' ) ? 'image' : '' );
		if ( ! $kind ) {
			continue;
		}
		$caption = (string) wp_get_attachment_caption( $id );
		$items[] = array(
			'id'      => $id,
			'kind'    => $kind,
			'url'     => 'image' === $kind ? (string) wp_get_attachment_image_url( $id, 'large' ) : (string) wp_get_attachment_url( $id ),
			'full'    => (string) wp_get_attachment_url( $id ),
			'alt'     => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
			'caption' => $caption,
			'title'   => get_the_title( $id ),
			'mime'    => $mime,
		);
	}
	return $items;
}

/**
 * How many images and videos a project shows, for "12 images · 2 videos".
 *
 * @param int $post_id Project ID.
 * @return array{images: int, videos: int, label: string}
 */
function sd_project_media_counts( $post_id ) {
	$ids    = array_filter( array_map( 'absint', explode( ',', (string) sdc_get( $post_id, 'gallery' ) ) ) );
	$images = 0;
	$videos = count( sd_project_videos( $post_id ) );
	foreach ( sd_gallery_items( $ids ) as $item ) {
		if ( 'video' === $item['kind'] ) {
			++$videos;
		} else {
			++$images;
		}
	}
	$parts = array();
	if ( $images ) {
		/* translators: %d: number of images */
		$parts[] = sprintf( _n( '%d image', '%d images', $images, 'serhandemirel' ), $images );
	}
	if ( $videos ) {
		/* translators: %d: number of videos */
		$parts[] = sprintf( _n( '%d video', '%d videos', $videos, 'serhandemirel' ), $videos );
	}
	return array(
		'images' => $images,
		'videos' => $videos,
		'label'  => implode( ' · ', $parts ),
	);
}

/**
 * Load the small script that starts videos and opens the image viewer.
 */
function sd_enqueue_media_script() {
	wp_enqueue_script( 'sd-media', get_template_directory_uri() . '/assets/js/media.js', array(), SD_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'sd-media',
		'sdMedia',
		array(
			'close' => __( 'Close', 'serhandemirel' ),
			'prev'  => __( 'Previous image', 'serhandemirel' ),
			'next'  => __( 'Next image', 'serhandemirel' ),
		)
	);
}

/**
 * A video player that loads on click.
 *
 * Without JavaScript the cover is a plain link to the video.
 *
 * @param array  $video From sd_parse_video_url() plus title and thumb.
 * @param string $class Extra classes on the wrapper.
 * @return string
 */
function sd_video_player( $video, $class = '' ) {
	sd_enqueue_media_script();
	$title = $video['title'] ?? '';
	if ( 'file' === $video['provider'] ) {
		return sprintf(
			'<div class="sd-video %1$s"><video class="sd-video__el" controls preload="none" playsinline%2$s><source src="%3$s"><a href="%3$s">%4$s</a></video></div>',
			esc_attr( $class ),
			$video['thumb'] ? ' poster="' . esc_url( $video['thumb'] ) . '"' : '',
			esc_url( $video['embed'] ),
			esc_html( $title )
		);
	}
	return sprintf(
		'<div class="sd-video %1$s" data-sd-embed="%2$s" data-sd-title="%3$s"><a class="sd-video__cover" href="%4$s" target="_blank" rel="noopener">%5$s<span class="sd-video__play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span><span class="sr-only">%6$s</span></a></div>',
		esc_attr( $class ),
		esc_url( $video['embed'] ),
		esc_attr( $title ),
		esc_url( $video['url'] ),
		$video['thumb'] ? '<img src="' . esc_url( $video['thumb'] ) . '" alt="" loading="lazy" decoding="async">' : '',
		/* translators: %s: video title */
		esc_html( sprintf( __( 'Play video: %s', 'serhandemirel' ), $title ) )
	);
}

/**
 * A video from the media library, with its own player.
 *
 * @param array  $item  From sd_gallery_items().
 * @param string $class Extra classes on the wrapper.
 * @return string
 */
function sd_attachment_video_player( $item, $class = '' ) {
	$poster = (string) get_the_post_thumbnail_url( $item['id'], 'large' );
	if ( '' === $poster && in_the_loop() ) {
		// No cover of its own: the project's cover image.
		$poster = (string) get_the_post_thumbnail_url( get_the_ID(), 'large' );
	}
	return sd_video_player(
		array(
			'provider' => 'file',
			'embed'    => $item['full'],
			'url'      => $item['full'],
			'thumb'    => $poster,
			'title'    => $item['caption'] ? $item['caption'] : $item['title'],
		),
		$class
	);
}

/**
 * VideoObject for a video, with the thumbnail and embed or file address
 * search engines need to list it in video results.
 *
 * @param array  $video       Parsed video with title and thumb.
 * @param string $description Description to use.
 * @param string $date        ISO upload date.
 * @return array
 */
function sd_video_schema( $video, $description, $date ) {
	$node = array(
		'@type'        => 'VideoObject',
		'name'         => $video['title'],
		'description'  => $description ? $description : $video['title'],
		'thumbnailUrl' => $video['thumb'],
		'uploadDate'   => $date,
	);
	if ( 'file' === $video['provider'] ) {
		$node['contentUrl'] = $video['url'];
	} else {
		$node['embedUrl'] = strtok( $video['embed'], '?' );
		$node['url']      = $video['url'];
	}
	return array_filter( $node );
}
