<?php
/**
 * Detail artikel dalam sistem visual Cleanique.
 *
 * @package Cleanique
 */

get_header('marketing');
?>
<main id="main-content" class="cqlp-main clq-article" tabindex="-1">
    <?php while (have_posts()) : the_post();
        $post_id = get_the_ID();
        $is_protected = post_password_required();
        $articles_url = home_url('/artikel/');
        $paket_url = home_url('/paket-usaha-laundry/');
        $wa_url = cleanique_get_whatsapp_url('general');
        $permalink = get_permalink();
        $categories = get_the_category();
        $primary_category = $categories[0] ?? null;
        $summary = $is_protected ? '' : wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 34);
        $processed = cleanique_process_content_and_toc(apply_filters('the_content', get_the_content()));
        $show_toc = !$is_protected && !empty($processed['toc']);
        $published = get_the_date('c');
        $modified = get_the_modified_date('c');
        $cover_caption = (!$is_protected && has_post_thumbnail()) ? wp_get_attachment_caption(get_post_thumbnail_id()) : '';
        ?>
        <article <?php post_class('clq-article-entry'); ?> itemscope itemtype="https://schema.org/BlogPosting">
            <link itemprop="mainEntityOfPage" href="<?php echo esc_url($permalink); ?>">
            <meta itemprop="dateModified" content="<?php echo esc_attr($modified); ?>">

            <header class="clq-article-hero-section">
                <div class="cqlp-container clq-article-hero">
                    <div class="clq-article-top-bar">
                        <nav aria-label="<?php esc_attr_e('Jejak halaman', 'cleanique'); ?>">
                            <ol class="clq-article-breadcrumb">
                                <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Beranda', 'cleanique'); ?></a></li>
                                <li><a href="<?php echo esc_url($articles_url); ?>"><?php esc_html_e('Artikel', 'cleanique'); ?></a></li>
                                <?php if ($primary_category) : ?>
                                    <li><a href="<?php echo esc_url(get_category_link($primary_category->term_id)); ?>"><?php echo esc_html($primary_category->name); ?></a></li>
                                <?php endif; ?>
                            </ol>
                        </nav>
                        <?php if ($primary_category) : ?>
                            <a class="clq-article-cat-pill" href="<?php echo esc_url(get_category_link($primary_category->term_id)); ?>">
                                <?php echo esc_html($primary_category->name); ?>
                            </a>
                        <?php endif; ?>
                    </div>

                    <h1 itemprop="headline"><?php the_title(); ?></h1>

                    <?php if ($summary !== '') : ?>
                        <p class="clq-article-summary" itemprop="description"><?php echo esc_html($summary); ?></p>
                    <?php endif; ?>

                    <ul class="clq-article-meta">
                        <?php if (trim(get_the_author()) !== '') : ?>
                            <li itemprop="author" itemscope itemtype="https://schema.org/Person">
                                <span itemprop="name"><?php echo esc_html(get_the_author()); ?></span>
                            </li>
                        <?php endif; ?>
                        <li><time itemprop="datePublished" datetime="<?php echo esc_attr($published); ?>"><?php echo esc_html(get_the_date()); ?></time></li>
                        <?php if (get_post_modified_time('U', true) - get_post_time('U', true) >= DAY_IN_SECONDS) : ?>
                            <li>
                                <?php esc_html_e('Diperbarui', 'cleanique'); ?>
                                <time datetime="<?php echo esc_attr($modified); ?>"><?php echo esc_html(get_the_modified_date()); ?></time>
                            </li>
                        <?php endif; ?>
                        <?php if (!$is_protected && trim(wp_strip_all_tags($processed['content'])) !== '') : ?>
                            <li><?php echo esc_html(cleanique_get_reading_time($post_id)); ?></li>
                        <?php endif; ?>
                    </ul>

                    <?php if (!$is_protected) : ?>
                        <figure class="clq-article-cover">
                            <?php
                            echo cleanique_get_article_thumbnail_html($post_id, 'large', [
                                'itemprop'      => 'image',
                                'loading'       => 'eager',
                                'decoding'      => 'sync',
                                'fetchpriority' => 'high',
                            ]);
                            ?>
                            <?php if ($cover_caption) : ?>
                                <figcaption><?php echo wp_kses_post($cover_caption); ?></figcaption>
                            <?php endif; ?>
                        </figure>
                    <?php endif; ?>
                </div>
            </header>

            <div class="cqlp-container">
                <div class="clq-article-layout<?php echo $show_toc ? ' has-toc' : ''; ?>">
                    <?php if ($show_toc) : ?>
                        <aside class="clq-article-side">
                            <details class="clq-article-toc" open>
                                <summary><?php esc_html_e('Daftar isi', 'cleanique'); ?></summary>
                                <nav aria-label="<?php esc_attr_e('Bagian artikel', 'cleanique'); ?>">
                                    <ol>
                                        <?php foreach ($processed['toc'] as $item) : ?>
                                            <li class="clq-article-toc-level-<?php echo (int) $item['level']; ?>">
                                                <a href="<?php echo esc_attr('#' . rawurlencode($item['id'])); ?>"><?php echo esc_html($item['title']); ?></a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                </nav>
                            </details>

                            <div class="clq-article-side-cta">
                                <p class="clq-article-side-cta-title"><?php esc_html_e('Mulai usaha laundry terukur', 'cleanique'); ?></p>
                                <p class="clq-article-side-cta-desc"><?php esc_html_e('Cek paket mesin komersial, alur instalasi, dan estimasi balik modal.', 'cleanique'); ?></p>
                                <a class="clq-article-side-cta-btn" href="<?php echo esc_url($paket_url); ?>">
                                    <?php esc_html_e('Lihat Paket Usaha', 'cleanique'); ?>
                                </a>
                            </div>
                        </aside>
                    <?php endif; ?>

                    <div class="clq-article-reading">
                        <div class="entry-content clq-article-prose" itemprop="articleBody" data-article-body>
                            <?php if (trim($processed['content']) === '') : ?>
                                <p><?php esc_html_e('Isi artikel belum tersedia.', 'cleanique'); ?></p>
                            <?php else : ?>
                                <?php echo $processed['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered through the_content. ?>
                            <?php endif; ?>
                        </div>
                        <?php wp_link_pages(['before' => '<nav class="clq-article-pages" aria-label="' . esc_attr__('Halaman artikel', 'cleanique') . '">', 'after' => '</nav>']); ?>

                        <?php if (!$is_protected) : ?>
                            <?php the_tags('<div class="clq-article-tags">', '', '</div>'); ?>
                            <div class="clq-article-actions" role="group" aria-label="<?php esc_attr_e('Aksi artikel', 'cleanique'); ?>">
                                <details class="clq-article-share">
                                    <summary class="clq-link clq-link--outline"><?php esc_html_e('Bagikan', 'cleanique'); ?></summary>
                                    <div class="clq-article-share-links">
                                        <?php
                                        $url = rawurlencode($permalink);
                                        $title = rawurlencode(get_the_title());
                                        $shares = [
                                            'WhatsApp' => 'https://api.whatsapp.com/send?text=' . $title . '%20' . $url,
                                            'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
                                            'X' => 'https://twitter.com/intent/tweet?text=' . $title . '&url=' . $url,
                                            'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
                                            'Telegram' => 'https://t.me/share/url?url=' . $url . '&text=' . $title,
                                        ];
                                        foreach ($shares as $platform => $share_url) :
                                            ?>
                                            <a href="<?php echo esc_url($share_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($platform); ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                                <button class="clq-link clq-link--outline" type="button" hidden data-copy-article="<?php echo esc_url($permalink); ?>"><?php esc_html_e('Salin tautan', 'cleanique'); ?></button>
                                <button class="clq-link clq-link--outline" type="button" aria-pressed="false" hidden data-bookmark-article="<?php echo (int) $post_id; ?>" data-saved-label="<?php esc_attr_e('Tersimpan', 'cleanique'); ?>" data-save-label="<?php esc_attr_e('Simpan', 'cleanique'); ?>"><?php esc_html_e('Simpan', 'cleanique'); ?></button>
                                <button class="clq-link clq-link--outline" type="button" hidden data-print-article><?php esc_html_e('Cetak', 'cleanique'); ?></button>
                                <p class="clq-article-action-status" role="status"></p>
                            </div>
                        <?php endif; ?>

                        <?php
                        $previous = get_previous_post();
                        $next = get_next_post();
                        if ($previous || $next) :
                            ?>
                            <nav class="clq-article-neighbors" aria-label="<?php esc_attr_e('Navigasi artikel', 'cleanique'); ?>">
                                <?php foreach ([[$previous, __('Sebelumnya', 'cleanique')], [$next, __('Selanjutnya', 'cleanique')]] as [$neighbor, $label]) : ?>
                                    <?php if ($neighbor) : ?>
                                        <a href="<?php echo esc_url(get_permalink($neighbor)); ?>">
                                            <span><?php echo esc_html($label); ?></span>
                                            <strong><?php echo esc_html(get_the_title($neighbor)); ?></strong>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>

                        <?php if (!$is_protected && (comments_open() || get_comments_number())) : ?>
                            <section class="clq-article-comments" id="article-comments" aria-label="<?php esc_attr_e('Komentar artikel', 'cleanique'); ?>">
                                <?php comments_template('/comments-article.php'); ?>
                            </section>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </article>

        <?php
        $related_args = [
            'post_type' => 'post',
            'post_status' => 'publish',
            'has_password' => false,
            'numberposts' => 3,
            'post__not_in' => [$post_id],
            'ignore_sticky_posts' => true,
        ];
        $related = $categories ? get_posts($related_args + ['category__in' => wp_list_pluck($categories, 'term_id')]) : [];
        if (!$related) {
            $related = get_posts($related_args);
        }
        ?>
        <?php if ($related) : ?>
            <section class="cqlp-container clq-article-related" aria-labelledby="clq-related-title">
                <header>
                    <h2 id="clq-related-title"><?php esc_html_e('Bacaan berikutnya', 'cleanique'); ?></h2>
                    <a class="clq-link clq-link--text" href="<?php echo esc_url($articles_url); ?>"><?php esc_html_e('Lihat semua artikel', 'cleanique'); ?></a>
                </header>
                <ul class="clq-article-related-grid">
                    <?php foreach ($related as $related_post) :
                        $rel_id = (int) $related_post->ID;
                        $rel_url = get_permalink($rel_id);
                        $rel_cats = get_the_category($rel_id);
                        $rel_cat = $rel_cats[0] ?? null;
                        ?>
                        <li>
                            <a class="clq-related-thumb" href="<?php echo esc_url($rel_url); ?>" aria-label="<?php echo esc_attr(get_the_title($rel_id)); ?>">
                                <?php
                                echo cleanique_get_article_thumbnail_html($rel_id, 'cleanique-card', [
                                    'loading'  => 'lazy',
                                    'decoding' => 'async',
                                ]);
                                ?>
                            </a>
                            <div class="clq-related-meta">
                                <?php if ($rel_cat) : ?>
                                    <a class="clq-related-cat" href="<?php echo esc_url(get_category_link($rel_cat->term_id)); ?>"><?php echo esc_html($rel_cat->name); ?></a>
                                <?php endif; ?>
                                <time datetime="<?php echo esc_attr(get_the_date('c', $rel_id)); ?>"><?php echo esc_html(get_the_date('j M Y', $rel_id)); ?></time>
                            </div>
                            <h3><a href="<?php echo esc_url($rel_url); ?>"><?php echo esc_html(get_the_title($rel_id)); ?></a></h3>
                            <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt($rel_id)), 20)); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <section class="cqlp-container" aria-labelledby="clq-article-closing-title">
            <div class="clq-article-closing">
                <h2 id="clq-article-closing-title"><?php esc_html_e('Siap bangun atau rapikan operasional outlet laundry?', 'cleanique'); ?></h2>
                <p><?php esc_html_e('Diskusikan paket mesin komersial, suplai chemical pabrik, atau sistem kasir WhatsApp bersama tim Cleanique.', 'cleanique'); ?></p>
                <div class="clq-article-closing-actions">
                    <a class="cqlp-btn cqlp-btn-white" href="<?php echo esc_url($paket_url); ?>"><?php esc_html_e('Lihat Paket Usaha', 'cleanique'); ?></a>
                    <a class="cqlp-btn cqlp-btn-glass" href="<?php echo esc_url($wa_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Konsultasi WhatsApp', 'cleanique'); ?></a>
                </div>
            </div>
        </section>
    <?php endwhile; ?>
    <div class="clq-article-progress" data-article-progress aria-hidden="true" hidden></div>
</main>
<?php get_footer('marketing'); ?>
