<?php
/**
 * Brand logo marquee. The rows are in the HTML, so the brand names reach
 * search engines and AI assistants; assets/js/brands.js rebuilds them to
 * fit the screen width.
 *
 * @package serhandemirel
 */

$sd_logos = sd_marquee_logos();
$sd_rows  = array();
if ( $sd_logos ) {
	$sd_count = (int) ceil( count( $sd_logos ) / 5 ) * 5;
	$sd_all   = $sd_logos;
	for ( $sd_i = 0; count( $sd_all ) < $sd_count; $sd_i++ ) {
		$sd_all[] = $sd_logos[ $sd_i % count( $sd_logos ) ];
	}
	$sd_rows = array_chunk( $sd_all, (int) ( $sd_count / 5 ) );
}
?>
<!-- 4. Logo Showcase (Faded Edges & 3 Rows) -->
<section id="brands" class="relative py-24 md:py-32 overflow-hidden bg-[#050505] border-t border-white/5">
    <div class="relative z-10 max-w-7xl mx-auto px-6 lg:px-8 mb-16 text-center">
        <p class="text-sm font-bold tracking-[0.2em] uppercase text-blue-500 mb-4"><?php echo esc_html( sd_opt( 'brands_eyebrow' ) ); ?></p>
        <h2 class="text-3xl md:text-5xl font-bold text-white"><?php echo esc_html( sd_opt( 'brands_title' ) ); ?></h2>
    </div>

    <!-- Faded Edges using CSS mask-image -->
    <div id="marquee-container" class="w-full max-w-[1400px] mx-auto flex flex-col gap-12 mask-edges pointer-events-auto">
        <?php foreach ( $sd_rows as $sd_r => $sd_row ) : ?>
        <div class="<?php echo 0 === $sd_r % 2 ? 'marquee-row-left' : 'marquee-row-right ml-[-10%] md:ml-[-20%]'; ?> flex items-center justify-start gap-12 md:gap-16 whitespace-nowrap w-max px-8">
            <?php
            foreach ( array( false, true ) as $sd_copy ) :
				foreach ( $sd_row as $sd_logo ) :
					$sd_img = sprintf(
						'<img src="%1$s" alt="%2$s" loading="lazy" decoding="async" class="h-10 md:h-12 w-auto opacity-40 hover:opacity-100 transition-opacity"%3$s>',
						esc_url( $sd_logo['white'] ),
						$sd_copy ? '' : esc_attr( $sd_logo['alt'] ),
						$sd_copy ? ' aria-hidden="true"' : ''
					);
					if ( $sd_logo['url'] ) {
						printf( '<a href="%1$s" target="_blank" rel="noopener" class="shrink-0"%2$s>%3$s</a>', esc_url( $sd_logo['url'] ), $sd_copy ? ' aria-hidden="true" tabindex="-1"' : '', $sd_img ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					} else {
						echo $sd_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					}
				endforeach;
			endforeach;
            ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>
