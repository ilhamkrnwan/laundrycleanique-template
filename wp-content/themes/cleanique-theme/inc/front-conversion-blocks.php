<?php
/**
 * Homepage trial reminder and published testimonials.
 *
 * @package Cleanique
 */

defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', static function () {
    $path = '/assets/js/trial-reminder.js';
    $storage_key = 'cleanique_trial_reminder_started_' . substr(hash('sha256', home_url('/')), 0, 12);
    wp_enqueue_script('cleanique-trial-reminder', CLEANIQUE_URI . $path, [], filemtime(CLEANIQUE_DIR . $path), true);
    wp_add_inline_script('cleanique-trial-reminder', 'window.cleaniqueTrialReminderKey = ' . wp_json_encode($storage_key) . ';', 'before');
});

function cleanique_render_trial_reminder(): string {
    $offer = cleanique_get_saas_offer();
    $days = $offer['trial_days'] ?? 0;
    $title_id = wp_unique_id('cqlp-trial-title-');
    $title = $days
        ? sprintf(__('Coba Cleanique gratis %d hari', 'cleanique'), $days)
        : __('Coba aplikasi kasir Cleanique', 'cleanique');
    $cta = $days ? __('Coba Gratis', 'cleanique') : __('Lihat Uji Coba', 'cleanique');
    $description = isset($offer['price'])
        ? sprintf(__('Paket Pro Rp%s per 30 hari — hemat Rp5.000/bln dengan kode referral.', 'cleanique'), number_format($offer['price'], 0, ',', '.'))
        : __('Lihat ketentuan uji coba saat mendaftar.', 'cleanique');

    ob_start();
    ?>
    <section id="pengingat-trial" class="cqlp-section-tight cqlp-trial-section" aria-labelledby="<?php echo esc_attr($title_id); ?>">
        <div class="cqlp-container">
            <div class="cqlp-trial-slot" data-trial-slot>
                <div class="cqlp-trial-panel" data-trial-panel data-reveal>
                    <div class="cqlp-trial-copy">
                        <h2 id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html($title); ?></h2>
                        <p><?php echo esc_html($description); ?></p>
                    </div>
                    <?php if ($days) : ?>
                        <div class="cqlp-trial-timer" data-trial-reminder hidden>
                            <p><?php esc_html_e('Pendaftaran mandiri · Tanpa kartu kredit', 'cleanique'); ?></p>
                            <div class="cqlp-trial-units" role="timer" aria-live="off" aria-label="<?php esc_attr_e('Sisa waktu pengingat daftar', 'cleanique'); ?>">
                                <?php foreach (['days' => __('Hari', 'cleanique'), 'hours' => __('Jam', 'cleanique'), 'minutes' => __('Menit', 'cleanique'), 'seconds' => __('Detik', 'cleanique')] as $unit => $label) : ?>
                                    <span class="cqlp-trial-unit">
                                        <strong data-trial-unit="<?php echo esc_attr($unit); ?>"></strong>
                                        <span><?php echo esc_html($label); ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <a class="cqlp-btn cqlp-btn-primary" href="https://app.laundrycleanique.com/register">
                        <?php echo esc_html($cta); ?>
                        <span class="cqlp-btn-circle" aria-hidden="true"><svg><use href="#cqlp-arrow"/></svg></span>
                    </a>
                    <button
                        class="cqlp-trial-close"
                        type="button"
                        data-trial-close
                        aria-label="<?php esc_attr_e('Kembalikan banner ke posisi awal', 'cleanique'); ?>"
                        title="<?php esc_attr_e('Kembalikan ke posisi awal', 'cleanique'); ?>"
                        hidden
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false">
                            <path d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </section>
    <?php
    return ob_get_clean();
}

function cleanique_get_app_testimonials(string $reference_page): array {
    $canonical = [
        [
            'name' => 'Andry Pratama',
            'quote' => 'Dulu tiap malam saya pusing mencocokkan nota kertas yang kotor dengan uang kas di laci kasir sampai jam 10 malam. Sejak pakai Cleanique Smart Laundry, nota otomatis masuk ke WhatsApp pelanggan dan omzet terpantau live dari HP. Bebas stres!',
            'details' => ['Berkah Clean Laundry', 'Sleman'],
            'reference' => true,
        ],
        [
            'name' => 'Rina Wijayanti',
            'quote' => 'Fitur notifikasi WhatsApp otomatis saat cucian siap diambil dan live tracking cucian itu penyelamat hidup kasir kami. Pelanggan tidak ada lagi yang bolak-balik tanya pakaian sudah jadi atau belum. Biaya cetak nota kertas sekarang hemat jadi profit bersih!',
            'details' => ['Melati Wash Express', 'Yogyakarta'],
            'reference' => true,
        ],
        [
            'name' => 'Budi Santoso',
            'quote' => 'Fitur buka dan tutup shift kasir langsung menghitung uang fisik dibanding catatan sistem. Selisih kas laci yang dulu sering muncul tiap minggu sekarang langsung ketahuan. Aplikasinya sangat ringan dibuka lewat browser di HP biasa sekalipun.',
            'details' => ['Smart Clean & Dry Cleaning', 'Bantul'],
            'reference' => true,
        ],
        [
            'name' => 'dr. Maya Anggraini',
            'quote' => 'Audit efisiensi bahan baku di Cleanique Smart Laundry langsung menunjukkan pos deterjen dan parfum yang boros per kilo cucian. Biaya sewa ruko juga otomatis dibagi per bulan sehingga laporan laba bersih jadi jauh lebih akurat.',
            'details' => ['Royal Laundromat & Wet Clean', 'Bandung'],
            'reference' => true,
        ],
        [
            'name' => 'Hendra Kusuma',
            'quote' => 'Asisten AI Cleanique benar-benar membantu! Saya bisa tanya cara pakai fitur sampai minta ide promo WhatsApp yang siap salin ke pelanggan pasif. Omzet bulanan kami naik stabil sejak rutin follow-up pelanggan.',
            'details' => ['Barokah Wash Kiloan', 'Magelang'],
            'reference' => true,
        ],
        [
            'name' => 'Siti Nurhaliza',
            'quote' => 'Aplikasi kasir paling simpel untuk outlet kami. Input berat cucian kiloan dan item satuan dalam satu nota langsung kalkulasi harga otomatis, pelanggan senang dapat struk WhatsApp resmi lengkap dengan info QRIS.',
            'details' => ['Fresh Laundry & Setrika Uap', 'Solo'],
            'reference' => true,
        ],
        [
            'name' => 'Agus Supriyadi',
            'quote' => 'Estimasi SLA otomatis dan penanda cucian menginap lebih dari 3 hari sangat membantu kontrol antrean. Tidak ada lagi cucian terlewat atau terlambat selesai, sehingga komplain pelanggan berkurang drastis.',
            'details' => ['QuickWash Laundry Kiloan', 'Surabaya'],
            'reference' => true,
        ],
        [
            'name' => 'Faisal Rahman',
            'quote' => 'Pelanggan kami rata-rata anak kos dan pekerja sibuk. Begitu status diubah ke Siap Diambil, WhatsApp otomatis kirim kabar beserta link cek status nota. Pelayanan laundry kami terasa makin profesional.',
            'details' => ['Kawan Cuci Express', 'Tangerang Selatan'],
            'reference' => true,
        ],
        [
            'name' => 'Dewi Sartika',
            'quote' => 'Dulu tiap akhir bulan pusing hitung pembukuan kas sampai begadang. Sekarang pemasukan order, pengeluaran bahan baku, hingga laporan resmi Excel, CSV, dan PDF bisa diunduh dalam satu klik.',
            'details' => ['Citra Wash Kiloan & Satuan', 'Medan'],
            'reference' => true,
        ],
        [
            'name' => 'I Wayan Gede',
            'quote' => 'Banyak ekspatriat dan tamu villa langganan di tempat kami. Mereka suka sekali karena nota digitalnya rapi dan mendukung pembayaran Tunai, Transfer, E-Wallet, hingga QRIS. Antrean loket jauh lebih cepat dibanding nota kertas manual.',
            'details' => ['Dewata Clean Laundry', 'Denpasar, Bali'],
            'reference' => true,
        ],
    ];

    $canonical_by_name = [];
    foreach ($canonical as $item) {
        $canonical_by_name[mb_strtolower(trim($item['name']))] = $item;
    }

    $entries = get_posts([
        'post_type' => 'testimoni',
        'post_status' => 'publish',
        'has_password' => false,
        'numberposts' => 12,
    ]);

    $custom = [];
    $seen = [];

    foreach ($entries as $entry) {
        $name = trim(wp_strip_all_tags(get_the_title($entry)));
        $quote = trim(wp_strip_all_tags(strip_shortcodes($entry->post_content)));
        if ($name === '' || $quote === '') {
            continue;
        }
        $key = mb_strtolower($name);
        if (isset($seen[$key])) {
            continue;
        }
        $reference = get_post_meta($entry->ID, '_clq_app_testimonial_source', true) === $reference_page;
        if ($reference && isset($canonical_by_name[$key])) {
            // Prefer the full non-truncated Aplikasi Laundry quote over imported […] excerpts.
            continue;
        }
        $seen[$key] = true;
        $custom[] = [
            'name' => $name,
            'quote' => $quote,
            'reference' => $reference,
            'details' => array_values(array_filter([
                get_post_meta($entry->ID, '_cq_testi_business', true),
                get_post_meta($entry->ID, '_cq_testi_city', true),
            ])),
        ];
    }

    $testimonials = $custom;
    foreach ($canonical as $item) {
        $key = mb_strtolower(trim($item['name']));
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $testimonials[] = $item;
    }

    foreach ($testimonials as $index => $item) {
        if ($index === 1 || $index === 6) {
            $testimonials[$index]['tone'] = 'accent';
        } elseif ($index === 3 || $index === 5 || $index === 8) {
            $testimonials[$index]['tone'] = 'mist';
        } else {
            $testimonials[$index]['tone'] = 'default';
        }
    }

    return $testimonials;
}

function cleanique_render_app_testimonials(): string {
    $reference_page = 'https://laundrycleanique.com/aplikasi-laundry/';
    $aplikasi_url = home_url('/aplikasi-laundry/#testimoni');
    $testimonials = cleanique_get_app_testimonials($reference_page);
    $has_reference = false;
    $columns = [[], [], []];

    foreach ($testimonials as $index => $testimonial) {
        $has_reference = $has_reference || !empty($testimonial['reference']);
        $columns[$index % 3][] = $testimonial;
    }

    $title_id = wp_unique_id('cqlp-testimoni-title-');
    ob_start();
    ?>
    <section id="testimoni" class="cqlp-section cqlp-testimonials" aria-labelledby="<?php echo esc_attr($title_id); ?>">
        <div class="cqlp-container">
            <?php if ($testimonials) : ?>
                <div class="cqlp-testimonial-showcase">
                    <div class="cqlp-testimonial-copy" data-reveal>
                        <header class="cqlp-section-head cqlp-testimonial-head">
                            <h2 id="<?php echo esc_attr($title_id); ?>"><?php esc_html_e('Testimoni pengguna Cleanique', 'cleanique'); ?></h2>
                            <p><?php esc_html_e('Dipakai pemilik outlet laundry kiloan dan satuan untuk kasir POS, nota WhatsApp, buku kas, dan audit bahan baku.', 'cleanique'); ?></p>
                        </header>
                        <div class="cqlp-testimonial-actions">
                            <a class="cqlp-btn cqlp-btn-primary" href="<?php echo esc_url($aplikasi_url); ?>">
                                <?php esc_html_e('Lihat semua testimoni', 'cleanique'); ?>
                                <span class="cqlp-btn-circle" aria-hidden="true"><svg><use href="#cqlp-arrow"/></svg></span>
                            </a>
                            <a class="cqlp-btn cqlp-btn-outline" href="<?php echo esc_url(cleanique_get_whatsapp_url('testimoni_aplikasi')); ?>" target="_blank" rel="noopener">
                                <?php esc_html_e('Bagikan pengalaman', 'cleanique'); ?>
                            </a>
                        </div>
                        <?php if ($has_reference) : ?>
                            <p class="cqlp-testimonial-source">
                                <?php esc_html_e('Memuat cuplikan dari', 'cleanique'); ?>
                                <a href="<?php echo esc_url($aplikasi_url); ?>"><?php esc_html_e('halaman Aplikasi Laundry', 'cleanique'); ?></a>.
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="cqlp-testimonial-stage" aria-label="<?php esc_attr_e('Galeri testimoni pengguna Cleanique', 'cleanique'); ?>">
                        <div class="cqlp-testimonial-viewport">
                            <div class="cqlp-testimonial-wall">
                                <?php foreach ($columns as $col_index => $column_items) : ?>
                                    <?php if (!$column_items) { continue; } ?>
                                    <div class="cqlp-testimonial-col" data-direction="<?php echo ($col_index % 2 === 1) ? 'down' : 'up'; ?>">
                                        <div class="cqlp-testimonial-track">
                                            <?php for ($loop = 0; $loop < 2; $loop++) : ?>
                                                <div class="cqlp-testimonial-group"<?php if ($loop === 1) : ?> aria-hidden="true"<?php endif; ?>>
                                                    <?php foreach ($column_items as $testimonial) : ?>
                                                        <?php
                                                        $tone_class = '';
                                                        if ($testimonial['tone'] === 'accent') {
                                                            $tone_class = ' is-accent';
                                                        } elseif ($testimonial['tone'] === 'mist') {
                                                            $tone_class = ' is-mist';
                                                        }
                                                        ?>
                                                        <figure class="cqlp-testimonial-card<?php echo esc_attr($tone_class); ?>">
                                                            <blockquote<?php if (!empty($testimonial['reference'])) : ?> cite="<?php echo esc_url($reference_page); ?>"<?php endif; ?>>
                                                                <p><?php echo esc_html($testimonial['quote']); ?></p>
                                                            </blockquote>
                                                            <figcaption>
                                                                <div class="cqlp-testimonial-initial" aria-hidden="true"><?php echo esc_html(wp_html_excerpt($testimonial['name'], 1, '')); ?></div>
                                                                <div class="cqlp-testimonial-person">
                                                                    <strong><?php echo esc_html($testimonial['name']); ?></strong>
                                                                    <?php if (!empty($testimonial['details'])) : ?>
                                                                        <span><?php echo esc_html(implode(' · ', $testimonial['details'])); ?></span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </figcaption>
                                                        </figure>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <header class="cqlp-section-head">
                    <h2 id="<?php echo esc_attr($title_id); ?>"><?php esc_html_e('Testimoni pengguna Cleanique', 'cleanique'); ?></h2>
                </header>
                <div class="cqlp-testimonial-empty" data-reveal>
                    <p><?php esc_html_e('Sudah mencoba Cleanique di outlet Anda? Bagikan pengalaman Anda dengan tim kami.', 'cleanique'); ?></p>
                    <a class="cqlp-btn cqlp-btn-outline" href="<?php echo esc_url(cleanique_get_whatsapp_url('testimoni_aplikasi')); ?>" target="_blank" rel="noopener">
                        <?php esc_html_e('Bagikan pengalaman', 'cleanique'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
    return ob_get_clean();
}
