<?php
/**
 * Dynamic blocks shared by the business pages.
 *
 * @package Cleanique
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/front-conversion-blocks.php';

add_action('init', static function () {
    wp_register_script('cleanique-page-block-editor', CLEANIQUE_URI . '/blocks/page-editor.js', [
        'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n',
    ], filemtime(CLEANIQUE_DIR . '/blocks/page-editor.js'), true);
    wp_register_script('cleanique-contact-block', CLEANIQUE_URI . '/blocks/contact.js', [], filemtime(CLEANIQUE_DIR . '/blocks/contact.js'), true);

    $blocks = [
        'site-link' => [
            'render_callback' => 'cleanique_render_site_link',
            'attributes' => [
                'label' => ['type' => 'string', 'default' => ''],
                'destination' => ['type' => 'string', 'default' => 'contact'],
                'variant' => ['type' => 'string', 'default' => 'primary'],
            ],
        ],
        'contact-address' => ['render_callback' => 'cleanique_render_contact_address'],
        'contact-form' => [
            'render_callback' => 'cleanique_render_contact_form',
            'view_script_handles' => ['cleanique-contact-block'],
        ],
        'package-info' => [
            'render_callback' => 'cleanique_render_package_info',
            'uses_context' => ['postId'],
            'attributes' => ['compact' => ['type' => 'boolean', 'default' => false]],
        ],
        'saas-offer' => ['render_callback' => 'cleanique_render_offer_summary'],
        'trial-reminder' => [
            'render_callback' => 'cleanique_render_trial_reminder',
            'supports' => ['html' => false, 'multiple' => false],
        ],
        'app-testimonials' => [
            'render_callback' => 'cleanique_render_app_testimonials',
            'supports' => ['html' => false, 'multiple' => false],
        ],
    ];
    foreach ($blocks as $name => $settings) {
        register_block_type('cleanique/' . $name, $settings + [
            'api_version' => 3,
            'editor_script_handles' => ['cleanique-page-block-editor'],
            'supports' => ['html' => false],
        ]);
    }
});

function cleanique_render_site_link(array $attributes): string {
    $destination = $attributes['destination'];
    $paths = [
        'home' => '/', 'about' => '/tentang-kami/', 'saas' => '/aplikasi-laundry/',
        'solutions' => '/solusi-kami/', 'paket' => '/paket-usaha-laundry/',
        'catalog' => '/kemitraan/', 'factory' => '/pabrik-chemical/',
        'articles' => '/artikel/', 'contact' => '/kontak/',
    ];
    $app_paths = ['app' => '/', 'register' => '/register', 'tracking' => '/track'];
    $whatsapp = ['whatsapp' => 'general', 'partnership' => 'kemitraan', 'chemical' => 'chemical'];

    if (isset($paths[$destination])) {
        $url = home_url($paths[$destination]);
    } elseif (isset($app_paths[$destination])) {
        $url = 'https://app.laundrycleanique.com' . $app_paths[$destination];
    } elseif (isset($whatsapp[$destination])) {
        $url = cleanique_get_whatsapp_url($whatsapp[$destination]);
    } elseif ($destination === 'proposal') {
        $url = get_option('cleanique_kemitraan_proposal_url') ?: home_url('/kemitraan/#katalog-paket');
    } else {
        return '';
    }
    $variant = in_array($attributes['variant'], ['primary', 'outline', 'text'], true) ? $attributes['variant'] : 'primary';
    return sprintf('<a class="clq-link clq-link--%1$s" href="%2$s">%3$s</a>', esc_attr($variant), esc_url($url), esc_html($attributes['label']));
}

function cleanique_render_contact_address(): string {
    $address = get_theme_mod('cleanique_office_address', '');
    if (trim($address) === '') {
        $address = __('Jalan Jongke Kidul Tengah No. 30, RT.01/RW.23, Jongke Tengah, Sendangadi, Kec. Mlati, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55285', 'cleanique');
    }
    return '<address class="clq-address">' . nl2br(esc_html($address)) . '</address>'
        . '<a class="clq-link clq-link--text" href="https://maps.google.com/?q=PT+Indotech+Berkah+Abadi+Sleman">'
        . esc_html__('Buka rute di Google Maps', 'cleanique') . '</a>';
}

function cleanique_render_contact_form(): string {
    $whatsapp_url = cleanique_get_whatsapp_url('general');
    ob_start();
    ?>
    <form class="clq-contact-form" data-cleanique-whatsapp="<?php echo esc_url($whatsapp_url); ?>" hidden>
        <label><?php esc_html_e('Nama', 'cleanique'); ?>
            <input name="name" autocomplete="name" maxlength="120" required>
        </label>
        <label><?php esc_html_e('Topik konsultasi', 'cleanique'); ?>
            <select name="topic" required>
                <option value="Paket usaha dan kemitraan"><?php esc_html_e('Paket usaha dan kemitraan', 'cleanique'); ?></option>
                <option value="Aplikasi kasir"><?php esc_html_e('Aplikasi kasir', 'cleanique'); ?></option>
                <option value="Mesin dan chemical"><?php esc_html_e('Mesin dan chemical', 'cleanique'); ?></option>
            </select>
        </label>
        <label><?php esc_html_e('Kebutuhan Anda', 'cleanique'); ?>
            <textarea name="message" maxlength="900" rows="4" required></textarea>
        </label>
        <button class="clq-link clq-link--primary" type="submit"><?php esc_html_e('Lanjut ke WhatsApp', 'cleanique'); ?></button>
    </form>
    <p><a href="<?php echo esc_url($whatsapp_url); ?>"><?php esc_html_e('Chat langsung dengan tim Cleanique', 'cleanique'); ?></a></p>
    <?php
    return ob_get_clean();
}

function cleanique_render_package_info(array $attributes, string $content, WP_Block $block): string {
    $post_id = (int) ($block->context['postId'] ?? 0);
    if (get_post_type($post_id) !== 'kemitraan') {
        return '';
    }
    $price = get_post_meta($post_id, '_cq_kemitraan_price', true);
    $badge = get_post_meta($post_id, '_cq_kemitraan_badge', true);
    $roi = get_post_meta($post_id, '_cq_kemitraan_roi', true);
    $meta_class = is_string($badge) && sanitize_title($badge) === 'paling-populer'
        ? 'clq-package-meta is-featured'
        : 'clq-package-meta';
    return '<div class="' . esc_attr($meta_class) . '">'
        . ($badge ? '<p class="clq-package-badge">' . esc_html($badge) . '</p>' : '')
        . ($price ? '<p class="clq-package-price"><strong>' . esc_html($price) . '</strong></p>' : '')
        . ($roi ? '<p class="clq-package-roi">' . esc_html(sprintf(__('Estimasi balik modal %s', 'cleanique'), $roi)) . '</p>' : '')
        . '<a class="clq-link clq-link--outline" href="' . esc_url(cleanique_get_kemitraan_whatsapp_url($post_id)) . '">'
        . esc_html__('Konsultasikan paket ini', 'cleanique') . '</a></div>';
}

function cleanique_render_offer_summary(): string {
    $offer = cleanique_get_saas_offer();
    $lines = [];
    if (isset($offer['price'])) {
        $lines[] = sprintf(__('Paket Pro Rp%s per 30 hari.', 'cleanique'), number_format($offer['price'], 0, ',', '.'));
    }
    if (isset($offer['trial_days'])) {
        $lines[] = sprintf(__('Uji coba gratis %d hari.', 'cleanique'), $offer['trial_days']);
    }
    if (!$lines) {
        $lines[] = __('Lihat harga dan ketentuan uji coba terbaru saat mendaftar.', 'cleanique');
    }
    return '<p class="clq-offer-summary">' . esc_html(implode(' ', $lines)) . '</p>';
}
