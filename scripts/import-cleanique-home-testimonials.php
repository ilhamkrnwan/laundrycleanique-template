<?php
/**
 * Import three excerpts supplied for the local Cleanique homepage.
 *
 * php scripts/import-cleanique-home-testimonials.php [--root=PATH]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $args = getopt('', ['root:']);
    $root = realpath($args['root'] ?? dirname(__DIR__));
    if (!$root || !is_file($root . '/wp-load.php')) {
        throw new RuntimeException('WordPress root was not found.');
    }
    require $root . '/wp-load.php';

    if (get_stylesheet() !== 'cleanique-theme' || !post_type_exists('testimoni')
        || !in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
        throw new RuntimeException('An active local Cleanique installation is required.');
    }

    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!$admins) {
        throw new RuntimeException('No local administrator is available to own the entries.');
    }
    wp_set_current_user((int) $admins[0]);

    // Quote excerpts from the supplied Aplikasi Laundry material.
    $source = 'https://laundrycleanique.com/aplikasi-laundry/';
    $entries = [
        ['I Wayan Gede', 'Dewata Clean Laundry', 'Denpasar, Bali',
            'Banyak ekspatriat dan tamu villa langganan di tempat kami. Mereka suka sekali karena nota digitalnya rapi […]'],
        ['Dewi Sartika', 'Citra Wash Kiloan & Satuan', 'Medan',
            'Dulu tiap akhir bulan pusing hitung pembukuan kas sampai begadang. […] Waktu saya untuk keluarga jadi kembali.'],
        ['Faisal Rahman', 'Kawan Cuci Express', 'Tangerang Selatan',
            'Pelanggan kami rata-rata anak kos dan pekerja sibuk. Begitu kasir klik selesai, WhatsApp otomatis kirim link cek cucian.'],
    ];

    global $wpdb;
    if ($wpdb->query('START TRANSACTION') === false) {
        throw new RuntimeException('Could not open the testimonial import transaction.');
    }
    $imported = 0;
    $new_ids = [];
    try {
        foreach ($entries as [$name, $business, $city, $quote]) {
            $slug = 'aplikasi-laundry-' . sanitize_title($name);
            if (get_page_by_path($slug, OBJECT, 'testimoni')) {
                continue;
            }
            $post = wp_insert_post(wp_slash([
                'post_title' => $name,
                'post_name' => $slug,
                'post_type' => 'testimoni',
                'post_status' => 'publish',
                'post_content' => get_comment_delimited_block_content('core/paragraph', [], '<p>' . esc_html($quote) . '</p>'),
                'meta_input' => [
                    '_cq_testi_business' => $business,
                    '_cq_testi_city' => $city,
                    '_clq_app_testimonial_source' => $source,
                ],
            ]), true);
            if (is_wp_error($post) || !$post) {
                throw new RuntimeException("Could not publish the testimonial for $name.");
            }
            $new_ids[] = $post;
            if (get_post_meta($post, '_clq_app_testimonial_source', true) !== $source) {
                throw new RuntimeException("Could not record the source for $name.");
            }
            $imported++;
        }
        if ($wpdb->query('COMMIT') === false) {
            throw new RuntimeException('Could not commit the testimonial import.');
        }
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        foreach ($new_ids as $id) {
            clean_post_cache($id);
        }
        throw $error;
    }
    echo "$imported testimonial excerpt(s) imported.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Cleanique testimonials: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
