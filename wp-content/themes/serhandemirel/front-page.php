<?php
/**
 * One-page front page.
 *
 * @package serhandemirel
 */

get_header();

if ( sd_is_signal() ) {
	get_template_part( 'template-parts/signal/front' );
	get_footer();
	return;
}
?>
<main id="main">
<?php
get_template_part( 'template-parts/hero' );
get_template_part( 'template-parts/word-slot' );
foreach ( array( 'expertise', 'brands', 'work', 'insights' ) as $sd_section ) {
	if ( sd_show_section( $sd_section ) ) {
		get_template_part( 'template-parts/' . $sd_section );
	}
}
get_template_part( 'template-parts/contact' );
?>
</main>
<?php
get_footer();
