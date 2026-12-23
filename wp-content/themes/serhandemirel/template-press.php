<?php
/**
 * Template Name: Press kit
 *
 * Bios in three lengths, photos to download, the facts people ask for and
 * where to find Serhan online, so anyone writing about him, inviting him
 * or introducing him on stage uses the same name, title and photos. The
 * page's own content, when it has any, shows under the bios.
 *
 * @package serhandemirel
 */

get_header();

while ( have_posts() ) :
	the_post();
	$profile = sdc_get_profile();
	$name    = $profile['full_name'] ?? get_bloginfo( 'name' );
	$photos  = sd_press_photos();
	if ( ! empty( $profile['headshot'] ) && ! in_array( (int) $profile['headshot'], wp_list_pluck( $photos, 'id' ), true ) ) {
		$full = wp_get_attachment_image_src( (int) $profile['headshot'], 'full' );
		if ( $full ) {
			array_unshift(
				$photos,
				array(
					'id'      => (int) $profile['headshot'],
					'full'    => $full[0],
					'large'   => (string) wp_get_attachment_image_url( (int) $profile['headshot'], 'large' ),
					'alt'     => $name,
					'caption' => (string) wp_get_attachment_caption( (int) $profile['headshot'] ),
					'width'   => (int) $full[1],
					'height'  => (int) $full[2],
					'size'    => '',
				)
			);
		}
	}
	$bios = array_filter(
		array(
			'one'   => array( __( 'One line', 'serhandemirel' ), trim( $name . ', ' . ( $profile['job_title'] ?? '' ), ', ' ) . ( ! empty( $profile['city'] ) ? ' (' . $profile['city'] . ')' : '' ) ),
			'short' => array( __( 'Short bio', 'serhandemirel' ), (string) ( $profile['short_bio'] ?? '' ) ),
			'long'  => array( __( 'Long bio', 'serhandemirel' ), (string) ( $profile['long_bio'] ?? '' ) ),
		),
		function ( $bio ) {
			return '' !== trim( $bio[1] );
		}
	);
	$facts = array_filter(
		array(
			__( 'Name', 'serhandemirel' )      => $name,
			__( 'Job title', 'serhandemirel' ) => $profile['job_title'] ?? '',
			__( 'Based in', 'serhandemirel' )  => implode( ', ', array_filter( array( $profile['city'] ?? '', $profile['country'] ?? '' ) ) ),
			__( 'Languages', 'serhandemirel' ) => implode( ', ', (array) ( $profile['languages_spoken'] ?? array() ) ),
			__( 'Topics', 'serhandemirel' )    => implode( ', ', sdc_topic_names( $profile['knows_about'] ?? array() ) ),
			__( 'Also known as', 'serhandemirel' ) => implode( ', ', (array) ( $profile['alternate_names'] ?? array() ) ),
		)
	);
	$links = array_values( array_filter( (array) ( $profile['same_as'] ?? array() ), function ( $u ) { return (bool) wp_parse_url( (string) $u, PHP_URL_HOST ); } ) );
	?>
<main id="main" class="relative overflow-hidden">
    <div class="sd-orb w-[45rem] h-[45rem] -top-60 -right-60 bg-purple-900/25"></div>

    <article <?php post_class( 'relative z-10 max-w-6xl mx-auto px-6 pt-36 md:pt-44 pb-24' ); ?>>
        <header class="max-w-3xl">
            <p class="text-sm font-bold tracking-[0.2em] uppercase text-purple-500 mb-4"><?php the_title(); ?></p>
            <h1 class="text-4xl md:text-6xl font-black tracking-tight leading-tight text-white">
                <?php
                /* translators: %s: name */
                echo esc_html( sprintf( __( '%s: press kit', 'serhandemirel' ), $name ) );
                ?>
            </h1>
            <p class="mt-5 text-lg text-gray-300 leading-relaxed"><?php esc_html_e( 'Bios, photos and facts you may use when you write about me, invite me to speak or introduce me. Please credit the photographer where a caption names one.', 'serhandemirel' ); ?></p>
            <p class="mt-6 flex flex-wrap gap-3">
                <a href="<?php echo esc_url( sd_email_url() ); ?>" class="px-5 py-2.5 rounded-full bg-white text-black font-semibold hover:bg-gray-200 transition-colors"><?php esc_html_e( 'Press and speaking requests', 'serhandemirel' ); ?></a>
                <?php if ( sd_about_url() ) : ?>
                <a href="<?php echo esc_url( sd_about_url() ); ?>" class="px-5 py-2.5 rounded-full border border-white/10 text-gray-300 hover:text-white hover:bg-white/10 transition-colors"><?php esc_html_e( 'Full profile', 'serhandemirel' ); ?></a>
                <?php endif; ?>
            </p>
        </header>

        <?php if ( $bios ) : ?>
        <section class="mt-16" aria-labelledby="press-bios">
            <h2 id="press-bios" class="text-3xl md:text-4xl font-bold tracking-tight text-white mb-6"><?php esc_html_e( 'Bios', 'serhandemirel' ); ?></h2>
            <div class="grid gap-4">
                <?php foreach ( $bios as $key => $bio ) : ?>
                <div class="rounded-3xl glass p-6 md:p-8">
                    <div class="flex items-center justify-between gap-4 mb-3">
                        <h3 class="text-sm font-bold tracking-[0.2em] uppercase text-gray-400"><?php echo esc_html( $bio[0] ); ?></h3>
                        <button type="button" class="text-sm px-3 py-1.5 rounded-full border border-white/10 text-gray-300 hover:text-white hover:bg-white/10 transition-colors" data-sd-copy="#press-bio-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Copy', 'serhandemirel' ); ?></button>
                    </div>
                    <div id="press-bio-<?php echo esc_attr( $key ); ?>" class="sd-prose max-w-none"><?php echo wp_kses_post( wpautop( $bio[1] ) ); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ( '' !== trim( get_the_content() ) ) : ?>
            <div class="sd-prose max-w-3xl mt-10"><?php the_content(); ?></div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ( $photos ) : ?>
        <section class="mt-16" aria-labelledby="press-photos">
            <h2 id="press-photos" class="text-3xl md:text-4xl font-bold tracking-tight text-white mb-6"><?php esc_html_e( 'Photos', 'serhandemirel' ); ?></h2>
            <ul class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ( $photos as $photo ) : ?>
                <li>
                    <figure class="rounded-3xl glass p-2 m-0">
                        <a href="<?php echo esc_url( $photo['full'] ); ?>" data-sd-lightbox="press" data-caption="<?php echo esc_attr( $photo['caption'] ); ?>" class="block rounded-[1.25rem] overflow-hidden cursor-zoom-in">
                            <img src="<?php echo esc_url( $photo['large'] ? $photo['large'] : $photo['full'] ); ?>" alt="<?php echo esc_attr( $photo['alt'] ? $photo['alt'] : $name ); ?>" loading="lazy" decoding="async" class="w-full aspect-[4/5] object-cover">
                        </a>
                        <figcaption class="px-3 py-3 flex items-center justify-between gap-3 text-sm">
                            <span class="text-gray-400">
                                <?php echo esc_html( implode( ' · ', array_filter( array( $photo['width'] ? $photo['width'] . '×' . $photo['height'] : '', $photo['size'], $photo['caption'] ) ) ) ); ?>
                            </span>
                            <a href="<?php echo esc_url( $photo['full'] ); ?>" download class="shrink-0 px-3 py-1.5 rounded-full bg-white text-black font-semibold hover:bg-gray-200 transition-colors"><?php esc_html_e( 'Download', 'serhandemirel' ); ?></a>
                        </figcaption>
                    </figure>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php sd_enqueue_media_script(); ?>
        </section>
        <?php endif; ?>

        <div class="mt-16 grid md:grid-cols-2 gap-10">
            <?php if ( $facts ) : ?>
            <section aria-labelledby="press-facts">
                <h2 id="press-facts" class="text-3xl md:text-4xl font-bold tracking-tight text-white mb-6"><?php esc_html_e( 'Facts', 'serhandemirel' ); ?></h2>
                <dl class="divide-y divide-white/10 border-y border-white/10">
                    <?php foreach ( $facts as $label => $value ) : ?>
                    <div class="py-3 grid grid-cols-[8rem_1fr] gap-4">
                        <dt class="text-sm text-gray-500"><?php echo esc_html( $label ); ?></dt>
                        <dd class="text-gray-200"><?php echo esc_html( $value ); ?></dd>
                    </div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <?php endif; ?>
            <?php if ( $links ) : ?>
            <section aria-labelledby="press-links">
                <h2 id="press-links" class="text-3xl md:text-4xl font-bold tracking-tight text-white mb-6"><?php esc_html_e( 'Online', 'serhandemirel' ); ?></h2>
                <ul class="flex flex-wrap gap-2">
                    <?php foreach ( $links as $link ) : ?>
                    <li><a href="<?php echo esc_url( $link ); ?>" rel="me noopener" target="_blank" class="inline-flex px-4 py-2 rounded-full border border-white/10 text-gray-300 hover:text-white hover:bg-white/10 transition-colors"><?php echo esc_html( sd_profile_link_label( $link ) ); ?> ↗</a></li>
                    <?php endforeach; ?>
                </ul>
                <p class="mt-4 text-sm text-gray-500"><?php esc_html_e( 'These are my only official profiles.', 'serhandemirel' ); ?></p>
            </section>
            <?php endif; ?>
        </div>

        <?php if ( function_exists( 'sdc_dates' ) ) : ?>
        <p class="mt-16 text-sm text-gray-500">
            <?php
            /* translators: %s: date */
            echo esc_html( sprintf( __( 'Last updated %s', 'serhandemirel' ), get_the_modified_date() ) );
            ?>
        </p>
        <?php endif; ?>
    </article>
</main>
	<?php
endwhile;

get_template_part( 'template-parts/contact' );
get_footer();
