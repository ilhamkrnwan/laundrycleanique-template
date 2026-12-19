<?php
/**
 * Apply the condensed public-site content to the existing local Gutenberg pages.
 *
 * php scripts/refresh-cleanique-static-content.php --root=PATH
 * php scripts/refresh-cleanique-static-content.php --root=PATH --apply --backup=FILE
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$args = getopt('', ['root:', 'apply', 'backup:']);
$root = realpath($args['root'] ?? dirname(__DIR__));
if (!$root || !is_file($root . '/wp-load.php')) {
    fwrite(STDERR, "WordPress root was not found.\n");
    exit(1);
}
require $root . '/wp-load.php';

function clq_refresh_block(string $name, array $attributes, string $html = ''): string {
    return get_comment_delimited_block_content($name, $attributes, $html);
}

function clq_refresh_heading(string $text, int $level = 2): string {
    return clq_refresh_block('core/heading', $level === 2 ? [] : ['level' => $level],
        '<h' . $level . ' class="wp-block-heading">' . esc_html($text) . '</h' . $level . '>');
}

function clq_refresh_paragraph(string $text): string {
    return clq_refresh_block('core/paragraph', [], '<p>' . esc_html($text) . '</p>');
}

function clq_refresh_link(string $label, string $destination): string {
    return clq_refresh_block('cleanique/site-link', ['label' => $label, 'destination' => $destination, 'variant' => 'text']);
}

function clq_refresh_list(array $items, bool $ordered = false): string {
    $tag = $ordered ? 'ol' : 'ul';
    $children = [];
    foreach ($items as $item) {
        $children[] = clq_refresh_block('core/list-item', [], '<li>' . esc_html($item) . '</li>');
    }
    return clq_refresh_block('core/list', $ordered ? ['ordered' => true] : [],
        '<' . $tag . ' class="wp-block-list">' . implode("\n", $children) . '</' . $tag . '>');
}

function clq_refresh_section(string $anchor, string $inner, string $class = 'clq-section'): string {
    $attrs = ['tagName' => 'section', 'align' => 'full', 'className' => $class, 'layout' => ['type' => 'constrained']];
    if ($anchor !== '') {
        $attrs['anchor'] = $anchor;
    }
    return clq_refresh_block('core/group', $attrs, '<section' . ($anchor === '' ? '' : ' id="' . esc_attr($anchor) . '"')
        . ' class="wp-block-group alignfull ' . esc_attr($class) . '">' . $inner . '</section>');
}

function clq_refresh_columns(array $columns, string $class = 'clq-split'): string {
    $children = [];
    foreach ($columns as $content) {
        $children[] = clq_refresh_block('core/column', [], '<div class="wp-block-column">' . $content . '</div>');
    }
    return clq_refresh_block('core/columns', ['align' => 'wide', 'className' => $class],
        '<div class="wp-block-columns alignwide ' . esc_attr($class) . '">' . implode("\n", $children) . '</div>');
}

function clq_refresh_image(int $id, string $alt, string $caption): string {
    $url = wp_get_attachment_url($id);
    if (!$url) {
        throw new RuntimeException("Image attachment $id has no URL.");
    }
    return clq_refresh_block('core/image', ['id' => $id, 'sizeSlug' => 'full', 'linkDestination' => 'none', 'className' => 'clq-frame'],
        '<figure class="wp-block-image size-full clq-frame"><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" class="wp-image-' . $id . '"/>'
        . '<figcaption class="wp-element-caption">' . esc_html($caption) . '</figcaption></figure>');
}

function clq_refresh_import(string $filename, string $title): int {
    $source = get_theme_file_path('/assets/images/editorial/' . $filename);
    if (!is_readable($source)) {
        throw new RuntimeException("Missing editorial asset $filename.");
    }
    $key = hash_file('sha256', $source);
    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'fields' => 'ids',
        'numberposts' => 1,
        'meta_key' => '_cleanique_editorial_asset_hash',
        'meta_value' => $key,
    ]);
    if ($existing && is_file(get_attached_file($existing[0]))) {
        return (int) $existing[0];
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $temp = wp_tempnam($filename);
    if (!$temp || !copy($source, $temp)) {
        throw new RuntimeException("Could not prepare $filename for the Media Library.");
    }
    try {
        $id = media_handle_sideload(['name' => $filename, 'tmp_name' => $temp], 0, $title);
        if (is_wp_error($id)) {
            throw new RuntimeException($id->get_error_message());
        }
        update_post_meta($id, '_cleanique_editorial_asset_hash', $key);
        return (int) $id;
    } finally {
        if (is_file($temp)) {
            unlink($temp);
        }
    }
}

/** Retain reserved fragment targets when consolidating an existing section. */
function clq_refresh_at_section(array $blocks, string $anchor, string $section, bool $replace): array {
    foreach ($blocks as $index => $block) {
        if (($block['attrs']['anchor'] ?? '') === $anchor) {
            if ($replace) {
                $anchors = array_filter($block['innerBlocks'], static fn (array $child): bool =>
                    $child['blockName'] === 'cleanique/landing-element' && !empty($child['attrs']['markup']['id']));
                if ($anchors) {
                    $insertion = strpos($section, '>', strpos($section, '<section')) + 1;
                    $section = substr_replace($section, serialize_blocks($anchors), $insertion, 0);
                }
            }
            array_splice($blocks, $replace ? $index : $index + 1, $replace ? 1 : 0, parse_blocks($section));
            return $blocks;
        }
    }
    throw new RuntimeException("The Gutenberg section #$anchor was not found.");
}

function clq_refresh_hero(array $blocks, string $image, bool $article): array {
    foreach ($blocks as &$block) {
        if (($block['attrs']['className'] ?? '') !== 'clq-hero') {
            continue;
        }
        $hero = serialize_block($block);
        if ($article) {
            $copy = serialize_blocks($block['innerBlocks'][0]['innerBlocks'] ?? []);
            if ($copy === '') {
                throw new RuntimeException('Article hero copy was not found.');
            }
            $hero = clq_refresh_section('', clq_refresh_columns([$copy, $image], 'clq-split clq-hero-grid'), 'clq-hero');
        } else {
            $hero = preg_replace('~<!-- wp:image\b.*?<!-- /wp:image -->~s', $image, $hero, 1, $count);
            if ($count !== 1) {
                throw new RuntimeException('Partnership hero image was not found.');
            }
        }
        $block = parse_blocks($hero)[0];
        return $blocks;
    }
    throw new RuntimeException('The Gutenberg hero was not found.');
}

try {
    if (get_stylesheet() !== 'cleanique-theme'
        || !in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
        throw new RuntimeException('The active site must be a local Cleanique installation.');
    }

    $slugs = ['beranda', 'aplikasi-laundry', 'paket-usaha-laundry', 'tentang-kami', 'solusi-kami', 'pabrik-chemical', 'kontak', 'artikel', 'kemitraan'];
    $pages = [];
    $marker = '_cleanique_public_content_refresh_v1';
    foreach ($slugs as $slug) {
        $page = get_page_by_path($slug);
        if (!$page || $page->post_status !== 'publish' || get_page_template_slug($page) !== 'templates/page-gutenberg.php'
            || (int) get_option('page_on_front') === $page->ID) {
            throw new RuntimeException("Expected an existing Gutenberg business page at /$slug/.");
        }
        if (!get_post_meta($page->ID, $marker, true)) {
            $pages[$slug] = $page;
            echo $page->ID . ' /' . $slug . '/' . PHP_EOL;
        }
    }
    if (!$pages || !array_key_exists('apply', $args)) {
        echo count($pages) . " page updates planned.\n";
        exit;
    }

    $backup = $args['backup'] ?? '';
    $backup_dir = $backup ? realpath(dirname($backup)) : false;
    $normalized = static fn (string $path): string => strtolower(str_replace('\\', '/', $path));
    if (!$backup_dir || str_starts_with($normalized($backup_dir) . '/', $normalized($root) . '/')) {
        throw new RuntimeException('A new backup file outside the web root is required.');
    }
    $snapshot = wp_json_encode(array_map(static fn (WP_Post $page): array => [
        'id' => $page->ID, 'slug' => $page->post_name, 'content' => $page->post_content,
    ], $pages), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $handle = $snapshot ? fopen($backup_dir . DIRECTORY_SEPARATOR . basename($backup), 'xb') : false;
    if (!$handle) {
        throw new RuntimeException('Could not create the page backup.');
    }
    $saved = fwrite($handle, $snapshot);
    fclose($handle);
    if ($saved !== strlen($snapshot)) {
        throw new RuntimeException('Could not finish writing the page backup.');
    }

    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!$admins) {
        throw new RuntimeException('No local administrator is available for revisions.');
    }
    wp_set_current_user((int) $admins[0]);

    $images = [];
    if (isset($pages['kemitraan'])) {
        $id = clq_refresh_import('konsultasi-kemitraan.webp', 'Ilustrasi perencanaan kemitraan laundry');
        $images['kemitraan'] = clq_refresh_image($id, 'Dua orang meninjau denah outlet di ruang pelatihan laundry', 'Ilustrasi konsultasi dan perencanaan outlet');
    }
    if (isset($pages['pabrik-chemical'])) {
        $id = clq_refresh_import('kategori-chemical-laundry.webp', 'Ilustrasi kategori bahan laundry');
        $images['pabrik-chemical'] = clq_refresh_image($id, 'Botol dan wadah bahan laundry dengan contoh kain', 'Ilustrasi kategori bahan laundry');
    }
    if (isset($pages['artikel'])) {
        $id = clq_refresh_import('panduan-usaha-laundry.webp', 'Ilustrasi panduan usaha laundry');
        $images['artikel'] = clq_refresh_image($id, 'Buku catatan, sketsa tata letak, dan kain di ruang laundry', 'Ilustrasi perencanaan usaha laundry');
    }

    $changes = [];
    foreach ($pages as $slug => $page) {
        $blocks = parse_blocks($page->post_content);
        $section = '';
        $after = '';
        $replace = false;
        switch ($slug) {
            case 'beranda':
                $after = 'ekosistem';
                $section = clq_refresh_section('dukungan-outlet',
                    clq_refresh_heading('Dukungan untuk membuka dan menjalankan outlet')
                    . clq_refresh_columns([
                        clq_refresh_heading('Mesin dan instalasi', 3) . clq_refresh_paragraph('Pilih mesin cuci, pengering, dan perlengkapan berdasarkan target cucian serta kondisi lokasi.'),
                        clq_refresh_heading('Bahan operasional', 3) . clq_refresh_paragraph('Kenali bahan cuci, perawatan noda, dan produk penyelesaian sesuai jenis layanan.'),
                        clq_refresh_heading('Pelatihan dan kasir', 3) . clq_refresh_paragraph('Siapkan alur penerimaan, pemrosesan, dan penyerahan cucian, lalu catat transaksi dari aplikasi kasir.'),
                    ]));
                break;
            case 'aplikasi-laundry':
                $after = 'fitur';
                $section = clq_refresh_section('penggunaan-outlet',
                    clq_refresh_columns([
                        clq_refresh_heading('Untuk kasir') . clq_refresh_paragraph('Catat layanan kiloan atau satuan, terima pembayaran, dan perbarui status cucian dari meja kasir.'),
                        clq_refresh_heading('Untuk pemilik outlet') . clq_refresh_paragraph('Pantau pesanan, pemasukan, dan pengeluaran untuk meninjau operasional outlet dari akun pemilik.'),
                    ]));
                break;
            case 'paket-usaha-laundry':
                $after = 'pilihan-paket';
                $section = clq_refresh_section('isi-penawaran',
                    clq_refresh_heading('Yang perlu dicek dalam penawaran')
                    . clq_refresh_list([
                        'Mesin dan perlengkapan yang sesuai dengan kapasitas cucian serta jenis layanan.',
                        'Kebutuhan instalasi setelah lokasi, listrik, air, dan saluran buang ditinjau.',
                        'Bahan awal, pelatihan SOP, dan pengaturan kasir sesuai ruang lingkup paket.',
                        'Spesifikasi mesin, biaya, serta ketentuan dukungan yang tertulis di proposal.',
                    ]), 'clq-section clq-band');
                break;
            case 'tentang-kami':
                $after = 'visi-misi';
                $section = clq_refresh_section('cara-kami-mendampingi',
                    clq_refresh_heading('Tiga bidang yang kami hubungkan')
                    . clq_refresh_columns([
                        clq_refresh_heading('Peralatan', 3) . clq_refresh_paragraph('Tim teknis membantu memilih kapasitas mesin dan menyiapkan kebutuhan instalasi.'),
                        clq_refresh_heading('Bahan laundry', 3) . clq_refresh_paragraph('PT Indotech Berkah Abadi menyediakan pilihan bahan untuk pencucian dan perawatan kain.'),
                        clq_refresh_heading('Operasional digital', 3) . clq_refresh_paragraph('Tim aplikasi mengembangkan kasir Cleanique untuk pesanan, nota digital, dan pencatatan kas outlet.'),
                    ]));
                break;
            case 'solusi-kami':
                $after = 'pabrik-chemical';
                $section = clq_refresh_section('bantuan-memilih',
                    clq_refresh_heading('Sebelum memilih solusi')
                    . clq_refresh_list([
                        'Catat jenis layanan, perkiraan volume cucian, dan jam operasional.',
                        'Periksa peralatan, pasokan bahan, dan cara pencatatan yang sudah berjalan.',
                        'Tentukan kebutuhan yang paling mendesak dan anggaran yang tersedia.',
                    ])
                    . clq_refresh_link('Diskusikan dengan Tim', 'contact'));
                break;
            case 'pabrik-chemical':
                $after = 'produk';
                $replace = true;
                $section = clq_refresh_section('produk',
                    clq_refresh_columns([
                        clq_refresh_heading('Rangkaian bahan laundry Orchid Brand')
                        . clq_refresh_list([
                            'Pencucian: deterjen rendah busa untuk kebutuhan mesin dan oxy booster sesuai jenis kain.',
                            'Perawatan noda: spotting disesuaikan dengan jenis noda dan petunjuk penggunaan.',
                            'Penyelesaian: softener, pelicin setrika, dan parfum laundry sesuai layanan outlet.',
                        ])
                        . clq_refresh_paragraph('Tanyakan kecocokan produk, pilihan kemasan, dan ketersediaan kepada tim sebelum memesan.'),
                        $images[$slug],
                    ]));
                break;
            case 'kontak':
                $after = 'form-konsultasi';
                $section = clq_refresh_section('jadwal-kunjungan',
                    clq_refresh_heading('Jadwalkan kunjungan ke workshop')
                    . clq_refresh_paragraph('Jam kunjungan Senin–Sabtu, 08.00–17.00 WIB. Untuk Minggu, buat janji terlebih dahulu.')
                    . clq_refresh_paragraph('Sampaikan kebutuhan mesin, bahan, atau aplikasi saat menghubungi tim. Konfirmasi jadwal jika ingin melihat demonstrasi mesin.')
                    . clq_refresh_link('Konfirmasi lewat WhatsApp', 'whatsapp'), 'clq-section clq-band');
                break;
            case 'artikel':
                $blocks = clq_refresh_hero($blocks, $images[$slug], true);
                break;
            case 'kemitraan':
                $blocks = clq_refresh_hero($blocks, $images[$slug], false);
                $after = 'alur-kemitraan';
                $replace = true;
                $section = clq_refresh_section('alur-kemitraan',
                    clq_refresh_heading('Dari konsultasi hingga outlet siap jalan')
                    . clq_refresh_list([
                        'Bahas rencana usaha, target kapasitas, dan pilihan paket.',
                        'Tinjau lokasi untuk menyesuaikan tata letak serta kebutuhan listrik dan air.',
                        'Atur pengiriman, pemasangan, dan uji cara kerja mesin.',
                        'Latih tim mengikuti SOP, siapkan kasir, dan koordinasikan pembukaan outlet.',
                    ], true)
                    . clq_refresh_paragraph('Rincian kepemilikan aset, ketentuan biaya, dan dukungan dituangkan dalam proposal kemitraan.')
                    . clq_refresh_link('Bahas Rencana Kemitraan', 'partnership')
                    . clq_refresh_link('Unduh Proposal', 'proposal'));
                break;
        }
        if ($section !== '') {
            $blocks = clq_refresh_at_section($blocks, $after, $section, $replace);
        }
        $changes[$slug] = serialize_blocks($blocks);
    }

    global $wpdb;
    if ($wpdb->query('START TRANSACTION') === false) {
        throw new RuntimeException('Could not start the content transaction.');
    }
    try {
        foreach ($pages as $slug => $page) {
            $stored = $wpdb->get_row($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $page->ID));
            if (!$stored || $stored->post_content !== $page->post_content) {
                throw new RuntimeException("Page /$slug/ changed during the refresh.");
            }
            $result = wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $changes[$slug]]), true);
            if (is_wp_error($result) || get_post_field('post_content', $page->ID, 'raw') !== $changes[$slug]) {
                throw new RuntimeException("Page /$slug/ did not round-trip through WordPress.");
            }
            if (!update_post_meta($page->ID, $marker, '1')) {
                throw new RuntimeException("Could not record completion for /$slug/.");
            }
        }
        if ($wpdb->query('COMMIT') === false) {
            throw new RuntimeException('Could not commit the content refresh.');
        }
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        foreach ($pages as $page) {
            clean_post_cache($page->ID);
        }
        throw $error;
    }
    echo count($pages) . " Gutenberg pages updated.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Cleanique content refresh: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
