<?php
/**
 * Site looks ("skins"): Classic, the original design and the default, and
 * Signal. Chosen under Theme settings → Appearance.
 *
 * Both looks read the same content and the same settings: switching
 * never changes or deletes a setting. Settings only one look uses start
 * with its name (signal_*) and stay saved while the other look is on.
 *
 * Signal also has a day and a night mode: the visitor's system setting,
 * a fixed default, and an optional switch in the menu.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Available looks, key => label.
 *
 * @return array<string, string>
 */
function sd_skins() {
	return array(
		'classic' => __( 'Classic (default)', 'serhandemirel' ),
		'signal'  => __( 'Signal', 'serhandemirel' ),
	);
}

/**
 * Cookie that holds an administrator's preview of another look.
 */
const SD_SKIN_PREVIEW_COOKIE = 'sd_skin_preview';

/**
 * The look of the current request.
 *
 * Administrators can preview a look without switching the site: add
 * ?sd_skin=signal (or classic) to any address; ?sd_skin=off ends it.
 *
 * @return string classic or signal.
 */
function sd_skin() {
	static $skin = null;
	if ( null !== $skin ) {
		return $skin;
	}
	$skins = sd_skins();
	$skin  = (string) sd_opt( 'site_skin' );
	if ( ! isset( $skins[ $skin ] ) ) {
		$skin = 'classic';
	}
	$preview = sd_skin_preview();
	if ( $preview ) {
		$skin = $preview;
	}
	return $skin;
}

/**
 * The look an administrator is previewing, or empty.
 *
 * @return string
 */
function sd_skin_preview() {
	if ( ! function_exists( 'wp_get_current_user' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch.
	$asked = isset( $_GET['sd_skin'] ) ? sanitize_key( wp_unslash( $_GET['sd_skin'] ) ) : '';
	if ( '' === $asked && isset( $_COOKIE[ SD_SKIN_PREVIEW_COOKIE ] ) ) {
		$asked = sanitize_key( wp_unslash( $_COOKIE[ SD_SKIN_PREVIEW_COOKIE ] ) );
	}
	return isset( sd_skins()[ $asked ] ) ? $asked : '';
}

/**
 * Remember or end an administrator's preview.
 */
function sd_skin_preview_cookie() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview switch.
	if ( ! isset( $_GET['sd_skin'] ) || ! current_user_can( 'edit_theme_options' ) || headers_sent() ) {
		return;
	}
	$asked = sanitize_key( wp_unslash( $_GET['sd_skin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$path  = COOKIEPATH ? COOKIEPATH : '/';
	if ( isset( sd_skins()[ $asked ] ) ) {
		setcookie( SD_SKIN_PREVIEW_COOKIE, $asked, 0, $path, COOKIE_DOMAIN, is_ssl(), true );
	} else {
		setcookie( SD_SKIN_PREVIEW_COOKIE, '', time() - HOUR_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), true );
		unset( $_COOKIE[ SD_SKIN_PREVIEW_COOKIE ] );
	}
}
add_action( 'init', 'sd_skin_preview_cookie' );

/**
 * Whether the Signal look is on for this request.
 *
 * @return bool
 */
function sd_is_signal() {
	return 'signal' === sd_skin();
}

/**
 * Day/night mode Signal starts in: system, dark or light.
 *
 * @return string
 */
function sd_signal_mode() {
	$mode = (string) sd_opt( 'signal_mode' );
	return in_array( $mode, array( 'system', 'dark', 'light' ), true ) ? $mode : 'system';
}

/**
 * Body classes for the look.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function sd_skin_body_class( $classes ) {
	$classes[] = 'skin-' . sd_skin();
	return $classes;
}
add_filter( 'body_class', 'sd_skin_body_class' );

/**
 * Signal: pick day or night before the page paints, so it never flashes.
 */
function sd_signal_mode_script() {
	if ( ! sd_is_signal() ) {
		return;
	}
	$mode   = sd_signal_mode();
	$toggle = (bool) sd_opt( 'signal_mode_toggle' );
	?>
	<meta name="color-scheme" content="<?php echo esc_attr( 'system' === $mode ? 'dark light' : $mode ); ?>">
	<script>(function(){var d=document.documentElement,m=<?php echo wp_json_encode( $mode ); ?>;<?php if ( $toggle ) : ?>try{var s=localStorage.getItem('sd-mode');if(s==='dark'||s==='light'){m=s;}}catch(e){}<?php endif; ?>if(m==='system'){m=window.matchMedia&&window.matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';}d.setAttribute('data-mode',m);})();</script>
	<?php
}
add_action( 'wp_head', 'sd_signal_mode_script', 0 );

/**
 * Signal styles and script. The Classic home page animations (GSAP,
 * Lenis, the word slot and logo marquee) are left out under Signal.
 */
function sd_signal_assets() {
	if ( ! sd_is_signal() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'sd-signal', $uri . '/assets/css/signal.css', array( 'sd-style' ), SD_THEME_VERSION );
	wp_enqueue_script( 'sd-signal', $uri . '/assets/js/signal.js', array(), SD_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'sd-signal',
		'sdSignal',
		array(
			'toDay'   => __( 'Switch to day mode', 'serhandemirel' ),
			'toNight' => __( 'Switch to night mode', 'serhandemirel' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sd_signal_assets', 20 );

/**
 * Preload Signal's monospace font next to Inter.
 */
function sd_signal_preload_font() {
	if ( sd_is_signal() ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/assets/fonts/jetbrains-mono-latin-wght-normal.woff2' ) );
	}
}
add_action( 'wp_head', 'sd_signal_preload_font', 1 );

/**
 * "Look" menu in the admin bar: preview the other look on the site.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function sd_skin_admin_bar( $bar ) {
	if ( is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$skins   = sd_skins();
	$preview = sd_skin_preview();
	$current = sd_skin();
	$bar->add_node(
		array(
			'id'    => 'sd-skin',
			/* translators: %s: name of the look */
			'title' => esc_html( sprintf( __( 'Look: %s', 'serhandemirel' ), wp_strip_all_tags( $skins[ $current ] ) ) ) . ( $preview ? ' · ' . esc_html__( 'preview', 'serhandemirel' ) : '' ),
			'href'  => admin_url( 'admin.php?page=sd-theme&tab=appearance' ),
		)
	);
	foreach ( $skins as $key => $label ) {
		$bar->add_node(
			array(
				'parent' => 'sd-skin',
				'id'     => 'sd-skin-' . $key,
				/* translators: %s: name of the look */
				'title'  => esc_html( sprintf( __( 'Preview %s', 'serhandemirel' ), wp_strip_all_tags( $label ) ) ),
				'href'   => add_query_arg( 'sd_skin', $key ),
			)
		);
	}
	if ( $preview ) {
		$bar->add_node(
			array(
				'parent' => 'sd-skin',
				'id'     => 'sd-skin-off',
				'title'  => esc_html__( 'End preview', 'serhandemirel' ),
				'href'   => add_query_arg( 'sd_skin', 'off' ),
			)
		);
	}
	$bar->add_node(
		array(
			'parent' => 'sd-skin',
			'id'     => 'sd-skin-settings',
			'title'  => esc_html__( 'Change the look of the site…', 'serhandemirel' ),
			'href'   => admin_url( 'admin.php?page=sd-theme&tab=appearance' ),
		)
	);
}
add_action( 'admin_bar_menu', 'sd_skin_admin_bar', 90 );

/**
 * The hero line under the name: the Signal text, else the home page
 * introduction, else the profile's short bio.
 *
 * @return string
 */
function sd_signal_lead() {
	$lead = trim( (string) sd_opt( 'signal_hero_lead' ) );
	if ( '' === $lead && sd_opt( 'show_hero_intro' ) ) {
		$lead = trim( (string) sd_opt( 'hero_intro' ) );
	}
	if ( '' === $lead && function_exists( 'sdc_profile' ) ) {
		$lead = trim( (string) sdc_get_profile()['short_bio'] );
	}
	return $lead;
}

/**
 * Newest posts, talks and projects for the Signal news line.
 *
 * @param int $limit How many.
 * @return array<int, array{label: string, title: string, url: string, date: string}>
 */
function sd_signal_ticker_items( $limit = 6 ) {
	$items = array();
	foreach ( get_posts( array( 'posts_per_page' => 3 ) ) as $post ) {
		$items[] = array(
			'label' => __( 'Article', 'serhandemirel' ),
			'title' => get_the_title( $post ),
			'url'   => get_permalink( $post ),
			'date'  => get_post_time( 'Y-m-d', false, $post ),
		);
	}
	if ( function_exists( 'sdc_get_appearances' ) ) {
		foreach ( sdc_get_appearances( 3 ) as $talk ) {
			$items[] = array(
				'label' => $talk['kind_label'],
				'title' => $talk['title'],
				'url'   => $talk['video_url'] ? $talk['video_url'] : ( $talk['url'] ? $talk['url'] : sd_archive_url_if_any( 'sd_appearance' ) ),
				'date'  => $talk['date'],
			);
		}
	}
	foreach ( get_posts( array( 'post_type' => 'sd_project', 'posts_per_page' => 3 ) ) as $post ) {
		$items[] = array(
			'label' => __( 'Project', 'serhandemirel' ),
			'title' => get_the_title( $post ),
			'url'   => get_permalink( $post ),
			'date'  => get_post_time( 'Y-m-d', false, $post ),
		);
	}
	usort(
		$items,
		function ( $a, $b ) {
			return strcmp( $b['date'], $a['date'] );
		}
	);
	return array_slice( $items, 0, $limit );
}

/**
 * Display name of a profile link, from its address: "LinkedIn", "YouTube"...
 *
 * @param string $url Profile address.
 * @return string
 */
function sd_profile_link_label( $url ) {
	$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$host  = preg_replace( '/^(www\.|m\.)/', '', $host );
	$known = array(
		'linkedin.com'  => 'LinkedIn',
		'youtube.com'   => 'YouTube',
		'youtu.be'      => 'YouTube',
		'instagram.com' => 'Instagram',
		'x.com'         => 'X',
		'twitter.com'   => 'X',
		'github.com'    => 'GitHub',
		'medium.com'    => 'Medium',
		'facebook.com'  => 'Facebook',
		'tiktok.com'    => 'TikTok',
		'wikidata.org'  => 'Wikidata',
		'wikipedia.org' => 'Wikipedia',
		'behance.net'   => 'Behance',
		'dribbble.com'  => 'Dribbble',
		'substack.com'  => 'Substack',
		'threads.net'   => 'Threads',
		'bsky.app'      => 'Bluesky',
		'vimeo.com'     => 'Vimeo',
		'spotify.com'   => 'Spotify',
	);
	foreach ( $known as $domain => $label ) {
		if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
			return $label;
		}
	}
	return $host;
}
