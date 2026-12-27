<?php
/**
 * English where there is no translation yet.
 *
 * With Polylang, a page in another language (/tr/…) only lists items written
 * in that language, so a new language starts empty: no projects, posts or
 * services until each one is translated. Here, lists in a language other
 * than the default one also take the default-language items that have no
 * published translation in it; an item with a translation shows once, in
 * the visitor's language. Single pages are left alone: an untranslated item
 * keeps its one address, in the default language.
 *
 * Runs only on the front end, with Polylang and more than one language.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The current and default languages when the fallback applies, else null.
 *
 * @return array{current: PLL_Language, default: PLL_Language}|null
 */
function sd_lang_fallback_languages() {
	if ( is_admin() || ! function_exists( 'PLL' ) || ! function_exists( 'pll_current_language' ) || ! PLL() || empty( PLL()->model ) ) {
		return null;
	}
	$current = pll_current_language( 'slug' );
	$default = pll_default_language( 'slug' );
	if ( ! $current || ! $default || $current === $default ) {
		return null;
	}
	$model = PLL()->model;
	$cur   = $model->get_language( $current );
	$def   = $model->get_language( $default );
	return $cur && $def ? array(
		'current' => $cur,
		'default' => $def,
	) : null;
}

/**
 * Default-language posts (or terms) that have a published translation in a
 * language: those are left out, so the translation shows instead.
 *
 * @param string $current Language slug.
 * @param string $default Default language slug.
 * @param string $kind    post or term.
 * @return int[]
 */
function sd_lang_fallback_translated_ids( $current, $default, $kind = 'post' ) {
	static $ids = array();
	$key = $kind . ':' . $current;
	if ( isset( $ids[ $key ] ) ) {
		return $ids[ $key ];
	}
	$ids[ $key ] = array();
	$groups      = get_terms(
		array(
			'taxonomy'   => 'term' === $kind ? 'term_translations' : 'post_translations',
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	if ( is_wp_error( $groups ) ) {
		return $ids[ $key ];
	}
	foreach ( $groups as $group ) {
		$members = maybe_unserialize( $group->description );
		if ( ! is_array( $members ) || empty( $members[ $current ] ) || empty( $members[ $default ] ) ) {
			continue;
		}
		$published = 'term' === $kind ? (bool) get_term( (int) $members[ $current ] ) : 'publish' === get_post_status( (int) $members[ $current ] );
		if ( $published ) {
			$ids[ $key ][] = (int) $members[ $default ];
		}
	}
	return $ids[ $key ];
}

/**
 * Widen a list query from "the current language" to "the current language,
 * plus default-language items not translated into it".
 *
 * Runs after Polylang has added its language filter (parse_query, 6).
 *
 * @param WP_Query $query Query.
 */
function sd_lang_fallback_query( $query ) {
	if ( $query->is_singular || $query->is_feed || ! empty( $query->query_vars['post__in'] ) ) {
		return;
	}
	$langs = sd_lang_fallback_languages();
	if ( ! $langs ) {
		return;
	}
	$current = $langs['current'];
	$default = $langs['default'];
	$widened = false;

	// Main queries carry the language as the "lang" query var.
	if ( isset( $query->query_vars['lang'] ) && $current->slug === $query->query_vars['lang'] ) {
		$query->set( 'lang', $current->slug . ',' . $default->slug );
		$widened = true;
	}

	// Other queries get a tax_query clause from Polylang. The posts page
	// gets both, so both are widened.
	if ( ! empty( $query->query_vars['tax_query'] ) && is_array( $query->query_vars['tax_query'] ) ) {
		$cur_tt  = (int) $current->get_tax_prop( 'language', 'term_taxonomy_id' );
		$def_tt  = (int) $default->get_tax_prop( 'language', 'term_taxonomy_id' );
		$clauses = $query->query_vars['tax_query'];
		if ( sd_lang_fallback_widen_clause( $clauses, $cur_tt, $def_tt ) ) {
			$query->set( 'tax_query', $clauses );
			$widened = true;
		}
	}

	if ( $widened ) {
		$skip = sd_lang_fallback_translated_ids( $current->slug, $default->slug );
		if ( $skip ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $skip ) );
		}
	}
}
add_action( 'parse_query', 'sd_lang_fallback_query', 7 );

/**
 * Add the default language to a language clause that holds only the current
 * language, at any depth of a tax_query.
 *
 * @param array $clauses Tax query, changed in place.
 * @param int   $cur_tt  Current language term_taxonomy_id.
 * @param int   $def_tt  Default language term_taxonomy_id.
 * @return bool Whether a clause was widened.
 */
function sd_lang_fallback_widen_clause( &$clauses, $cur_tt, $def_tt ) {
	$changed = false;
	foreach ( $clauses as $key => &$clause ) {
		if ( ! is_array( $clause ) ) {
			continue;
		}
		if ( isset( $clause['taxonomy'] ) ) {
			if ( 'language' === $clause['taxonomy'] && 'term_taxonomy_id' === ( $clause['field'] ?? '' ) && array( $cur_tt ) === array_map( 'intval', (array) $clause['terms'] ) ) {
				$clause['terms']    = array( $cur_tt, $def_tt );
				$clause['operator'] = 'IN';
				$changed            = true;
			}
			continue;
		}
		if ( sd_lang_fallback_widen_clause( $clause, $cur_tt, $def_tt ) ) {
			$changed = true;
		}
	}
	unset( $clause );
	return $changed;
}

/**
 * Terms (categories, industries, service areas) follow the same rule, so
 * the Insights filter and the brand groups are not empty in a new language.
 *
 * @param array $args       get_terms() arguments.
 * @param array $taxonomies Taxonomies.
 * @return array
 */
function sd_lang_fallback_terms( $args, $taxonomies ) {
	if ( isset( $args['lang'] ) || array_intersect( (array) $taxonomies, array( 'language', 'term_language', 'post_translations', 'term_translations' ) ) ) {
		return $args;
	}
	$langs = sd_lang_fallback_languages();
	if ( ! $langs ) {
		return $args;
	}
	$args['lang'] = $langs['current']->slug . ',' . $langs['default']->slug;
	if ( empty( $args['include'] ) ) {
		$skip = sd_lang_fallback_translated_ids( $langs['current']->slug, $langs['default']->slug, 'term' );
		if ( $skip ) {
			$args['exclude'] = array_merge( wp_parse_id_list( $args['exclude'] ?? array() ), $skip );
		}
	}
	return $args;
}
add_filter( 'get_terms_args', 'sd_lang_fallback_terms', 10, 2 );
