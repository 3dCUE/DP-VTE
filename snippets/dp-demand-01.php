<?php
/**
 * DP-DEMAND-01: Rejestr i Statystyki Popytu Miast w Adminie
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Tworzenie lub aktualizacja tabeli w bazie danych przy starcie
add_action('init', function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'dp_city_demand';
    
    // Sprawdzamy wersję tabeli w opcjach WordPressa, żeby nie obciążać bazy zapytaniem SHOW TABLES co każde wywołanie
    $db_version = '1.1';
    if ( get_option( 'dp_city_demand_db_ver' ) !== $db_version ) {
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            city_query varchar(120) NOT NULL,
            has_results tinyint(1) DEFAULT 0 NOT NULL,
            search_count int(11) DEFAULT 1 NOT NULL,
            last_searched datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY city_query (city_query)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        update_option( 'dp_city_demand_db_ver', $db_version );
    }
});

// 2. Funkcja zapisująca zapytanie z ograniczeniem do 120 znaków
function dp_log_city_demand($query, $found) {
    global $wpdb;
    $clean = mb_strtolower(trim($query), 'UTF-8');
    if (mb_strlen($clean, 'UTF-8') < 3) return;

    // Bezpieczne przycięcie do 120 znaków struktury bazy
    if (mb_strlen($clean, 'UTF-8') > 120) {
        $clean = mb_substr($clean, 0, 120, 'UTF-8');
    }

    $table_name = $wpdb->prefix . 'dp_city_demand';
    $found_flag = $found ? 1 : 0;

    $wpdb->query($wpdb->prepare(
        "INSERT INTO $table_name (city_query, has_results, search_count, last_searched)
         VALUES (%s, %d, 1, NOW())
         ON DUPLICATE KEY UPDATE search_count = search_count + 1, has_results = %d, last_searched = NOW()",
        $clean, $found_flag, $found_flag
    ));
}

// 3. Dodanie zakładki "Statystyki popytu" w kokpicie WordPressa
add_action('admin_menu', function() {
    add_menu_page(
        'Statystyki popytu DentPilot',
        'Statystyki popytu',
        'manage_options',
        'dp-city-demand',
        'dp_render_demand_page',
        'dashicons-chart-bar',
        26
    );
});

function dp_render_demand_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'dp_city_demand';
    $results = $wpdb->get_results("SELECT * FROM $table_name ORDER BY search_count DESC LIMIT 100");
    ?>
    <div class="wrap">
        <h1>Statystyki popytu pacjentów (Wyszukiwarka miast)</h1>
        <p>Tabela rejestruje miejscowości wpisywane przez użytkowników w wyszukiwarce gabinetów. Wykorzystaj te dane w rozmowach z klinikami oraz w prezentacji dla inwestorów.</p>
        <table class="wp-list-table widefat fixed striped" style="max-width:850px; margin-top:20px;">
            <thead>
                <tr>
                    <th>Wpisana miejscowość / fraza</th>
                    <th style="width:160px;">Liczba wyszukiwań</th>
                    <th style="width:180px;">Status bazy w momencie szukania</th>
                    <th style="width:180px;">Ostatnie zapytanie</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr><td colspan="4">Brak zarejestrowanych zapytań. Przetestuj wyszukiwarkę na stronie /gabinety/.</td></tr>
                <?php else: ?>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><strong><?php echo esc_html(mb_convert_case($row->city_query, MB_CASE_TITLE, 'UTF-8')); ?></strong></td>
                            <td><span style="background:#0b6efd; color:#fff; padding:3px 10px; border-radius:12px; font-weight:700;"><?php echo intval($row->search_count); ?></span></td>
                            <td><?php echo $row->has_results ? '<span style="color:#198754; font-weight:600;">✓ Gabinet dostępny</span>' : '<span style="color:#dc3545; font-weight:600;">✕ Brak gabinetu (Luka!)</span>'; ?></td>
                            <td><?php echo esc_html($row->last_searched); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
