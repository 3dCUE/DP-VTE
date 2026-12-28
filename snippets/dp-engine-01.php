<?php
/**
 * DP-ENGINE-01: Silnik wstępnej kwalifikacji stomatologicznej DentPilot.pl (E1, v0.1)
 *
 * Zakres E1 (wg docs/engine-spec.md, trial R&D — BEZ LLM):
 *  1) aparat + QC jakości zdjęcia lokalnie w przeglądarce (Edge — zdjęcia nie opuszczają urządzenia),
 *  2) wywiad, 3) red flagi + reguły (specjalista/usługa/pilność/widełki/czas+materiały),
 *  4) 3 dopasowane gabinety z bazy `placowka`, 5) zgody (kontakt + zdjęcia/dossier),
 *  6) prywatne dossier (zdjęcia + JSON) w CPT `dp_lead` (poza /uploads/, noindex, retencja 30 dni).
 *
 * Shortcode: [dentpilot_analiza_ai]
 * Status docelowy: ACTIVE (do wgrania w WPCode)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'DP_ENGINE01_VERSION' ) ) {
	define( 'DP_ENGINE01_VERSION', '0.1' );
}

/* -------------------------------------------------------------------------
 * 1. Prywatny CPT dp_lead + retencja dossier
 * ---------------------------------------------------------------------- */

add_action( 'init', 'dp_engine01_register_cpt' );
function dp_engine01_register_cpt() {
	register_post_type(
		'dp_lead',
		array(
			'labels'              => array(
				'name'          => 'Dossier silnika',
				'singular_name' => 'Dossier',
				'menu_name'     => 'Dossier silnika',
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
			'menu_icon'           => 'dashicons-clipboard',
		)
	);
}

add_action( 'init', 'dp_engine01_schedule_retention' );
function dp_engine01_schedule_retention() {
	if ( ! wp_next_scheduled( 'dp_engine01_retention_cron' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dp_engine01_retention_cron' );
	}
}

add_action( 'dp_engine01_retention_cron', 'dp_engine01_retention_cleanup' );
function dp_engine01_retention_cleanup() {
	$ids = get_posts(
		array(
			'post_type'      => 'dp_lead',
			'post_status'    => 'private',
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'     => 'dp_retention_until',
					'value'   => current_time( 'mysql' ),
					'compare' => '<',
					'type'    => 'DATETIME',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		dp_engine01_delete_lead( (int) $id );
	}
}

function dp_engine01_retention_days() {
	return max( 1, (int) apply_filters( 'dp_engine01_retention_days', 30 ) );
}

function dp_engine01_private_dir( $sub = '' ) {
	$base = WP_CONTENT_DIR . '/dp-private-dossier';
	$sub  = preg_replace( '/[^a-z0-9\-_]/i', '', (string) $sub );
	return array(
		'base' => $base,
		'dir'  => $sub !== '' ? $base . '/' . $sub : $base,
	);
}

function dp_engine01_protect_dir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$ht = $dir . '/.htaccess';
	if ( ! file_exists( $ht ) ) {
		@file_put_contents(
			$ht,
			"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n"
		);
	}
	$idx = $dir . '/index.php';
	if ( ! file_exists( $idx ) ) {
		@file_put_contents( $idx, "<?php\n// Silence is golden.\n" );
	}
}

function dp_engine01_rm_dir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	foreach ( (array) glob( $dir . '/*' ) as $f ) {
		if ( is_file( $f ) ) {
			@unlink( $f );
		}
	}
	foreach ( array( $dir . '/.htaccess', $dir . '/index.php' ) as $f ) {
		if ( is_file( $f ) ) {
			@unlink( $f );
		}
	}
	@rmdir( $dir );
}

function dp_engine01_delete_lead( $lead_id ) {
	$sub = (string) get_post_meta( $lead_id, 'dp_dossier_dir', true );
	if ( $sub !== '' ) {
		$paths = dp_engine01_private_dir( $sub );
		dp_engine01_rm_dir( $paths['dir'] );
	}
	wp_delete_post( $lead_id, true );
}

/* Kolumny w panelu admina (podgląd operacyjny dossier) */
add_filter( 'manage_dp_lead_posts_columns', 'dp_engine01_admin_cols' );
function dp_engine01_admin_cols( $cols ) {
	return array(
		'cb'           => isset( $cols['cb'] ) ? $cols['cb'] : '',
		'title'        => 'Dossier',
		'dp_city'      => 'Miasto',
		'dp_service'   => 'Wstępna kwalifikacja',
		'dp_urgency'   => 'Pilność',
		'dp_retention' => 'Retencja do',
	);
}

add_action( 'manage_dp_lead_posts_custom_column', 'dp_engine01_admin_col', 10, 2 );
function dp_engine01_admin_col( $col, $post_id ) {
	if ( $col === 'dp_city' ) {
		echo esc_html( (string) get_post_meta( $post_id, 'dp_city', true ) );
	} elseif ( $col === 'dp_service' ) {
		echo esc_html( (string) get_post_meta( $post_id, 'dp_service', true ) );
	} elseif ( $col === 'dp_urgency' ) {
		echo esc_html( (string) get_post_meta( $post_id, 'dp_urgency', true ) );
	} elseif ( $col === 'dp_retention' ) {
		echo esc_html( (string) get_post_meta( $post_id, 'dp_retention_until', true ) );
	}
}

/* -------------------------------------------------------------------------
 * 2. Konfiguracja silnika: usługi, objawy, red flagi, ceny, katalog procedur v0
 *    (katalog procedur i ceny = szacunki robocze demo, do weryfikacji klinicznej;
 *     źródła: docs/engine-spec.md §5–§6, docs/pricing-policy.md, data/triage-rules.json)
 * ---------------------------------------------------------------------- */

function dp_engine01_services() {
	return array(
		'zachowawcza'             => array(
			'label'       => 'Stomatologia zachowawcza',
			'specjalista' => 'stomatolog',
			'keys'        => array( 'zachowawcza', 'zachowawczy', 'stomatologia_ogolna' ),
		),
		'endodoncja'              => array(
			'label'       => 'Endodoncja (leczenie kanałowe)',
			'specjalista' => 'endodonta',
			'keys'        => array( 'endodoncja', 'endodoncja_mikroskopowa' ),
		),
		'chirurgia'               => array(
			'label'       => 'Chirurgia stomatologiczna',
			'specjalista' => 'chirurg stomatologiczny',
			'keys'        => array( 'chirurgia' ),
		),
		'periodontologia'         => array(
			'label'       => 'Periodontologia',
			'specjalista' => 'periodontolog',
			'keys'        => array( 'periodontologia' ),
		),
		'higienizacja'            => array(
			'label'       => 'Higienizacja i profilaktyka',
			'specjalista' => 'higienistka stomatologiczna',
			'keys'        => array( 'higienizacja' ),
		),
		'implantologia'           => array(
			'label'       => 'Implantologia',
			'specjalista' => 'implantolog',
			'keys'        => array( 'implantologia' ),
		),
		'protetyka'               => array(
			'label'       => 'Protetyka',
			'specjalista' => 'protetyk',
			'keys'        => array( 'protetyka' ),
		),
		'ortodoncja'              => array(
			'label'       => 'Ortodoncja',
			'specjalista' => 'ortodonta',
			'keys'        => array( 'ortodoncja', 'ortodoncja_nakladkowa' ),
		),
		'estetyczna'              => array(
			'label'       => 'Stomatologia estetyczna',
			'specjalista' => 'stomatolog estetyczny',
			'keys'        => array( 'estetyczna', 'estetyka_licowki', 'wybielanie' ),
		),
		'stomatologia_dzieciecka' => array(
			'label'       => 'Stomatologia dziecięca',
			'specjalista' => 'stomatolog dziecięcy',
			'keys'        => array( 'stomatologia_dziecieca' ),
		),
		'diagnostyka_rtg_cbct'    => array(
			'label'       => 'Diagnostyka RTG / CBCT',
			'specjalista' => 'stomatolog / pracownia RTG',
			'keys'        => array( 'diagnostyka_rtg_cbct' ),
		),
	);
}

function dp_engine01_alias_map() {
	$map = array();
	foreach ( dp_engine01_services() as $canon => $info ) {
		foreach ( $info['keys'] as $k ) {
			$map[ $k ] = $canon;
		}
	}
	return $map;
}

function dp_engine01_symptoms() {
	return array(
		'bol_zeba'        => 'Ból zęba / nadwrażliwość / próchnica / plomba',
		'kanalowe_ropien' => 'Podejrzenie zapalenia miazgi lub ropnia (leczenie kanałowe)',
		'zab_madrosc'     => 'Ząb mądrości / ekstrakcja zęba',
		'dziasla'         => 'Dziąsła: krwawienie, obrzęk, ból',
		'kamien'          => 'Kamień nazębny / higienizacja',
		'brak_zeba'       => 'Brak zęba / implant',
		'proteza'         => 'Proteza, korona, most',
		'zgryz'           => 'Krzywy zgryz / aparat',
		'estetyka'        => 'Wybielanie, licówki, bonding',
		'rtg'             => 'RTG / CBCT / diagnostyka',
		'inny'            => 'Inny problem / nie wiem',
	);
}

function dp_engine01_durations() {
	return array(
		'dzis'            => 'Od dziś / kilka godzin',
		'1-3dni'          => '1–3 dni',
		'4-7dni'          => '4–7 dni',
		'1-4tyg'          => '1–4 tygodnie',
		'powzej_miesiaca' => 'Ponad miesiąc',
	);
}

function dp_engine01_emergency_text() {
	return 'Objaw może wymagać pilnej pomocy stomatologicznej. Nie zwlekaj — zadzwoń pod 112/999 lub zgłoś się na SOR / stomatologiczną pomoc doraźną (NFZ).';
}

function dp_engine01_disclaimer() {
	return 'Wstępna kwalifikacja do konsultacji stomatologicznej — nie diagnoza, nie porada medyczna. Lekarz samodzielnie ocenia zdjęcia i stan pacjenta.';
}

/* Ceny orientacyjne [min, max] PLN: [warszawa, major_metro, standard] */
function dp_engine01_prices() {
	return array(
		'konsultacja'             => array( array( 200, 350 ), array( 150, 280 ), array( 120, 220 ) ),
		'zachowawcza'             => array( array( 300, 600 ), array( 250, 500 ), array( 200, 400 ) ),
		'endodoncja'              => array( array( 1200, 2800 ), array( 900, 2200 ), array( 700, 1800 ) ),
		'chirurgia'               => array( array( 550, 1200 ), array( 450, 950 ), array( 350, 800 ) ),
		'periodontologia'         => array( array( 500, 1200 ), array( 400, 1000 ), array( 300, 800 ) ),
		'higienizacja'            => array( array( 300, 550 ), array( 250, 450 ), array( 200, 350 ) ),
		'implantologia'           => array( array( 4500, 8000 ), array( 3500, 6500 ), array( 3000, 5500 ) ),
		'protetyka'               => array( array( 1800, 3500 ), array( 1500, 2900 ), array( 1200, 2400 ) ),
		'ortodoncja'              => array( array( 2500, 6000 ), array( 2200, 5000 ), array( 1800, 4000 ) ),
		'estetyczna'              => array( array( 650, 1100 ), array( 550, 950 ), array( 450, 800 ) ),
		'stomatologia_dzieciecka' => array( array( 250, 500 ), array( 200, 400 ), array( 150, 300 ) ),
		'diagnostyka_rtg_cbct'    => array( array( 150, 400 ), array( 120, 350 ), array( 100, 300 ) ),
	);
}

function dp_engine01_price( $service, $tier ) {
	$table = dp_engine01_prices();
	if ( ! isset( $table[ $service ] ) ) {
		return null;
	}
	$idx = array( 'warszawa' => 0, 'major_metro' => 1, 'standard' => 2 );
	$i   = isset( $idx[ $tier ] ) ? $idx[ $tier ] : 2;
	return array(
		'min' => (int) $table[ $service ][ $i ][0],
		'max' => (int) $table[ $service ][ $i ][1],
	);
}

function dp_engine01_procedures() {
	return array(
		'zachowawcza'             => array( 'time' => '30–60 min', 'materials' => 'znieczulenie, koferdam, kompozyt, wiertła, lampa' ),
		'endodoncja'              => array( 'time' => '60–120 min', 'materials' => 'znieczulenie, narzędzia endo, iryganty, opatrunek, RTG' ),
		'chirurgia'               => array( 'time' => '30–90 min', 'materials' => 'znieczulenie, narzędzia chirurgiczne, szwy, opatrunek' ),
		'periodontologia'         => array( 'time' => '30–60 min', 'materials' => 'ultradźwięki, kirety, leki miejscowe' ),
		'higienizacja'            => array( 'time' => '45–60 min', 'materials' => 'skaler, piaskarka, pasta, fluoryzacja' ),
		'implantologia'           => array( 'time' => '60–120 min', 'materials' => 'implant, zestaw chirurgiczny, znieczulenie, szwy, CBCT' ),
		'protetyka'               => array( 'time' => '60–90 min (2–4 wizyty)', 'materials' => 'skan/wyciski, materiały protetyczne, cement' ),
		'ortodoncja'              => array( 'time' => '30–60 min (konsultacja)', 'materials' => 'skan 3D, zdjęcia, plan leczenia' ),
		'estetyczna'              => array( 'time' => '30–90 min', 'materials' => 'kompozyt, lampa, wybielacz, licówki' ),
		'stomatologia_dzieciecka' => array( 'time' => '20–45 min', 'materials' => 'znieczulenie, lakowanie, opatrunki' ),
		'diagnostyka_rtg_cbct'    => array( 'time' => '10–20 min', 'materials' => 'RTG/CBCT' ),
	);
}

function dp_engine01_city_tier( $city_slug ) {
	$c   = sanitize_title( (string) $city_slug );
	$map = array(
		'warszawa' => 'warszawa',
		'krakow'   => 'major_metro',
		'wroclaw'  => 'major_metro',
		'poznan'   => 'major_metro',
		'gdansk'   => 'major_metro',
		'katowice' => 'major_metro',
		'lodz'     => 'major_metro',
		'szczecin' => 'major_metro',
	);
	return isset( $map[ $c ] ) ? $map[ $c ] : 'standard';
}

function dp_engine01_symptom_map() {
	return array(
		'bol_zeba'        => array( 'zachowawcza', 'endodoncja' ),
		'kanalowe_ropien' => array( 'endodoncja', 'zachowawcza', 'chirurgia' ),
		'zab_madrosc'     => array( 'chirurgia', 'zachowawcza' ),
		'dziasla'         => array( 'periodontologia', 'higienizacja', 'zachowawcza' ),
		'kamien'          => array( 'higienizacja', 'periodontologia', 'zachowawcza' ),
		'brak_zeba'       => array( 'implantologia', 'chirurgia', 'protetyka' ),
		'proteza'         => array( 'protetyka', 'chirurgia', 'zachowawcza' ),
		'zgryz'           => array( 'ortodoncja', 'protetyka', 'zachowawcza' ),
		'estetyka'        => array( 'estetyczna', 'zachowawcza' ),
		'rtg'             => array( 'diagnostyka_rtg_cbct', 'zachowawcza' ),
		'inny'            => array( 'zachowawcza', 'chirurgia' ),
	);
}

/* -------------------------------------------------------------------------
 * 3. Rdzeń regułowy: odczyt wywiadu, red flagi (nadrzędne), mapowanie objaw → usługa
 * ---------------------------------------------------------------------- */

function dp_engine01_post_val( $key, $max = 200 ) {
	if ( ! isset( $_POST[ $key ] ) || is_array( $_POST[ $key ] ) ) {
		return '';
	}
	return mb_substr( trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ), 0, (int) $max );
}

function dp_engine01_post_enum( $key, $allowed, $default ) {
	$v = ( isset( $_POST[ $key ] ) && ! is_array( $_POST[ $key ] ) ) ? sanitize_key( wp_unslash( $_POST[ $key ] ) ) : '';
	return in_array( $v, (array) $allowed, true ) ? $v : $default;
}

function dp_engine01_post_bool( $key ) {
	return ! empty( $_POST[ $key ] ) && $_POST[ $key ] !== '0';
}

function dp_engine01_read_interview() {
	$desc = ( isset( $_POST['description'] ) && ! is_array( $_POST['description'] ) ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
	return array(
		'symptom'        => dp_engine01_post_enum( 'symptom', array_keys( dp_engine01_symptoms() ), 'inny' ),
		'duration'       => dp_engine01_post_enum( 'duration', array_keys( dp_engine01_durations() ), 'dzis' ),
		'pain'           => min( 10, max( 0, (int) dp_engine01_post_val( 'pain', 2 ) ) ),
		'night_pain'     => dp_engine01_post_bool( 'night_pain' ),
		'swelling'       => dp_engine01_post_enum( 'swelling', array( 'brak', 'miejscowy', 'twarzy_szyi' ), 'brak' ),
		'fever'          => dp_engine01_post_enum( 'fever', array( 'brak', 'podgoraczkowa', 'goraczka' ), 'brak' ),
		'trauma'         => dp_engine01_post_enum( 'trauma', array( 'brak', 'uraz_zeba', 'zab_wybity', 'uraz_szczeki' ), 'brak' ),
		'bleeding'       => dp_engine01_post_enum( 'bleeding', array( 'brak', 'lekkie', 'nie_do_zatamowania' ), 'brak' ),
		'trismus'        => dp_engine01_post_bool( 'trismus' ),
		'breathing'      => dp_engine01_post_bool( 'breathing' ),
		'rapid_swelling' => dp_engine01_post_bool( 'rapid_swelling' ),
		'age_group'      => dp_engine01_post_enum( 'age_group', array( 'dorosly', 'dziecko' ), 'dorosly' ),
		'nfz'            => dp_engine01_post_bool( 'nfz' ),
		'city'           => sanitize_title( dp_engine01_post_val( 'city', 80 ) ),
		'description'    => mb_substr( trim( $desc ), 0, 500 ),
	);
}

/* Red flagi (docs/engine-spec.md §4) — nadrzędne wobec reguł i (w przyszłości) LLM */
function dp_engine01_red_flags( $in ) {
	$out = array();
	if ( $in['swelling'] === 'twarzy_szyi' && $in['fever'] === 'goraczka' ) {
		$out['RF-01'] = 'Obrzęk twarzy lub szyi z gorączką.';
	}
	if ( ! empty( $in['trismus'] ) || ! empty( $in['breathing'] ) ) {
		$out['RF-02'] = 'Szczękościsk lub trudność w połykaniu/oddychaniu.';
	}
	if ( ! empty( $in['rapid_swelling'] ) ) {
		$out['RF-03'] = 'Szybko narastający obrzęk.';
	}
	if ( $in['trauma'] !== 'brak' ) {
		$out['RF-04'] = 'Uraz zęba/zębów (w tym ząb wybity) lub uraz szczęki/twarzy.';
	}
	if ( $in['bleeding'] === 'nie_do_zatamowania' ) {
		$out['RF-05'] = 'Krwawienie, którego nie udaje się zatamować.';
	}
	if ( (int) $in['pain'] >= 8 && ( $in['swelling'] !== 'brak' || $in['fever'] !== 'brak' ) ) {
		$out['RF-06'] = 'Silny ból (≥8/10) z obrzękiem lub gorączką.';
	}
	return $out;
}

function dp_engine01_notes( $primary, $in ) {
	$notes = array();
	if ( $primary === 'implantologia' ) {
		$notes[] = 'W dossier dopisz informację o dostępnym CBCT/tomografie (ocena w gabinecie).';
	}
	if ( in_array( $primary, array( 'endodoncja', 'chirurgia' ), true ) ) {
		$notes[] = 'Może być potrzebne RTG zębowe lub pantomogram — decyzja lekarza.';
	}
	if ( isset( $in['age_group'] ) && $in['age_group'] === 'dziecko' ) {
		$notes[] = 'Pacjent niepełnoletni — wizyta z opiekunem.';
	}
	if ( ! empty( $in['nfz'] ) ) {
		$notes[] = 'Preferencja: gabinet z umową NFZ (dostępność świadczeń potwierdź telefonicznie).';
	}
	return $notes;
}

function dp_engine01_evaluate( $in ) {
	$tier       = dp_engine01_city_tier( isset( $in['city'] ) ? $in['city'] : '' );
	$disclaimer = dp_engine01_disclaimer();
	$flags      = dp_engine01_red_flags( $in );

	if ( ! empty( $flags ) ) {
		return array(
			'red_flag'        => true,
			'red_flags'       => $flags,
			'urgency'         => 'emergency',
			'primary_service' => '',
			'service_keys'    => array(),
			'service_label'   => '',
			'specialist'      => '',
			'price'           => null,
			'procedure'       => null,
			'summary'         => '',
			'notes'           => array(),
			'emergency_text'  => dp_engine01_emergency_text(),
			'disclaimer'      => $disclaimer,
		);
	}

	$map     = dp_engine01_symptom_map();
	$symptom = ( isset( $in['symptom'] ) && isset( $map[ $in['symptom'] ] ) ) ? $in['symptom'] : 'inny';
	$keys    = $map[ $symptom ];

	if ( $symptom === 'bol_zeba' && ( ! empty( $in['night_pain'] ) || (int) $in['pain'] >= 7 || in_array( $in['duration'], array( '1-4tyg', 'powzej_miesiaca' ), true ) ) ) {
		$keys = array( 'endodoncja', 'zachowawcza' );
	}
	if ( isset( $in['age_group'] ) && $in['age_group'] === 'dziecko' ) {
		$keys = array_values( array_unique( array_merge( array( 'stomatologia_dzieciecka' ), $keys ) ) );
	}

	$primary  = $keys[0];
	$services = dp_engine01_services();
	$label    = isset( $services[ $primary ] ) ? $services[ $primary ]['label'] : $primary;
	$spec     = isset( $services[ $primary ] ) ? $services[ $primary ]['specjalista'] : 'stomatolog';
	$urgency  = ( (int) $in['pain'] >= 7 || $in['swelling'] !== 'brak' || $in['fever'] !== 'brak' || $in['bleeding'] === 'lekkie' ) ? 'pilna' : 'planowa';
	$price    = dp_engine01_price( $primary, $tier );
	$proc_all = dp_engine01_procedures();
	$symptoms = dp_engine01_symptoms();

	return array(
		'red_flag'        => false,
		'red_flags'       => array(),
		'urgency'         => $urgency,
		'primary_service' => $primary,
		'service_keys'    => $keys,
		'service_label'   => $label,
		'specialist'      => $spec,
		'price'           => $price ? array( 'min' => $price['min'], 'max' => $price['max'], 'tier' => $tier ) : null,
		'procedure'       => isset( $proc_all[ $primary ] ) ? $proc_all[ $primary ] : null,
		'summary'         => 'Wstępna kwalifikacja na podstawie wywiadu: obszar „' . $symptoms[ $symptom ] . '”. Rekomendowany specjalista: ' . $spec . '. To nie diagnoza — decyzję podejmuje lekarz po badaniu.',
		'notes'           => dp_engine01_notes( $primary, $in ),
		'emergency_text'  => '',
		'disclaimer'      => $disclaimer,
	);
}

/* -------------------------------------------------------------------------
 * 4. Routing gabinetów (baza `placowka` + taksonomia `miasto`)
 * ---------------------------------------------------------------------- */

function dp_engine01_extract( $content, $labels ) {
	$text = str_replace( array( '<br>', '<br/>', '<br />', '</p>', '</div>' ), "\n", (string) $content );
	$text = wp_strip_all_tags( $text );
	foreach ( (array) $labels as $label ) {
		if ( preg_match( '/^\s*' . preg_quote( $label, '/' ) . '\s*:\s*(.+)$/imu', $text, $m ) ) {
			return trim( $m[1] );
		}
	}
	return '';
}

function dp_engine01_canonical_services( $raw ) {
	$aliases = dp_engine01_alias_map();
	$out     = array();
	if ( is_string( $raw ) && $raw !== '' ) {
		if ( is_serialized( $raw ) ) {
			$maybe = @unserialize( $raw );
			$raw   = is_array( $maybe ) ? $maybe : explode( ',', $raw );
		} else {
			$raw = explode( ',', $raw );
		}
	}
	if ( is_array( $raw ) ) {
		foreach ( $raw as $tok ) {
			$k = sanitize_key( (string) $tok );
			if ( $k !== '' && isset( $aliases[ $k ] ) && ! in_array( $aliases[ $k ], $out, true ) ) {
				$out[] = $aliases[ $k ];
			}
		}
	}
	return $out;
}

function dp_engine01_haversine( $lat1, $lon1, $lat2, $lon2 ) {
	$r    = 6371;
	$dLat = deg2rad( $lat2 - $lat1 );
	$dLon = deg2rad( $lon2 - $lon1 );
	$a    = pow( sin( $dLat / 2 ), 2 ) + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * pow( sin( $dLon / 2 ), 2 );
	return 2 * $r * asin( min( 1, sqrt( $a ) ) );
}

function dp_engine01_placowka_info( $id, $lat = null, $lon = null ) {
	$post = get_post( $id );
	if ( ! $post ) {
		return null;
	}
	$content  = $post->post_content;
	$addr     = dp_engine01_extract( $content, array( 'Adres' ) );
	if ( $addr === '' ) {
		$addr = (string) get_post_meta( $id, 'adres', true );
	}
	$nfz_raw  = dp_engine01_extract( $content, array( 'NFZ' ) );
	$spec_raw = dp_engine01_extract( $content, array( 'Specjalizacje' ) );
	if ( (string) get_post_meta( $id, 'owner_email', true ) !== '' ) {
		$meta_specs = get_post_meta( $id, 'specjalizacje', true );
		if ( ! empty( $meta_specs ) ) {
			$spec_raw = $meta_specs;
		}
	}
	$services = dp_engine01_canonical_services( $spec_raw );
	if ( empty( $services ) ) {
		$services = array( 'zachowawcza' );
	}
	$glat = (float) get_post_meta( $id, 'szerokosc_geo', true );
	$glon = (float) get_post_meta( $id, 'dlugosc_geo', true );
	$dist = null;
	if ( $lat !== null && $lon !== null && $glat && $glon ) {
		$dist = round( dp_engine01_haversine( (float) $lat, (float) $lon, $glat, $glon ), 1 );
	}
	return array(
		'id'       => (int) $id,
		'title'    => get_the_title( $post ),
		'url'      => get_permalink( $post ),
		'address'  => $addr,
		'nfz'      => ( trim( $nfz_raw ) === '1' || stripos( $nfz_raw, 'tak' ) !== false ),
		'services' => $services,
		'distance' => $dist,
	);
}

function dp_engine01_find_cabinets( $city, $service_keys, $want_nfz = false, $lat = null, $lon = null, $limit = 3 ) {
	$out       = array( 'cabinets' => array(), 'city_label' => '', 'notice' => '', 'fallback' => false );
	$city_slug = sanitize_title( (string) $city );
	if ( $city_slug === '' ) {
		$out['notice'] = 'Wybierz miasto, aby dopasować gabinety.';
		return $out;
	}
	$term = get_term_by( 'slug', $city_slug, 'miasto' );
	if ( ! $term || is_wp_error( $term ) ) {
		$term = get_term_by( 'name', ucfirst( str_replace( '-', ' ', $city_slug ) ), 'miasto' );
	}
	if ( ! $term || is_wp_error( $term ) ) {
		$out['notice'] = 'Brak placówek w bazie dla tego miasta — wybierz inne miasto lub zostaw zgłoszenie.';
		return $out;
	}
	$out['city_label'] = $term->name;
	$ids               = get_posts(
		array(
			'post_type'      => 'placowka',
			'post_status'    => 'publish',
			'posts_per_page' => 60,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'tax_query'      => array(
				array(
					'taxonomy' => 'miasto',
					'field'    => 'term_id',
					'terms'    => (int) $term->term_id,
				),
			),
		)
	);
	if ( empty( $ids ) ) {
		$out['notice'] = 'Brak placówek w bazie dla tego miasta — wybierz inne miasto lub zostaw zgłoszenie.';
		return $out;
	}
	$want_nfz = (bool) $want_nfz;
	$scored   = array();
	foreach ( $ids as $id ) {
		$info = dp_engine01_placowka_info( $id, $lat, $lon );
		if ( ! $info ) {
			continue;
		}
		$score   = 0;
		$matched = false;
		foreach ( (array) $service_keys as $i => $want ) {
			if ( in_array( $want, $info['services'], true ) ) {
				$score  += ( $i === 0 ) ? 6 : max( 1, 4 - (int) $i );
				$matched = true;
				break;
			}
		}
		if ( $want_nfz && $info['nfz'] ) {
			$score += 4;
		}
		if ( $info['distance'] !== null ) {
			if ( $info['distance'] <= 5 ) {
				$score += 2;
			} elseif ( $info['distance'] <= 10 ) {
				$score += 1;
			}
		}
		$scored[] = array( 'score' => $score, 'matched' => $matched, 'info' => $info );
	}
	usort(
		$scored,
		function ( $a, $b ) {
			if ( $a['score'] === $b['score'] ) {
				return strcmp( $a['info']['title'], $b['info']['title'] );
			}
			return $b['score'] <=> $a['score'];
		}
	);
	$picked = array();
	foreach ( $scored as $row ) {
		if ( $row['matched'] && count( $picked ) < $limit ) {
			$picked[] = $row['info'];
		}
	}
	if ( count( $picked ) < $limit ) {
		$out['fallback'] = true;
		foreach ( $scored as $row ) {
			if ( count( $picked ) >= $limit ) {
				break;
			}
			$exists = false;
			foreach ( $picked as $p ) {
				if ( $p['id'] === $row['info']['id'] ) {
					$exists = true;
					break;
				}
			}
			if ( ! $exists ) {
				$picked[] = $row['info'];
			}
		}
	}
	$out['cabinets'] = $picked;
	if ( $out['fallback'] ) {
		$out['notice'] = 'Nie wszystkie gabinety mają zadeklarowaną usługę — potwierdź zakres usług telefonicznie.';
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * 5. Warstwa AJAX: triage (bez zapisu) i submit (dossier po zgodach)
 * ---------------------------------------------------------------------- */

function dp_engine01_client_ip() {
	if ( function_exists( 'dp_get_client_ip' ) ) {
		return dp_get_client_ip();
	}
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

function dp_engine01_verify_nonce() {
	$nonce = ( isset( $_POST['nonce'] ) && ! is_array( $_POST['nonce'] ) ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'dp_engine01_triage' ) ) {
		wp_send_json_error( array( 'message' => 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.' ), 403 );
	}
}

function dp_engine01_rate_limit( $bucket, $limit, $window ) {
	$key   = 'dp_eng01_rl_' . sanitize_key( $bucket ) . '_' . md5( dp_engine01_client_ip() );
	$count = (int) get_transient( $key );
	if ( $count >= (int) $limit ) {
		if ( ! headers_sent() ) {
			header( 'Retry-After: 60' );
		}
		wp_send_json_error( array( 'message' => 'Zbyt wiele żądań. Odczekaj chwilę i spróbuj ponownie.' ), 429 );
	}
	set_transient( $key, $count + 1, (int) $window );
}

add_action( 'wp_ajax_dp_engine01_triage', 'dp_engine01_ajax_triage' );
add_action( 'wp_ajax_nopriv_dp_engine01_triage', 'dp_engine01_ajax_triage' );
function dp_engine01_ajax_triage() {
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'triage', 40, MINUTE_IN_SECONDS );

	$in     = dp_engine01_read_interview();
	$result = dp_engine01_evaluate( $in );
	$lat    = ( isset( $_POST['lat'] ) && is_numeric( $_POST['lat'] ) ) ? (float) $_POST['lat'] : null;
	$lon    = ( isset( $_POST['lon'] ) && is_numeric( $_POST['lon'] ) ) ? (float) $_POST['lon'] : null;

	$cab = array( 'cabinets' => array(), 'city_label' => '', 'notice' => '', 'fallback' => false );
	if ( empty( $result['red_flag'] ) ) {
		$cab = dp_engine01_find_cabinets( $in['city'], $result['service_keys'], ! empty( $in['nfz'] ), $lat, $lon, 3 );
	}

	wp_send_json_success(
		array(
			'triage'     => $result,
			'city_label' => $cab['city_label'],
			'notice'     => $cab['notice'],
			'cabinets'   => $cab['cabinets'],
		)
	);
}

/* Zapis zdjęcia do prywatnego katalogu: walidacja MIME/rozmiaru + ponowne kodowanie (bez EXIF) */
function dp_engine01_store_photo( $file, $slot, $dir ) {
	$slot = preg_replace( '/[^a-z]/', '', (string) $slot );
	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'dp_upload', 'Nieprawidłowy plik zdjęcia.' );
	}
	if ( (int) $file['size'] > 5 * MB_IN_BYTES ) {
		return new WP_Error( 'dp_upload', 'Zdjęcie jest za duże (maks. 5 MB).' );
	}
	$info = @getimagesize( $file['tmp_name'] );
	if ( ! $info || ! in_array( (int) $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) ) {
		return new WP_Error( 'dp_upload', 'Dozwolone są tylko zdjęcia JPG/PNG/WebP.' );
	}
	if ( (int) $info[0] < 200 || (int) $info[1] < 200 ) {
		return new WP_Error( 'dp_upload', 'Zdjęcie ma zbyt niską rozdzielczość.' );
	}
	$editor = wp_get_image_editor( $file['tmp_name'] );
	if ( is_wp_error( $editor ) ) {
		return new WP_Error( 'dp_upload', 'Nie udało się przetworzyć zdjęcia po stronie serwera.' );
	}
	$size = $editor->get_size();
	if ( ! empty( $size['width'] ) && ( $size['width'] > 1920 || $size['height'] > 1920 ) ) {
		$editor->resize( 1920, 1920, false );
	}
	$editor->set_quality( 85 );
	$dest  = trailingslashit( $dir ) . 'photo-' . $slot . '.jpg';
	$saved = $editor->save( $dest, 'image/jpeg' );
	if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
		return new WP_Error( 'dp_upload', 'Nie udało się zapisać zdjęcia.' );
	}
	@chmod( $saved['path'], 0600 );
	return array(
		'slot'   => $slot,
		'file'   => basename( $saved['path'] ),
		'bytes'  => (int) @filesize( $saved['path'] ),
		'width'  => (int) ( $saved['width'] ?? 0 ),
		'height' => (int) ( $saved['height'] ?? 0 ),
	);
}

add_action( 'wp_ajax_dp_engine01_submit', 'dp_engine01_ajax_submit' );
add_action( 'wp_ajax_nopriv_dp_engine01_submit', 'dp_engine01_ajax_submit' );
function dp_engine01_ajax_submit() {
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'submit', 10, HOUR_IN_SECONDS );

	if ( ! empty( $_POST['dp_hp'] ) ) {
		wp_send_json_error( array( 'message' => 'Żądanie odrzucone.' ), 400 );
	}
	$consent_contact = dp_engine01_post_bool( 'consent_contact' );
	$consent_photos  = dp_engine01_post_bool( 'consent_photos' );
	if ( ! $consent_contact || ! $consent_photos ) {
		wp_send_json_error( array( 'message' => 'Wymagane są obie zgody (kontakt oraz udostępnienie zdjęć i dossier gabinetowi).' ), 400 );
	}

	$name  = dp_engine01_post_val( 'c_name', 80 );
	$phone = preg_replace( '/[^0-9+\s\-()]/', '', dp_engine01_post_val( 'c_phone', 30 ) );
	$email = sanitize_email( dp_engine01_post_val( 'c_email', 120 ) );
	if ( strlen( preg_replace( '/\D+/', '', $phone ) ) < 9 ) {
		wp_send_json_error( array( 'message' => 'Podaj poprawny numer telefonu (min. 9 cyfr) — gabinet musi mieć kontakt.' ), 400 );
	}

	$clinic_id = isset( $_POST['clinic'] ) ? absint( $_POST['clinic'] ) : 0;
	$clinic    = $clinic_id ? get_post( $clinic_id ) : null;
	if ( ! $clinic || $clinic->post_type !== 'placowka' || $clinic->post_status !== 'publish' ) {
		wp_send_json_error( array( 'message' => 'Wybierz gabinet z listy.' ), 400 );
	}

	$in     = dp_engine01_read_interview();
	$triage = dp_engine01_evaluate( $in );
	if ( ! empty( $triage['red_flag'] ) ) {
		wp_send_json_error( array( 'message' => 'Zgłoszenie wstrzymane: objaw wymaga pilnej pomocy (112/999, SOR).' ), 409 );
	}

	$sub   = strtolower( 'lead-' . gmdate( 'Ymd' ) . '-' . wp_generate_password( 12, false, false ) );
	$sub   = preg_replace( '/[^a-z0-9\-]/', '', $sub );
	$paths = dp_engine01_private_dir( $sub );
	dp_engine01_protect_dir( $paths['base'] );
	dp_engine01_protect_dir( $paths['dir'] );

	$photos = array();
	$fields = array( 'zeby' => 'dp_photo_zeby', 'dziasla' => 'dp_photo_dziasla', 'gardlo' => 'dp_photo_gardlo' );
	foreach ( $fields as $slot => $field ) {
		if ( empty( $_FILES[ $field ] ) || ! isset( $_FILES[ $field ]['error'] ) || (int) $_FILES[ $field ]['error'] === UPLOAD_ERR_NO_FILE ) {
			continue;
		}
		$up = dp_engine01_store_photo( $_FILES[ $field ], $slot, $paths['dir'] );
		if ( is_wp_error( $up ) ) {
			dp_engine01_rm_dir( $paths['dir'] );
			wp_send_json_error( array( 'message' => $up->get_error_message() ), 400 );
		}
		$photos[ $slot ] = $up;
	}
	if ( empty( $photos['zeby'] ) ) {
		dp_engine01_rm_dir( $paths['dir'] );
		wp_send_json_error( array( 'message' => 'Dodaj zdjęcie zębów (slot obowiązkowy) lub wróć do kroku zdjęć.' ), 400 );
	}

	$qc = array();
	foreach ( array( 'zeby', 'dziasla', 'gardlo' ) as $slot ) {
		$raw_field = 'qc_' . $slot;
		if ( isset( $_POST[ $raw_field ] ) && ! is_array( $_POST[ $raw_field ] ) ) {
			$raw = json_decode( wp_unslash( $_POST[ $raw_field ] ), true );
			if ( is_array( $raw ) ) {
				$issues      = isset( $raw['issues'] ) ? array_slice( (array) $raw['issues'], 0, 5 ) : array();
				$qc[ $slot ] = array(
					'ok'         => ! empty( $raw['ok'] ),
					'brightness' => isset( $raw['brightness'] ) ? (int) $raw['brightness'] : 0,
					'sharpness'  => isset( $raw['sharpness'] ) ? (int) $raw['sharpness'] : 0,
					'issues'     => array_values( array_map( 'sanitize_key', $issues ) ),
				);
			}
		}
	}

	$session        = preg_replace( '/[^a-zA-Z0-9\-]/', '', dp_engine01_post_val( 'session_id', 64 ) );
	$retention_days = dp_engine01_retention_days();
	$now            = current_time( 'mysql' );
	$until          = date( 'Y-m-d H:i:s', strtotime( $now ) + ( $retention_days * DAY_IN_SECONDS ) );

	$term       = get_term_by( 'slug', $in['city'], 'miasto' );
	$city_label = ( $term && ! is_wp_error( $term ) ) ? $term->name : $in['city'];

	$title   = 'Dossier ' . date( 'Y-m-d H:i', strtotime( $now ) ) . ' — ' . $city_label . ' — ' . $triage['service_label'];
	$lead_id = wp_insert_post(
		array(
			'post_type'    => 'dp_lead',
			'post_status'  => 'private',
			'post_title'   => wp_strip_all_tags( $title ),
			'post_content' => '',
		),
		true
	);
	if ( is_wp_error( $lead_id ) ) {
		dp_engine01_rm_dir( $paths['dir'] );
		wp_send_json_error( array( 'message' => 'Nie udało się zapisać zgłoszenia. Spróbuj ponownie.' ), 500 );
	}

	$token   = wp_generate_password( 40, false, false );
	$dossier = array(
		'version'         => DP_ENGINE01_VERSION,
		'created_at'      => $now,
		'session_id'      => $session,
		'city'            => $in['city'],
		'city_label'      => $city_label,
		'interview'       => $in,
		'triage'          => $triage,
		'procedure'       => $triage['procedure'],
		'price'           => $triage['price'],
		'photos'          => $photos,
		'qc'              => $qc,
		'consents'        => array(
			'contact'      => true,
			'photos_share' => true,
			'granted_at'   => $now,
			'basis'        => 'DP-ENGINE-01 v' . DP_ENGINE01_VERSION . ' (trial R&D, docs/engine-spec.md)',
		),
		'contact'         => array( 'name' => $name, 'phone' => $phone, 'email' => $email ),
		'clinic'          => array(
			'id'    => (int) $clinic->ID,
			'title' => get_the_title( $clinic ),
			'slug'  => $clinic->post_name,
			'url'   => get_permalink( $clinic ),
		),
		'retention_until' => $until,
		'disclaimer'      => $triage['disclaimer'],
		'llm_used'        => false,
	);

	$json = wp_json_encode( $dossier, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	@file_put_contents( $paths['dir'] . '/dossier.json', $json );

	update_post_meta( $lead_id, 'dp_dossier_json', wp_slash( $json ) );
	update_post_meta( $lead_id, 'dp_dossier_dir', $sub );
	update_post_meta( $lead_id, 'dp_dossier_token', $token );
	update_post_meta( $lead_id, 'dp_photos_json', wp_slash( wp_json_encode( $photos, JSON_UNESCAPED_UNICODE ) ) );
	update_post_meta( $lead_id, 'dp_session', $session );
	update_post_meta( $lead_id, 'dp_city', $city_label );
	update_post_meta( $lead_id, 'dp_service', $triage['service_label'] );
	update_post_meta( $lead_id, 'dp_urgency', $triage['urgency'] );
	update_post_meta( $lead_id, 'dp_clinic_id', (int) $clinic->ID );
	update_post_meta( $lead_id, 'dp_contact_name', $name );
	update_post_meta( $lead_id, 'dp_contact_phone', $phone );
	update_post_meta( $lead_id, 'dp_contact_email', $email );
	update_post_meta( $lead_id, 'dp_consent_contact_at', $now );
	update_post_meta( $lead_id, 'dp_consent_photos_at', $now );
	update_post_meta( $lead_id, 'dp_retention_until', $until );
	update_post_meta( $lead_id, 'dp_ip_hash', wp_hash( dp_engine01_client_ip() ) );

	wp_send_json_success(
		array(
			'ref'             => 'DP-' . $lead_id . '-' . strtoupper( substr( preg_replace( '/[^a-zA-Z0-9]/', '', $session ), 0, 6 ) ),
			'retention_until' => $until,
			'clinic'          => array( 'title' => get_the_title( $clinic ), 'url' => get_permalink( $clinic ) ),
			'message'         => 'Dossier zapisane prywatnie. Wybrany gabinet skontaktuje się telefonicznie w sprawie terminu. Zgody możesz wycofać — dossier zostanie usunięte.',
		)
	);
}









/* -------------------------------------------------------------------------
 * 6. Bezpieczny podgląd dossier (token + noindex + audyt); panel gabinetu w E2
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_nopriv_dp_engine01_dossier', 'dp_engine01_view_dossier' );
add_action( 'admin_post_dp_engine01_dossier', 'dp_engine01_view_dossier' );
function dp_engine01_view_dossier() {
	nocache_headers();
	if ( ! headers_sent() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
	$lead   = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
	$token  = ( isset( $_GET['t'] ) && ! is_array( $_GET['t'] ) ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';
	$stored = $lead ? (string) get_post_meta( $lead, 'dp_dossier_token', true ) : '';
	if ( ! $lead || get_post_type( $lead ) !== 'dp_lead' || $stored === '' || ! hash_equals( $stored, $token ) ) {
		wp_die( 'Brak dostępu do dossier.', 'Brak dostępu', array( 'response' => 403 ) );
	}
	$until = (string) get_post_meta( $lead, 'dp_retention_until', true );
	if ( $until !== '' && strtotime( $until ) < time() ) {
		wp_die( 'Dossier wygasło (retencja).', 'Dossier wygasło', array( 'response' => 410 ) );
	}
	update_post_meta( $lead, 'dp_views', ( (int) get_post_meta( $lead, 'dp_views', true ) ) + 1 );
	update_post_meta( $lead, 'dp_last_view', current_time( 'mysql' ) );

	$what = isset( $_GET['what'] ) ? sanitize_key( wp_unslash( $_GET['what'] ) ) : 'json';
	if ( $what === 'json' ) {
		header( 'Content-Type: application/json; charset=utf-8' );
		echo get_post_meta( $lead, 'dp_dossier_json', true );
		exit;
	}
	$photos = json_decode( (string) get_post_meta( $lead, 'dp_photos_json', true ), true );
	if ( ! is_array( $photos ) || empty( $photos[ $what ]['file'] ) ) {
		wp_die( 'Brak zdjęcia.', 'Brak zdjęcia', array( 'response' => 404 ) );
	}
	$paths = dp_engine01_private_dir( (string) get_post_meta( $lead, 'dp_dossier_dir', true ) );
	$file  = $paths['dir'] . '/' . basename( (string) $photos[ $what ]['file'] );
	if ( ! is_file( $file ) ) {
		wp_die( 'Brak pliku zdjęcia.', 'Brak pliku', array( 'response' => 404 ) );
	}
	header( 'Content-Type: image/jpeg' );
	header( 'Content-Disposition: inline; filename="' . $what . '.jpg"' );
	header( 'Content-Length: ' . (string) filesize( $file ) );
	readfile( $file );
	exit;
}

add_filter( 'wp_robots', 'dp_engine01_noindex_personal' );
function dp_engine01_noindex_personal( $robots ) {
	if ( isset( $_GET['dp_dossier'] ) || isset( $_GET['dp_lead'] ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

/* -------------------------------------------------------------------------
 * 7. Frontend: shortcode [dentpilot_analiza_ai] — aparat+QC (Edge), wywiad,
 *    wynik, 3 gabinety, zgody, wysyłka dossier (Vanilla JS, bez zależności)
 * ---------------------------------------------------------------------- */

add_shortcode( 'dentpilot_analiza_ai', 'dp_engine01_render' );
function dp_engine01_render() {
	$nonce     = wp_create_nonce( 'dp_engine01_triage' );
	$ajax      = admin_url( 'admin-ajax.php' );
	$symptoms  = dp_engine01_symptoms();
	$durations = dp_engine01_durations();
	$terms     = get_terms(
		array(
			'taxonomy'   => 'miasto',
			'hide_empty' => true,
			'number'     => 400,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	$cities    = ( is_array( $terms ) && ! is_wp_error( $terms ) ) ? $terms : array();
	ob_start();
	?>
<div class="dp-eng" id="dp-eng" data-ajax="<?php echo esc_url( $ajax ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">

	<div class="dp-eng-card dp-eng-step" data-step="0">
		<h2>Wstępna kwalifikacja stomatologiczna</h2>
		<p class="dp-eng-lead">Krótki wywiad i zdjęcia z kamery smartfona pomagają wskazać specjalistę i gabinet. <strong>To nie diagnoza ani porada medyczna</strong> — lekarz samodzielnie ocenia zdjęcia i stan pacjenta.</p>
		<ul class="dp-eng-list">
			<li>Zdjęcia są oceniane <strong>lokalnie w przeglądarce</strong> (QC jakości) i <strong>nie są wysyłane na serwer</strong> do momentu Twojej zgody.</li>
			<li>Bez konta, sesja anonimowa. Dossier trafia do wybranego gabinetu dopiero po zgodach.</li>
			<li>W nagłych przypadkach (obrzęk z gorączką, trudność w oddychaniu, uraz, niepohamowane krwawienie) dzwoń <strong>112/999</strong> lub zgłoś się na SOR.</li>
		</ul>
		<p><button type="button" class="dp-eng-btn" data-go="1">Rozpocznij wstępną analizę</button></p>
	</div>

	<div class="dp-eng-card dp-eng-step" data-step="1" hidden>
		<h3>Krok 1: Zdjęcia (aparat lub plik, przetwarzanie lokalne)</h3>
		<p class="dp-eng-note">Slot obowiązkowy: ząb/zęby. Dziąsła i gardło opcjonalnie. Zdjęcia pozostają w pamięci karty przeglądarki.</p>
		<div class="dp-eng-slots">
			<div class="dp-eng-slot" data-slot="zeby">
				<div class="dp-eng-slot-head"><strong>1. Ząb / zęby <span class="dp-eng-req">*</span></strong></div>
				<div class="dp-eng-slot-actions">
					<button type="button" class="dp-eng-btn2" data-cam="zeby">Aparat</button>
					<label class="dp-eng-btn2 dp-eng-file">Wybierz plik<input type="file" accept="image/*" capture="environment" data-file="zeby" hidden></label>
				</div>
				<div class="dp-eng-preview" data-preview="zeby"><span>Brak zdjęcia</span></div>
				<div class="dp-eng-qc" data-qc="zeby"></div>
			</div>
			<div class="dp-eng-slot" data-slot="dziasla">
				<div class="dp-eng-slot-head"><strong>2. Dziąsła (opcjonalnie)</strong></div>
				<div class="dp-eng-slot-actions">
					<button type="button" class="dp-eng-btn2" data-cam="dziasla">Aparat</button>
					<label class="dp-eng-btn2 dp-eng-file">Wybierz plik<input type="file" accept="image/*" capture="environment" data-file="dziasla" hidden></label>
				</div>
				<div class="dp-eng-preview" data-preview="dziasla"><span>Brak zdjęcia</span></div>
				<div class="dp-eng-qc" data-qc="dziasla"></div>
			</div>
			<div class="dp-eng-slot" data-slot="gardlo">
				<div class="dp-eng-slot-head"><strong>3. Gardło (opcjonalnie)</strong></div>
				<div class="dp-eng-slot-actions">
					<button type="button" class="dp-eng-btn2" data-cam="gardlo">Aparat</button>
					<label class="dp-eng-btn2 dp-eng-file">Wybierz plik<input type="file" accept="image/*" capture="environment" data-file="gardlo" hidden></label>
				</div>
				<div class="dp-eng-preview" data-preview="gardlo"><span>Brak zdjęcia</span></div>
				<div class="dp-eng-qc" data-qc="gardlo"></div>
			</div>
		</div>
		<div class="dp-eng-cam" id="dp-eng-cam" hidden>
			<video id="dp-eng-video" playsinline autoplay muted></video>
			<div class="dp-eng-slot-actions">
				<button type="button" class="dp-eng-btn2" id="dp-eng-shot">Zrób zdjęcie</button>
				<button type="button" class="dp-eng-btn2" id="dp-eng-cam-close">Zamknij kamerę</button>
			</div>
			<p class="dp-eng-note" id="dp-eng-cam-msg"></p>
		</div>
		<label class="dp-eng-check"><input type="checkbox" id="dp-eng-qc-accept"> Akceptuję ostrzeżenia QC (zdjęcie może być nieczytelne dla lekarza)</label>
		<div class="dp-eng-nav">
			<button type="button" class="dp-eng-btn2" data-go="0">Wstecz</button>
			<button type="button" class="dp-eng-btn" id="dp-eng-photo-next">Dalej: wywiad</button>
		</div>
	</div>

	<div class="dp-eng-card dp-eng-step" data-step="2" hidden>
		<h3>Krok 2: Wywiad</h3>
		<form id="dp-eng-interview" class="dp-eng-form" onsubmit="return false;">
			<div class="dp-eng-grid">
				<label>Główny objaw *
					<select name="symptom">
						<?php foreach ( $symptoms as $k => $lbl ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Od kiedy
					<select name="duration">
						<?php foreach ( $durations as $k => $lbl ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Ból (0–10): <output id="dp-eng-pain-val">0</output>
					<input type="range" name="pain" min="0" max="10" step="1" value="0" id="dp-eng-pain">
				</label>
				<label>Miasto *
					<?php if ( ! empty( $cities ) ) : ?>
						<select name="city" required>
							<option value="">— wybierz —</option>
							<?php foreach ( $cities as $t ) : ?>
								<option value="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="text" name="city" placeholder="np. warszawa">
					<?php endif; ?>
				</label>
				<label>Obrzęk
					<select name="swelling">
						<option value="brak">Brak</option>
						<option value="miejscowy">Miejscowy (dziąsło/policzek)</option>
						<option value="twarzy_szyi">Twarzy / szyi</option>
					</select>
				</label>
				<label>Gorączka
					<select name="fever">
						<option value="brak">Brak</option>
						<option value="podgoraczkowa">Stan podgorączkowy</option>
						<option value="goraczka">Gorączka ≥38°C</option>
					</select>
				</label>
				<label>Uraz
					<select name="trauma">
						<option value="brak">Brak</option>
						<option value="uraz_zeba">Uraz zęba</option>
						<option value="zab_wybity">Ząb wybity</option>
						<option value="uraz_szczeki">Uraz szczęki/twarzy</option>
					</select>
				</label>
				<label>Krwawienie
					<select name="bleeding">
						<option value="brak">Brak</option>
						<option value="lekkie">Lekkie (drobne)</option>
						<option value="nie_do_zatamowania">Nie do zatamowania</option>
					</select>
				</label>
				<label>Pacjent
					<select name="age_group">
						<option value="dorosly">Dorosły</option>
						<option value="dziecko">Dziecko / nastolatek</option>
					</select>
				</label>
			</div>
			<div class="dp-eng-checks">
				<label class="dp-eng-check"><input type="checkbox" name="night_pain" value="1"> Ból w nocy</label>
				<label class="dp-eng-check"><input type="checkbox" name="trismus" value="1"> Szczękościsk (trudność w otwarciu ust)</label>
				<label class="dp-eng-check"><input type="checkbox" name="breathing" value="1"> Trudność w połykaniu/oddychaniu</label>
				<label class="dp-eng-check"><input type="checkbox" name="rapid_swelling" value="1"> Szybko narastający obrzęk</label>
				<label class="dp-eng-check"><input type="checkbox" name="nfz" value="1"> Preferuję gabinet z NFZ</label>
				<label class="dp-eng-check"><input type="checkbox" name="use_geo" value="1"> Uwzględnij odległość (zgoda na geolokalizację)</label>
			</div>
			<label class="dp-eng-full">Opis (opcjonalnie, maks. 500 znaków)
				<textarea name="description" maxlength="500" rows="3" placeholder="np. boli ząb po prawej stronie przy gryzieniu, od 3 dni"></textarea>
			</label>
		</form>
		<div class="dp-eng-nav">
			<button type="button" class="dp-eng-btn2" data-go="1">Wstecz</button>
			<button type="button" class="dp-eng-btn" id="dp-eng-triage">Pokaż wstępną kwalifikację</button>
		</div>
	</div>

	<div class="dp-eng-card dp-eng-step" data-step="3" hidden>
		<h3>Krok 3: Wstępna kwalifikacja i gabinety</h3>
		<div id="dp-eng-result"></div>
		<div class="dp-eng-nav">
			<button type="button" class="dp-eng-btn2" data-go="2">Wstecz</button>
			<button type="button" class="dp-eng-btn" id="dp-eng-to-consent">Wybierz gabinet i przekaż dossier</button>
		</div>
	</div>

	<div class="dp-eng-card dp-eng-step" data-step="4" hidden>
		<h3>Krok 4: Zgody i przekazanie dossier</h3>
		<p class="dp-eng-note">Dossier (zdjęcia + wywiad + wstępna kwalifikacja) trafi wyłącznie do wybranego gabinetu. Retencja: 30 dni, potem automatyczne usunięcie. Zdjęcia są wysyłane dopiero po kliknięciu „Wyślij dossier”.</p>
		<form id="dp-eng-consent" class="dp-eng-form" onsubmit="return false;">
			<label class="dp-eng-full">Gabinet
				<select name="clinic" id="dp-eng-clinic" required></select>
			</label>
			<div class="dp-eng-grid">
				<label>Imię i nazwisko (opcjonalnie)<input type="text" name="c_name" maxlength="80" autocomplete="name"></label>
				<label>Telefon *<input type="tel" name="c_phone" required placeholder="np. 600 100 200" autocomplete="tel"></label>
				<label>E-mail (opcjonalnie)<input type="email" name="c_email" maxlength="120" autocomplete="email"></label>
			</div>
			<div class="dp-eng-hp" aria-hidden="true"><label>Strona www <input type="text" name="dp_hp" tabindex="-1" autocomplete="off"></label></div>
			<label class="dp-eng-check"><input type="checkbox" name="consent_contact" value="1" required> <span><strong>Zgoda 1 (kontakt):</strong> zgadzam się na kontakt telefoniczny lub e-mail w sprawie tego zgłoszenia.</span></label>
			<label class="dp-eng-check"><input type="checkbox" name="consent_photos" value="1" required> <span><strong>Zgoda 2 (zdjęcia i dossier):</strong> zgadzam się na przesłanie zdjęć i opisu wyłącznie do wybranego gabinetu (dane zdrowotne — art. 9 RODO).</span></label>
			<p class="dp-eng-note">Zgody możesz wycofać i zażądać usunięcia dossier — skontaktuj się z DentPilot.pl.</p>
		</form>
		<div class="dp-eng-nav">
			<button type="button" class="dp-eng-btn2" data-go="3">Wstecz</button>
			<button type="button" class="dp-eng-btn" id="dp-eng-submit">Wyślij dossier do gabinetu</button>
		</div>
		<div id="dp-eng-final"></div>
	</div>

	<style>
	.dp-eng{max-width:920px;margin:0 auto;font-family:inherit;color:#0f2a44}
	.dp-eng-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:16px;box-shadow:0 3px 10px rgba(15,42,68,.04)}
	.dp-eng h2{margin:0 0 10px;font-size:24px}
	.dp-eng h3{margin:0 0 10px;font-size:20px}
	.dp-eng h4{margin:16px 0 6px;font-size:15px}
	.dp-eng-lead{margin:0 0 10px;font-size:15px;line-height:1.5}
	.dp-eng-list{margin:0 0 14px 18px;font-size:14px;line-height:1.6}
	.dp-eng-note{font-size:13px;color:#5a7184;margin:6px 0}
	.dp-eng-req{color:#dc2626}
	.dp-eng-slots{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:10px 0}
	.dp-eng-slot{border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#fafcfe}
	.dp-eng-slot-actions{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0}
	.dp-eng-preview{background:#eef2f7;border-radius:8px;min-height:110px;display:flex;align-items:center;justify-content:center;font-size:12px;color:#64748b;overflow:hidden}
	.dp-eng-preview img{max-width:100%;height:auto;display:block}
	.dp-eng-qc{font-size:12px;margin-top:6px;color:#64748b}
	.dp-eng-qc.ok{color:#166534}
	.dp-eng-qc.warn{color:#92400e}
	.dp-eng-cam{margin:10px 0;padding:10px;border:1px solid #cbd8e3;border-radius:10px;background:#f8fafc}
	.dp-eng-cam video{width:100%;max-width:420px;border-radius:8px;background:#000}
	.dp-eng-btn{background:#0284c7;color:#fff;border:0;border-radius:8px;padding:11px 20px;font-weight:700;font-size:15px;cursor:pointer}
	.dp-eng-btn:hover{background:#0369a1}
	.dp-eng-btn[disabled]{opacity:.5;cursor:not-allowed}
	.dp-eng-btn2{background:#eef4fa;color:#0f2a44;border:1px solid #cbd8e3;border-radius:8px;padding:9px 14px;font-weight:600;font-size:14px;cursor:pointer}
	.dp-eng-btn2:hover{background:#e2ecf5}
	.dp-eng-file{display:inline-block}
	.dp-eng-nav{display:flex;justify-content:space-between;gap:10px;margin-top:14px}
	.dp-eng-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:10px}
	.dp-eng-form label{display:block;font-weight:600;font-size:13px;color:#334155;margin-bottom:6px}
	.dp-eng-form input[type=text],.dp-eng-form input[type=tel],.dp-eng-form input[type=email],.dp-eng-form select,.dp-eng-form textarea{width:100%;box-sizing:border-box;padding:9px 10px;border:1px solid #cbd8e3;border-radius:8px;font-size:14px;background:#fafcfe;font-weight:400}
	.dp-eng-form input[type=range]{width:100%}
	.dp-eng-full{display:block;margin-bottom:10px}
	.dp-eng-checks{display:flex;flex-wrap:wrap;gap:8px 18px;margin:8px 0}
	.dp-eng-check{display:flex!important;align-items:flex-start;gap:7px;font-weight:500!important;font-size:13px!important;line-height:1.45}
	.dp-eng-hp{position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden}
	.dp-eng-alert{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px;color:#991b1b;font-size:14px}
	.dp-eng-alert ul{margin:8px 0 0 18px}
	.dp-eng-ok{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;color:#166534;font-size:14px}
	.dp-eng-err{color:#b91c1c;font-weight:600;font-size:14px}
	.dp-eng-summary{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;font-size:14px}
	.dp-eng-summary p{margin:4px 0}
	.dp-eng-cabs{display:grid;gap:10px}
	.dp-eng-cab{border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;font-size:13px;background:#fff}
	.dp-eng-cab p{margin:3px 0;color:#475569}
	.dp-eng-cab-name{font-weight:700;font-size:15px;color:#0284c7;text-decoration:none}
	@media(max-width:700px){.dp-eng-slots,.dp-eng-grid{grid-template-columns:1fr}}
	</style>

	<script>
	(function () {
		var root = document.getElementById('dp-eng');
		if (!root) { return; }
		var AJAX = root.getAttribute('data-ajax');
		var NONCE = root.getAttribute('data-nonce');
		var steps = root.querySelectorAll('.dp-eng-step');
		var state = {
			slot: {},
			active: null,
			result: null,
			lat: null,
			lon: null,
			session: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 's-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10)
		};

		/* DP-QC-START */
		function dpQcScore(pixels, width, height, origWidth, origHeight) {
			var issues = [];
			var ow = origWidth || width;
			var oh = origHeight || height;
			if (ow < 640 || oh < 480) { issues.push('rozdzielczosc'); }
			var n = width * height;
			if (!n) { return { brightness: 0, sharpness: 0, issues: ['brak_danych'], ok: false }; }
			var gray = new Float32Array(n);
			var sum = 0;
			var i;
			var p = 0;
			for (i = 0; i < n; i++, p += 4) {
				var g = 0.299 * pixels[p] + 0.587 * pixels[p + 1] + 0.114 * pixels[p + 2];
				gray[i] = g;
				sum += g;
			}
			var brightness = sum / n;
			var lapSum = 0;
			var lapSq = 0;
			var cnt = 0;
			for (var y = 1; y < height - 1; y++) {
				for (var x = 1; x < width - 1; x++) {
					i = y * width + x;
					var lap = 4 * gray[i] - gray[i - 1] - gray[i + 1] - gray[i - width] - gray[i + width];
					lapSum += lap;
					lapSq += lap * lap;
					cnt++;
				}
			}
			var mean = cnt ? lapSum / cnt : 0;
			var sharpness = cnt ? (lapSq / cnt - mean * mean) : 0;
			if (brightness < 40) { issues.push('ciemne'); }
			if (brightness > 225) { issues.push('przeswietlone'); }
			if (sharpness < 30) { issues.push('nieostre'); }
			return {
				brightness: Math.round(brightness),
				sharpness: Math.round(sharpness),
				issues: issues,
				ok: issues.length === 0
			};
		}
		/* DP-QC-END */

		function qcLabel(code) {
			var map = {
				ciemne: 'zbyt ciemne',
				przeswietlone: 'prześwietlone',
				nieostre: 'nieostre',
				rozdzielczosc: 'za niska rozdzielczość',
				brak_danych: 'brak danych'
			};
			return map[code] || code;
		}

		function show(n) {
			Array.prototype.forEach.call(steps, function (s) {
				s.hidden = parseInt(s.getAttribute('data-step'), 10) !== n;
			});
			if (n !== 1) { stopCam(); }
			if (root.scrollIntoView) { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}

		function setPhoto(slot, canvas) {
			var dataUrl = canvas.toDataURL('image/jpeg', 0.85);
			var sw = canvas.width;
			var sh = canvas.height;
			if (canvas.width > 640) {
				sw = 640;
				sh = Math.max(1, Math.round(canvas.height * (640 / canvas.width)));
			}
			var small = document.createElement('canvas');
			small.width = sw;
			small.height = sh;
			small.getContext('2d').drawImage(canvas, 0, 0, sw, sh);
			var qc = { ok: true, brightness: 0, sharpness: 0, issues: [] };
			try {
				var img = small.getContext('2d').getImageData(0, 0, sw, sh);
				qc = dpQcScore(img.data, sw, sh, canvas.width, canvas.height);
			} catch (e) {
				qc = { ok: true, brightness: 0, sharpness: 0, issues: [] };
			}
			state.slot[slot] = { dataUrl: dataUrl, qc: qc };
			var prev = root.querySelector('[data-preview="' + slot + '"]');
			prev.innerHTML = '';
			var im = document.createElement('img');
			im.src = dataUrl;
			im.alt = 'Podgląd zdjęcia';
			prev.appendChild(im);
			var box = root.querySelector('[data-qc="' + slot + '"]');
			box.className = 'dp-eng-qc ' + (qc.ok ? 'ok' : 'warn');
			if (qc.ok) {
				box.textContent = 'QC OK (jasność ' + qc.brightness + ', ostrość ' + qc.sharpness + ')';
			} else {
				box.textContent = 'QC: ' + qc.issues.map(qcLabel).join(', ') + ' — popraw zdjęcie lub zaakceptuj ostrzeżenia';
			}
		}

		var video = document.getElementById('dp-eng-video');
		var camBox = document.getElementById('dp-eng-cam');
		var camMsg = document.getElementById('dp-eng-cam-msg');
		var stream = null;

		function stopCam() {
			if (stream) {
				try { stream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
				stream = null;
			}
			if (camBox) { camBox.hidden = true; }
			if (video) { video.srcObject = null; }
		}

		Array.prototype.forEach.call(root.querySelectorAll('[data-cam]'), function (btn) {
			btn.addEventListener('click', function () {
				var slot = btn.getAttribute('data-cam');
				if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
					camBox.hidden = false;
					camMsg.textContent = 'Brak dostępu do aparatu (wymagany HTTPS) — użyj „Wybierz plik”.';
					return;
				}
				state.active = slot;
				camBox.hidden = false;
				camMsg.textContent = 'Uruchamiam aparat…';
				navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false }).then(function (s) {
					stopCam();
					camBox.hidden = false;
					stream = s;
					video.srcObject = s;
					camMsg.textContent = 'Ustaw ząb/zęby w kadrze i zrób zdjęcie.';
				}).catch(function () {
					camMsg.textContent = 'Brak zgody lub brak aparatu — użyj „Wybierz plik”.';
				});
			});
		});

		document.getElementById('dp-eng-shot').addEventListener('click', function () {
			if (!stream || !video.videoWidth || !state.active) { return; }
			var c = document.createElement('canvas');
			c.width = video.videoWidth;
			c.height = video.videoHeight;
			c.getContext('2d').drawImage(video, 0, 0);
			setPhoto(state.active, c);
			state.active = null;
			stopCam();
		});

		document.getElementById('dp-eng-cam-close').addEventListener('click', function () {
			state.active = null;
			stopCam();
		});

		Array.prototype.forEach.call(root.querySelectorAll('input[type="file"][data-file]'), function (inp) {
			inp.addEventListener('change', function () {
				var f = inp.files && inp.files[0];
				if (!f) { return; }
				var slot = inp.getAttribute('data-file');
				var fr = new FileReader();
				fr.onload = function () {
					var img = new Image();
					img.onload = function () {
						var c = document.createElement('canvas');
						c.width = img.naturalWidth;
						c.height = img.naturalHeight;
						c.getContext('2d').drawImage(img, 0, 0);
						setPhoto(slot, c);
					};
					img.src = fr.result;
				};
				fr.readAsDataURL(f);
				inp.value = '';
			});
		});

		Array.prototype.forEach.call(root.querySelectorAll('[data-go]'), function (b) {
			b.addEventListener('click', function () {
				var n = parseInt(b.getAttribute('data-go'), 10);
				if (!isNaN(n)) { show(n); }
			});
		});

		var pain = document.getElementById('dp-eng-pain');
		if (pain) {
			pain.addEventListener('input', function () {
				document.getElementById('dp-eng-pain-val').textContent = pain.value;
			});
		}

		document.getElementById('dp-eng-photo-next').addEventListener('click', function () {
			if (!state.slot.zeby) {
				alert('Dodaj zdjęcie zębów (slot obowiązkowy).');
				return;
			}
			var bad = false;
			Object.keys(state.slot).forEach(function (k) {
				if (state.slot[k].qc && !state.slot[k].qc.ok) { bad = true; }
			});
			if (bad && !document.getElementById('dp-eng-qc-accept').checked) {
				alert('Niektóre zdjęcia nie przeszły QC. Popraw zdjęcie lub zaznacz akceptację ostrzeżeń QC.');
				return;
			}
			show(2);
		});

		function interviewData() {
			var fd = new FormData(document.getElementById('dp-eng-interview'));
			fd.append('action', 'dp_engine01_triage');
			fd.append('nonce', NONCE);
			if (state.lat !== null && state.lon !== null) {
				fd.append('lat', state.lat);
				fd.append('lon', state.lon);
			}
			return fd;
		}

		function withGeo(cb) {
			var geo = document.querySelector('#dp-eng-interview [name="use_geo"]');
			if (!geo || !geo.checked || !navigator.geolocation) { cb(); return; }
			var done = false;
			var fin = function () {
				if (done) { return; }
				done = true;
				cb();
			};
			navigator.geolocation.getCurrentPosition(function (p) {
				state.lat = p.coords.latitude.toFixed(6);
				state.lon = p.coords.longitude.toFixed(6);
				fin();
			}, fin, { timeout: 4000, maximumAge: 300000 });
			setTimeout(fin, 4500);
		}

		function el(tag, cls, text) {
			var e = document.createElement(tag);
			if (cls) { e.className = cls; }
			if (text !== undefined && text !== null) { e.textContent = String(text); }
			return e;
		}

		function renderResult(data) {
			var box = document.getElementById('dp-eng-result');
			var next = document.getElementById('dp-eng-to-consent');
			var sel = document.getElementById('dp-eng-clinic');
			box.innerHTML = '';
			sel.innerHTML = '';
			var t = data.triage || {};

			if (t.red_flag) {
				var rf = el('div', 'dp-eng-alert');
				rf.appendChild(el('strong', '', '⚠ Objaw wymagający pilnej pomocy'));
				rf.appendChild(el('p', '', t.emergency_text || ''));
				var ul = el('ul', '');
				Object.keys(t.red_flags || {}).forEach(function (k) {
					ul.appendChild(el('li', '', k + ': ' + t.red_flags[k]));
				});
				rf.appendChild(ul);
				box.appendChild(rf);
				box.appendChild(el('p', 'dp-eng-note', 'W tej sytuacji nie tworzymy zgłoszenia do gabinetu — zgłoś się po pomoc doraźną.'));
				box.appendChild(el('p', 'dp-eng-note', t.disclaimer || ''));
				next.disabled = true;
				return;
			}

			var urg = { planowa: 'Wizyta planowa', pilna: 'Wizyta pilna (w ciągu 24–48 h)' }[t.urgency] || t.urgency;
			var head = el('div', 'dp-eng-summary');
			head.appendChild(el('h4', '', 'Wstępna kwalifikacja: ' + (t.service_label || '')));
			head.appendChild(el('p', '', 'Specjalista: ' + (t.specialist || '') + ' · Pilność: ' + urg));
			if (t.price) {
				head.appendChild(el('p', '', 'Orientacyjny koszt: ' + t.price.min + '–' + t.price.max + ' zł (widełki regionalne, do potwierdzenia w gabinecie)'));
			}
			if (t.procedure) {
				head.appendChild(el('p', '', 'Orientacyjny czas fotela: ' + t.procedure.time + ' · Materiały/sprzęt: ' + t.procedure.materials));
			}
			if (t.summary) { head.appendChild(el('p', 'dp-eng-note', t.summary)); }
			(t.notes || []).forEach(function (n) { head.appendChild(el('p', 'dp-eng-note', '• ' + n)); });
			head.appendChild(el('p', 'dp-eng-note', t.disclaimer || ''));
			box.appendChild(head);

			box.appendChild(el('h4', '', 'Dopasowane gabinety' + (data.city_label ? ' — ' + data.city_label : '')));
			if (data.notice) { box.appendChild(el('p', 'dp-eng-note', data.notice)); }
			var list = el('div', 'dp-eng-cabs');
			var cabs = data.cabinets || [];
			cabs.forEach(function (c) {
				var card = el('div', 'dp-eng-cab');
				var a = el('a', 'dp-eng-cab-name', c.title);
				a.href = c.url;
				a.target = '_blank';
				a.rel = 'noopener';
				card.appendChild(a);
				if (c.address) { card.appendChild(el('p', '', c.address)); }
				var meta = [];
				if (c.nfz) { meta.push('NFZ'); }
				if (c.distance !== null && c.distance !== undefined) { meta.push('~' + c.distance + ' km'); }
				if (meta.length) { card.appendChild(el('p', 'dp-eng-note', meta.join(' · '))); }
				list.appendChild(card);
				var opt = document.createElement('option');
				opt.value = c.id;
				opt.textContent = c.title + (c.address ? ' — ' + c.address : '');
				sel.appendChild(opt);
			});
			box.appendChild(list);
			next.disabled = cabs.length === 0;
		}

		var triageBtn = document.getElementById('dp-eng-triage');
		triageBtn.addEventListener('click', function () {
			var form = document.getElementById('dp-eng-interview');
			var city = form.querySelector('[name="city"]');
			if (city && !city.value) {
				alert('Wybierz miasto.');
				return;
			}
			triageBtn.disabled = true;
			var box = document.getElementById('dp-eng-result');
			box.innerHTML = '';
			box.appendChild(el('p', 'dp-eng-note', 'Liczę wstępną kwalifikację…'));
			show(3);
			withGeo(function () {
				fetch(AJAX, { method: 'POST', body: interviewData(), credentials: 'same-origin' })
					.then(function (r) {
						return r.json().catch(function () { throw new Error('Nieprawidłowa odpowiedź serwera.'); })
							.then(function (j) {
								if (!r.ok || !j.success) { throw new Error((j && j.data && j.data.message) || 'Błąd serwera.'); }
								return j.data;
							});
					})
					.then(function (data) {
						state.result = data;
						renderResult(data);
					})
					.catch(function (e) {
						box.innerHTML = '';
						box.appendChild(el('p', 'dp-eng-err', e.message));
					})
					.then(function () { triageBtn.disabled = false; });
			});
		});

		document.getElementById('dp-eng-to-consent').addEventListener('click', function () {
			if (!state.result || !(state.result.cabinets || []).length) {
				alert('Brak gabinetów do wyboru.');
				return;
			}
			show(4);
		});

		document.getElementById('dp-eng-submit').addEventListener('click', function () {
			var btn = this;
			var form = document.getElementById('dp-eng-consent');
			var phone = form.querySelector('[name="c_phone"]');
			var cc = form.querySelector('[name="consent_contact"]');
			var cp = form.querySelector('[name="consent_photos"]');
			if (!phone || phone.value.replace(/\D/g, '').length < 9) {
				alert('Podaj poprawny numer telefonu (min. 9 cyfr).');
				return;
			}
			if (!cc.checked || !cp.checked) {
				alert('Zaznacz obie zgody (kontakt oraz zdjęcia/dossier).');
				return;
			}
			if (!state.slot.zeby) {
				alert('Brak zdjęcia zębów — wróć do kroku zdjęć.');
				return;
			}
			btn.disabled = true;
			var fin = document.getElementById('dp-eng-final');
			fin.innerHTML = '';
			fin.appendChild(el('p', 'dp-eng-note', 'Wysyłam dossier…'));

			var fd = interviewData();
			fd.set('action', 'dp_engine01_submit');
			fd.append('session_id', state.session);
			fd.append('clinic', form.querySelector('[name="clinic"]').value);
			fd.append('c_name', form.querySelector('[name="c_name"]').value);
			fd.append('c_phone', phone.value);
			fd.append('c_email', form.querySelector('[name="c_email"]').value);
			var hp = form.querySelector('[name="dp_hp"]');
			fd.append('dp_hp', hp ? hp.value : '');
			fd.append('consent_contact', cc.checked ? '1' : '');
			fd.append('consent_photos', cp.checked ? '1' : '');
			['zeby', 'dziasla', 'gardlo'].forEach(function (slot) {
				if (state.slot[slot]) { fd.append('qc_' + slot, JSON.stringify(state.slot[slot].qc)); }
			});

			var jobs = ['zeby', 'dziasla', 'gardlo'].filter(function (s) { return !!state.slot[s]; }).map(function (slot) {
				return fetch(state.slot[slot].dataUrl).then(function (r) { return r.blob(); }).then(function (b) {
					fd.append('dp_photo_' + slot, b, slot + '.jpg');
				});
			});

			Promise.all(jobs)
				.then(function () { return fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' }); })
				.then(function (r) {
					return r.json().catch(function () { throw new Error('Nieprawidłowa odpowiedź serwera.'); })
						.then(function (j) {
							if (!r.ok || !j.success) { throw new Error((j && j.data && j.data.message) || 'Błąd serwera.'); }
							return j.data;
						});
				})
				.then(function (data) {
					fin.innerHTML = '';
					var ok = el('div', 'dp-eng-ok');
					ok.appendChild(el('strong', '', 'Dossier przekazane (nr ' + (data.ref || '') + ')'));
					ok.appendChild(el('p', '', data.message || ''));
					if (data.clinic && data.clinic.title) { ok.appendChild(el('p', '', 'Gabinet: ' + data.clinic.title)); }
					if (data.retention_until) { ok.appendChild(el('p', 'dp-eng-note', 'Automatyczne usunięcie dossier po: ' + data.retention_until + '.')); }
					fin.appendChild(ok);
					btn.disabled = true;
				})
				.catch(function (e) {
					fin.innerHTML = '';
					fin.appendChild(el('p', 'dp-eng-err', e.message));
					btn.disabled = false;
				});
		});



	})();
	</script>



</div>
	<?php
	return ob_get_clean();
}


