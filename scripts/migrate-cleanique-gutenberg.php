<?php
/**
 * Migrate the existing local WordPress pages in place.
 *
 * php scripts/migrate-cleanique-gutenberg.php --root=PATH
 * php scripts/migrate-cleanique-gutenberg.php --root=PATH --apply --backup=FILE [--phase=home|pages]
 *
 * The backup path must be outside the WordPress directory and must be new.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function cleanique_migration_fail(string $message): void {
    fwrite(STDERR, "Cleanique Gutenberg: $message\n");
    exit(1);
}

$args = getopt('', ['root:', 'apply', 'backup:', 'phase:']);
$phase = $args['phase'] ?? 'all';
if (!in_array($phase, ['all', 'home', 'pages'], true)) {
    cleanique_migration_fail('Expected phase all, home, or pages.');
}
$root = realpath($args['root'] ?? dirname(__DIR__));
if (!$root || !is_file($root . '/wp-load.php')) {
    cleanique_migration_fail('WordPress root was not found.');
}
require $root . '/wp-load.php';

if (get_stylesheet() !== 'cleanique-theme' || !WP_Block_Type_Registry::get_instance()->is_registered('cleanique/landing-element')) {
    cleanique_migration_fail('Install and activate the Gutenberg-enabled Cleanique theme first.');
}
if (!in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
    cleanique_migration_fail('This migration is scoped to the local site.');
}

/**
 * Replace the legacy anchor-only HTML snippets with registered blocks.
 */
function cleanique_migrate_anchors(string $content): string {
    return preg_replace_callback(
        '~<!-- wp:html -->\s*<span class="clq-anchor" id="([a-z0-9-]+)"></span>\s*<!-- /wp:html -->~i',
        static function ($match) {
            return get_comment_delimited_block_content('cleanique/landing-element', [
                'tag' => 'span',
                'markup' => ['class' => 'clq-anchor', 'id' => $match[1]],
            ], '');
        },
        $content
    );
}

/**
 * Keep native content intact while adjusting the first migration's section anchors.
 */
function cleanique_migrate_business_content(WP_Post $post): string {
    $content = cleanique_migrate_anchors($post->post_content);
    $blocks = parse_blocks($content);
    $slug = $post->post_name;
    foreach ($blocks as $index => &$block) {
        $anchor = $block['attrs']['anchor'] ?? '';
        if ($anchor === 'kalkulator' && in_array($slug, ['paket-usaha-laundry', 'kemitraan'], true)) {
            unset($blocks[$index]);
            continue;
        }
        if ($anchor === 'pricing' && $slug === 'aplikasi-laundry') {
            foreach ($block['innerBlocks'] as &$child) {
                if ($child['blockName'] === 'core/paragraph' && str_contains($child['innerHTML'], 'Periksa pilihan paket')) {
                    $child = parse_blocks('<!-- wp:cleanique/saas-offer /-->')[0];
                }
            }
            unset($child);
        }
        if ($anchor === 'pilihan-paket' && $slug === 'kemitraan') {
            $block['attrs']['anchor'] = 'katalog-paket';
            $block['innerContent'] = array_map(static function ($part) {
                return is_string($part) ? str_replace('id="pilihan-paket"', 'id="katalog-paket"', $part) : $part;
            }, $block['innerContent']);
        }
    }
    unset($block);
    $content = serialize_blocks($blocks);
    if ($slug === 'kemitraan') {
        $content = str_replace('Paket usaha laundry siap buka.', 'Katalog kemitraan laundry Cleanique.', $content);
    }
    return $content;
}

$template = 'templates/page-gutenberg.php';
$homepage = get_post((int) get_option('page_on_front'));
if (get_option('show_on_front') !== 'page' || !$homepage || $homepage->post_type !== 'page' || $homepage->post_status !== 'publish') {
    cleanique_migration_fail('A published static homepage is required.');
}
$seed = get_theme_file_path('/patterns/content/front-page.html');
$seed_content = is_readable($seed) ? file_get_contents($seed) : '';
if (!$seed_content || !has_block('cleanique/landing-element', $seed_content)) {
    cleanique_migration_fail('The homepage block seed is missing or invalid.');
}

$changes = [];
if (trim($homepage->post_content) === '' && $phase !== 'pages') {
    $changes[$homepage->ID] = [$homepage, $seed_content, get_page_template_slug($homepage)];
} elseif ($phase !== 'pages' && !has_block('cleanique/landing-element', $homepage)) {
    cleanique_migration_fail('The homepage contains independent content. Review it before migration.');
}

$slugs = $phase === 'home' ? [] : ['beranda', 'aplikasi-laundry', 'paket-usaha-laundry', 'tentang-kami', 'solusi-kami', 'pabrik-chemical', 'kontak', 'artikel', 'kemitraan'];
$catalog_id = 0;
foreach ($slugs as $slug) {
    $page = get_page_by_path($slug);
    if (!$page || $page->post_status !== 'publish' || !has_blocks($page)) {
        cleanique_migration_fail("Published Gutenberg page /$slug/ was not found.");
    }
    if ($slug === 'kemitraan') {
        $catalog_id = $page->ID;
    }
    if (get_page_template_slug($page) === $template) {
        continue;
    }
    $changes[$page->ID] = [$page, cleanique_migrate_business_content($page), $template];
}
foreach ($changes as [$page]) {
    echo $page->ID . ' ' . $page->post_name . PHP_EOL;
}
if (!array_key_exists('apply', $args)) {
    echo count($changes) . " page updates planned.\n";
    exit;
}
if (!$changes && (!$catalog_id || (int) get_option('cleanique_gutenberg_catalog') === $catalog_id)) {
    echo "Migration already applied.\n";
    exit;
}

$backup = $args['backup'] ?? '';
$backup_dir = $backup !== '' ? realpath(dirname($backup)) : false;
$normalized_root = strtolower(str_replace('\\', '/', $root));
$normalized_backup = $backup_dir ? strtolower(str_replace('\\', '/', $backup_dir)) : '';
if (!$backup_dir || $normalized_backup === $normalized_root || str_starts_with($normalized_backup, $normalized_root . '/')) {
    cleanique_migration_fail('Provide a backup path outside the WordPress directory.');
}
$backup = $backup_dir . DIRECTORY_SEPARATOR . basename($backup);
$handle = fopen($backup, 'xb');
if (!$handle) {
    cleanique_migration_fail('Could not create a new backup file.');
}
$snapshot = [
    'site' => home_url(),
    'catalog_option' => get_option('cleanique_gutenberg_catalog'),
    'pages' => array_values(array_map(static function ($entry) {
        $page = $entry[0];
        return [
            'ID' => $page->ID,
            'post_name' => $page->post_name,
            'post_content' => $page->post_content,
            'page_template' => get_page_template_slug($page),
        ];
    }, $changes)),
];
$json = wp_json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$written = $json ? fwrite($handle, $json) : false;
fclose($handle);
if (!$json || $written !== strlen($json)) {
    cleanique_migration_fail('Could not finish writing the page backup.');
}

// Store the migration and its revisions under an authorized local site administrator.
$administrators = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
if (!$administrators) {
    cleanique_migration_fail('No local administrator is available to record the revisions.');
}
wp_set_current_user((int) $administrators[0]);

global $wpdb;
if ($wpdb->query('START TRANSACTION') === false) {
    cleanique_migration_fail('Could not start a database transaction.');
}
try {
    foreach ($changes as $id => [$page, $content, $page_template]) {
        $stored = $wpdb->get_row($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $id));
        if (!$stored || $stored->post_content !== $page->post_content) {
            throw new RuntimeException("Page $id changed after the migration started.");
        }
        $result = wp_update_post(wp_slash([
            'ID' => $id,
            'post_content' => $content,
            'page_template' => $page_template ?: 'default',
        ]), true);
        if (is_wp_error($result)) {
            throw new RuntimeException("Page $id: " . $result->get_error_message());
        }
        clean_post_cache($id);
        if (get_post($id)->post_content !== $content || get_page_template_slug($id) !== $page_template) {
            throw new RuntimeException("Page $id contents or template did not round-trip.");
        }
    }
    if ($catalog_id) {
        update_option('cleanique_gutenberg_catalog', $catalog_id, false);
    }
    if (($catalog_id && (int) get_option('cleanique_gutenberg_catalog') !== $catalog_id) || $wpdb->query('COMMIT') === false) {
        throw new RuntimeException('Could not commit the catalog and page settings.');
    }
} catch (Throwable $error) {
    $wpdb->query('ROLLBACK');
    foreach (array_keys($changes) as $id) {
        clean_post_cache($id);
    }
    wp_cache_delete('cleanique_gutenberg_catalog', 'options');
    cleanique_migration_fail($error->getMessage());
}

// Rebuild on the next request, when the post type registers without the old archive.
if ($catalog_id) {
    delete_option('rewrite_rules');
}
echo count($changes) . " pages migrated.\n";
