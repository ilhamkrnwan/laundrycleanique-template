<?php
/**
 * Cleanique editorial search results template.
 *
 * @package Cleanique
 */

get_header('marketing');

global $wp_query;
$search_query = trim(get_search_query(false));
$found_count = (int) ($wp_query->found_posts ?? 0);
$categories = get_categories(['hide_empty' => true, 'number' => 8]);
$wa_url = cleanique_get_whatsapp_url('general');
$paket_url = home_url('/paket-usaha-laundry/');
?>
<main id="main-content" class="cqlp-main clq-content clq-editorial clq-search-page" tabindex="-1">
    <header class="clq-search-hero">
        <div class="cqlp-container">
            <nav aria-label="<?php esc_attr_e('Jejak halaman', 'cleanique'); ?>">
                <ol class="clq-search-breadcrumb">
                    <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Beranda', 'cleanique'); ?></a></li>
                    <li aria-current="page"><?php esc_html_e('Pencarian', 'cleanique'); ?></li>
                </ol>
            </nav>

            <h1>
                <?php if ($search_query !== '') : ?>
                    <?php esc_html_e('Hasil pencarian', 'cleanique'); ?> <span class="clq-evo-dim">&ldquo;<?php echo esc_html($search_query); ?>&rdquo;</span>
                <?php else : ?>
                    <?php esc_html_e('Cari Artikel & Informasi Cleanique', 'cleanique'); ?>
                <?php endif; ?>
            </h1>

            <p class="clq-search-summary">
                <?php
                if ($search_query !== '') {
                    printf(
                        esc_html__('%d hasil ditemukan di panduan usaha, katalog paket, dan halaman informasi.', 'cleanique'),
                        $found_count
                    );
                } else {
                    esc_html_e('Temukan panduan usaha laundry, pilihan mesin komersial, suplai chemical, dan fitur aplikasi POS.', 'cleanique');
                }
                ?>
            </p>

            <form role="search" method="get" class="clq-search-page-form" action="<?php echo esc_url(home_url('/')); ?>">
                <input type="search" name="s" class="clq-search-page-input" placeholder="<?php esc_attr_e('Cari artikel, mesin, atau paket usaha...', 'cleanique'); ?>" value="<?php echo esc_attr($search_query); ?>" aria-label="<?php esc_attr_e('Kata kunci pencarian', 'cleanique'); ?>">
                <button type="submit" class="clq-link clq-link--primary"><?php esc_html_e('Cari', 'cleanique'); ?></button>
            </form>

            <?php if (!empty($categories)) : ?>
                <div class="clq-search-cat-bar" role="navigation" aria-label="<?php esc_attr_e('Topik artikel', 'cleanique'); ?>">
                    <a class="clq-search-pill" href="<?php echo esc_url(home_url('/artikel/')); ?>"><?php esc_html_e('Semua Artikel', 'cleanique'); ?></a>
                    <?php foreach ($categories as $cat) : ?>
                        <a class="clq-search-pill" href="<?php echo esc_url(get_category_link($cat->term_id)); ?>"><?php echo esc_html($cat->name); ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <section class="clq-section clq-search-results-section">
        <?php if (have_posts()) : ?>
            <ul class="clq-search-grid">
                <?php while (have_posts()) : the_post();
                    $item_id = get_the_ID();
                    $item_type = get_post_type($item_id);
                    $type_label = __('Artikel', 'cleanique');
                    if ($item_type === 'page') {
                        $type_label = __('Halaman', 'cleanique');
                    } elseif ($item_type === 'kemitraan') {
                        $type_label = __('Paket Usaha', 'cleanique');
                    } else {
                        $cats = get_the_category($item_id);
                        if (!empty($cats)) {
                            $type_label = $cats[0]->name;
                        }
                    }
                    $excerpt = wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 22);
                    ?>
                    <li class="clq-search-card">
                        <a class="clq-search-card-thumb" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
                            <?php
                            echo cleanique_get_article_thumbnail_html($item_id, 'cleanique-card', [
                                'loading'  => 'eager',
                                'decoding' => 'sync',
                            ]);
                            ?>
                        </a>
                        <div class="clq-search-card-meta">
                            <span class="clq-search-type-pill"><?php echo esc_html($type_label); ?></span>
                            <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j M Y')); ?></time>
                        </div>
                        <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <?php if ($excerpt !== '') : ?>
                            <p><?php echo esc_html($excerpt); ?></p>
                        <?php endif; ?>
                    </li>
                <?php endwhile; ?>
            </ul>

            <nav class="clq-search-pagination" aria-label="<?php esc_attr_e('Navigasi halaman hasil pencarian', 'cleanique'); ?>">
                <?php
                the_posts_pagination([
                    'mid_size'  => 2,
                    'prev_text' => __('Sebelumnya', 'cleanique'),
                    'next_text' => __('Selanjutnya', 'cleanique'),
                ]);
                ?>
            </nav>
        <?php else : ?>
            <div class="clq-search-empty">
                <h2><?php esc_html_e('Belum ada hasil yang cocok', 'cleanique'); ?></h2>
                <p><?php esc_html_e('Coba kata kunci lain yang lebih singkat, atau jelajahi halaman utama Cleanique di bawah ini.', 'cleanique'); ?></p>
                <div class="clq-search-empty-links">
                    <a class="clq-link clq-link--primary" href="<?php echo esc_url($paket_url); ?>"><?php esc_html_e('Lihat Paket Usaha', 'cleanique'); ?></a>
                    <a class="clq-link clq-link--outline" href="<?php echo esc_url(home_url('/artikel/')); ?>"><?php esc_html_e('Artikel & Panduan', 'cleanique'); ?></a>
                    <a class="clq-link clq-link--outline" href="<?php echo esc_url(home_url('/aplikasi-laundry/')); ?>"><?php esc_html_e('Aplikasi Kasir', 'cleanique'); ?></a>
                    <a class="clq-link clq-link--outline" href="<?php echo esc_url(home_url('/kontak/')); ?>"><?php esc_html_e('Kontak', 'cleanique'); ?></a>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="clq-search-closing-wrap" aria-labelledby="clq-search-closing-title">
        <div class="clq-search-closing">
            <h2 id="clq-search-closing-title"><?php esc_html_e('Butuh rekomendasi paket usaha atau aplikasi kasir?', 'cleanique'); ?></h2>
            <p><?php esc_html_e('Konsultasikan rencana outlet laundry atau coba aplikasi Cleanique langsung bersama tim kami.', 'cleanique'); ?></p>
            <div class="clq-actions">
                <a class="clq-link clq-link--primary" href="<?php echo esc_url($paket_url); ?>"><?php esc_html_e('Lihat Paket Usaha', 'cleanique'); ?></a>
                <a class="clq-link clq-link--outline" href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Konsultasi WhatsApp', 'cleanique'); ?></a>
            </div>
        </div>
    </section>
</main>
<?php get_footer('marketing'); ?>
