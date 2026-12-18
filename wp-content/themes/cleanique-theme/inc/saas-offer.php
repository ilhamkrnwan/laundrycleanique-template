<?php
/**
 * Public pricing and trial terms from the Cleanique application.
 *
 * @package Cleanique
 */

defined('ABSPATH') || exit;

function cleanique_get_saas_offer(): array {
    static $offer;
    if (isset($offer)) {
        return $offer;
    }
    $cache_key = 'cleanique_public_offer_v1';
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return $offer = $cached;
    }

    $read = static function (string $endpoint): array {
        $response = wp_safe_remote_get('https://app.laundrycleanique.com/api/' . $endpoint, [
            'timeout' => 2,
            'redirection' => 0,
            'limit_response_size' => 65536,
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return [];
        }
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        return is_array($payload) && ($payload['success'] ?? false) === true ? $payload : [];
    };

    $plans = $read('plans/public');
    $settings = $read('platform-settings/public');
    $offer = [];
    $trial_days = filter_var($settings['data']['defaultTrialDays'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 365]]);
    if ($trial_days !== false) {
        $offer['trial_days'] = $trial_days;
    }
    foreach (($plans['data'] ?? []) as $plan) {
        if (!is_array($plan) || ($plan['code'] ?? '') !== 'pro' || !filter_var($plan['isActive'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            continue;
        }
        $price = filter_var($plan['pricePerMonth'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($price !== false) {
            $offer['price'] = $price;
        }
        break;
    }
    set_transient($cache_key, $offer, isset($offer['price'], $offer['trial_days']) ? 5 * MINUTE_IN_SECONDS : MINUTE_IN_SECONDS);
    return $offer;
}

function cleanique_trial_label(): string {
    $days = cleanique_get_saas_offer()['trial_days'] ?? 0;
    return $days ? sprintf(__('Coba Gratis %d Hari', 'cleanique'), $days) : __('Coba Gratis', 'cleanique');
}

/**
 * Keep the approved copy, substituting quoted terms at render time.
 * Unavailable values use neutral copy until the app publishes them again.
 */
function cleanique_apply_saas_offer(string $content, string $mode): string {
    $offer = cleanique_get_saas_offer();
    if (str_contains($mode, 'price')) {
        if (isset($offer['price'])) {
            $price = $offer['price'];
            $content = str_replace('Rp60.000', 'Rp' . number_format($price, 0, ',', '.'), $content);
            $content = str_replace('Rp2.000-an', 'Rp' . number_format((int) round($price / 30), 0, ',', '.') . '-an', $content);
        } else {
            return $mode === 'price-card'
                ? esc_html__('Lihat Harga', 'cleanique')
                : esc_html__('Lihat harga Paket Pro terbaru di halaman pendaftaran Cleanique.', 'cleanique');
        }
    }
    if (str_contains($mode, 'trial')) {
        if (isset($offer['trial_days'])) {
            return preg_replace('/\b7(?=\s+hari\b)/i', (string) $offer['trial_days'], $content);
        }
        if (str_contains($content, 'aktif selama')) {
            return esc_html__('Daftar di aplikasi Cleanique untuk melihat ketentuan uji coba terbaru.', 'cleanique');
        }
        return preg_replace('~\s*(?:/\s*)?\b7\s+hari\b~i', '', $content);
    }
    return $content;
}
