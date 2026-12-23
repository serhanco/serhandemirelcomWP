<?php
/**
 * Document head and site navigation.
 *
 * @package serhandemirel
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class( 'selection:bg-fuchsia-500 selection:text-white relative bg-[#050505]' ); ?>>
<?php wp_body_open(); ?>
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-full focus:bg-white focus:text-black focus:font-semibold"><?php esc_html_e( 'Skip to content', 'serhandemirel' ); ?></a>

<?php get_template_part( sd_is_signal() ? 'template-parts/signal/nav' : 'template-parts/nav' ); ?>
