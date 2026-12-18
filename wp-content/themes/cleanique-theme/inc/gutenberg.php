<?php
/**
 * Block editor support for the classic Cleanique theme.
 *
 * @package Cleanique
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/saas-offer.php';
require_once __DIR__ . '/page-blocks.php';

add_filter('seoi_frontend_description', static function (string $description): string {
    if (!is_front_page()) {
        return $description;
    }
    $custom = get_post_meta(get_queried_object_id(), '_seoi_meta_description', true);
    if (is_string($custom) && trim($custom) !== '') {
        return wp_strip_all_tags($custom);
    }
    return __('Aplikasi kasir laundry berbasis cloud untuk mencatat pesanan kiloan dan satuan, mengirim nota WhatsApp otomatis, melihat status cucian, dan memantau laporan laba bersih outlet.', 'cleanique');
});

add_action('after_setup_theme', static function () {
    add_theme_support('editor-styles');
    add_editor_style('assets/css/content-blocks.css');
});

add_action('wp_enqueue_scripts', static function () {
    if (is_page_template('templates/page-gutenberg.php') || is_singular('post') || is_search()) {
        $path = '/assets/css/content-blocks.css';
        wp_enqueue_style('cleanique-content-blocks', CLEANIQUE_URI . $path, ['cleanique-front-saas-style'], filemtime(CLEANIQUE_DIR . $path));
    }
    if (is_page_template('templates/page-gutenberg.php') || is_search()) {
        $paket_css = '/assets/css/paket-usaha.css';
        $paket_js = '/assets/js/paket-usaha.js';
        wp_enqueue_style('cleanique-paket-usaha', CLEANIQUE_URI . $paket_css, ['cleanique-content-blocks'], filemtime(CLEANIQUE_DIR . $paket_css));
        wp_enqueue_script('cleanique-paket-usaha', CLEANIQUE_URI . $paket_js, [], filemtime(CLEANIQUE_DIR . $paket_js), true);
    }
    if (is_singular('post')) {
        $styles = '/assets/css/article-detail.css';
        $script = '/assets/js/article-detail.js';
        wp_enqueue_style('cleanique-article-detail', CLEANIQUE_URI . $styles, ['cleanique-content-blocks'], filemtime(CLEANIQUE_DIR . $styles));
        wp_enqueue_script('cleanique-article-detail', CLEANIQUE_URI . $script, [], filemtime(CLEANIQUE_DIR . $script), true);
        if (comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }
}, 20);

/** The same destinations feed the desktop navigation, drawer, and footer. */
function cleanique_marketing_nav_links(string $location): void {
    $primary = [
        'aplikasi-laundry' => __('Aplikasi', 'cleanique'),
        'paket-usaha-laundry' => __('Paket Usaha', 'cleanique'),
        'kemitraan' => __('Kemitraan', 'cleanique'),
        'artikel' => __('Artikel', 'cleanique'),
        'tentang-kami' => __('Tentang Kami', 'cleanique'),
    ];
    $secondary = [
        'beranda' => __('Profil Perusahaan', 'cleanique'),
        'solusi-kami' => __('Solusi Kami', 'cleanique'),
        'pabrik-chemical' => __('Pabrik Chemical', 'cleanique'),
        'kontak' => __('Kontak', 'cleanique'),
    ];
    if ($location === 'drawer-secondary') {
        $links = $secondary;
    } elseif ($location === 'footer') {
        $links = ['beranda' => $secondary['beranda']] + $primary + [
            'solusi-kami' => $secondary['solusi-kami'],
            'pabrik-chemical' => $secondary['pabrik-chemical'],
            'kontak' => $secondary['kontak'],
        ];
    } else {
        $links = $primary;
    }
    $is_drawer = $location === 'drawer' || $location === 'drawer-secondary';
    foreach ($links as $slug => $label) {
        printf(
            '<a href="%1$s"%2$s%3$s>%4$s</a>',
            esc_url(home_url('/' . $slug . '/')),
            is_page($slug) ? ' aria-current="page"' : ($slug === 'artikel' && is_singular('post') ? ' aria-current="location"' : ''),
            $is_drawer ? ' data-cqlp-close' : '',
            esc_html($label)
        );
    }
}

/** Reuse the home hero canvas around the native Gutenberg hero group. */
add_filter('render_block_core/group', static function (string $content, array $block): string {
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '');
    if (!in_array('clq-hero', $classes, true) || !is_page_template('templates/page-gutenberg.php')) {
        return $content;
    }
    ob_start();
    get_template_part('template-parts/landing/front-bubbles');
    $bubbles = ob_get_clean();

    return '<div class="cqlp-hero-outer"><div class="cqlp-hero-card cqlp-bubble-scene">'
        . $bubbles . $content . '</div></div>';
}, 10, 2);

/** Cleanique branded fallback URL when a blog post has no featured image. */
function cleanique_get_article_placeholder_url(): string {
    return get_theme_file_uri('assets/images/article-placeholder.svg');
}

/** Render a post thumbnail or the branded Cleanique placeholder consistently. */
function cleanique_get_article_thumbnail_html(int $post_id, string $size = 'cleanique-card', array $attrs = []): string {
    if ($post_id > 0 && has_post_thumbnail($post_id)) {
        return get_the_post_thumbnail($post_id, $size, $attrs);
    }

    $title = $post_id > 0 ? get_the_title($post_id) : '';
    $alt = isset($attrs['alt']) ? (string) $attrs['alt'] : wp_strip_all_tags($title);
    $classes = trim('clq-article-placeholder-img ' . ($attrs['class'] ?? ''));

    $img_attrs = [
        'src'    => cleanique_get_article_placeholder_url(),
        'alt'    => $alt,
        'class'  => $classes,
        'width'  => '1200',
        'height' => '750',
    ];
    foreach (['loading', 'decoding', 'fetchpriority', 'itemprop'] as $key) {
        if (!empty($attrs[$key])) {
            $img_attrs[$key] = (string) $attrs[$key];
        }
    }

    $html = '<img';
    foreach ($img_attrs as $name => $value) {
        $html .= ' ' . $name . '="' . ($name === 'src' ? esc_url($value) : esc_attr($value)) . '"';
    }
    return $html . '>';
}

/** Fill empty core/post-featured-image blocks on blog posts with the branded placeholder. */
add_filter('render_block_core/post-featured-image', static function (string $block_content, array $block, WP_Block $instance): string {
    $post_id = (int) ($instance->context['postId'] ?? get_the_ID());
    if (trim($block_content) !== '') {
        if ($post_id > 0 && get_post_type($post_id) === 'post') {
            $block_content = str_replace(['loading="lazy"', 'decoding="async"'], ['loading="eager"', 'decoding="sync"'], $block_content);
        }
        return $block_content;
    }

    if ($post_id <= 0 || get_post_type($post_id) !== 'post') {
        return $block_content;
    }

    $img = cleanique_get_article_thumbnail_html($post_id, 'cleanique-card', [
        'loading'  => 'eager',
        'decoding' => 'sync',
    ]);

    $aspect = $block['attrs']['aspectRatio'] ?? '';
    if (is_string($aspect) && preg_match('/^[0-9]+\/[0-9]+$/', $aspect)) {
        $img = str_replace('<img', '<img style="aspect-ratio:' . esc_attr($aspect) . '"', $img);
    }

    $inner = !empty($block['attrs']['isLink'])
        ? sprintf('<a href="%1$s" aria-label="%2$s">%3$s</a>', esc_url(get_permalink($post_id)), esc_attr(get_the_title($post_id)), $img)
        : $img;

    return '<figure class="wp-block-post-featured-image clq-is-placeholder">' . $inner . '</figure>';
}, 10, 3);

add_filter('wp_omit_loading_attr_threshold', static fn(int $threshold): int => is_page('artikel') ? 12 : $threshold);

add_action('init', static function () {
    $block = register_block_type(__DIR__ . '/../blocks/landing-element', [
        'render_callback' => 'cleanique_render_landing_element',
    ]);
    if ($block) {
        wp_add_inline_script($block->editor_script_handles[0], 'window.cleaniqueLandingAssets = ' . wp_json_encode([
            'theme' => trailingslashit(get_template_directory_uri()),
            'home'  => home_url('/'),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';', 'before');
    }
});

/** Restrict decoration markup to the shapes used by the landing artwork. */
function cleanique_landing_icon(string $svg): string {
    $common = array_fill_keys([
        'class', 'width', 'height', 'viewbox', 'fill', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'aria-hidden', 'focusable', 'opacity',
    ], true);
    return wp_kses($svg, [
        'svg' => $common,
        'path' => $common + ['d' => true],
        'circle' => $common + ['cx' => true, 'cy' => true, 'r' => true],
        'rect' => $common + array_fill_keys(['x', 'y', 'rx', 'ry'], true),
        'line' => $common + array_fill_keys(['x1', 'y1', 'x2', 'y2'], true),
        'polyline' => $common + ['points' => true],
        'use' => $common + ['href' => true],
    ]);
}

function cleanique_landing_url(string $value): string {
    if (str_starts_with($value, '@theme/')) {
        return get_theme_file_uri(substr($value, 7));
    }
    if (str_starts_with($value, '@site/')) {
        return home_url('/' . substr($value, 6));
    }
    if (str_starts_with($value, '@wa/')) {
        return cleanique_get_whatsapp_url(substr($value, 4));
    }
    return $value;
}

/** Keep the existing CSS and animation selectors while rendering editable blocks. */
function cleanique_render_landing_element(array $attributes, string $content): string {
    $kind = $attributes['kind'];
    if ($kind === 'decor') {
        return cleanique_landing_icon($attributes['text']);
    }

    $tag = $attributes['tag'];
    $valid_tags = [
        'div', 'section', 'article', 'header', 'footer', 'aside', 'figure', 'figcaption',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'details', 'summary', 'span', 'small', 'i',
        'strong', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'img',
    ];
    if (!in_array($tag, $valid_tags, true)) {
        return $content;
    }

    $markup = $attributes['markup'];
    if ($tag === 'a' && ($markup['target'] ?? '') === '_blank') {
        $markup['rel'] = 'noopener';
    }
    $html_attributes = '';
    foreach ($markup as $name => $value) {
        if (!is_string($value)) {
            continue;
        }
        if (in_array($name, ['href', 'src'], true) && (($name === 'href' && $tag === 'a') || ($name === 'src' && $tag === 'img'))) {
            $value = esc_url(cleanique_landing_url($value));
            if ($value !== '') {
                $html_attributes .= ' ' . $name . '="' . $value . '"';
            }
            continue;
        }
        if ($name === 'open' && $tag === 'details') {
            $html_attributes .= ' open';
            continue;
        }
        if ($name === 'style') {
            $value = safecss_filter_attr($value);
        } elseif (!preg_match('/^(?:data-|aria-)[a-z0-9-]+$/D', $name)
            && !in_array($name, ['id', 'class', 'role', 'name', 'target', 'rel', 'alt', 'width', 'height', 'loading', 'fetchpriority', 'decoding', 'title', 'tabindex'], true)) {
            continue;
        }
        $html_attributes .= ' ' . $name . '="' . esc_attr($value) . '"';
    }

    if ($tag === 'img') {
        return '<img' . $html_attributes . '>';
    }
    if ($kind === 'text') {
        $content = wp_kses_post($attributes['text']);
        foreach ($attributes['icons'] as $index => $icon) {
            if (is_string($icon)) {
                $placeholder = '<span data-cq-icon="' . $index . '">&nbsp;</span>';
                $content = str_replace($placeholder, cleanique_landing_icon($icon), $content);
            }
        }
        if ($attributes['offer'] !== '') {
            $content = cleanique_apply_saas_offer($content, $attributes['offer']);
        }
    }
    return '<' . $tag . $html_attributes . '>' . $content . '</' . $tag . '>';
}

/** The seed keeps the home route available during a code-first deployment. */
function cleanique_render_front_page_blocks(): void {
    if (is_page() && trim(get_the_content()) !== '') {
        the_content();
        return;
    }
    $seed = __DIR__ . '/../patterns/content/front-page.html';
    if (!is_readable($seed)) {
        error_log('Cleanique: missing front page block seed');
        return;
    }
    echo do_blocks(file_get_contents($seed)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
