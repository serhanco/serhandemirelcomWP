<?php
/**
 * One project card. Expects $args['project'] from sdc_get_projects().
 *
 * @package serhandemirel
 */

$project = $args['project'];
$accents = array( 'text-blue-400', 'text-purple-400', 'text-pink-400', 'text-emerald-400' );
$accent  = $accents[ ( $args['index'] ?? 0 ) % count( $accents ) ];
?>
<a href="<?php echo esc_url( $project['permalink'] ); ?>" class="portfolio-item group relative block rounded-3xl overflow-hidden glass aspect-[4/3] cursor-pointer" data-category="<?php echo esc_attr( implode( ' ', $project['industries'] ) ); ?>"<?php echo $project['image'] ? '' : ' style="' . esc_attr( sd_placeholder_style( (int) ( $args['index'] ?? 0 ) ) ) . '"'; ?>>
    <?php if ( $project['image'] ) : ?>
    <img src="<?php echo esc_url( $project['image'] ); ?>" alt="<?php echo esc_attr( $project['title'] ); ?>" loading="lazy" class="absolute inset-0 w-full h-full object-cover opacity-50 group-hover:opacity-80 transition-all duration-700 group-hover:scale-105">
    <?php else : ?>
    <?php // No cover yet: a gradient card with a dot grid and a faint watermark, so the card never looks empty. ?>
    <span aria-hidden="true" class="absolute inset-0 transition-transform duration-700 group-hover:scale-105" style="background-image:radial-gradient(rgba(255,255,255,.14) 1px,transparent 1.2px);background-size:22px 22px;-webkit-mask-image:linear-gradient(160deg,#000 0%,transparent 70%);mask-image:linear-gradient(160deg,#000 0%,transparent 70%)"></span>
    <?php if ( $project['brand_logo'] ) : ?>
    <img src="<?php echo esc_url( $project['brand_logo'] ); ?>" alt="" aria-hidden="true" loading="lazy" class="absolute pointer-events-none" style="right:-6%;top:18%;height:34%;width:auto;max-width:none;opacity:.07">
    <?php elseif ( ! empty( $project['year'] ) ) : ?>
    <span aria-hidden="true" class="absolute font-bold text-white pointer-events-none" style="right:-2%;top:6%;font-size:clamp(5rem,14vw,10rem);line-height:1;letter-spacing:-.05em;opacity:.07"><?php echo esc_html( (string) $project['year'] ); ?></span>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ( $project['brand_logo'] ) : ?>
    <img src="<?php echo esc_url( $project['brand_logo'] ); ?>" alt="<?php echo esc_attr( $project['client'] ); ?>" loading="lazy" class="absolute top-6 left-6 w-auto opacity-80" style="height:1.25rem;max-width:45%;object-fit:contain;object-position:left center">
    <?php endif; ?>
    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent flex flex-col justify-end p-8">
        <div class="translate-y-4 group-hover:translate-y-0 transition-transform duration-500">
            <?php if ( ! empty( $project['hidden'] ) ) : ?>
            <p class="text-gray-300 text-xs mb-2 flex items-center gap-1.5"><?php sd_icon_lock(); ?><?php esc_html_e( 'Client name withheld', 'serhandemirel' ); ?><?php echo $project['location'] ? ' · ' . esc_html( $project['location'] ) : ''; ?></p>
            <?php elseif ( $project['location'] ) : ?>
            <p class="<?php echo esc_attr( $accent ); ?> text-sm font-bold mb-2"><?php echo esc_html( $project['location'] ); ?></p>
            <?php endif; ?>
            <h3 class="text-2xl md:text-3xl font-bold text-white mb-2" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden"><?php echo esc_html( $project['title'] ); ?></h3>
            <?php if ( $project['summary'] || $project['metric'] ) : ?>
            <p class="text-gray-400 text-sm opacity-0 group-hover:opacity-100 transition-opacity duration-500 delay-100" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
                <?php if ( $project['metric'] ) : ?><span class="text-white font-semibold"><?php echo esc_html( $project['metric'] ); ?></span><?php echo $project['summary'] ? ' · ' : ''; ?><?php endif; ?><?php echo esc_html( $project['summary'] ); ?>
            </p>
            <?php endif; ?>
        </div>
    </div>
</a>
