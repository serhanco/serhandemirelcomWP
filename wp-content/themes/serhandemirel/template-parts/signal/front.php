<?php
/**
 * Signal look: the home page.
 *
 * Brands first, then projects with my part in each, then the topics I
 * speak and write about, the services and who I am. Every word is in the
 * HTML, so search engines and AI assistants read the same page people see.
 * Section ids match the Classic page, so menu links work in both looks.
 *
 * @package serhandemirel
 */

$sd_profile  = function_exists( 'sdc_get_profile' ) ? sdc_get_profile() : array();
$sd_name     = trim( (string) sd_opt( 'hero_title' ) );
$sd_words    = preg_split( '/\s+/', $sd_name );
$sd_last     = count( $sd_words ) > 1 ? array_pop( $sd_words ) : '';
$sd_eyebrow  = array_filter( array( (string) sd_opt( 'hero_subtitle' ), (string) ( $sd_profile['city'] ?? '' ) ) );
$sd_lead     = sd_signal_lead();
$sd_brands   = sd_opt( 'show_brands' ) ? sd_brand_wall() : array();
$sd_projects = sdc_get_projects();
$sd_section  = 0;

// Hero media: the chosen video, else the profile photo.
$sd_video  = sd_parse_video_url( (string) sd_opt( 'signal_hero_video' ) );
$sd_poster = sdc_attachment_src( (int) sd_opt( 'signal_hero_poster' ), 'large' );
if ( $sd_video ) {
	$sd_video['title'] = $sd_name;
	if ( $sd_poster ) {
		$sd_video['thumb'] = $sd_poster;
	} elseif ( ! $sd_video['thumb'] ) {
		$sd_video['thumb'] = (string) ( $sd_profile['headshot_url'] ?? '' );
	}
}

/**
 * Numbered section heading, e.g. "01 / Brands".
 *
 * @param int    $number Section number.
 * @param string $label  Short label.
 * @param string $title  Heading.
 * @param string $id     Heading id.
 */
$sd_heading = function ( $number, $label, $title, $id ) {
	?>
	<p class="sg-label"><span class="sg-accent"><?php echo esc_html( sprintf( '%02d', $number ) ); ?></span> / <?php echo esc_html( $label ); ?></p>
	<h2 id="<?php echo esc_attr( $id ); ?>" class="sg-h2"><?php echo esc_html( $title ); ?></h2>
	<?php
};
?>
<main id="main" class="sg-main">

    <section class="sg-hero" aria-labelledby="sg-hero-title">
        <div class="sg-wrap sg-hero__grid">
            <div class="sg-hero__text">
                <?php if ( $sd_eyebrow ) : ?>
                <p class="sg-eyebrow"><span class="sg-dot" aria-hidden="true"></span><?php echo esc_html( implode( ' · ', $sd_eyebrow ) ); ?></p>
                <?php endif; ?>
                <h1 id="sg-hero-title" class="sg-hero__title"><?php echo esc_html( implode( ' ', $sd_words ) ); ?><?php if ( $sd_last ) : ?> <span class="sg-accent"><?php echo esc_html( $sd_last ); ?></span><?php endif; ?></h1>
                <?php if ( $sd_lead ) : ?>
                <p class="sg-hero__lead"><?php echo esc_html( $sd_lead ); ?></p>
                <?php endif; ?>
                <div class="sg-hero__actions">
                    <button type="button" class="sg-btn sg-btn--accent sg-btn--lg" onclick="openProjectModal()"><?php esc_html_e( 'Start a Project', 'serhandemirel' ); ?> <span aria-hidden="true">→</span></button>
                    <?php if ( $sd_projects ) : ?>
                    <a class="sg-btn sg-btn--ghost sg-btn--lg" href="#portfolio"><?php esc_html_e( 'See the projects', 'serhandemirel' ); ?></a>
                    <?php endif; ?>
                </div>
                <?php
                $sd_proof = array_slice( array_filter( $sd_brands, function ( $b ) { return $b['count'] > 0; } ), 0, 6 );
                if ( count( $sd_proof ) < 4 ) {
                    $sd_proof = array_slice( $sd_brands, 0, 6 );
                }
                if ( $sd_proof ) :
                    ?>
                <div class="sg-hero__proof">
                    <p class="sg-label"><?php esc_html_e( 'Worked with', 'serhandemirel' ); ?></p>
                    <ul>
                        <?php foreach ( $sd_proof as $sd_b ) : ?>
                        <li><img class="sg-logo" src="<?php echo esc_url( $sd_b['white'] ); ?>" alt="<?php echo esc_attr( $sd_b['name'] ); ?>" loading="lazy" decoding="async"></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>

            <figure class="sg-hero__media">
                <?php if ( $sd_video ) : ?>
                    <?php echo sd_video_player( $sd_video, 'sg-hero__video sd-on-media' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
                <?php elseif ( ! empty( $sd_profile['headshot_url'] ) ) : ?>
                    <img class="sg-hero__photo" src="<?php echo esc_url( $sd_profile['headshot_url'] ); ?>" alt="<?php echo esc_attr( $sd_name ); ?>" fetchpriority="high" decoding="async">
                <?php else : ?>
                    <div class="sg-hero__placeholder" aria-hidden="true"><span><?php echo esc_html( mb_substr( $sd_name, 0, 1 ) . mb_substr( $sd_last, 0, 1 ) ); ?></span></div>
                <?php endif; ?>
                <?php if ( $sd_video ) : ?>
                <figcaption class="sg-mono"><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Watch: %s', 'serhandemirel' ), $sd_name ) ); ?></figcaption>
                <?php endif; ?>
            </figure>
        </div>
    </section>

    <?php if ( $sd_brands ) : ?>
    <section id="brands" class="sg-section" aria-labelledby="sg-brands-title">
        <div class="sg-wrap">
            <header class="sg-section__head">
                <div>
                    <?php $sd_heading( ++$sd_section, __( 'Brands', 'serhandemirel' ), (string) sd_opt( 'signal_brands_title' ), 'sg-brands-title' ); ?>
                </div>
                <?php if ( sd_opt( 'signal_brands_intro' ) ) : ?>
                <p class="sg-section__intro"><?php echo esc_html( sd_opt( 'signal_brands_intro' ) ); ?></p>
                <?php endif; ?>
            </header>
            <?php
            $sd_visible = array_slice( $sd_brands, 0, 15 );
            $sd_rest    = array_slice( $sd_brands, 15 );
            $sd_tile    = function ( $brand ) {
                $tag   = $brand['link'] ? 'a' : 'div';
                $attrs = $brand['link'] ? ' href="' . esc_url( $brand['link'] ) . '"' : '';
                ?>
                <li>
                    <<?php echo esc_html( $tag ); ?> class="sg-brand"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
                        <img class="sg-logo" src="<?php echo esc_url( $brand['white'] ); ?>" alt="" loading="lazy" decoding="async">
                        <span class="sg-brand__name"><?php echo esc_html( $brand['name'] ); ?></span>
                        <?php if ( $brand['count'] ) : ?>
                        <span class="sg-brand__meta">
                            <?php if ( $brand['involvement_label'] ) : ?><span class="sg-part sg-part--<?php echo esc_attr( $brand['involvement'] ); ?>"><?php echo esc_html( $brand['involvement_label'] ); ?></span><?php endif; ?>
                            <span class="sg-mono"><?php echo esc_html( sprintf( /* translators: %d: number of projects */ _n( '%d project', '%d projects', $brand['count'], 'serhandemirel' ), $brand['count'] ) ); ?></span>
                        </span>
                        <?php endif; ?>
                    </<?php echo esc_html( $tag ); ?>>
                </li>
                <?php
            };
            ?>
            <ul class="sg-brands">
                <?php array_map( $sd_tile, $sd_visible ); ?>
            </ul>
            <?php if ( $sd_rest ) : ?>
            <details class="sg-more">
                <summary class="sg-btn sg-btn--ghost"><?php echo esc_html( sprintf( /* translators: %d: number of brands */ __( 'Show all %d brands', 'serhandemirel' ), count( $sd_brands ) ) ); ?></summary>
                <ul class="sg-brands sg-brands--rest">
                    <?php array_map( $sd_tile, $sd_rest ); ?>
                </ul>
            </details>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php
    if ( $sd_projects ) :
        // The first project ticked "Show on home page" leads; the newest otherwise.
        $sd_lead_project = $sd_projects[0];
        foreach ( $sd_projects as $sd_p ) {
            if ( sdc_get( $sd_p['id'], 'featured' ) ) {
                $sd_lead_project = $sd_p;
                break;
            }
        }
        $sd_others = array_values( array_filter( $sd_projects, function ( $p ) use ( $sd_lead_project ) { return $p['id'] !== $sd_lead_project['id']; } ) );
        $sd_grid   = array_slice( $sd_others, 0, 6 );
        $sd_parts  = array();
        foreach ( $sd_projects as $sd_p ) {
            if ( $sd_p['involvement'] ) {
                $sd_parts[ $sd_p['involvement'] ] = $sd_p['involvement_label'];
            }
        }
        $sd_parts = array_intersect_key( sd_involvement_labels(), $sd_parts );
        $sd_card  = function ( $project, $lead = false ) {
            $counts = sd_project_media_counts( $project['id'] );
            ?>
            <article class="sg-card<?php echo $lead ? ' sg-card--lead' : ''; ?>" data-part="<?php echo esc_attr( $project['involvement'] ); ?>">
                <a class="sg-card__link" href="<?php echo esc_url( $project['permalink'] ); ?>">
                    <div class="sg-card__media sd-on-media">
                        <?php if ( $project['image'] ) : ?>
                        <img src="<?php echo esc_url( $project['image'] ); ?>" alt="" loading="lazy" decoding="async">
                        <?php else : ?>
                        <span class="sg-card__ph" aria-hidden="true"></span>
                        <?php endif; ?>
                        <span class="sg-card__badges">
                            <?php if ( $project['involvement_label'] ) : ?><span class="sg-part sg-part--<?php echo esc_attr( $project['involvement'] ); ?>"><?php echo esc_html( $project['involvement_label'] ); ?></span><?php endif; ?>
                            <?php if ( $counts['label'] ) : ?><span class="sg-chip-dark"><?php echo esc_html( $counts['label'] ); ?></span><?php endif; ?>
                        </span>
                    </div>
                    <div class="sg-card__body">
                        <p class="sg-mono sg-card__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $project['client'], $project['year'] ? (string) $project['year'] : $project['period'] ) ) ) ); ?></p>
                        <h3 class="sg-card__title"><?php echo esc_html( $project['title'] ); ?></h3>
                        <?php if ( $project['summary'] ) : ?>
                        <p class="sg-card__text"><?php echo esc_html( $project['summary'] ); ?></p>
                        <?php endif; ?>
                        <?php if ( $lead && $project['role'] ) : ?>
                        <p class="sg-card__role"><span class="sg-label"><?php esc_html_e( 'My role', 'serhandemirel' ); ?></span> <?php echo esc_html( $project['role'] ); ?></p>
                        <?php endif; ?>
                    </div>
                </a>
            </article>
            <?php
        };
        ?>
    <section id="portfolio" class="sg-section" aria-labelledby="sg-work-title" data-sg-work>
        <div class="sg-wrap">
            <header class="sg-section__head">
                <div>
                    <?php $sd_heading( ++$sd_section, __( 'Work', 'serhandemirel' ), (string) sd_opt( 'signal_work_title' ), 'sg-work-title' ); ?>
                </div>
                <?php if ( count( $sd_parts ) > 1 ) : ?>
                <div class="sg-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by my part', 'serhandemirel' ); ?>">
                    <button type="button" class="sg-filter" data-sg-part="all" aria-pressed="true"><?php esc_html_e( 'All', 'serhandemirel' ); ?></button>
                    <?php foreach ( $sd_parts as $sd_key => $sd_label ) : ?>
                    <button type="button" class="sg-filter" data-sg-part="<?php echo esc_attr( $sd_key ); ?>" aria-pressed="false"><?php echo esc_html( $sd_label ); ?></button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </header>
            <div class="sg-work">
                <?php $sd_card( $sd_lead_project, true ); ?>
                <?php if ( $sd_grid ) : ?>
                <div class="sg-work__grid">
                    <?php foreach ( $sd_grid as $sd_p ) { $sd_card( $sd_p ); } ?>
                </div>
                <?php endif; ?>
            </div>
            <p class="sg-empty" data-sg-empty hidden><?php esc_html_e( 'No projects with this part on the home page yet.', 'serhandemirel' ); ?></p>
            <?php $sd_archive = get_post_type_archive_link( 'sd_project' ); ?>
            <?php if ( $sd_archive ) : ?>
            <p class="sg-section__more"><a class="sg-link" href="<?php echo esc_url( $sd_archive ); ?>"><?php echo esc_html( sprintf( /* translators: %d: number of projects */ _n( 'See the project', 'See all %d projects', count( $sd_projects ), 'serhandemirel' ), count( $sd_projects ) ) ); ?> <span aria-hidden="true">→</span></a></p>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php
    // Topics: categories with articles, else the profile's areas of expertise.
    $sd_cats   = function_exists( 'sd_insight_categories' ) ? sd_insight_categories() : array();
    $sd_topics = $sd_cats ? array() : sdc_topic_names( $sd_profile['knows_about'] ?? array() );
    $sd_feed   = array();
    foreach ( get_posts( array( 'posts_per_page' => 4 ) ) as $sd_post ) {
        $sd_cat    = get_the_category( $sd_post->ID );
        $sd_feed[] = array(
            'kind'  => $sd_cat ? $sd_cat[0]->name : __( 'Article', 'serhandemirel' ),
            'title' => get_the_title( $sd_post ),
            'url'   => get_permalink( $sd_post ),
            'date'  => get_post_time( 'Y-m-d', false, $sd_post ),
            'meta'  => sprintf( /* translators: %d: minutes */ __( '%d min read', 'serhandemirel' ), sd_read_time( $sd_post->ID ) ),
            'image' => (string) get_the_post_thumbnail_url( $sd_post, 'large' ),
            'text'  => get_the_excerpt( $sd_post ),
        );
    }
    if ( function_exists( 'sdc_get_appearances' ) ) {
        foreach ( sdc_get_appearances( 3 ) as $sd_talk ) {
            $sd_feed[] = array(
                'kind'  => $sd_talk['kind_label'],
                'title' => $sd_talk['title'],
                'url'   => $sd_talk['video_url'] ? $sd_talk['video_url'] : ( $sd_talk['url'] ? $sd_talk['url'] : sd_archive_url_if_any( 'sd_appearance' ) ),
                'date'  => $sd_talk['date'],
                'meta'  => implode( ' · ', array_filter( array( $sd_talk['event'], $sd_talk['host'] ) ) ),
                'image' => $sd_talk['image'],
                'text'  => $sd_talk['excerpt'],
            );
        }
    }
    usort( $sd_feed, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ); } );
    $sd_feed = array_slice( $sd_feed, 0, 5 );
    if ( $sd_feed || $sd_cats || $sd_topics ) :
        ?>
    <section id="insights" class="sg-section" aria-labelledby="sg-topics-title">
        <div class="sg-wrap sg-topics">
            <div class="sg-topics__side">
                <?php $sd_heading( ++$sd_section, __( 'Insights', 'serhandemirel' ), (string) sd_opt( 'signal_topics_title' ), 'sg-topics-title' ); ?>
                <ul class="sg-tags">
                    <?php foreach ( $sd_cats as $sd_cat ) : ?>
                    <li><a class="sg-tag" href="<?php echo esc_url( get_category_link( $sd_cat ) ); ?>"><?php echo esc_html( $sd_cat->name ); ?> <span class="sg-mono"><?php echo esc_html( (string) $sd_cat->count ); ?></span></a></li>
                    <?php endforeach; ?>
                    <?php foreach ( $sd_topics as $sd_topic ) : ?>
                    <li><span class="sg-tag"><?php echo esc_html( $sd_topic ); ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <p class="sg-topics__links">
                    <?php if ( sd_insights_url() ) : ?><a class="sg-link" href="<?php echo esc_url( sd_insights_url() ); ?>"><?php esc_html_e( 'All articles', 'serhandemirel' ); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
                    <?php if ( sd_archive_url_if_any( 'sd_appearance' ) ) : ?><a class="sg-link" href="<?php echo esc_url( sd_archive_url_if_any( 'sd_appearance' ) ); ?>"><?php esc_html_e( 'Talks & press', 'serhandemirel' ); ?> <span aria-hidden="true">→</span></a><?php endif; ?>
                </p>
            </div>
            <?php if ( $sd_feed ) : ?>
            <ol class="sg-feed">
                <?php foreach ( $sd_feed as $sd_i => $sd_item ) : ?>
                <li class="sg-feed__item<?php echo 0 === $sd_i ? ' sg-feed__item--lead' : ''; ?>">
                    <a href="<?php echo esc_url( $sd_item['url'] ); ?>">
                        <?php if ( 0 === $sd_i && $sd_item['image'] ) : ?>
                        <img src="<?php echo esc_url( $sd_item['image'] ); ?>" alt="" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <span class="sg-feed__kind sg-mono"><?php echo esc_html( $sd_item['kind'] ); ?></span>
                        <span class="sg-feed__title"><?php echo esc_html( $sd_item['title'] ); ?></span>
                        <?php if ( 0 === $sd_i && $sd_item['text'] ) : ?>
                        <span class="sg-feed__text"><?php echo esc_html( wp_trim_words( $sd_item['text'], 28 ) ); ?></span>
                        <?php endif; ?>
                        <span class="sg-feed__meta sg-mono"><time datetime="<?php echo esc_attr( $sd_item['date'] ); ?>"><?php echo esc_html( date_i18n( 'j M Y', strtotime( $sd_item['date'] ) ) ); ?></time><?php echo $sd_item['meta'] ? ' · ' . esc_html( $sd_item['meta'] ) : ''; ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php
    $sd_services = sdc_get_services();
    $sd_cards    = array();
    foreach ( $sd_services as $sd_s ) {
        $sd_cards[] = array(
            'title' => $sd_s['title'],
            'text'  => $sd_s['definition'] ? $sd_s['definition'] : $sd_s['excerpt'],
            'tags'  => array_slice( $sd_s['deliverables'], 0, 3 ),
            'url'   => $sd_s['permalink'],
        );
    }
    if ( ! $sd_cards && sd_opt( 'show_expertise' ) ) {
        foreach ( sd_expertise_cards() as $sd_e ) {
            $sd_cards[] = array(
                'title' => $sd_e['title'],
                'text'  => $sd_e['description'],
                'tags'  => $sd_e['tags'],
                'url'   => $sd_e['url'] ?? '',
            );
        }
    }
    if ( $sd_cards ) :
        ?>
    <section id="expertise" class="sg-section" aria-labelledby="sg-services-title">
        <div class="sg-wrap">
            <header class="sg-section__head">
                <div>
                    <?php $sd_heading( ++$sd_section, __( 'Services', 'serhandemirel' ), (string) sd_opt( 'signal_services_title' ), 'sg-services-title' ); ?>
                </div>
            </header>
            <ol class="sg-services">
                <?php foreach ( $sd_cards as $sd_i => $sd_c ) : ?>
                <li class="sg-service">
                    <span class="sg-service__no sg-mono" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $sd_i + 1 ) ); ?></span>
                    <h3 class="sg-service__title">
                        <?php if ( $sd_c['url'] ) : ?><a href="<?php echo esc_url( $sd_c['url'] ); ?>"><?php echo esc_html( $sd_c['title'] ); ?></a><?php else : ?><?php echo esc_html( $sd_c['title'] ); ?><?php endif; ?>
                    </h3>
                    <?php if ( $sd_c['text'] ) : ?><p class="sg-service__text"><?php echo esc_html( $sd_c['text'] ); ?></p><?php endif; ?>
                    <?php if ( $sd_c['tags'] ) : ?>
                    <ul class="sg-service__tags"><?php foreach ( $sd_c['tags'] as $sd_tag ) : ?><li class="sg-mono"><?php echo esc_html( $sd_tag ); ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                    <button type="button" class="sg-service__ask" onclick="openProjectModal(<?php echo esc_attr( wp_json_encode( $sd_c['title'] ) ); ?>)"><?php esc_html_e( 'Ask about this', 'serhandemirel' ); ?> <span aria-hidden="true">→</span></button>
                </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
    <?php endif; ?>

    <?php
    $sd_links = array_values( array_filter( (array) ( $sd_profile['same_as'] ?? array() ), function ( $u ) { return (bool) wp_parse_url( (string) $u, PHP_URL_HOST ); } ) );
    $sd_bio   = trim( (string) ( $sd_profile['short_bio'] ?? '' ) );
    if ( $sd_bio || $sd_links ) :
        ?>
    <section id="about" class="sg-section" aria-labelledby="sg-about-title">
        <div class="sg-wrap sg-about">
            <?php if ( ! empty( $sd_profile['headshot_url'] ) && $sd_video ) : ?>
            <img class="sg-about__photo" src="<?php echo esc_url( $sd_profile['headshot_url'] ); ?>" alt="<?php echo esc_attr( $sd_name ); ?>" loading="lazy" decoding="async">
            <?php endif; ?>
            <div>
                <?php $sd_heading( ++$sd_section, __( 'About', 'serhandemirel' ), sprintf( /* translators: %s: name */ __( 'Who is %s?', 'serhandemirel' ), $sd_name ), 'sg-about-title' ); ?>
                <?php if ( $sd_bio ) : ?>
                <p class="sg-about__bio"><?php echo esc_html( $sd_bio ); ?></p>
                <?php endif; ?>
                <?php if ( $sd_links ) : ?>
                <ul class="sg-about__links" aria-label="<?php esc_attr_e( 'Profiles', 'serhandemirel' ); ?>">
                    <?php foreach ( $sd_links as $sd_link ) : ?>
                    <li><a class="sg-tag" href="<?php echo esc_url( $sd_link ); ?>" rel="me noopener" target="_blank"><?php echo esc_html( sd_profile_link_label( $sd_link ) ); ?> <span aria-hidden="true">↗</span></a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <p class="sg-about__more">
                    <?php if ( sd_about_url() ) : ?><a class="sg-btn sg-btn--ghost" href="<?php echo esc_url( sd_about_url() ); ?>"><?php esc_html_e( 'Full profile', 'serhandemirel' ); ?></a><?php endif; ?>
                    <?php if ( function_exists( 'sd_press_url' ) && sd_press_url() ) : ?><a class="sg-btn sg-btn--ghost" href="<?php echo esc_url( sd_press_url() ); ?>"><?php esc_html_e( 'Press kit: photos and bio', 'serhandemirel' ); ?></a><?php endif; ?>
                </p>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php get_template_part( 'template-parts/contact' ); ?>
</main>
