<?php
/**
 * Shared shell for the Cleanique landing and Gutenberg business pages.
 *
 * @package Cleanique
 */

$theme_uri        = get_template_directory_uri();
$app_login_url    = 'https://app.laundrycleanique.com/';
$app_register_url = 'https://app.laundrycleanique.com/register';
$is_home_landing = is_front_page();
$is_app_detail = is_page('aplikasi-laundry');
$header_action = $is_home_landing || $is_app_detail
    ? ['url' => $app_register_url, 'label' => __('Coba Gratis', 'cleanique'), 'external' => true]
    : ['url' => home_url('/kontak/'), 'label' => __('Kontak', 'cleanique'), 'external' => false];
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="google-site-verification" content="-05FHNMNkGm4EQHycrGdXMGl5uFqYjbecAa_TLl3nwE" />
  <link rel="icon" href="<?php echo esc_url($theme_uri . '/assets/images/lp/cleanique-mark.png'); ?>">
  <?php wp_head(); ?>
</head>
<body <?php body_class('cqlp-body'); ?>>
<?php wp_body_open(); ?>

  <svg width="0" height="0" style="position:absolute;overflow:hidden" aria-hidden="true" focusable="false">
    <symbol id="cqlp-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M5 12h14"/>
      <path d="m13 6 6 6-6 6"/>
    </symbol>
    <symbol id="cqlp-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M20 6 9 17l-5-5"/>
    </symbol>
    <symbol id="cqlp-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="m6 9 6 6 6-6"/>
    </symbol>
    <symbol id="cqlp-receipt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M6 3v18l3-1.5 3 1.5 3-1.5 3 1.5V3l-3 1.5L12 3 9 4.5 6 3Z"/><path d="M9 9h6m-6 4h6m-6 4h3"/>
    </symbol>
    <symbol id="cqlp-chat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M20 11a8 8 0 0 1-8 8 8.6 8.6 0 0 1-3.2-.7L4 20l1.6-4.5A8 8 0 1 1 20 11Z"/><path d="M8.5 11h.01m3.5 0h.01m3.5 0h.01" stroke-width="2.6"/>
    </symbol>
    <symbol id="cqlp-cash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 12h.01m11 0h.01" stroke-width="2.6"/>
    </symbol>
    <symbol id="cqlp-whatsapp" viewBox="0 0 24 24" fill="currentColor">
      <path d="M12 2a9.9 9.9 0 0 0-8.5 15l-1.2 4.3 4.4-1.2A9.9 9.9 0 1 0 12 2Zm0 1.7a8.2 8.2 0 1 1-4.8 14.9l-.3-.2-2.2.6.6-2.2-.2-.3A8.2 8.2 0 0 1 12 3.7Zm-3.3 3.5c-.2 0-.5.1-.8.4-.3.3-1 .9-1 2.2 0 1.3 1 2.6 1.1 2.7.2.2 1.7 2.7 4.2 3.7 2.1.9 2.6.7 3.1.7.5-.1 1.5-.6 1.7-1.2.2-.5.2-1 .1-1.1-.1-.2-.3-.2-.5-.3l-1.8-.9c-.2-.1-.4-.2-.6.1l-.8 1c-.1.2-.3.2-.6.1-.3-.2-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.2-.3 0-.4.1-.5l.4-.5.2-.4c.1-.2 0-.3 0-.5l-.8-1.8c-.2-.5-.4-.5-.6-.5h-.2Z"/>
    </symbol>
  </svg>

  <a class="cqlp-skip-link" href="#main-content">Loncat ke konten utama</a>

  <div class="cqlp-header-spacer" id="cqlp-top" aria-hidden="true"></div>
  <header class="cqlp-header" data-sticky-header>
    <a class="cqlp-brand" data-page-brand href="<?php echo esc_url(home_url('/')); ?>" aria-label="Cleanique Laundry">
      <span class="cqlp-brand-mark">
        <img src="<?php echo esc_url($theme_uri . '/assets/images/lp/cleanique-mark.png'); ?>" alt="" width="28" height="28">
      </span>
      <span>Cleanique</span>
    </a>

    <?php if ($is_home_landing) : ?>
    <nav class="cqlp-nav-pill" aria-label="Navigasi landing page">
      <a href="#masalah">Masalah</a>
      <a href="#cara-kerja">Cara Kerja</a>
      <a href="#harga">Harga</a>
      <a href="#faq">FAQ</a>
      <a href="<?php echo esc_url(home_url('/paket-usaha-laundry/')); ?>">Paket Usaha</a>
    </nav>
    <?php else : ?>
      <nav class="cqlp-nav-pill" aria-label="<?php esc_attr_e('Navigasi utama', 'cleanique'); ?>">
        <?php cleanique_marketing_nav_links('header'); ?>
      </nav>
    <?php endif; ?>

    <div class="cqlp-header-actions">
      <?php if (!$is_home_landing) : ?>
        <button type="button" class="clq-header-search" id="cqlp-search-toggle" aria-label="<?php esc_attr_e('Buka panel pencarian', 'cleanique'); ?>" aria-expanded="false" aria-haspopup="dialog" aria-controls="cqlp-search-dialog">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
            <circle cx="10.5" cy="10.5" r="5.5"/>
            <path d="m15 15 4.5 4.5"/>
          </svg>
        </button>
      <?php endif; ?>
      <a class="cqlp-header-login" href="<?php echo esc_url($app_login_url); ?>" target="_blank" rel="noopener">Masuk</a>
      <a class="cqlp-btn cqlp-btn-dark cqlp-header-cta" href="<?php echo esc_url($header_action['url']); ?>"<?php if ($header_action['external']) : ?> target="_blank" rel="noopener"<?php endif; ?>><?php echo esc_html($header_action['label']); ?></a>
    </div>

    <button class="cqlp-menu-toggle" id="cqlp-menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-haspopup="dialog" aria-controls="cqlp-drawer">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <path d="M4 7h16M4 12h16M4 17h16"/>
      </svg>
    </button>
  </header>

  <dialog class="cqlp-drawer" id="cqlp-drawer" aria-labelledby="cqlp-drawer-title">
    <nav class="cqlp-drawer-panel" aria-label="Menu navigasi mobile">
      <div class="cqlp-drawer-head">
        <span class="cqlp-drawer-brand">
          <img src="<?php echo esc_url($theme_uri . '/assets/images/lp/cleanique-mark.png'); ?>" alt="" width="24" height="24">
          <span class="cqlp-drawer-title" id="cqlp-drawer-title">Cleanique</span>
        </span>
        <button class="cqlp-drawer-close" type="button" aria-label="Tutup menu navigasi" data-cqlp-close>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M18 6 6 18M6 6l12 12"/>
          </svg>
        </button>
      </div>
      <div class="cqlp-drawer-links">
        <?php if ($is_home_landing) : ?>
        <a href="#masalah" data-cqlp-close>Masalah</a>
        <a href="#cara-kerja" data-cqlp-close>Cara Kerja</a>
        <a href="#harga" data-cqlp-close>Harga</a>
        <a href="#faq" data-cqlp-close>FAQ</a>
        <span class="cqlp-drawer-sep" aria-hidden="true"></span>
        <a href="<?php echo esc_url(home_url('/paket-usaha-laundry/')); ?>" data-cqlp-close>Paket Usaha Laundry</a>
        <a href="<?php echo esc_url(home_url('/beranda/')); ?>" data-cqlp-close>Profil Perusahaan</a>
        <?php else : ?>
          <?php cleanique_marketing_nav_links('drawer'); ?>
          <span class="cqlp-drawer-sep" aria-hidden="true"></span>
          <?php cleanique_marketing_nav_links('drawer-secondary'); ?>
          <button type="button" class="cqlp-drawer-search-trigger" data-cqlp-open-search><?php esc_html_e('Cari Halaman & Artikel', 'cleanique'); ?></button>
        <?php endif; ?>
      </div>
      <div class="cqlp-drawer-actions">
        <?php if ($header_action['external']) : ?>
          <a class="cqlp-btn cqlp-btn-primary" href="<?php echo esc_url($app_register_url); ?>" target="_blank" rel="noopener"><?php echo esc_html(cleanique_trial_label()); ?></a>
        <?php else : ?>
          <a class="cqlp-btn cqlp-btn-primary" href="<?php echo esc_url($header_action['url']); ?>"><?php echo esc_html($header_action['label']); ?></a>
        <?php endif; ?>
        <a class="cqlp-btn cqlp-btn-outline" href="<?php echo esc_url($app_login_url); ?>" target="_blank" rel="noopener">Masuk ke Aplikasi</a>
      </div>
    </nav>
  </dialog>

  <?php if (!$is_home_landing) :
      $search_pages = [
          ['slug' => 'paket-usaha-laundry', 'title' => __('Paket Usaha Laundry', 'cleanique'), 'desc' => __('Mesin komersial, instalasi & SOP', 'cleanique')],
          ['slug' => 'kemitraan', 'title' => __('Kemitraan Outlet', 'cleanique'), 'desc' => __('Pilihan kemitraan 100% hak milik', 'cleanique')],
          ['slug' => 'aplikasi-laundry', 'title' => __('Aplikasi Kasir POS', 'cleanique'), 'desc' => __('Nota WhatsApp & laporan keuangan', 'cleanique')],
          ['slug' => 'artikel', 'title' => __('Artikel & Panduan', 'cleanique'), 'desc' => __('Edukasi mesin, kimia & omzet', 'cleanique')],
          ['slug' => 'pabrik-chemical', 'title' => __('Pabrik Chemical', 'cleanique'), 'desc' => __('Pasokan deterjen & parfum langsung', 'cleanique')],
          ['slug' => 'solusi-kami', 'title' => __('Solusi Kami', 'cleanique'), 'desc' => __('Ekosistem lengkap bisnis laundry', 'cleanique')],
          ['slug' => 'tentang-kami', 'title' => __('Tentang Kami', 'cleanique'), 'desc' => __('Profil PT Indotech Berkah Abadi', 'cleanique')],
          ['slug' => 'kontak', 'title' => __('Kontak & Lokasi', 'cleanique'), 'desc' => __('Konsultasi & alamat showroom Sleman', 'cleanique')],
      ];
      $search_categories = get_categories(['hide_empty' => true, 'number' => 8]);
  ?>
  <dialog class="cqlp-search-dialog" id="cqlp-search-dialog" aria-labelledby="cqlp-search-title" data-search-api="<?php echo esc_url(rest_url('wp/v2/search')); ?>" data-search-home="<?php echo esc_url(home_url('/')); ?>">
    <div class="cqlp-search-panel">
      <h2 id="cqlp-search-title" class="cqlp-sr-only"><?php esc_html_e('Pencarian Cleanique Laundry', 'cleanique'); ?></h2>
      <form role="search" method="get" class="cqlp-search-form" action="<?php echo esc_url(home_url('/')); ?>">
        <svg class="cqlp-search-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true" focusable="false">
          <circle cx="10.5" cy="10.5" r="5.5"/>
          <path d="m15 15 4.5 4.5"/>
        </svg>
        <input type="search" id="cqlp-search-input" class="cqlp-search-input" name="s" placeholder="<?php esc_attr_e('Cari halaman, paket usaha, atau artikel...', 'cleanique'); ?>" autocomplete="off" value="<?php echo esc_attr(get_search_query()); ?>">
        <button type="submit" class="cqlp-search-submit"><?php esc_html_e('Cari', 'cleanique'); ?></button>
        <button type="button" class="cqlp-search-close" aria-label="<?php esc_attr_e('Tutup pencarian', 'cleanique'); ?>" data-cqlp-search-close>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M18 6 6 18M6 6l12 12"/>
          </svg>
        </button>
      </form>
      <div class="cqlp-search-body">
        <div class="cqlp-search-results" id="cqlp-search-results" hidden aria-live="polite"></div>
        <div class="cqlp-search-quick" id="cqlp-search-quick">
          <p class="cqlp-search-group-label"><?php esc_html_e('Halaman', 'cleanique'); ?></p>
          <div class="cqlp-search-pages">
            <?php foreach ($search_pages as $sp) : ?>
              <a class="cqlp-search-page-link" href="<?php echo esc_url(home_url('/' . $sp['slug'] . '/')); ?>">
                <strong><?php echo esc_html($sp['title']); ?></strong>
                <span><?php echo esc_html($sp['desc']); ?></span>
              </a>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($search_categories)) : ?>
            <p class="cqlp-search-group-label"><?php esc_html_e('Topik Artikel', 'cleanique'); ?></p>
            <div class="cqlp-search-cats">
              <?php foreach ($search_categories as $sc) : ?>
                <a class="cqlp-search-cat-pill" href="<?php echo esc_url(get_category_link($sc->term_id)); ?>">
                  <?php echo esc_html($sc->name); ?>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </dialog>
  <?php endif; ?>
