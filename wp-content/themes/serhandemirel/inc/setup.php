<?php
/**
 * Site setup: a checklist of what still needs doing before going live, and
 * one button (or `wp sdc setup`) that configures Polylang for this site.
 *
 * Polylang is optional: without it the site runs in one language, the one
 * set under Settings → General.
 *
 * @package serhandemirel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site languages, default first.
 *
 * @return string[] WordPress locales.
 */
function sdc_setup_locales() {
	$chosen = array_values( array_intersect( sdc_setup_all_locales(), (array) get_option( 'sdc_site_locales', array() ) ) );
	if ( ! $chosen ) {
		$chosen = sdc_setup_all_locales();
	}
	return (array) apply_filters( 'sdc_setup_locales', $chosen );
}

/**
 * Every language the theme is translated into, default first.
 *
 * @return string[] WordPress locales.
 */
function sdc_setup_all_locales() {
	return array( 'en_US', 'tr_TR', 'fr_FR', 'nl_NL', 'de_DE', 'it_IT' );
}

/**
 * Language names for the setup screen.
 *
 * @return array<string, string> Names keyed by locale.
 */
function sdc_setup_locale_names() {
	return array(
		'en_US' => 'English',
		'tr_TR' => 'Türkçe',
		'fr_FR' => 'Français',
		'nl_NL' => 'Nederlands',
		'de_DE' => 'Deutsch',
		'it_IT' => 'Italiano',
	);
}

/**
 * Save which languages the site opens with. English always stays, first.
 *
 * @param string[] $locales WordPress locales.
 * @return string[] The saved list.
 */
function sdc_setup_save_locales( $locales ) {
	$locales = array_values( array_unique( array_merge( array( 'en_US' ), array_intersect( sdc_setup_all_locales(), (array) $locales ) ) ) );
	update_option( 'sdc_site_locales', $locales, false );
	return $locales;
}

/**
 * Whether Polylang is loaded with the API this setup uses.
 *
 * @return bool
 */
function sdc_setup_has_polylang() {
	return function_exists( 'PLL' ) && PLL() && isset( PLL()->model ) && function_exists( 'pll_languages_list' );
}

/**
 * Add the missing languages and set Polylang's options: English at the
 * root, the others in folders (/tr/, /fr/, ...), no browser detection
 * (the theme handles that), content without a language moved to English.
 *
 * @return string[] What was done, one line each.
 */
function sdc_setup_languages() {
	if ( ! sdc_setup_has_polylang() ) {
		if ( defined( 'POLYLANG_VERSION' ) ) {
			// Polylang is active but, without any language yet, it does not
			// load on the front end: finish the setup on the next admin page.
			update_option( 'sdc_setup_pending', 1 );
			return array( __( 'Polylang is not ready on this request; the languages will be set up on the next admin page.', 'serhandemirel' ) );
		}
		return array( __( 'Polylang is not active. Install and activate it first.', 'serhandemirel' ) );
	}
	delete_option( 'sdc_setup_pending' );
	$done     = array();
	$model    = PLL()->model;
	$existing = (array) pll_languages_list( array( 'fields' => 'locale' ) );

	if ( current_user_can( 'install_languages' ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	}

	foreach ( sdc_setup_locales() as $order => $locale ) {
		if ( in_array( $locale, $existing, true ) ) {
			continue;
		}
		$args   = array(
			'locale'     => $locale,
			'term_group' => $order,
		);
		$result = isset( $model->languages ) && method_exists( $model->languages, 'add' ) ? $model->languages->add( $args ) : $model->add_language( $args );
		if ( is_wp_error( $result ) ) {
			/* translators: 1: locale, 2: error message */
			$done[] = sprintf( __( 'Could not add %1$s: %2$s', 'serhandemirel' ), $locale, $result->get_error_message() );
			continue;
		}
		/* translators: %s: locale, e.g. fr_FR */
		$done[] = sprintf( __( 'Added %s.', 'serhandemirel' ), $locale );
		if ( 'en_US' !== $locale && function_exists( 'wp_download_language_pack' ) ) {
			wp_download_language_pack( $locale );
		}
	}

	$default = (string) strtok( sdc_setup_locales()[0], '_' );
	$wanted  = array(
		'default_lang'  => $default,
		'force_lang'    => 1,
		'hide_default'  => true,
		'rewrite'       => true,
		'browser'       => false,
		// A translated front page lives at /tr/, not /tr/<page-slug>/.
		'redirect_lang' => true,
	);
	$options = PLL()->options;
	foreach ( $wanted as $key => $value ) {
		$options[ $key ] = $value;
	}
	if ( is_object( $options ) && method_exists( $options, 'save' ) ) {
		$options->save();
	} else {
		update_option( 'polylang', $options );
	}
	$done[] = __( 'Polylang set up: English at the site root, other languages in folders, browser detection left to the theme.', 'serhandemirel' );

	if ( method_exists( $model, 'set_language_in_mass' ) ) {
		$model->set_language_in_mass( $default );
		$done[] = __( 'Content without a language was set to English.', 'serhandemirel' );
	}

	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		$done[] = __( 'Permalinks set to "Post name".', 'serhandemirel' );
	}
	update_option( 'sdc_flush_rewrite', 1 );

	// A static front page and posts page need a copy in every language.
	if ( 'page' === get_option( 'show_on_front' ) ) {
		$done = array_merge( $done, sdc_setup_page_translations() );
	}

	return $done;
}

/**
 * The pages the theme needs, by role: front page, posts page (Insights),
 * About, FAQ and Press kit.
 *
 * @return array<string, array{title: string, slug: string, template: string}>
 */
function sdc_setup_page_roles() {
	return array(
		'front' => array(
			'title'    => __( 'Home', 'serhandemirel' ),
			'slug'     => 'home',
			'template' => '',
		),
		'posts' => array(
			'title'    => __( 'Insights', 'serhandemirel' ),
			'slug'     => 'insights',
			'template' => '',
		),
		'about' => array(
			'title'    => __( 'About', 'serhandemirel' ),
			'slug'     => 'about',
			'template' => 'template-profile.php',
		),
		'faq'   => array(
			'title'    => __( 'FAQ', 'serhandemirel' ),
			'slug'     => 'faq',
			'template' => 'template-faq.php',
		),
		'press' => array(
			'title'    => __( 'Press kit', 'serhandemirel' ),
			'slug'     => 'press',
			'template' => 'template-press.php',
		),
	);
}

/**
 * The existing page for a role in the default language, or 0.
 *
 * @param string $role Role key from sdc_setup_page_roles().
 * @return int
 */
function sdc_setup_find_page( $role ) {
	$roles = sdc_setup_page_roles();
	$def   = $roles[ $role ];
	$found = 0;
	if ( 'front' === $role && 'page' === get_option( 'show_on_front' ) ) {
		$found = (int) get_option( 'page_on_front' );
	} elseif ( 'posts' === $role ) {
		$found = (int) get_option( 'page_for_posts' );
	}
	if ( ! $found && $def['template'] ) {
		$ids   = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'lang'           => function_exists( 'pll_default_language' ) && pll_default_language() ? pll_default_language() : '',
				'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- setup only.
				'meta_value'     => $def['template'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- setup only.
			)
		);
		$found = $ids ? (int) $ids[0] : 0;
	}
	if ( ! $found ) {
		$page  = get_page_by_path( $def['slug'] );
		$found = $page && ( ! $def['template'] || $def['template'] === get_page_template_slug( $page ) ) ? (int) $page->ID : 0;
	}
	return $found && get_post( $found ) ? $found : 0;
}

/**
 * Create the missing pages, publish them, and set the front page and the
 * posts page under Settings → Reading. Existing pages are kept as they are.
 *
 * @return string[] What was done, one line each.
 */
function sdc_setup_pages() {
	$done = array();
	$ids  = array();
	foreach ( sdc_setup_page_roles() as $role => $def ) {
		$id = sdc_setup_find_page( $role );
		if ( $id ) {
			if ( 'publish' !== get_post_status( $id ) ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'publish',
					)
				);
				/* translators: %s: page title */
				$done[] = sprintf( __( 'Published "%s".', 'serhandemirel' ), get_the_title( $id ) );
			}
		} else {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $def['title'],
					'post_name'    => $def['slug'],
					'post_content' => '',
					'meta_input'   => $def['template'] ? array( '_wp_page_template' => $def['template'] ) : array(),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				/* translators: 1: page title, 2: error message */
				$done[] = sprintf( __( 'Could not create "%1$s": %2$s', 'serhandemirel' ), $def['title'], $id->get_error_message() );
				continue;
			}
			if ( function_exists( 'sdc_set_default_language' ) ) {
				sdc_set_default_language( $id );
			}
			/* translators: %s: page title */
			$done[] = sprintf( __( 'Created the page "%s".', 'serhandemirel' ), $def['title'] );
		}
		$ids[ $role ] = (int) $id;
	}

	if ( ! empty( $ids['front'] ) && ! empty( $ids['posts'] ) ) {
		$changed = 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front' ) !== $ids['front'] || (int) get_option( 'page_for_posts' ) !== $ids['posts'];
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['front'] );
		update_option( 'page_for_posts', $ids['posts'] );
		if ( $changed ) {
			$done[] = __( 'Settings → Reading: the home page shows the one-page front page, Insights lists the posts.', 'serhandemirel' );
		}
	}

	if ( sdc_setup_has_polylang() && pll_languages_list() ) {
		$done = array_merge( $done, sdc_setup_page_translations() );
	}
	update_option( 'sdc_flush_rewrite', 1 );

	return $done ? $done : array( __( 'All pages were already in place.', 'serhandemirel' ) );
}

/**
 * A theme string in another language, read from the theme's own .mo file.
 * switch_to_locale() does not reload the theme's translations everywhere
 * (WP-CLI, for one), so the copies would keep their English titles.
 *
 * @param string $text   English text, as in the theme.
 * @param string $locale Locale such as tr_TR.
 * @return string
 */
function sdc_setup_translate( $text, $locale ) {
	static $files = array();
	if ( ! array_key_exists( $locale, $files ) ) {
		$files[ $locale ] = null;
		$file             = get_template_directory() . '/languages/' . $locale . '.mo';
		if ( class_exists( 'MO' ) && is_readable( $file ) ) {
			$mo = new MO();
			if ( $mo->import_from_file( $file ) ) {
				$files[ $locale ] = $mo;
			}
		}
	}
	return $files[ $locale ] ? $files[ $locale ]->translate( $text ) : $text;
}

/**
 * Give the front page and the posts page a copy in every language, as
 * Polylang needs. The other pages keep one copy in the default language
 * until they are translated; lists and links fall back to it.
 *
 * @return string[] What was done, one line each.
 */
function sdc_setup_page_translations() {
	if ( ! sdc_setup_has_polylang() || ! function_exists( 'pll_save_post_translations' ) ) {
		return array();
	}
	$done    = array();
	$default = pll_default_language();
	foreach ( array( 'front' => (int) get_option( 'page_on_front' ), 'posts' => (int) get_option( 'page_for_posts' ) ) as $role => $source ) {
		if ( ! $source || ! get_post( $source ) ) {
			continue;
		}
		if ( ! pll_get_post_language( $source ) ) {
			pll_set_post_language( $source, $default );
		}
		$group = pll_get_post_translations( $source );
		foreach ( PLL()->model->get_languages_list() as $language ) {
			if ( ! empty( $group[ $language->slug ] ) && get_post( $group[ $language->slug ] ) ) {
				continue;
			}
			// The copy's title, in its own language. Both strings are in the
			// theme's translations (404 page, menu).
			$title = sdc_setup_translate( 'front' === $role ? 'Home' : 'Insights', $language->locale );
			$id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $title,
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			pll_set_post_language( $id, $language->slug );
			$group[ $language->slug ] = (int) $id;
			pll_save_post_translations( $group );
			/* translators: 1: page title, 2: language name */
			$done[] = sprintf( __( 'Created "%1$s" for %2$s.', 'serhandemirel' ), $title, $language->name );
		}
	}
	return $done;
}

/**
 * Finish a setup that was asked for before Polylang could load.
 */
function sdc_setup_run_pending() {
	if ( get_option( 'sdc_setup_pending' ) && current_user_can( 'manage_options' ) && sdc_setup_has_polylang() ) {
		sdc_setup_languages();
	}
}
add_action( 'admin_init', 'sdc_setup_run_pending' );

/**
 * Flush permalinks on the request after setup, once Polylang has added
 * its language rules.
 */
function sdc_setup_flush_rewrite() {
	if ( get_option( 'sdc_flush_rewrite' ) ) {
		delete_option( 'sdc_flush_rewrite' );
		flush_rewrite_rules();
	}
}
add_action( 'wp_loaded', 'sdc_setup_flush_rewrite' );

/**
 * Checklist rows: label, done, what to do.
 *
 * @return array<int, array{label: string, ok: bool, fix: string}>
 */
function sdc_setup_checks() {
	$polylang = sdc_setup_has_polylang();
	$profile  = get_option( 'sdc_profile', array() );
	$services = wp_count_posts( 'sd_service_page' );
	$checks   = array();

	if ( $polylang ) {
		$missing = array_diff( sdc_setup_locales(), (array) pll_languages_list( array( 'fields' => 'locale' ) ) );
		$checks[] = array(
			/* translators: %s: list of language names */
			'label' => sprintf( __( 'The site languages exist: %s', 'serhandemirel' ), implode( ', ', array_intersect_key( sdc_setup_locale_names(), array_flip( sdc_setup_locales() ) ) ) ),
			'ok'    => ! $missing,
			'fix'   => __( 'Press "Set up languages" below.', 'serhandemirel' ),
		);
		$checks[] = array(
			'label' => __( 'Polylang\'s own browser detection is off', 'serhandemirel' ),
			'ok'    => empty( PLL()->options['browser'] ),
			'fix'   => __( 'Press "Set up languages" below.', 'serhandemirel' ),
		);
	} else {
		$checks[] = array(
			'label' => __( 'More than one language (optional)', 'serhandemirel' ),
			'ok'    => false,
			'fix'   => __( 'The site runs in the language set under Settings → General. For the six-language site, install and activate Polylang (Plugins → Add New → "Polylang"), then press "Set up languages" below.', 'serhandemirel' ),
		);
	}

	return array_merge(
		$checks,
		array(
			array(
				'label' => __( 'Pretty permalinks', 'serhandemirel' ),
				'ok'    => (bool) get_option( 'permalink_structure' ),
				'fix'   => __( 'Settings → Permalinks → Post name.', 'serhandemirel' ),
			),
			array(
				'label' => __( 'Front page, Insights, About, FAQ and Press kit pages are published', 'serhandemirel' ),
				'ok'    => 'page' === get_option( 'show_on_front' ) && get_option( 'page_for_posts' ) && ! in_array( 0, array_map( 'sdc_setup_find_page', array_keys( sdc_setup_page_roles() ) ), true ),
				'fix'   => __( 'Press "Create pages" below.', 'serhandemirel' ),
			),
			array(
				'label' => __( 'A privacy notice is published (linked under the contact form)', 'serhandemirel' ),
				'ok'    => ( function_exists( 'sd_opt' ) && sd_opt( 'privacy_url' ) ) || '' !== get_privacy_policy_url(),
				'fix'   => __( 'Settings → Privacy: write and publish the privacy page.', 'serhandemirel' ),
			),
			array(
				'label' => __( 'Profile is filled in', 'serhandemirel' ),
				'ok'    => ! empty( $profile['global']['headshot'] ) && ! empty( $profile['lang'] ),
				'fix'   => __( 'Profile → add your photo, bio and profile links.', 'serhandemirel' ),
			),
			array(
				'label' => __( 'Service pages are published', 'serhandemirel' ),
				'ok'    => $services && $services->publish > 0,
				'fix'   => __( 'Services → review the drafts and publish them.', 'serhandemirel' ),
			),
			array(
				'label' => __( 'Search engines may index the site', 'serhandemirel' ),
				'ok'    => (bool) get_option( 'blog_public' ),
				'fix'   => __( 'Settings → Reading → untick "Discourage search engines".', 'serhandemirel' ),
			),
			array(
				'label' => __( 'Every page may be indexed, not only the front page', 'serhandemirel' ),
				'ok'    => ! ( function_exists( 'sd_index_front_only' ) && sd_index_front_only() ),
				'fix'   => __( 'When the rest of the site is ready to be found: Theme options → General → untick "Let search engines index only the front page".', 'serhandemirel' ),
			),
			array(
				'label' => __( 'Mail can be sent (for the contact form)', 'serhandemirel' ),
				'ok'    => defined( 'WPMS_ON' ) || class_exists( 'PostmanOptions' ) || function_exists( 'fluentSmtpInit' ) || has_action( 'phpmailer_init' ),
				'fix'   => __( 'Install an SMTP plugin (e.g. WP Mail SMTP or FluentSMTP) and send a test email.', 'serhandemirel' ),
			),
		)
	);
}

/**
 * Tools → Site setup.
 */
function sdc_setup_menu() {
	add_management_page( __( 'Site setup', 'serhandemirel' ), __( 'Site setup', 'serhandemirel' ), 'manage_options', 'sdc-setup', 'sdc_render_setup_page' );
}
add_action( 'admin_menu', 'sdc_setup_menu' );

/**
 * Print the setup screen.
 */
function sdc_render_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report = get_transient( 'sdc_setup_report' );
	delete_transient( 'sdc_setup_report' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Site setup', 'serhandemirel' ); ?></h1>
		<?php if ( $report ) : ?>
			<div class="notice notice-success"><ul><?php foreach ( (array) $report as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul></div>
		<?php endif; ?>
		<table class="widefat striped" style="max-width:860px">
			<tbody>
			<?php foreach ( sdc_setup_checks() as $check ) : ?>
				<tr>
					<td style="width:28px"><span class="dashicons <?php echo $check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>" style="color:<?php echo $check['ok'] ? '#008a20' : '#dba617'; ?>"></span></td>
					<td><strong><?php echo esc_html( $check['label'] ); ?></strong><?php if ( ! $check['ok'] ) : ?><br><span class="description"><?php echo esc_html( $check['fix'] ); ?></span><?php endif; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1.5em">
			<input type="hidden" name="action" value="sdc_setup_pages">
			<?php wp_nonce_field( 'sdc_setup_pages' ); ?>
			<?php submit_button( __( 'Create pages', 'serhandemirel' ), 'secondary', 'submit', false ); ?>
			<p class="description"><?php esc_html_e( 'Creates the missing Home, Insights, About, FAQ and Press kit pages and sets Home as the front page and Insights as the posts page. Existing pages are kept. Safe to run again.', 'serhandemirel' ); ?></p>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1.5em">
			<input type="hidden" name="action" value="sdc_setup_languages">
			<?php wp_nonce_field( 'sdc_setup_languages' ); ?>
			<fieldset style="margin-bottom:.75em">
				<legend class="screen-reader-text"><?php esc_html_e( 'Site languages', 'serhandemirel' ); ?></legend>
				<?php foreach ( sdc_setup_locale_names() as $locale => $language_name ) : ?>
				<label style="margin-right:1.25em"><input type="checkbox" name="sdc_locales[]" value="<?php echo esc_attr( $locale ); ?>" <?php checked( in_array( $locale, sdc_setup_locales(), true ) ); ?> <?php disabled( 'en_US' === $locale ); ?>> <?php echo esc_html( $language_name ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<?php submit_button( __( 'Set up languages', 'serhandemirel' ), 'primary', 'submit', false, sdc_setup_has_polylang() ? array() : array( 'disabled' => 'disabled' ) ); ?>
			<p class="description"><?php esc_html_e( 'Adds the ticked languages to Polylang (English stays the default, at the site root; the others get a folder such as /tr/), downloads their WordPress translations and sets the recommended options. Until a project, post or page is translated, the other languages show it in English. Safe to run again.', 'serhandemirel' ); ?></p>
		</form>
	</div>
	<?php
}

/**
 * Handle the button.
 */
function sdc_setup_languages_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'serhandemirel' ) );
	}
	check_admin_referer( 'sdc_setup_languages' );
	$locales = isset( $_POST['sdc_locales'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['sdc_locales'] ) ) : array();
	sdc_setup_save_locales( $locales );
	set_transient( 'sdc_setup_report', sdc_setup_languages(), 60 );
	wp_safe_redirect( admin_url( 'tools.php?page=sdc-setup' ) );
	exit;
}
add_action( 'admin_post_sdc_setup_languages', 'sdc_setup_languages_action' );

/**
 * Handle the "Create pages" button.
 */
function sdc_setup_pages_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'serhandemirel' ) );
	}
	check_admin_referer( 'sdc_setup_pages' );
	set_transient( 'sdc_setup_report', sdc_setup_pages(), 60 );
	wp_safe_redirect( admin_url( 'tools.php?page=sdc-setup' ) );
	exit;
}
add_action( 'admin_post_sdc_setup_pages', 'sdc_setup_pages_action' );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * `wp sdc setup [--languages=en_US,tr_TR]`: set up the site languages.
	 * Without --languages, the languages chosen last time (or all six).
	 */
	WP_CLI::add_command(
		'sdc setup',
		function ( $args, $assoc_args ) {
			if ( ! empty( $assoc_args['languages'] ) ) {
				$saved = sdc_setup_save_locales( array_map( 'trim', explode( ',', $assoc_args['languages'] ) ) );
				WP_CLI::log( 'Languages: ' . implode( ', ', $saved ) );
			}
			foreach ( sdc_setup_languages() as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( __( 'Done.', 'serhandemirel' ) );
		}
	);

	/**
	 * `wp sdc pages`: create the missing pages and set the front and posts pages.
	 */
	WP_CLI::add_command(
		'sdc pages',
		function () {
			foreach ( sdc_setup_pages() as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( __( 'Done.', 'serhandemirel' ) );
		}
	);
}
