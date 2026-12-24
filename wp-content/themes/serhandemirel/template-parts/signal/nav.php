<?php
/**
 * Signal look: top bar, news line and the fullscreen mobile menu.
 *
 * The mobile menu keeps the Classic ids and classes, so the shared
 * site.js opens and closes it the same way.
 *
 * @package serhandemirel
 */

$sd_items     = sd_nav_items();
$sd_languages = sd_language_links();
$sd_toggle    = (bool) sd_opt( 'signal_mode_toggle' );
$sd_name      = (string) sd_opt( 'hero_title' );
$sd_initials  = implode( '', array_map( function ( $w ) { return mb_substr( $w, 0, 1 ); }, array_slice( preg_split( '/\s+/', trim( $sd_name ) ), 0, 2 ) ) );
?>
<div id="mobile-fullscreen-menu" class="sg-menu fixed inset-0 z-[100] opacity-0 pointer-events-none transition-all duration-500 flex flex-col justify-[safe_center] items-center overflow-y-auto py-28">
    <div id="mobile-menu-content" class="flex flex-col gap-6 text-center scale-90 translate-y-8 opacity-0 transition-all duration-500 delay-100 w-full px-6">
        <?php foreach ( $sd_items as $sd_item ) : ?>
        <a href="<?php echo esc_url( $sd_item['url'] ); ?>" class="mobile-link sg-menu__link"<?php echo ! empty( $sd_item['active'] ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $sd_item['label'] ); ?></a>
        <?php endforeach; ?>
        <a href="<?php echo esc_url( sd_anchor( '#contact' ) ); ?>" class="mobile-link sg-btn sg-btn--accent sg-btn--lg mt-6"><?php esc_html_e( "Let's Talk", 'serhandemirel' ); ?></a>
        <?php if ( count( $sd_languages ) > 1 ) : ?>
        <nav class="mt-2" aria-labelledby="sd-lang-mobile-label">
            <p id="sd-lang-mobile-label" class="sg-label mb-3"><?php esc_html_e( 'Language', 'serhandemirel' ); ?></p>
            <ul class="sg-menu__langs">
                <?php foreach ( $sd_languages as $sd_lang ) : ?>
                <li><a href="<?php echo esc_url( $sd_lang['url'] ); ?>" hreflang="<?php echo esc_attr( $sd_lang['locale'] ); ?>" lang="<?php echo esc_attr( $sd_lang['locale'] ); ?>" data-sd-lang="<?php echo esc_attr( $sd_lang['slug'] ); ?>"<?php echo $sd_lang['current'] ? ' aria-current="true"' : ''; ?>><b><?php echo esc_html( strtoupper( $sd_lang['slug'] ) ); ?></b> <span><?php echo esc_html( $sd_lang['name'] ); ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<header id="sg-nav" class="sg-nav">
    <div class="sg-nav__inner">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sg-nav__brand" rel="home">
            <span class="sg-nav__mark" aria-hidden="true"><?php echo esc_html( $sd_initials ); ?></span>
            <span class="sg-nav__name"><?php echo esc_html( $sd_name ); ?></span>
        </a>

        <nav class="sg-nav__links" aria-label="<?php esc_attr_e( 'Main menu', 'serhandemirel' ); ?>">
            <?php foreach ( $sd_items as $sd_item ) : ?>
            <a href="<?php echo esc_url( $sd_item['url'] ); ?>"<?php echo ! empty( $sd_item['active'] ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $sd_item['label'] ); ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="sg-nav__tools">
            <?php if ( count( $sd_languages ) > 1 ) : ?>
            <div class="sg-lang" data-sd-lang-menu>
                <button type="button" id="sd-lang-button" class="sg-icon-btn" aria-haspopup="true" aria-expanded="false" aria-controls="sd-lang-panel">
                    <span class="sr-only"><?php esc_html_e( 'Language:', 'serhandemirel' ); ?></span>
                    <span class="sg-mono"><?php echo esc_html( strtoupper( sd_current_lang() ) ); ?></span>
                </button>
                <div id="sd-lang-panel" class="sg-lang__panel">
                    <ul aria-labelledby="sd-lang-button">
                        <?php foreach ( $sd_languages as $sd_lang ) : ?>
                        <li><a href="<?php echo esc_url( $sd_lang['url'] ); ?>" hreflang="<?php echo esc_attr( $sd_lang['locale'] ); ?>" lang="<?php echo esc_attr( $sd_lang['locale'] ); ?>" data-sd-lang="<?php echo esc_attr( $sd_lang['slug'] ); ?>"<?php echo $sd_lang['current'] ? ' aria-current="true"' : ''; ?>><b><?php echo esc_html( strtoupper( $sd_lang['slug'] ) ); ?></b> <?php echo esc_html( $sd_lang['name'] ); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>

            <?php if ( $sd_toggle ) : ?>
            <button type="button" class="sg-icon-btn" data-sg-mode aria-label="<?php esc_attr_e( 'Switch to day mode', 'serhandemirel' ); ?>">
                <svg class="sg-ico-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 2v2.5M12 19.5V22M4.2 4.2l1.8 1.8M18 18l1.8 1.8M2 12h2.5M19.5 12H22M4.2 19.8 6 18M18 6l1.8-1.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <svg class="sg-ico-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            </button>
            <?php endif; ?>

            <a href="<?php echo esc_url( sd_anchor( '#contact' ) ); ?>" class="sg-btn sg-btn--accent sg-nav__cta"><?php esc_html_e( 'Contact', 'serhandemirel' ); ?></a>

            <button id="mobile-menu-btn" aria-expanded="false" aria-controls="mobile-fullscreen-menu" class="sg-icon-btn sg-nav__burger" aria-label="<?php esc_attr_e( 'Menu', 'serhandemirel' ); ?>">
                <svg id="icon-menu" class="w-5 h-5 absolute transition-all duration-300 transform rotate-0 opacity-100 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h10"></path></svg>
                <svg id="icon-close" class="w-5 h-5 absolute transition-all duration-300 transform -rotate-90 opacity-0 scale-50 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
    </div>
    <?php
    $sd_ticker = sd_opt( 'signal_ticker' ) ? sd_signal_ticker_items() : array();
    if ( $sd_ticker ) :
        ?>
    <div class="sg-ticker" aria-label="<?php esc_attr_e( 'Latest', 'serhandemirel' ); ?>">
        <span class="sg-ticker__tag"><span class="sg-dot" aria-hidden="true"></span><?php esc_html_e( 'Latest', 'serhandemirel' ); ?></span>
        <div class="sg-ticker__track">
            <ul class="sg-ticker__list">
                <?php foreach ( $sd_ticker as $sd_t ) : ?>
                <li><a href="<?php echo esc_url( $sd_t['url'] ); ?>"><span class="sg-mono"><?php echo esc_html( $sd_t['label'] ); ?></span> <?php echo esc_html( $sd_t['title'] ); ?></a></li>
                <?php endforeach; ?>
            </ul>
            <ul class="sg-ticker__list" aria-hidden="true">
                <?php foreach ( $sd_ticker as $sd_t ) : ?>
                <li><a href="<?php echo esc_url( $sd_t['url'] ); ?>" tabindex="-1"><span class="sg-mono"><?php echo esc_html( $sd_t['label'] ); ?></span> <?php echo esc_html( $sd_t['title'] ); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
</header>
