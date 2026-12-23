<?php
/**
 * What Serhan did on a project (produced, managed, contributed) and the
 * brand wall built from it: every visible brand with how many projects
 * it has and the biggest part he played, linking to those projects.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Labels of the "My part" choices, strongest first.
 *
 * @param bool $with_empty Add the "not set" choice for the edit screen.
 * @return array<string, string>
 */
function sd_involvement_labels( $with_empty = false ) {
	$labels = array(
		'made' => _x( 'Produced', 'my part in a project', 'serhandemirel' ),
		'led'  => _x( 'Managed', 'my part in a project', 'serhandemirel' ),
		'part' => _x( 'Contributed', 'my part in a project', 'serhandemirel' ),
	);
	return $with_empty ? array( '' => __( '— Not set —', 'serhandemirel' ) ) + $labels : $labels;
}

/**
 * Label of one project's part, or empty.
 *
 * @param string $key made, led or part.
 * @return string
 */
function sd_involvement_label( $key ) {
	$labels = sd_involvement_labels();
	return $labels[ $key ] ?? '';
}

/**
 * Brands for the brand wall: visible brands with a logo, each with its
 * projects in the current language.
 *
 * @return array<int, array{id: int, name: string, slug: string, white: string, color: string, url: string, count: int, involvement: string, involvement_label: string, link: string}>
 */
function sd_brand_wall() {
	static $wall = null;
	if ( null !== $wall ) {
		return $wall;
	}
	$wall     = array();
	$rank     = array_flip( array_keys( sd_involvement_labels() ) );
	$by_brand = array();
	foreach ( get_posts( array( 'post_type' => 'sd_project', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $project_id ) {
		$brand = (int) sdc_get( $project_id, 'brand' );
		if ( ! $brand || sdc_get( $project_id, 'client_hidden' ) ) {
			continue;
		}
		$part = (string) sdc_get( $project_id, 'involvement' );
		if ( ! isset( $by_brand[ $brand ] ) ) {
			$by_brand[ $brand ] = array( 'count' => 0, 'part' => '' );
		}
		++$by_brand[ $brand ]['count'];
		if ( isset( $rank[ $part ] ) && ( '' === $by_brand[ $brand ]['part'] || $rank[ $part ] < $rank[ $by_brand[ $brand ]['part'] ] ) ) {
			$by_brand[ $brand ]['part'] = $part;
		}
	}

	$posts = get_posts(
		array(
			'post_type'      => 'sd_brand',
			'posts_per_page' => -1,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'lang'           => '',
		)
	);
	$archive = get_post_type_archive_link( 'sd_project' );
	foreach ( $posts as $post ) {
		if ( ! sdc_get( $post->ID, 'visible' ) ) {
			continue;
		}
		$white = sdc_attachment_src( (int) sdc_get( $post->ID, 'logo_white' ) );
		if ( ! $white ) {
			continue;
		}
		$stats  = $by_brand[ $post->ID ] ?? array( 'count' => 0, 'part' => '' );
		$wall[] = array(
			'id'                => $post->ID,
			'name'              => $post->post_title,
			'slug'              => $post->post_name,
			'white'             => $white,
			'color'             => sdc_attachment_src( (int) sdc_get( $post->ID, 'logo_color' ) ),
			'url'               => (string) sdc_get( $post->ID, 'url' ),
			'count'             => $stats['count'],
			'involvement'       => $stats['part'],
			'involvement_label' => sd_involvement_label( $stats['part'] ),
			'link'              => $stats['count'] && $archive ? add_query_arg( 'brand', $post->post_name, $archive ) : '',
		);
	}
	// Brands with projects first, keeping the menu order inside each group.
	usort(
		$wall,
		function ( $a, $b ) {
			return ( $b['count'] > 0 ) <=> ( $a['count'] > 0 );
		}
	);
	return $wall;
}

/**
 * Accept ?brand=<slug> on the project list.
 *
 * @param string[] $vars Public query variables.
 * @return string[]
 */
function sd_brand_query_var( $vars ) {
	$vars[] = 'brand';
	return $vars;
}
add_filter( 'query_vars', 'sd_brand_query_var' );

/**
 * The brand the project list is filtered by, or null.
 *
 * @return WP_Post|null
 */
function sd_filtered_brand() {
	$slug = sanitize_title( (string) get_query_var( 'brand' ) );
	if ( '' === $slug || ! is_post_type_archive( 'sd_project' ) ) {
		return null;
	}
	$brand = get_page_by_path( $slug, OBJECT, 'sd_brand' );
	return $brand instanceof WP_Post ? $brand : null;
}

/**
 * Filter the project list to one brand's projects.
 *
 * @param WP_Query $query Main query.
 */
function sd_brand_filter_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'sd_project' ) ) {
		return;
	}
	$slug = sanitize_title( (string) $query->get( 'brand' ) );
	if ( '' === $slug ) {
		return;
	}
	$brand = get_page_by_path( $slug, OBJECT, 'sd_brand' );
	if ( ! $brand ) {
		return;
	}
	$query->set(
		'meta_query',
		array(
			array(
				'key'   => sdc_meta_key( 'brand' ),
				'value' => (string) $brand->ID,
			),
		)
	);
}
add_action( 'pre_get_posts', 'sd_brand_filter_query', 20 );

/**
 * A list filtered to one brand repeats the full list: keep it out of the index.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function sd_brand_filter_robots( $robots ) {
	if ( sd_filtered_brand() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'sd_brand_filter_robots' );
