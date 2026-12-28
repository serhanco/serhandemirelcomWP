<?php
/**
 * Search and AI crawler settings: per-page SEO title, description and
 * sharing image, noindex, sitemaps and robots.txt. Titles and tags are left
 * to an SEO plugin when one is active; robots.txt rules are added either way.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Title, description, image and address of the current page, for the
 * description and social tags.
 *
 * @return array{title: string, description: string, image: string, image_width: int, image_height: int, image_alt: string, url: string, type: string}
 */
function sd_page_meta() {
	$title    = sd_opt( 'seo_title' );
	$desc     = sd_opt( 'seo_description' );
	$image_id = (int) sd_opt( 'og_image' );
	$url      = home_url( '/' );
	$type     = 'website';

	if ( is_singular() && ! is_front_page() ) {
		$post  = get_queried_object();
		$title = sdc_get( $post->ID, 'seo_title' ) ? (string) sdc_get( $post->ID, 'seo_title' ) : wp_get_document_title();
		$found = (string) sdc_get( $post->ID, 'seo_description' );
		if ( ! $found ) {
			switch ( $post->post_type ) {
				case 'sd_service_page':
					$found = (string) sdc_get( $post->ID, 'definition' );
					break;
				case 'sd_project':
					$found = (string) sdc_get( $post->ID, 'summary' );
					break;
				case 'sd_term':
					$found = (string) sdc_get( $post->ID, 'short_definition' );
					break;
			}
		}
		if ( ! $found && has_excerpt( $post ) ) {
			$found = get_the_excerpt( $post );
		}
		$desc  = $found ? $found : $desc;
		$share = (int) sdc_get( $post->ID, 'share_image' );
		if ( $share ) {
			$image_id = $share;
		} elseif ( has_post_thumbnail( $post ) ) {
			$image_id = (int) get_post_thumbnail_id( $post );
		}
		$url  = (string) get_permalink( $post );
		$type = 'post' === $post->post_type ? 'article' : 'website';
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term  = get_queried_object();
		$url   = (string) get_term_link( $term );
		$title = wp_get_document_title();
		if ( 'sd_industry' === $term->taxonomy ) {
			$title = sdc_term_get( $term->term_id, 'seo_title' ) ? sdc_term_get( $term->term_id, 'seo_title' ) : $title;
			$found = sdc_term_get( $term->term_id, 'seo_description' ) ? sdc_term_get( $term->term_id, 'seo_description' ) : sdc_term_get( $term->term_id, 'intro' );
			$desc  = $found ? $found : $desc;
		} elseif ( $term->description ) {
			$desc = $term->description;
		}
	} elseif ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
		$url       = (string) get_post_type_archive_link( $post_type );
		$title     = wp_get_document_title();
		$intros    = array(
			'sd_term'       => sd_opt( 'glossary_intro' ),
			'sd_appearance' => sd_opt( 'speaking_intro' ),
		);
		$desc      = ! empty( $intros[ $post_type ] ) ? $intros[ $post_type ] : $desc;
	} elseif ( is_home() && ! is_front_page() ) {
		$url   = sd_insights_url();
		$title = wp_get_document_title();
		$desc  = sd_opt( 'insights_intro' ) ? sd_opt( 'insights_intro' ) : $desc;
	}

	// List pages share their canonical address, page number included.
	$canonical = sd_list_canonical_url();
	if ( $canonical ) {
		$url = $canonical;
	}

	// The chosen image, else the theme's 1200×630 card (name and title on
	// the site's dark background), which LinkedIn, WhatsApp and X show large.
	$image = $image_id ? wp_get_attachment_image_src( $image_id, 'full' ) : false;
	if ( $image ) {
		$alt = trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) );
	} else {
		$image = array( get_template_directory_uri() . '/assets/img/og-default.jpg', 1200, 630 );
		$alt   = '';
	}
	if ( '' === $alt && function_exists( 'sdc_get_profile' ) ) {
		$profile = sdc_get_profile();
		$alt     = trim( $profile['full_name'] . ', ' . $profile['job_title'], ', ' );
	}

	return array(
		'title'        => wp_strip_all_tags( $title ),
		'description'  => trim( wp_strip_all_tags( $desc ) ),
		'image'        => (string) $image[0],
		'image_width'  => (int) $image[1],
		'image_height' => (int) $image[2],
		'image_alt'    => $alt,
		'url'          => $url,
		'type'         => $type,
	);
}

/**
 * Browser-tab title from the "SEO title" field, when filled in.
 *
 * @param string $title Title WordPress would build.
 * @return string
 */
function sd_seo_document_title( $title ) {
	if ( sd_has_seo_plugin() ) {
		return $title;
	}
	if ( is_singular() && ! is_front_page() ) {
		$custom = (string) sdc_get( get_queried_object_id(), 'seo_title' );
		return $custom ? $custom : $title;
	}
	if ( is_tax( 'sd_industry' ) ) {
		$custom = sdc_term_get( get_queried_object_id(), 'seo_title' );
		return $custom ? $custom : $title;
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'sd_seo_document_title' );

/**
 * "Let search engines index only the front page" (Theme options → General,
 * on by default while the site is new): every other page is noindex, follow,
 * and the sitemaps and llms.txt list only the front page.
 *
 * @return bool
 */
function sd_index_front_only() {
	return function_exists( 'sd_opt' ) && (bool) sd_opt( 'index_front_only' );
}

/**
 * The static front page and its translations; empty when the front page
 * shows the latest posts.
 *
 * @return int[]
 */
function sd_front_page_ids() {
	$front = (int) get_option( 'page_on_front' );
	if ( 'page' !== get_option( 'show_on_front' ) || ! $front ) {
		return array();
	}
	$ids = array( $front );
	if ( function_exists( 'pll_get_post_translations' ) ) {
		$ids = array_merge( $ids, array_values( (array) pll_get_post_translations( $front ) ) );
	}
	return array_values( array_unique( array_map( 'intval', $ids ) ) );
}

/**
 * "Hide from search engines": noindex on the page itself. Tag and date
 * archives are thin lists of posts that already have a home (Insights and
 * its categories), so they stay out of the index too; their links are
 * still followed.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function sd_noindex_robots( $robots ) {
	if ( ( is_singular() && sdc_is_noindex( get_queried_object_id() ) ) || is_tag() || is_date() || ( sd_index_front_only() && ! is_front_page() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'sd_noindex_robots' );

/**
 * Address of the current list page (Insights, Work, Services, Glossary,
 * an industry, a category), with its page number, or empty elsewhere.
 * WordPress prints a canonical link only on single pages.
 *
 * @return string
 */
function sd_list_canonical_url() {
	if ( is_singular() || is_search() || is_404() || is_tag() || is_date() || is_author() ) {
		return '';
	}
	$url = '';
	if ( is_front_page() && is_home() ) {
		$url = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	} elseif ( is_home() ) {
		$url = (string) sd_insights_url();
	} elseif ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
		$url       = (string) get_post_type_archive_link( $post_type );
	} elseif ( is_category() || is_tax() ) {
		$link = get_term_link( get_queried_object() );
		$url  = is_wp_error( $link ) ? '' : $link;
	}
	$paged = (int) get_query_var( 'paged' );
	if ( $url && $paged > 1 ) {
		$url = get_option( 'permalink_structure' ) ? user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged, 'paged' ) : add_query_arg( 'paged', $paged, $url );
	}
	return $url;
}

/**
 * Canonical link on list pages; an SEO plugin prints its own.
 */
function sd_list_canonical() {
	if ( sd_has_seo_plugin() ) {
		return;
	}
	$url = sd_list_canonical_url();
	if ( $url ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	}
}
add_action( 'wp_head', 'sd_list_canonical', 2 );

/**
 * The author archive (/author/<username>/) repeats Insights and shows the
 * login name: send it to the About page, or the home page.
 */
function sd_redirect_author_archive() {
	if ( ! is_author() || is_feed() ) {
		return;
	}
	$about = function_exists( 'sd_about_url' ) ? sd_about_url() : '';
	wp_safe_redirect( $about ? $about : home_url( '/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'sd_redirect_author_archive' );

/**
 * No user list in the sitemap (it would only list author archives).
 *
 * @param WP_Sitemaps_Provider|false $provider Provider.
 * @param string                     $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function sd_sitemap_skip_users( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'sd_sitemap_skip_users', 10, 2 );

/**
 * A removed sitemap (users) answers 404. WordPress would otherwise show the
 * posts page with status 200 at its old address.
 */
function sd_sitemap_unknown_404() {
	$name = (string) get_query_var( 'sitemap' );
	if ( '' === $name || 'index' === $name || ! function_exists( 'wp_sitemaps_get_server' ) ) {
		return;
	}
	$server = wp_sitemaps_get_server();
	if ( ! $server->sitemaps_enabled() || $server->registry->get_provider( $name ) ) {
		return;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}
add_action( 'template_redirect', 'sd_sitemap_unknown_404', 0 );

/**
 * Tags are kept out of the index, so out of the sitemap too.
 *
 * @param array $taxonomies Taxonomies in the sitemap.
 * @return array
 */
function sd_sitemap_taxonomies( $taxonomies ) {
	unset( $taxonomies['post_tag'] );
	return $taxonomies;
}
add_filter( 'wp_sitemaps_taxonomies', 'sd_sitemap_taxonomies' );

/**
 * lastmod for every page in the sitemap, from the same date the page
 * shows as "Updated" (or its publish date). Bing and Google use it to
 * decide what to crawl again.
 *
 * @param array   $entry Sitemap entry.
 * @param WP_Post $post  Post.
 * @return array
 */
function sd_sitemap_post_lastmod( $entry, $post ) {
	$modified = sdc_modified_iso( $post );
	if ( $modified ) {
		$entry['lastmod'] = $modified;
	}
	return $entry;
}
add_filter( 'wp_sitemaps_posts_entry', 'sd_sitemap_post_lastmod', 10, 2 );

/**
 * lastmod for industry pages, from their own published and reviewed dates.
 *
 * @param array  $entry    Sitemap entry.
 * @param int    $term_id  Term ID.
 * @param string $taxonomy Taxonomy.
 * @return array
 */
function sd_sitemap_term_lastmod( $entry, $term_id, $taxonomy ) {
	if ( 'sd_industry' === $taxonomy ) {
		$date = sdc_term_get( $term_id, 'reviewed_date' );
		$date = $date ? $date : sdc_term_get( $term_id, 'published_date' );
		if ( $date && strtotime( $date ) ) {
			$entry['lastmod'] = gmdate( 'c', strtotime( $date . ' 00:00:00 UTC' ) );
		}
	}
	return $entry;
}
add_filter( 'wp_sitemaps_taxonomies_entry', 'sd_sitemap_term_lastmod', 10, 3 );

/**
 * Leave hidden pages out of the sitemap.
 *
 * @param array $args Query arguments for one post type's sitemap.
 * @return array
 */
function sd_sitemap_skip_noindex( $args ) {
	$args['meta_query']   = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- sitemap only.
	$args['meta_query'][] = array(
		'relation' => 'OR',
		array(
			'key'     => sdc_meta_key( 'noindex' ),
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => sdc_meta_key( 'noindex' ),
			'value'   => '1',
			'compare' => '!=',
		),
	);
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'sd_sitemap_skip_noindex' );

/**
 * Talks and press items have no page of their own (they redirect to the
 * list), so they stay out of the sitemap.
 *
 * @param array $post_types Post types in the sitemap.
 * @return array
 */
function sd_sitemap_post_types( $post_types ) {
	unset( $post_types['sd_appearance'], $post_types['sd_testimonial'] );
	if ( sd_index_front_only() ) {
		// Only the page sitemap stays: it lists the front page (see below).
		return array_intersect_key( $post_types, array( 'page' => true ) );
	}
	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'sd_sitemap_post_types' );

/**
 * With "index only the front page" on, the page sitemap holds the front
 * page alone. When the front page shows the latest posts, WordPress adds
 * the home address to the page sitemap by itself, so no page is listed.
 *
 * @param array  $args      Query arguments.
 * @param string $post_type Post type.
 * @return array
 */
function sd_sitemap_front_only( $args, $post_type ) {
	if ( sd_index_front_only() && 'page' === $post_type ) {
		$ids              = sd_front_page_ids();
		$args['post__in'] = $ids ? $ids : array( 0 );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'sd_sitemap_front_only', 20, 2 );

/**
 * No term archives in the sitemap while only the front page is indexed.
 *
 * @param array $taxonomies Taxonomies in the sitemap.
 * @return array
 */
function sd_sitemap_taxonomies_front_only( $taxonomies ) {
	return sd_index_front_only() ? array() : $taxonomies;
}
add_filter( 'wp_sitemaps_taxonomies', 'sd_sitemap_taxonomies_front_only', 20 );

/**
 * Crawlers that collect text to train AI models, as opposed to the ones
 * that fetch pages to answer a question or build a search index.
 *
 * @return string[]
 */
function sd_ai_training_bots() {
	return array( 'GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Meta-ExternalAgent', 'Bytespider', 'cohere-training-data-crawler' );
}

/**
 * Search and AI answer crawlers that are always welcome.
 *
 * @return string[]
 */
function sd_ai_search_bots() {
	return array( 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User' );
}

/**
 * robots.txt: name the AI search and answer bots explicitly, keep the
 * training bots out only when the theme setting asks for it, and point to
 * llms.txt. WordPress adds the sitemap line itself.
 *
 * @param string $output Robots.txt WordPress built.
 * @param bool   $public Whether the site is visible to search engines.
 * @return string
 */
function sd_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	$lines = array( '', '# AI search and answer assistants: welcome.' );
	foreach ( sd_ai_search_bots() as $bot ) {
		$lines[] = 'User-agent: ' . $bot;
	}
	$lines[] = 'Allow: /';
	$lines[] = 'Disallow: /wp-admin/';
	$lines[] = '';
	if ( sd_opt( 'block_ai_training' ) ) {
		$lines[] = '# AI model training: not allowed (Theme settings → General).';
		foreach ( sd_ai_training_bots() as $bot ) {
			$lines[] = 'User-agent: ' . $bot;
		}
		$lines[] = 'Disallow: /';
	} else {
		$lines[] = '# AI model training: allowed, so assistants know who runs this site.';
		foreach ( sd_ai_training_bots() as $bot ) {
			$lines[] = 'User-agent: ' . $bot;
		}
		$lines[] = 'Allow: /';
		$lines[] = 'Disallow: /wp-admin/';
	}
	$lines[] = '';
	$lines[] = '# A short guide to this site for AI assistants: ' . home_url( '/llms.txt' );
	return rtrim( $output ) . "\n" . implode( "\n", $lines ) . "\n";
}
add_filter( 'robots_txt', 'sd_robots_txt', 10, 2 );
