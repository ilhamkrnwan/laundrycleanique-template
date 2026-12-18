<?php
/**
 * Shared marketing footer and floating actions.
 *
 * @package Cleanique
 */

$theme_uri = get_template_directory_uri();
$app_login_url = 'https://app.laundrycleanique.com/';
$is_home_landing = is_front_page();
$context = 'general';
if ($is_home_landing || is_page('aplikasi-laundry')) {
    $context = 'aplikasi_konsultasi';
} elseif (is_page(['kemitraan', 'paket-usaha-laundry'])) {
    $context = 'kemitraan';
} elseif (is_page('pabrik-chemical')) {
    $context = 'chemical';
}
$wa_consult_url = cleanique_get_whatsapp_url($context);
?>

  <footer class="cqlp-footer" role="contentinfo">
    <div class="cqlp-container">
      <div class="cqlp-footer-inner">
        <div class="cqlp-footer-brand">
          <a class="cqlp-footer-brand-row" href="<?php echo esc_url(home_url('/')); ?>">
            <span class="cqlp-brand-mark">
              <img src="<?php echo esc_url($theme_uri . '/assets/images/lp/cleanique-mark.png'); ?>" alt="" width="28" height="28">
            </span>
            <span>Cleanique Laundry</span>
          </a>
          <p class="cqlp-footer-copy">&copy; <?php echo esc_html(date('Y')); ?> Cleanique Laundry &bull; PT Indotech Berkah Abadi. All rights reserved.</p>
        </div>

        <nav class="cqlp-footer-nav" aria-label="Tautan ekosistem Cleanique">
          <?php if ($is_home_landing) : ?>
          <a href="<?php echo esc_url(home_url('/beranda/')); ?>">Profil Perusahaan</a>
          <a href="<?php echo esc_url(home_url('/paket-usaha-laundry/')); ?>">Paket Usaha</a>
          <a href="<?php echo esc_url(home_url('/kemitraan/')); ?>">Kemitraan</a>
          <a href="<?php echo esc_url(home_url('/artikel/')); ?>">Artikel</a>
          <a href="<?php echo esc_url(home_url('/tentang-kami/')); ?>">Tentang Kami</a>
          <a href="<?php echo esc_url(home_url('/kontak/')); ?>">Kontak</a>
          <?php else : ?>
            <?php cleanique_marketing_nav_links('footer'); ?>
          <?php endif; ?>
          <a href="<?php echo esc_url($app_login_url); ?>" target="_blank" rel="noopener">Masuk Aplikasi</a>
        </nav>
      </div>
    </div>
  </footer>

  <div class="cqlp-floating-actions">
    <a class="cqlp-floating-wa" href="<?php echo esc_url($wa_consult_url); ?>" target="_blank" rel="noopener" aria-label="Tanya Tim Cleanique lewat WhatsApp">
      <svg width="22" height="22" aria-hidden="true" focusable="false"><use href="#cqlp-whatsapp"/></svg>
      <span>Tanya Tim Cleanique</span>
    </a>
    <a class="cqlp-back-top" href="#cqlp-top" aria-label="Kembali ke atas" title="Kembali ke atas" data-back-top>
      <svg class="cqlp-back-top-ring" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
        <circle cx="24" cy="24" r="21" pathLength="100"/>
        <circle class="cqlp-back-top-progress" cx="24" cy="24" r="21" pathLength="100"/>
      </svg>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M12 19V5m-6 6 6-6 6 6"/>
      </svg>
    </a>
  </div>

<?php wp_footer(); ?>
</body>
</html>
