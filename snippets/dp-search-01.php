<?php
/**
 * DP-SEARCH-01: Wyszukiwarka Modalna AJAX z Suwakami
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_shortcode('dentpilot_wyszukiwarka', function() {
    $ai_url = home_url('/analiza-ai/');
    $ajax_url = admin_url('admin-ajax.php');

    ob_start();
    ?>
    <style>
        .dp-search-trigger {
            display: inline-flex; align-items: center; justify-content: center;
            background-color: var(--theme-button-background-initial-color, #0b6efd) !important;
            color: var(--theme-button-text-initial-color, #ffffff) !important;
            font-family: inherit !important; font-size: 15px !important; font-weight: 600 !important;
            padding: 13px 26px !important; border-radius: 50px !important; text-decoration: none !important;
            border: none !important; cursor: pointer; transition: all 0.25s ease !important;
        }
        .dp-search-trigger:hover {
            background-color: var(--theme-button-background-hover-color, #0856ca) !important;
            transform: translateY(-2px);
        }
        .dp-modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(15, 42, 68, 0.65);
            backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 16px;
        }
        .dp-modal-box {
            background: #ffffff; width: 100%; max-width: 600px; border-radius: 20px;
            padding: 28px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2); position: relative; max-height: 85vh; overflow-y: auto; text-align: left;
        }
        .dp-modal-close {
            position: absolute; top: 18px; right: 20px; background: #f4f8fb; border: none;
            width: 34px; height: 34px; border-radius: 50%; font-size: 20px; color: #0f2a44; cursor: pointer;
        }
        .dp-search-input {
            width: 100%; padding: 14px 18px; font-size: 16px; border: 2px solid #cbd8e3;
            border-radius: 12px; margin: 10px 0 14px 0; outline: none; box-sizing: border-box;
        }
        .dp-search-input:focus { border-color: #0b6efd; }
        .dp-result-item {
            background: #f4f8fb; border: 1px solid #dce7f0; border-radius: 12px;
            padding: 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; gap: 12px;
        }
        .dp-result-btn {
            background: #0b6efd; color: #ffffff !important; padding: 8px 14px; border-radius: 8px;
            font-size: 13px; font-weight: 700; text-decoration: none; white-space: nowrap;
        }
    </style>

    <div class="elementor-button-wrapper">
        <a href="#" role="button" class="ct-button elementor-button dp-search-trigger" id="dpOpenSearch">
            Sprawdź swoje miasto w bazie
        </a>
    </div>

    <div class="dp-modal-overlay" id="dpSearchModal">
        <div class="dp-modal-box">
            <button type="button" class="dp-modal-close" id="dpCloseSearch">&times;</button>
            <h3 style="margin:0 0 6px 0; font-size:22px; color:#0f2a44;">Znajdź gabinet w swoim mieście</h3>
            <p style="margin:0; font-size:14px; color:#5a7184;">Wpisz nazwę miejscowości lub gabinetu:</p>
            
            <input type="text" id="dpCityInput" class="dp-search-input" placeholder="np. Warszawa, Kraków, Krosno...">

            <div id="dpSearchResults">
                <p style="font-size:14px; color:#8fa6bc; text-align:center;">Zacznij pisać, aby przeszukać bazę placówek...</p>
            </div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('dpSearchModal');
        const openBtn = document.getElementById('dpOpenSearch');
        const closeBtn = document.getElementById('dpCloseSearch');
        const input = document.getElementById('dpCityInput');
        const resultsBox = document.getElementById('dpSearchResults');
        let timeout = null;

        if(openBtn) {
            openBtn.addEventListener('click', function(e) {
                e.preventDefault();
                modal.style.display = 'flex';
                setTimeout(() => input.focus(), 100);
            });
        }
        if(closeBtn) {
            closeBtn.addEventListener('click', () => modal.style.display = 'none');
        }
        if(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) modal.style.display = 'none';
            });
        }

        if(input) {
            input.addEventListener('input', function() {
                clearTimeout(timeout);
                const query = this.value.trim();

                if (query.length < 2) {
                    resultsBox.innerHTML = '<p style="font-size:14px; color:#8fa6bc; text-align:center;">Wpisz co najmniej 2 litery...</p>';
                    return;
                }

                resultsBox.innerHTML = '<p style="font-size:14px; color:#0b6efd; text-align:center;">Szukam gabinetów...</p>';

                timeout = setTimeout(function() {
                    const formData = new FormData();
                    formData.append('action', 'dp_search_clinics');
                    formData.append('q', query);

                    fetch('<?php echo esc_url($ajax_url); ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => {
                        if (res.status === 429) {
                            throw new Error('Zbyt wiele zapytań w krótkim czasie. Odczekaj chwilę.');
                        }
                        return res.text();
                    })
                    .then(html => {
                        resultsBox.innerHTML = html;
                    })
                    .catch(err => {
                        resultsBox.innerHTML = '<p style="font-size:14px; color:#dc3545; text-align:center;">' + err.message + '</p>';
                    });
                }, 300);
            });
        }
    });
    </script>
    <?php
    return ob_get_clean();
});

// 2. Obsługa zapytania AJAX po stronie serwera
add_action('wp_ajax_dp_search_clinics', 'dp_handle_ajax_search');
add_action('wp_ajax_nopriv_dp_search_clinics', 'dp_handle_ajax_search');

function dp_handle_ajax_search() {
    $q = isset($_POST['q']) ? sanitize_text_field($_POST['q']) : '';
    $ai_url = home_url('/analiza-ai/');

    $terms = get_terms([
        'taxonomy'   => 'miasto',
        'name__like' => $q,
        'hide_empty' => false,
    ]);
    $term_ids = !is_wp_error($terms) ? wp_list_pluck($terms, 'term_id') : [];

    $ids_by_title = get_posts([
        'post_type'      => 'placowka',
        'post_status'    => 'publish',
        's'              => $q,
        'posts_per_page' => 15,
        'fields'         => 'ids',
    ]);

    $ids_by_city = [];
    if (!empty($term_ids)) {
        $ids_by_city = get_posts([
            'post_type'      => 'placowka',
            'post_status'    => 'publish',
            'posts_per_page' => 15,
            'fields'         => 'ids',
            'tax_query'      => [
                [
                    'taxonomy' => 'miasto',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                ],
            ],
        ]);
    }

    $all_ids = array_unique(array_merge($ids_by_title, $ids_by_city));

    if (function_exists('dp_log_city_demand')) {
        dp_log_city_demand($q, !empty($all_ids));
    }

    if (empty($all_ids)) {
        echo '<div style="background:#f4f8fb; border:1px solid #dce7f0; border-radius:12px; padding:18px; text-align:center;">
            <p style="font-size:15px; font-weight:700; color:#0f2a44; margin:0 0 6px 0;">Brak zweryfikowanego gabinetu dla: „' . esc_html($q) . '”</p>
            <p style="font-size:13px; color:#5a7184; margin:0 0 14px 0;">Nie martw się – uruchom Analizę AI i zostaw zgłoszenie, a przekażemy je bezpośrednio do dyżurujących placówek w Twojej okolicy.</p>
            <a href="' . esc_url($ai_url) . '" class="dp-result-btn" style="display:inline-block; padding:10px 20px;">Rozpocznij Analizę AI →</a>
        </div>';
        wp_die();
    }

    foreach ($all_ids as $post_id) {
        $cities = wp_get_post_terms($post_id, 'miasto', ['fields' => 'names']);
        $city_label = !empty($cities) ? implode(', ', $cities) : 'Polska';
        echo '<div class="dp-result-item">
            <div>
                <span style="font-size:11px; font-weight:700; color:#0b6efd; text-transform:uppercase;">' . esc_html($city_label) . '</span>
                <div style="font-size:16px; font-weight:700; color:#0f2a44;">' . esc_html(get_the_title($post_id)) . '</div>
            </div>
            <a href="' . esc_url($ai_url) . '" class="dp-result-btn">Umów wizytę →</a>
        </div>';
    }

    wp_die();
}
