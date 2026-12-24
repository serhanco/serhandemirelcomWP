<?php
/**
 * Signal look: contact block and footer.
 *
 * Keeps the ids the shared script uses (#current-year, #footer-time,
 * #back-to-top) and opens the same contact form.
 *
 * @package serhandemirel
 */

// Quick starts for the form: the services, else the expertise cards.
$sd_needs = wp_list_pluck( sdc_get_services(), 'title' );
if ( ! $sd_needs ) {
	$sd_needs = wp_list_pluck( sd_expertise_cards(), 'title' );
}
$sd_needs = array_slice( $sd_needs, 0, 5 );
$sd_more  = array_filter(
	array(
		__( 'About', 'serhandemirel' )         => sd_about_url(),
		__( 'Press kit', 'serhandemirel' )     => function_exists( 'sd_press_url' ) ? sd_press_url() : '',
		__( 'FAQ', 'serhandemirel' )           => sd_faq_url(),
		__( 'Glossary', 'serhandemirel' )      => sd_archive_url_if_any( 'sd_term' ),
		__( 'Talks & press', 'serhandemirel' ) => sd_archive_url_if_any( 'sd_appearance' ),
	)
);
?>
<footer id="contact" class="sg-contact">
    <div class="sg-wrap">
        <p class="sg-eyebrow"><span class="sg-dot sg-dot--live" aria-hidden="true"></span><?php echo esc_html( sd_opt( 'status_badge' ) ); ?></p>
        <h2 class="sg-contact__title"><?php echo esc_html( sd_opt( 'signal_contact_title' ) ); ?></h2>

        <?php if ( $sd_needs ) : ?>
        <div class="sg-contact__needs">
            <p class="sg-label"><?php esc_html_e( 'What do you need?', 'serhandemirel' ); ?></p>
            <ul>
                <?php foreach ( $sd_needs as $sd_need ) : ?>
                <li><button type="button" class="sg-tag" onclick="openProjectModal(<?php echo esc_attr( wp_json_encode( $sd_need ) ); ?>)"><?php echo esc_html( $sd_need ); ?></button></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="sg-contact__actions">
            <button type="button" class="sg-btn sg-btn--accent sg-btn--lg" onclick="openProjectModal()"><?php esc_html_e( 'Start a Project', 'serhandemirel' ); ?> <span aria-hidden="true">→</span></button>
            <a class="sg-btn sg-btn--ghost sg-btn--lg" href="<?php echo esc_url( sd_whatsapp_url() ); ?>" target="_blank" rel="noopener" data-location="footer"><?php esc_html_e( 'WhatsApp', 'serhandemirel' ); ?></a>
            <a class="sg-btn sg-btn--ghost sg-btn--lg" href="<?php echo esc_url( sd_email_url() ); ?>" data-location="footer"><?php esc_html_e( 'Email Me', 'serhandemirel' ); ?></a>
        </div>

        <div class="sg-contact__clock">
            <span class="sg-label"><?php esc_html_e( 'Local Time', 'serhandemirel' ); ?></span>
            <span id="footer-time" class="sg-mono">--:--:--</span>
            <span class="sg-muted"><?php echo esc_html( sd_opt( 'city_label' ) ); ?></span>
        </div>

        <div class="sg-footer">
            <p>
                <?php
                /* translators: %s: current year */
                printf( esc_html__( '© %s Serhan Demirel. All rights reserved.', 'serhandemirel' ), '<span id="current-year">' . esc_html( gmdate( 'Y' ) ) . '</span>' );
                ?>
            </p>
            <nav class="sg-footer__links" aria-label="<?php esc_attr_e( 'More', 'serhandemirel' ); ?>">
                <?php foreach ( $sd_more as $sd_label => $sd_url ) : ?>
                <a href="<?php echo esc_url( $sd_url ); ?>"><?php echo esc_html( $sd_label ); ?></a>
                <?php endforeach; ?>
                <?php
                foreach ( array( 'linkedin' => 'LinkedIn', 'github' => 'GitHub', 'instagram' => 'Instagram' ) as $sd_network => $sd_label ) :
                    if ( ! sd_opt( $sd_network ) ) {
                        continue;
                    }
                    ?>
                <a href="<?php echo esc_url( sd_opt( $sd_network ) ); ?>" target="_blank" rel="me noopener"><?php echo esc_html( $sd_label ); ?></a>
                <?php endforeach; ?>
            </nav>
            <button id="back-to-top" type="button" class="sg-link"><?php esc_html_e( 'Back to top', 'serhandemirel' ); ?> <span aria-hidden="true">↑</span></button>
        </div>
    </div>
</footer>
