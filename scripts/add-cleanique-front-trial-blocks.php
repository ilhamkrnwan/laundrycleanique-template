<?php
/**
 * Add the trial and testimonial blocks to the existing local home page.
 *
 * php scripts/add-cleanique-front-trial-blocks.php --root=PATH --backup=FILE
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $args = getopt('', ['root:', 'backup:']);
    $root = realpath($args['root'] ?? dirname(__DIR__));
    if (!$root || !is_file($root . '/wp-load.php')) {
        throw new RuntimeException('WordPress root was not found.');
    }
    require $root . '/wp-load.php';

    if (get_stylesheet() !== 'cleanique-theme' || get_option('show_on_front') !== 'page'
        || !in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
        throw new RuntimeException('Use an active local Cleanique installation with a static homepage.');
    }
    $page = get_post((int) get_option('page_on_front'));
    if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || !has_blocks($page)) {
        throw new RuntimeException('The published Gutenberg homepage was not found.');
    }

    $positions = ['masalah' => 'cleanique/trial-reminder', 'harga' => 'cleanique/app-testimonials'];
    $insertions = array_filter($positions, static fn (string $name): bool => !has_block($name, $page));
    if (!$insertions) {
        echo "Both homepage blocks already exist.\n";
        exit;
    }
    $blocks = [];
    $pending = $insertions;
    foreach (parse_blocks($page->post_content) as $block) {
        $anchor = $block['attrs']['markup']['id'] ?? '';
        if (isset($pending[$anchor])) {
            $blocks = array_merge($blocks, parse_blocks(get_comment_delimited_block_content($pending[$anchor], [], '') . "\n"));
            unset($pending[$anchor]);
        }
        $blocks[] = $block;
    }
    if ($pending) {
        throw new RuntimeException('Expected homepage section anchors were not found.');
    }
    $content = serialize_blocks($blocks);

    $backup = $args['backup'] ?? '';
    $backup_dir = $backup ? realpath(dirname($backup)) : false;
    $normalize = static fn (string $path): string => strtolower(str_replace('\\', '/', $path));
    if (!$backup_dir || str_starts_with($normalize($backup_dir) . '/', $normalize($root) . '/')) {
        throw new RuntimeException('Provide a new backup file outside the WordPress root.');
    }
    $snapshot = fopen($backup_dir . DIRECTORY_SEPARATOR . basename($backup), 'xb');
    if (!$snapshot) {
        throw new RuntimeException('Could not create the homepage backup.');
    }
    $written = fwrite($snapshot, $page->post_content);
    fclose($snapshot);
    if ($written !== strlen($page->post_content)) {
        throw new RuntimeException('Could not finish the homepage backup.');
    }

    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    if (!$admins) {
        throw new RuntimeException('No local administrator is available for the revision.');
    }
    wp_set_current_user((int) $admins[0]);
    global $wpdb;
    if ($wpdb->query('START TRANSACTION') === false) {
        throw new RuntimeException('Could not open the homepage update transaction.');
    }
    try {
        $stored = $wpdb->get_row($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $page->ID));
        if (!$stored || $stored->post_content !== $page->post_content) {
            throw new RuntimeException('The homepage changed while preparing the update.');
        }
        $updated = wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $content]), true);
        if (is_wp_error($updated) || get_post_field('post_content', $page->ID, 'raw') !== $content) {
            throw new RuntimeException('Homepage blocks did not round-trip through WordPress.');
        }
        if ($wpdb->query('COMMIT') === false) {
            throw new RuntimeException('Could not commit the homepage update.');
        }
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        clean_post_cache($page->ID);
        throw $error;
    }
    echo count($insertions) . ' block(s) added to homepage ' . $page->ID . ".\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Cleanique homepage: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
