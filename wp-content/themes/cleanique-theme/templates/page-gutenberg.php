<?php
/**
 * Template Name: Konten Gutenberg Cleanique
 *
 * @package Cleanique
 */

get_header('marketing');
$main_class = is_page('paket-usaha-laundry') ? 'cqlp-main clq-content clq-editorial clq-paket' : 'cqlp-main clq-content clq-editorial';
?>
<main id="main-content" class="<?php echo esc_attr($main_class); ?>" tabindex="-1">
    <div id="top"></div>
    <?php while (have_posts()) : the_post(); ?>
        <?php the_content(); ?>
    <?php endwhile; ?>
</main>
<?php
get_footer('marketing');
