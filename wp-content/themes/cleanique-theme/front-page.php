<?php
/**
 * Front Page — SaaS Marketing Landing Page
 *
 * @package Cleanique
 */

get_header('marketing');
?>
<main id="main-content" class="cqlp-main" tabindex="-1">
<?php
if (have_posts()) {
    the_post();
}
cleanique_render_front_page_blocks();
?>
</main>
<?php
get_footer('marketing');
