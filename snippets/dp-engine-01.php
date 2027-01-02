<?php
/**
 * DP-ENGINE-01: Silnik wstępnej kwalifikacji stomatologicznej DentPilot.pl (E1, v0.4)
 *
 * Zakres E1 (wg docs/engine-spec.md, trial R&D — BEZ LLM):
 *  1) nagranie wideo (8–10 s) z aparatu telefonu: MediaRecorder (przednia/tylna kamera, latarka,
 *     ekran-lampa) + wskazówki głosowe/napisy/wibracje + QC klatek lokalnie (Edge),
 *  2) wywiad (chipy objawu i czasu, miasto z geolokalizacji lub wyszukiwarki),
 *  3) red flagi + reguły (specjalista/usługa/pilność/widełki/czas+materiały),
 *  4) 3 dopasowane gabinety z bazy `placowka`, 5) zgody (kontakt + nagranie/dossier),
 *  6) prywatne dossier (wideo + poster + klatki + JSON) w CPT `dp_lead` (poza /uploads/,
 *     noindex, retencja 30 dni), raport HTML dla gabinetu pod tokenem (stream wideo z Range).
 *  v0.2: pełnoekranowy overlay (czyste okno badania), QR-handoff z desktopu na telefon.
 *
 *  v0.2.1: mp4-first w MediaRecorder (video/mp4 z codecami), komunikat przy zbyt dużym POST,
 *          diagnostyka w adminie (limity PHP + wykrywanie ffmpeg), filtr limitu zgłoszeń.
 *  v0.3 (E2): powiadomienie e-mail do gabinetu (krótkie — bez danych medycznych, tylko link do panelu),
 *          ffmpeg (jeśli jest): WebM→MP4 + czyszczenie metadanych, link do panelu w adminie,
 *          preferencja usług deklarowanych przez właściciela w routingu gabinetów.
 *
 *  v0.4 (E2.1): wywiad PRZED nagraniem → scenariusz nagrania wg objawu (głos + metryki kadru),
 *          walidacja nagrania, tylna kamera 1080p/6 Mbps, bez wyciągania klatek (tylko poster),
 *          ranking gabinetów (sortowanie + dedupe), „Opinie Google” w modalu (embed),
 *          kaskada sekwencyjna (kolejka + timeouty + strona statusu pacjenta w DP-STATUS-01),
 *          brak telefonu gabinetu dla pacjenta, future-ready badge partnera „-3%”.
 *
 * Shortcode: [dentpilot_analiza_ai]
 * Status docelowy: ACTIVE (wgrany w WPCode 2026-12-28, v0.4 do podmiany)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'DP_ENGINE01_VERSION' ) ) {
	define( 'DP_ENGINE01_VERSION', '0.13.3' );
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

add_filter( 'cron_schedules', 'dp_engine01_cron_schedules' );
function dp_engine01_cron_schedules( $s ) {
	if ( ! isset( $s['dp_five_min'] ) ) {
		$s['dp_five_min'] = array( 'interval' => 5 * MINUTE_IN_SECONDS, 'display' => 'Co 5 minut (DentPilot)' );
	}
	return $s;
}

add_action( 'init', 'dp_engine01_schedule_retention' );
function dp_engine01_schedule_retention() {
	if ( ! wp_next_scheduled( 'dp_engine01_retention_cron' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dp_engine01_retention_cron' );
	}
	if ( ! wp_next_scheduled( 'dp_engine01_escalation_cron' ) ) {
		wp_schedule_event( time() + 300, 'dp_five_min', 'dp_engine01_escalation_cron' );
	}
}

/* v0.4: kaskada sekwencyjna — po timeoucie oznacz lead jako gotowy do eskalacji (+ e-mail do pacjenta) */
add_action( 'dp_engine01_escalation_cron', 'dp_engine01_escalation_tick' );
function dp_engine01_escalation_tick() {
	$ids = get_posts(
		array(
			'post_type'      => 'dp_lead',
			'post_status'    => 'private',
			'posts_per_page' => 50,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => 'dp_dispatch_status', 'value' => 'wyslane', 'compare' => '=' ),
				array( 'key' => 'dp_escalation_ready', 'compare' => 'NOT EXISTS' ),
			),
		)
	);
	foreach ( $ids as $id ) {
		$timeout = (string) get_post_meta( $id, 'dp_timeout_at', true );
		if ( $timeout === '' || strtotime( $timeout ) > time() ) {
			continue;
		}
		$status = (string) get_post_meta( $id, 'dp_status', true );
		if ( in_array( $status, array( 'w_kontakcie', 'umowione' ), true ) ) {
			continue;
		}
		update_post_meta( $id, 'dp_escalation_ready', '1' );
		$email = sanitize_email( (string) get_post_meta( $id, 'dp_contact_email', true ) );
		if ( is_email( $email ) ) {
			$k    = (string) get_post_meta( $id, 'dp_patient_token', true );
			$link = home_url( '/analiza-ai/status/' ) . '?lead=' . (int) $id . '&k=' . rawurlencode( $k );
			$body = "Gabinet nie potwierdził jeszcze kontaktu.\n\nMożesz wybrać kolejny gabinet i wysłać do niego dossier: " . $link . "\n\nJeśli sprawa jest pilna, zadzwoń pod 112/999 lub zgłoś się na SOR / stomatologiczną pomoc doraźną.\n\n— DentPilot.pl (trial R&D)";
			wp_mail( $email, '[DentPilot] Gabinet nie odpowiedział — możesz wybrać kolejny', $body );
		}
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
		'dp_link'      => 'Panel gabinetu',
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
	} elseif ( $col === 'dp_link' ) {
		$tok = (string) get_post_meta( $post_id, 'dp_dossier_token', true );
		if ( $tok !== '' ) {
			echo '<a href="' . esc_url( dp_engine01_panel_url( $post_id, $tok ) ) . '" target="_blank" rel="noopener">Otwórz panel</a>';
		}
	}
}

/* v0.2.1: diagnostyka (limity PHP + ffmpeg) — pasek tylko na liście „Dossier silnika” dla admina */
add_action( 'admin_notices', 'dp_engine01_admin_diag' );
function dp_engine01_admin_diag() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->post_type !== 'dp_lead' ) {
		return;
	}
	$ff = dp_engine01_ffmpeg_path();
	echo '<div class="notice notice-info"><p><strong>DP-ENGINE-01 v' . esc_html( DP_ENGINE01_VERSION ) . ':</strong> upload_max_filesize=' . esc_html( (string) ini_get( 'upload_max_filesize' ) ) . ', post_max_size=' . esc_html( (string) ini_get( 'post_max_size' ) ) . ', ffmpeg=' . ( $ff !== '' ? esc_html( $ff ) : 'brak' ) . '</p></div>';
}

/* Wykrywanie ffmpeg (cache 24 h) — potrzebny w E2 do transkodowania WebM→MP4 i czyszczenia metadanych */
function dp_engine01_ffmpeg_path() {
	$cached = get_transient( 'dp_eng01_ffmpeg' );
	if ( is_string( $cached ) ) {
		return $cached;
	}
	$path = '';
	if ( function_exists( 'shell_exec' ) ) {
		$out = @shell_exec( 'command -v ffmpeg 2>/dev/null' );
		if ( is_string( $out ) ) {
			$out = trim( $out );
			if ( $out !== '' && strpos( $out, "\n" ) === false && strlen( $out ) < 200 ) {
				$path = $out;
			}
		}
	}
	set_transient( 'dp_eng01_ffmpeg', $path, DAY_IN_SECONDS );
	return $path;
}

/* Zamiana notacji php.ini (128M, 1G, 512K) na bajty */
function dp_engine01_ini_bytes( $val ) {
	$val = trim( (string) $val );
	if ( $val === '' ) {
		return 0;
	}
	$unit = strtolower( substr( $val, -1 ) );
	$num  = (int) $val;
	if ( $unit === 'g' ) {
		return $num * 1024 * 1024 * 1024;
	}
	if ( $unit === 'm' ) {
		return $num * 1024 * 1024;
	}
	if ( $unit === 'k' ) {
		return $num * 1024;
	}
	return (int) $val;
}

/* E2: link do panelu gabinetu (strona /panel-gabinetu/ z shortcodem [dentpilot_panel_gabinetu]) */
function dp_engine01_panel_url( $lead_id, $token ) {
	$base = apply_filters( 'dp_engine01_panel_base_url', home_url( '/panel-gabinetu/' ) );
	return add_query_arg(
		array(
			'lead' => (int) $lead_id,
			't'    => rawurlencode( (string) $token ),
		),
		$base
	);
}

/* v0.4: scenariusz nagrania wg wywiadu (spójny z tabelą SCENARIOS w JS) */
function dp_engine01_scenario_id( $in ) {
	$map = array(
		'bol_zeba'        => 'bol_zeba',
		'kanalowe_ropien' => 'kanalowe_ropien',
		'dziasla'         => 'dziasla',
		'kamien'          => 'ogolny',
		'brak_zeba'       => 'brak_zeba',
		'proteza'         => 'proteza',
		'zgryz'           => 'zgryz',
		'estetyka'        => 'estetyka',
		'rtg'             => 'ogolny',
		'inny'            => 'ogolny',
	);
	$sym = isset( $in['symptom'] ) ? (string) $in['symptom'] : 'inny';
	if ( $sym === 'bol_zeba' && ! empty( $in['night_pain'] ) ) {
		return 'kanalowe_ropien';
	}
	return isset( $map[ $sym ] ) ? $map[ $sym ] : 'ogolny';
}

/* v0.13 (Etap A): sanityzacja obserwacji ze skanu twarzy (kamera przednia, bez zapisu obrazu) */
function dp_engine01_face_obs( $raw ) {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}
	$tasks  = array( 'neutral', 'smile' );
	$sides  = array( 'L', 'R' );
	$levels = array( 'brak', 'widoczna', 'znaczna' );
	foreach ( array_slice( $raw, 0, 6 ) as $o ) {
		if ( ! is_array( $o ) ) {
			continue;
		}
		$task = isset( $o['task'] ) ? sanitize_key( $o['task'] ) : '';
		if ( ! in_array( $task, $tasks, true ) ) {
			continue;
		}
		$asym = isset( $o['asym'] ) ? round( (float) $o['asym'], 3 ) : null;
		if ( $asym !== null && ( $asym < 0 || $asym > 1 ) ) {
			$asym = null;
		}
		$side  = isset( $o['side'] ) ? strtoupper( (string) $o['side'] ) : '';
		$side  = in_array( $side, $sides, true ) ? $side : '';
		$level = isset( $o['level'] ) ? sanitize_key( $o['level'] ) : '';
		$level = in_array( $level, $levels, true ) ? $level : 'brak';
		$n     = isset( $o['n'] ) ? max( 0, min( 99, (int) $o['n'] ) ) : 0;
		$out[] = array(
			'task'  => $task,
			'asym'  => $asym,
			'side'  => $side,
			'level' => $level,
			'n'     => $n,
		);
	}
	return $out;
}

/* v0.4: timeout eskalacji w minutach — pilna 5, dzień (8–20) 15, noc 60 */
function dp_engine01_escalation_minutes( $urgency, $hour = null ) {
	if ( $hour === null ) {
		$hour = (int) current_time( 'G' );
	}
	if ( $urgency === 'pilna' || $urgency === 'emergency' ) {
		return 5;
	}
	return ( $hour >= 8 && $hour < 20 ) ? 15 : 60;
}

/* v0.7: tytuł bazowy — bez dopisku „– ulica” (fix-titles) po myślniku */
function dp_engine01_base_title( $info ) {
	$t = isset( $info['title'] ) ? dp_engine01_norm( $info['title'] ) : '';
	$t = preg_replace( '/\s[-–—]\s.*$/u', '', $t );
	return trim( (string) $t );
}

/* v0.7: znormalizowany adres (ulica + numer; bez prefiksów ul./al./os., bez lok./m., bez miasta po przecinku) */
function dp_engine01_address_key( $info ) {
	$a     = isset( $info['address'] ) ? dp_engine01_norm( $info['address'] ) : '';
	$parts = explode( ',', $a );
	$a     = isset( $parts[0] ) ? $parts[0] : $a;
	$a     = preg_replace( '/^(ul\.?|al\.?|os\.?|aleja|ulica|pl\.?|plac|rondo|skwer)\s+/u', '', $a );
	$a     = preg_replace( '/\b(lok\.?|lokal|m\.)\s*[0-9a-z\/]+/u', ' ', $a );
	$a     = preg_replace( '/[^a-z0-9\/]+/', ' ', $a );
	$a     = preg_replace( '/\s+/', ' ', trim( $a ) );
	/* v0.8.1: spójny zapis ukośnika („16a./a” == „16a /a” == „16a/a”) */
	$a     = str_replace( ' /', '/', $a );
	$a     = str_replace( '/ ', '/', $a );
	return $a;
}

/* v0.5/v0.7: klucz deduplikacji gabinetów — tytuł bazowy + znormalizowany adres */
function dp_engine01_dedupe_key( $info ) {
	return dp_engine01_base_title( $info ) . '|' . dp_engine01_address_key( $info );
}

/* v0.5: drugi klucz deduplikacji — tytuł bazowy + numer budynku (łapie duplikaty z różnym zapisem adresu) */
function dp_engine01_title_number_key( $info ) {
	$t = dp_engine01_base_title( $info );
	$a = isset( $info['address'] ) ? dp_engine01_norm( $info['address'] ) : '';
	if ( $t === '' ) {
		return '';
	}
	if ( preg_match( '/\b(\d+[a-z]?)\b/', $a, $m ) ) {
		return $t . '|' . $m[1];
	}
	return '';
}

/* v0.7: deduplikacja listy gabinetów — (1) tytuł bazowy+adres, (2) tytuł bazowy+numer, (3) ten sam adres i podobna nazwa (np. „Adent”) */
function dp_engine01_dedupe_rows( $scored ) {
	$seen = array();
	$out  = array();
	foreach ( (array) $scored as $row ) {
		if ( empty( $row['info'] ) || ! is_array( $row['info'] ) ) {
			continue;
		}
		$k1 = dp_engine01_dedupe_key( $row['info'] );
		$k2 = dp_engine01_title_number_key( $row['info'] );
		if ( isset( $seen[ $k1 ] ) || ( $k2 !== '' && isset( $seen[ $k2 ] ) ) ) {
			continue;
		}
		$ak  = dp_engine01_address_key( $row['info'] );
		$bt  = dp_engine01_base_title( $row['info'] );
		$dup = false;
		if ( $ak !== '' && $bt !== '' ) {
			foreach ( $out as $acc ) {
				if ( dp_engine01_address_key( $acc['info'] ) !== $ak ) {
					continue;
				}
				similar_text( $bt, dp_engine01_base_title( $acc['info'] ), $pct );
				if ( $pct >= 60 ) {
					$dup = true;
					break;
				}
			}
		}
		if ( $dup ) {
			continue;
		}
		$seen[ $k1 ] = true;
		if ( $k2 !== '' ) {
			$seen[ $k2 ] = true;
		}
		$out[] = $row;
	}
	return $out;
}

/* E2: powiadomienie e-mail do gabinetu — krótkie, BEZ danych medycznych i mediów (tylko link do panelu) */
function dp_engine01_notify_clinic( $lead_id, $force = false ) {
	$lead_id = (int) $lead_id;
	if ( ! $lead_id || get_post_type( $lead_id ) !== 'dp_lead' ) {
		return false;
	}
	if ( ! $force && (string) get_post_meta( $lead_id, 'dp_notify_sent', true ) === '1' ) {
		return true;
	}
	$token    = (string) get_post_meta( $lead_id, 'dp_dossier_token', true );
	$clinic   = (int) get_post_meta( $lead_id, 'dp_clinic_id', true );
	$city     = (string) get_post_meta( $lead_id, 'dp_city', true );
	$phone    = (string) get_post_meta( $lead_id, 'dp_contact_phone', true );
	$name     = (string) get_post_meta( $lead_id, 'dp_contact_name', true );
	$until    = (string) get_post_meta( $lead_id, 'dp_retention_until', true );
	$to       = '';
	$fallback = false;
	if ( $clinic ) {
		$to = sanitize_email( (string) get_post_meta( $clinic, 'owner_email', true ) );
		if ( ! is_email( $to ) ) {
			$cpost = get_post( $clinic );
			if ( $cpost ) {
				$to = sanitize_email( dp_engine01_extract( $cpost->post_content, array( 'Email', 'E-mail' ) ) );
			}
		}
	}
	if ( ! is_email( $to ) ) {
		$to       = sanitize_email( (string) get_option( 'admin_email' ) );
		$fallback = true;
	}
	if ( ! is_email( $to ) ) {
		return false;
	}
	$link    = $token !== '' ? dp_engine01_panel_url( $lead_id, $token ) : '';
	$subject = ( $fallback ? '[DentPilot — brak e-maila gabinetu] ' : '[DentPilot] ' ) . 'Nowe zgłoszenie pacjenta' . ( $city !== '' ? ' — ' . $city : '' );
	$lines   = array(
		'Dzień dobry,',
		'',
		'W DentPilot.pl pojawiło się nowe zgłoszenie pacjenta' . ( $city !== '' ? ' (miasto: ' . $city . ')' : '' ) . ' z krótkim nagraniem wideo i wywiadem.',
		'',
		'Pacjent: ' . ( $name !== '' ? $name : 'nie podano imienia' ),
		'Telefon: ' . $phone,
		'Dane dostępne do: ' . ( $until !== '' ? $until : '—' ),
		'',
		'Pełne dossier (nagranie do zatrzymywania klatek, wywiad, wstępna kwalifikacja) jest w panelu:',
		$link,
		'',
		'Link jest poufny — nie przekazuj go osobom trzecim.',
		'To wstępna informacja — nie diagnoza ani porada medyczna. Decyzję podejmuje lekarz po badaniu.',
		'',
		'— DentPilot.pl (narzędzie w fazie testów R&D)',
	);
	$sent = wp_mail( $to, $subject, implode( "\n", $lines ) );
	update_post_meta( $lead_id, 'dp_notify_sent', $sent ? '1' : '0' );
	update_post_meta( $lead_id, 'dp_notify_to', $to );
	update_post_meta( $lead_id, 'dp_notify_at', current_time( 'mysql' ) );
	if ( $fallback ) {
		update_post_meta( $lead_id, 'dp_notify_fallback', '1' );
	}
	return (bool) $sent;
}

/* E2: ffmpeg (jeśli jest) — WebM→MP4 (odtwarzanie na iPhonie) i czyszczenie metadanych */
function dp_engine01_postprocess_video( $dir, $video ) {
	$video['transcoded'] = false;
	$ff                  = dp_engine01_ffmpeg_path();
	if ( $ff === '' || empty( $video['file'] ) ) {
		return $video;
	}
	$in = trailingslashit( $dir ) . basename( (string) $video['file'] );
	if ( ! is_file( $in ) ) {
		return $video;
	}
	$out = '';
	if ( isset( $video['mime'] ) && $video['mime'] === 'video/webm' ) {
		$out = trailingslashit( $dir ) . 'video-zeby.mp4';
		$cmd = escapeshellarg( $ff ) . ' -y -loglevel error -i ' . escapeshellarg( $in ) . ' -c:v libx264 -preset veryfast -crf 28 -pix_fmt yuv420p -movflags +faststart -an -map_metadata -1 ' . escapeshellarg( $out );
		$ret = 1;
		$log = array();
		@exec( $cmd . ' 2>&1', $log, $ret );
		if ( 0 === (int) $ret && is_file( $out ) && filesize( $out ) > 10240 ) {
			@unlink( $in );
			@chmod( $out, 0600 );
			$video['file']       = basename( $out );
			$video['mime']       = 'video/mp4';
			$video['bytes']      = (int) filesize( $out );
			$video['transcoded'] = true;
		}
		return $video;
	}
	$out = trailingslashit( $dir ) . 'video-clean.mp4';
	$cmd = escapeshellarg( $ff ) . ' -y -loglevel error -i ' . escapeshellarg( $in ) . ' -c copy -map_metadata -1 -movflags +faststart ' . escapeshellarg( $out );
	$ret = 1;
	$log = array();
	@exec( $cmd . ' 2>&1', $log, $ret );
	if ( 0 === (int) $ret && is_file( $out ) && filesize( $out ) > 10240 ) {
		@unlink( $in );
		@rename( $out, $in );
		@chmod( $in, 0600 );
		$video['bytes'] = (int) filesize( $in );
	}
	if ( is_file( $out ) ) {
		@unlink( $out );
	}
	return $video;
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

/* v0.7: ceny gabinetu z treści („Cena <klucz> od: N”) — mapa klucz usługi kanonicznej => cena */
function dp_engine01_prices_from_content( $content, $service_keys = null ) {
	$map = array();
	foreach ( dp_engine01_services() as $canon => $sinfo ) {
		if ( $service_keys !== null && ! in_array( $canon, (array) $service_keys, true ) ) {
			continue;
		}
		$labels = array();
		foreach ( $sinfo['keys'] as $k ) {
			$labels[] = 'Cena ' . $k . ' od';
			$labels[] = 'Cena ' . $k;
		}
		$labels[] = 'Cena ' . $sinfo['label'] . ' od';
		$val      = dp_engine01_extract( $content, $labels );
		if ( $val !== '' ) {
			$num = (int) preg_replace( '/[^0-9]/', '', $val );
			if ( $num > 0 ) {
				$map[ $canon ] = $num;
			}
		}
	}
	return $map;
}

/* E4.5: rabaty DentPilot z cennik_widelki (wiersze {service,min,max,discount}) — mapa usługa => % (tylko 3/5/10) */
function dp_engine01_discounts_from_widelki( $widelki ) {
	$out = array();
	if ( ! is_array( $widelki ) ) {
		return $out;
	}
	foreach ( $widelki as $wrow ) {
		if ( ! is_array( $wrow ) || empty( $wrow['service'] ) ) {
			continue;
		}
		$canon = dp_engine01_canonical_services( (string) $wrow['service'] );
		$skey  = ! empty( $canon[0] ) ? $canon[0] : sanitize_key( (string) $wrow['service'] );
		$disc  = isset( $wrow['discount'] ) ? (int) $wrow['discount'] : 0;
		if ( ! in_array( $disc, array( 0, 3, 5, 10 ), true ) ) {
			$disc = 0;
		}
		if ( $skey !== '' && $disc > 0 ) {
			$out[ $skey ] = $disc;
		}
	}
	return $out;
}

/* E4.5: cena po rabacie DentPilot (zaokrąglona do złotówki) */
function dp_engine01_price_after_discount( $price, $pct ) {
	$price = (int) $price;
	$pct   = (int) $pct;
	if ( $price <= 0 ) {
		return null;
	}
	if ( $pct <= 0 ) {
		return $price;
	}
	return (int) round( $price * ( 100 - min( 100, $pct ) ) / 100 );
}

/* E4.5: filtr wyników po rabacie DentPilot — „co najmniej” X% na usługę pacjenta (3/5/10).
   Zwraca: rows (posortowane: wyższy rabat najpierw, remisy zachowują kolejność score), tier, applied, notice. */
function dp_engine01_apply_discount_filter( $rows, $tier ) {
	$tier = (int) $tier;
	$rows = array_values( (array) $rows );
	$out  = array( 'rows' => $rows, 'tier' => 0, 'applied' => false, 'notice' => '' );
	if ( ! in_array( $tier, array( 3, 5, 10 ), true ) ) {
		return $out;
	}
	$out['tier'] = $tier;
	$f           = array();
	foreach ( $rows as $row ) {
		if ( isset( $row['info']['discount_pct'] ) && (int) $row['info']['discount_pct'] >= $tier ) {
			$f[] = $row;
		}
	}
	if ( empty( $f ) ) {
		$out['notice'] = 'Brak gabinetów z rabatem co najmniej ' . $tier . '% na tę usługę — pokazujemy wszystkie dopasowane gabinety.';
		return $out;
	}
	usort(
		$f,
		function ( $a, $b ) {
			$da = isset( $a['info']['discount_pct'] ) ? (int) $a['info']['discount_pct'] : 0;
			$db = isset( $b['info']['discount_pct'] ) ? (int) $b['info']['discount_pct'] : 0;
			return $db <=> $da;
		}
	);
	$out['rows']    = $f;
	$out['applied'] = true;
	$out['notice']  = 'Gabinetów z rabatem co najmniej ' . $tier . '% na tę usługę: ' . count( $f ) . '.';
	return $out;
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
	/* v0.11: po przejęciu wizytówki NFZ czyta z meta `nfz` (checkbox w formularzu) */
	if ( (string) get_post_meta( $id, 'owner_email', true ) !== '' ) {
		$meta_nfz = trim( (string) get_post_meta( $id, 'nfz', true ) );
		if ( $meta_nfz !== '' ) {
			$nfz_raw = $meta_nfz;
		}
	}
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
	/* E2: deklarowane przez właściciela zabiegi mają pierwszeństwo nad domysłami z RPWDL */
	$declared = dp_engine01_canonical_services( get_post_meta( $id, 'dp_services_declared', true ) );
	if ( ! empty( $declared ) ) {
		$services = $declared;
	}
	$glat = (float) get_post_meta( $id, 'szerokosc_geo', true );
	$glon = (float) get_post_meta( $id, 'dlugosc_geo', true );
	$dist = null;
	if ( $lat !== null && $lon !== null && $glat && $glon ) {
		$dist = round( dp_engine01_haversine( (float) $lat, (float) $lon, $glat, $glon ), 1 );
	}
	$slot_days = (int) get_post_meta( $id, 'dp_slot_days', true );
	$partner   = (string) get_post_meta( $id, 'dp_partner', true ) === '1';
	$cashback  = (int) get_post_meta( $id, 'dp_cashback_pct', true );

	/* v0.7: ceny gabinetu — kolejność źródeł: meta cena_<klucz> > cennik_widelki (deklaracja) > treść „Cena <klucz> od” */
	$prices    = dp_engine01_prices_from_content( $content );
	$price_src = array();
	foreach ( $prices as $pk => $pv ) {
		$price_src[ $pk ] = 'content';
	}
	$widelki   = json_decode( (string) get_post_meta( $id, 'cennik_widelki', true ), true );
	$discounts = dp_engine01_discounts_from_widelki( $widelki );
	if ( is_array( $widelki ) ) {
		foreach ( $widelki as $wrow ) {
			if ( ! is_array( $wrow ) || empty( $wrow['service'] ) ) {
				continue;
			}
			$canon = dp_engine01_canonical_services( (string) $wrow['service'] );
			$skey  = ! empty( $canon[0] ) ? $canon[0] : sanitize_key( (string) $wrow['service'] );
			$pmin  = isset( $wrow['min'] ) ? (int) $wrow['min'] : 0;
			if ( $skey !== '' && $pmin > 0 ) {
				$prices[ $skey ]    = $pmin;
				$price_src[ $skey ] = 'widelki';
			}
		}
	}
	foreach ( array_keys( dp_engine01_services() ) as $skey ) {
		$mp = (int) get_post_meta( $id, 'cena_' . $skey, true );
		if ( $mp > 0 ) {
			$prices[ $skey ]    = $mp;
			$price_src[ $skey ] = 'meta';
		}
	}
	if ( empty( $prices['zachowawcza'] ) ) {
		$mk = (int) get_post_meta( $id, 'cena_konsultacja_od', true );
		if ( $mk > 0 ) {
			$prices['zachowawcza']    = $mk;
			$price_src['zachowawcza'] = 'meta';
		}
	}
	return array(
		'id'         => (int) $id,
		'title'      => get_the_title( $post ),
		'url'        => get_permalink( $post ),
		'address'    => $addr,
		'nfz'        => ( trim( $nfz_raw ) === '1' || stripos( $nfz_raw, 'tak' ) !== false ),
		'services'   => $services,
		'distance'   => $dist,
		'slot_days'  => $slot_days > 0 ? min( 90, $slot_days ) : null,
		'partner'    => $partner,
		'cashback'   => $partner ? max( 0, min( 50, $cashback ) ) : 0,
		'declared'   => ! empty( $declared ),
		'prices'     => $prices,
		'price_src'  => $price_src,
		'discounts'  => $discounts,
	);
}

/* v0.6: czysta logika filtrowania/sortowania gabinetów (testowalna bez WordPressa) */
function dp_engine01_apply_sort( $scored, $sort, $lat, $lon, $limit, $offset = 0 ) {
	$limit  = max( 1, (int) $limit );
	$offset = max( 0, (int) $offset );
	$sort   = in_array( $sort, array( 'best', 'nfz', 'distance', 'price' ), true ) ? $sort : 'best';
	$rows   = array_values( (array) $scored );
	$out    = array( 'rows' => array(), 'notice' => '', 'sort' => $sort, 'total' => 0 );
	if ( $sort === 'best' ) {
		$out['total'] = count( $rows );
		$out['rows']  = array_slice( $rows, $offset, $limit );
		return $out;
	}
	$filtered = array();
	if ( $sort === 'nfz' ) {
		foreach ( $rows as $row ) {
			if ( ! empty( $row['info']['nfz'] ) ) {
				$filtered[] = $row;
			}
		}
		if ( empty( $filtered ) ) {
			$out['notice'] = 'Brak gabinetów z umową NFZ w tym mieście — pokazujemy gabinety rekomendowane.';
		} elseif ( count( $filtered ) < $limit ) {
			$out['notice'] = 'W tym mieście mamy ' . count( $filtered ) . ' gabinet(y) z umową NFZ.';
		}
	} elseif ( $sort === 'price' ) {
		foreach ( $rows as $row ) {
			if ( isset( $row['info']['price_from'] ) && $row['info']['price_from'] !== null ) {
				$filtered[] = $row;
			}
		}
		if ( empty( $filtered ) ) {
			$out['notice'] = 'Gabinety nie mają podanych cen — pokazujemy gabinety rekomendowane.';
		} else {
			usort(
				$filtered,
				function ( $a, $b ) {
					$pa = (int) $a['info']['price_from'];
					$pb = (int) $b['info']['price_from'];
					if ( $pa === $pb ) {
						$qa = isset( $a['score'] ) ? (int) $a['score'] : 0;
						$qb = isset( $b['score'] ) ? (int) $b['score'] : 0;
						return $qb <=> $qa;
					}
					return $pa <=> $pb;
				}
			);
			$first_p = (int) $filtered[0]['info']['price_from'];
			$last_p  = (int) $filtered[ count( $filtered ) - 1 ]['info']['price_from'];
			if ( $first_p === $last_p && count( $filtered ) > 1 ) {
				$out['notice'] = 'Ceny gabinetów są jednakowe (widełki regionalne) — sortowanie po cenie zadziała, gdy gabinety podadzą własne ceny.';
			}
		}
	} elseif ( $lat === null || $lon === null ) {
		$out['notice'] = 'Aby sortować po odległości, zezwól na dostęp do lokalizacji.';
	} else {
		foreach ( $rows as $row ) {
			if ( isset( $row['info']['distance'] ) && $row['info']['distance'] !== null ) {
				$filtered[] = $row;
			}
		}
		if ( empty( $filtered ) ) {
			$out['notice'] = 'Brak danych o położeniu gabinetów w tym mieście.';
		} else {
			usort(
				$filtered,
				function ( $a, $b ) {
					return (float) $a['info']['distance'] <=> (float) $b['info']['distance'];
				}
			);
		}
	}
	if ( ! empty( $filtered ) ) {
		$out['total'] = count( $filtered );
		$out['rows']  = array_slice( $filtered, $offset, $limit );
	}
	return $out;
}

function dp_engine01_find_cabinets( $city, $service_keys, $want_nfz = false, $lat = null, $lon = null, $limit = 5, $sort = 'best', $offset = 0, $min_discount = 0 ) {
	$out       = array( 'cabinets' => array(), 'city_label' => '', 'notice' => '', 'fallback' => false, 'sort' => 'best', 'total' => 0, 'nfz_total' => 0, 'has_more' => false, 'offset' => 0, 'limit' => 5, 'discount_tier' => 0 );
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
		/* v0.7: cena gabinetu dla usługi pacjenta (pierwszy dopasowany klucz z ceną) */
		$price_from   = null;
		$price_source = '';
		foreach ( (array) $service_keys as $want ) {
			if ( isset( $info['prices'][ $want ] ) && (int) $info['prices'][ $want ] > 0 ) {
				$price_from   = (int) $info['prices'][ $want ];
				$price_source = isset( $info['price_src'][ $want ] ) ? (string) $info['price_src'][ $want ] : 'content';
				break;
			}
		}
		$info['price_from']   = $price_from;
		$info['price_source'] = $price_source;
		/* E4.5: rabat DentPilot (tylko gabinety partnerskie) — najpierw usługa pacjenta, potem fallback dp_cashback_pct */
		$discount_pct = 0;
		if ( ! empty( $info['partner'] ) ) {
			foreach ( (array) $service_keys as $want ) {
				if ( ! empty( $info['discounts'][ $want ] ) ) {
					$discount_pct = (int) $info['discounts'][ $want ];
					break;
				}
			}
			if ( $discount_pct <= 0 && ! empty( $info['cashback'] ) ) {
				$discount_pct = (int) $info['cashback'];
			}
		}
		$info['discount_pct'] = $discount_pct;
		$info['price_after']  = ( $price_from !== null && $discount_pct > 0 ) ? dp_engine01_price_after_discount( $price_from, $discount_pct ) : null;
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
	$picked    = array();
	$scored    = dp_engine01_dedupe_rows( $scored );
	$limit     = max( 1, min( 20, (int) $limit ) );
	$offset    = max( 0, (int) $offset );
	/* E4.5: filtr rabatu DentPilot (co najmniej X%) — przed sortowaniem i paginacją */
	$dfilter = dp_engine01_apply_discount_filter( $scored, $min_discount );
	if ( $dfilter['tier'] > 0 ) {
		$scored               = $dfilter['rows'];
		$out['discount_tier'] = (int) $dfilter['tier'];
		if ( $dfilter['notice'] !== '' ) {
			$out['notice'] = $dfilter['notice'];
		}
	}
	$nfz_total = 0;
	foreach ( $scored as $row ) {
		if ( ! empty( $row['info']['nfz'] ) ) {
			$nfz_total++;
		}
	}
	$out['nfz_total'] = $nfz_total;
	$out['offset']    = $offset;
	$out['limit']     = $limit;
	$sort             = in_array( $sort, array( 'best', 'nfz', 'slot', 'distance', 'price' ), true ) ? $sort : 'best';
	$out['sort']      = $sort;

	/* v0.6/v0.7: sortowanie/filtrowanie w czystej funkcji (dp_engine01_apply_sort) + stronicowanie offset/limit */
	if ( $sort !== 'best' ) {
		$sorted       = dp_engine01_apply_sort( $scored, $sort, $lat, $lon, $limit, $offset );
		$out['total'] = isset( $sorted['total'] ) ? (int) $sorted['total'] : count( $scored );
		if ( ! empty( $sorted['rows'] ) ) {
			if ( $sorted['notice'] !== '' ) {
				$out['notice'] = $sorted['notice'];
			}
			foreach ( $sorted['rows'] as $row ) {
				$picked[] = $row['info'];
			}
			$out['cabinets'] = $picked;
			$out['has_more'] = ( $offset + count( $picked ) ) < $out['total'];
			return $out;
		}
		if ( $offset > 0 ) {
			$out['cabinets'] = array();
			$out['has_more'] = false;
			return $out;
		}
		if ( $sorted['notice'] !== '' ) {
			$out['notice'] = $sorted['notice'];
		}
	}

	/* best: najpierw gabinety trafione usługą, potem pozostałe (fallback) — z paginacją */
	$ordered       = array();
	$matched_total = 0;
	foreach ( $scored as $row ) {
		if ( $row['matched'] ) {
			$ordered[] = $row;
			$matched_total++;
		}
	}
	foreach ( $scored as $row ) {
		if ( ! $row['matched'] ) {
			$ordered[] = $row;
		}
	}
	$out['total'] = count( $ordered );
	$page         = array_slice( $ordered, $offset, $limit );
	foreach ( $page as $row ) {
		$picked[] = $row['info'];
	}
	$out['cabinets'] = $picked;
	$out['has_more'] = ( $offset + count( $picked ) ) < $out['total'];
	if ( ! empty( $page ) && ( $offset + count( $page ) ) > $matched_total ) {
		$out['fallback'] = true;
		if ( $out['notice'] === '' ) {
			$out['notice'] = 'Nie wszystkie gabinety mają zadeklarowaną usługę — potwierdź zakres usług telefonicznie.';
		}
	}
	return $out;
}


/* -------------------------------------------------------------------------
 * 5. Warstwa AJAX: triage (bez zapisu), miasta (geo + wyszukiwarka),
 *    submit (dossier: wideo + poster + klatki — dopiero po zgodach)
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
	$sort   = ( isset( $_POST['sort'] ) && ! is_array( $_POST['sort'] ) ) ? sanitize_key( wp_unslash( $_POST['sort'] ) ) : 'best';
	$limit  = ( isset( $_POST['limit'] ) && is_numeric( $_POST['limit'] ) ) ? (int) $_POST['limit'] : 5;
	$offset = ( isset( $_POST['offset'] ) && is_numeric( $_POST['offset'] ) ) ? (int) $_POST['offset'] : 0;
	$min_disc = ( isset( $_POST['discount'] ) && is_numeric( $_POST['discount'] ) ) ? (int) $_POST['discount'] : 0;
	if ( $limit < 1 ) {
		$limit = 5;
	}
	if ( $limit > 20 ) {
		$limit = 20;
	}
	if ( $offset < 0 ) {
		$offset = 0;
	}

	$cab = array( 'cabinets' => array(), 'city_label' => '', 'notice' => '', 'fallback' => false, 'sort' => $sort, 'total' => 0, 'nfz_total' => 0, 'has_more' => false, 'offset' => $offset, 'limit' => $limit, 'discount_tier' => 0 );
	if ( empty( $result['red_flag'] ) ) {
		$cab = dp_engine01_find_cabinets( $in['city'], $result['service_keys'], ! empty( $in['nfz'] ), $lat, $lon, $limit, $sort, $offset, $min_disc );
		/* v0.12 (v0.14): licznik wyświetleń gabinetów w wynikach triage (panel kliniki) */
		if ( function_exists( 'dp_clinic01_bump' ) && ! empty( $cab['cabinets'] ) ) {
			foreach ( $cab['cabinets'] as $cb ) {
				if ( ! empty( $cb['id'] ) ) {
					dp_clinic01_bump( (int) $cb['id'], 'results' );
				}
			}
		}
	}

	wp_send_json_success(
		array(
			'triage'     => $result,
			'city_label' => $cab['city_label'],
			'notice'     => $cab['notice'],
			'cabinets'   => $cab['cabinets'],
			'sort'       => isset( $cab['sort'] ) ? $cab['sort'] : 'best',
			'total'      => isset( $cab['total'] ) ? (int) $cab['total'] : 0,
			'nfz_total'  => isset( $cab['nfz_total'] ) ? (int) $cab['nfz_total'] : 0,
			'has_more'   => ! empty( $cab['has_more'] ),
			'offset'     => isset( $cab['offset'] ) ? (int) $cab['offset'] : $offset,
			'limit'      => isset( $cab['limit'] ) ? (int) $cab['limit'] : $limit,
			'discount_tier' => isset( $cab['discount_tier'] ) ? (int) $cab['discount_tier'] : 0,
		)
	);
}

/* v0.5: przekazanie wywiadu z komputera na telefon (QR) — krótkotrwały transient 15 min, bez PII */
add_action( 'wp_ajax_dp_engine01_handoff_set', 'dp_engine01_ajax_handoff_set' );
add_action( 'wp_ajax_nopriv_dp_engine01_handoff_set', 'dp_engine01_ajax_handoff_set' );
function dp_engine01_ajax_handoff_set() {
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'handoff', 30, MINUTE_IN_SECONDS );
	$code = preg_replace( '/[^A-Za-z0-9]/', '', dp_engine01_post_val( 'handoff', 40 ) );
	if ( strlen( $code ) < 6 ) {
		wp_send_json_error( array( 'message' => 'Brak kodu sesji.' ), 400 );
	}
	$in = dp_engine01_read_interview();
	set_transient( 'dp_eng01_ho_' . md5( $code ), $in, 15 * MINUTE_IN_SECONDS );
	wp_send_json_success( array( 'saved' => true ) );
}

add_action( 'wp_ajax_dp_engine01_handoff_get', 'dp_engine01_ajax_handoff_get' );
add_action( 'wp_ajax_nopriv_dp_engine01_handoff_get', 'dp_engine01_ajax_handoff_get' );
function dp_engine01_ajax_handoff_get() {
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'handoff', 30, MINUTE_IN_SECONDS );
	$code = preg_replace( '/[^A-Za-z0-9]/', '', dp_engine01_post_val( 'handoff', 40 ) );
	if ( strlen( $code ) < 6 ) {
		wp_send_json_error( array( 'message' => 'Brak kodu sesji.' ), 400 );
	}
	$key = 'dp_eng01_ho_' . md5( $code );
	$in  = get_transient( $key );
	if ( ! is_array( $in ) ) {
		wp_send_json_success( array( 'found' => false ) );
	}
	delete_transient( $key );
	$term = get_term_by( 'slug', (string) $in['city'], 'miasto' );
	wp_send_json_success(
		array(
			'found'      => true,
			'interview'  => $in,
			'city_label' => ( $term && ! is_wp_error( $term ) ) ? $term->name : '',
		)
	);
}

/* Miasta: lista terminów taksonomii `miasto` (cache 1 h) + normalizacja (bez polskich znaków) */
function dp_engine01_city_terms() {
	$cached = get_transient( 'dp_eng01_city_terms' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'miasto',
			'hide_empty' => false,
			'number'     => 0,
		)
	);
	$out = array();
	if ( is_array( $terms ) && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$out[] = array( 'slug' => $t->slug, 'name' => $t->name, 'count' => (int) $t->count );
		}
	}
	set_transient( 'dp_eng01_city_terms', $out, HOUR_IN_SECONDS );
	return $out;
}

function dp_engine01_norm( $s ) {
	$s = function_exists( 'remove_accents' ) ? remove_accents( (string) $s ) : (string) $s;
	return mb_strtolower( trim( $s ), 'UTF-8' );
}

add_action( 'wp_ajax_dp_engine01_city_search', 'dp_engine01_ajax_city_search' );
add_action( 'wp_ajax_nopriv_dp_engine01_city_search', 'dp_engine01_ajax_city_search' );
function dp_engine01_ajax_city_search() {
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'city', 90, MINUTE_IN_SECONDS );
	$q = dp_engine01_norm( dp_engine01_post_val( 'q', 60 ) );
	if ( mb_strlen( $q, 'UTF-8' ) < 2 ) {
		wp_send_json_success( array( 'items' => array() ) );
	}
	$items = array();
	foreach ( dp_engine01_city_terms() as $t ) {
		$n      = dp_engine01_norm( $t['name'] );
		$slug_n = dp_engine01_norm( str_replace( '-', ' ', $t['slug'] ) );
		$pos    = strpos( $n, $q );
		if ( $pos === false && strpos( $slug_n, $q ) === false ) {
			continue;
		}
		$items[] = array(
			'slug'  => $t['slug'],
			'name'  => $t['name'],
			'count' => $t['count'],
			'rank'  => ( $pos === 0 ) ? 0 : 1,
		);
	}
	usort(
		$items,
		function ( $a, $b ) {
			if ( $a['rank'] !== $b['rank'] ) {
				return $a['rank'] <=> $b['rank'];
			}
			if ( $a['count'] !== $b['count'] ) {
				return $b['count'] <=> $a['count'];
			}
			return strcmp( $a['name'], $b['name'] );
		}
	);
	wp_send_json_success( array( 'items' => array_slice( $items, 0, 10 ) ) );
}

/* Najbliższe miasto na podstawie współrzędnych (najbliższa placówka z meta geo; cache 1 h) */
add_action( 'wp_ajax_dp_engine01_locate', 'dp_engine01_ajax_locate' );
add_action( 'wp_ajax_nopriv_dp_engine01_locate', 'dp_engine01_ajax_locate' );
function dp_engine01_ajax_locate() {
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'locate', 20, MINUTE_IN_SECONDS );
	$lat = ( isset( $_POST['lat'] ) && is_numeric( $_POST['lat'] ) ) ? (float) $_POST['lat'] : null;
	$lon = ( isset( $_POST['lon'] ) && is_numeric( $_POST['lon'] ) ) ? (float) $_POST['lon'] : null;
	if ( $lat === null || $lon === null || abs( $lat ) > 90 || abs( $lon ) > 180 ) {
		wp_send_json_error( array( 'message' => 'Brak poprawnych współrzędnych.' ), 400 );
	}
	$key    = 'dp_eng01_loc_' . md5( round( $lat, 2 ) . '_' . round( $lon, 2 ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		wp_send_json_success( $cached );
	}
	$ids       = get_posts(
		array(
			'post_type'      => 'placowka',
			'post_status'    => 'publish',
			'posts_per_page' => 600,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array( 'key' => 'szerokosc_geo', 'compare' => 'EXISTS' ),
				array( 'key' => 'dlugosc_geo', 'compare' => 'EXISTS' ),
			),
		)
	);
	$best      = 0;
	$best_dist = null;
	foreach ( $ids as $id ) {
		$glat = (float) get_post_meta( $id, 'szerokosc_geo', true );
		$glon = (float) get_post_meta( $id, 'dlugosc_geo', true );
		if ( ! $glat || ! $glon ) {
			continue;
		}
		$d = dp_engine01_haversine( $lat, $lon, $glat, $glon );
		if ( $best_dist === null || $d < $best_dist ) {
			$best_dist = $d;
			$best      = (int) $id;
		}
	}
	$out = array( 'city' => '', 'city_label' => '', 'distance' => null );
	if ( $best ) {
		$terms = wp_get_post_terms( $best, 'miasto', array( 'fields' => 'all' ) );
		if ( is_array( $terms ) && ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			$out['city']       = $terms[0]->slug;
			$out['city_label'] = $terms[0]->name;
		}
		$out['distance'] = round( (float) $best_dist, 1 );
	}
	set_transient( $key, $out, HOUR_IN_SECONDS );
	wp_send_json_success( $out );
}

/* Zapis obrazu (poster/klatka) do katalogu prywatnego: walidacja + ponowne kodowanie (bez EXIF) */
function dp_engine01_store_image( $file, $basename, $dir ) {
	$basename = preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $basename ) );
	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'dp_upload', 'Nieprawidłowy plik obrazu.' );
	}
	if ( (int) $file['size'] > 5 * MB_IN_BYTES ) {
		return new WP_Error( 'dp_upload', 'Obraz jest za duży (maks. 5 MB).' );
	}
	$info = @getimagesize( $file['tmp_name'] );
	if ( ! $info || ! in_array( (int) $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) ) {
		return new WP_Error( 'dp_upload', 'Dozwolone są tylko obrazy JPG/PNG/WebP.' );
	}
	if ( (int) $info[0] < 200 || (int) $info[1] < 200 ) {
		return new WP_Error( 'dp_upload', 'Obraz ma zbyt niską rozdzielczość.' );
	}
	$editor = wp_get_image_editor( $file['tmp_name'] );
	if ( is_wp_error( $editor ) ) {
		return new WP_Error( 'dp_upload', 'Nie udało się przetworzyć obrazu po stronie serwera.' );
	}
	$size = $editor->get_size();
	if ( ! empty( $size['width'] ) && ( $size['width'] > 1920 || $size['height'] > 1920 ) ) {
		$editor->resize( 1920, 1920, false );
	}
	$editor->set_quality( 85 );
	$dest  = trailingslashit( $dir ) . $basename . '.jpg';
	$saved = $editor->save( $dest, 'image/jpeg' );
	if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
		return new WP_Error( 'dp_upload', 'Nie udało się zapisać obrazu.' );
	}
	@chmod( $saved['path'], 0600 );
	return array(
		'file'   => basename( $saved['path'] ),
		'bytes'  => (int) @filesize( $saved['path'] ),
		'width'  => (int) ( $saved['width'] ?? 0 ),
		'height' => (int) ( $saved['height'] ?? 0 ),
	);
}

/* Zapis nagrania wideo do katalogu prywatnego: rozmiar, MIME (finfo) + magic bytes (EBML/ftyp) */
function dp_engine01_store_video( $file, $dir ) {
	if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'dp_upload', 'Nieprawidłowy plik wideo.' );
	}
	$max_mb = (int) apply_filters( 'dp_engine01_video_max_mb', 60 );
	if ( $max_mb < 5 ) {
		$max_mb = 5;
	}
	if ( (int) $file['size'] > $max_mb * MB_IN_BYTES ) {
		return new WP_Error( 'dp_upload', 'Nagranie jest za duże (maks. ' . $max_mb . ' MB).' );
	}
	if ( (int) $file['size'] < 2048 ) {
		return new WP_Error( 'dp_upload', 'Nagranie jest zbyt krótkie lub uszkodzone.' );
	}
	$head    = (string) @file_get_contents( $file['tmp_name'], false, null, 0, 16 );
	$is_webm = ( strpos( $head, "\x1A\x45\xDF\xA3" ) === 0 );
	$is_mp4  = ( strpos( $head, 'ftyp' ) !== false );
	if ( ! $is_webm && ! $is_mp4 ) {
		return new WP_Error( 'dp_upload', 'Dozwolone są tylko nagrania WebM/MP4.' );
	}
	$mime = '';
	if ( function_exists( 'finfo_open' ) ) {
		$finfo = @finfo_open( FILEINFO_MIME_TYPE );
		if ( $finfo ) {
			$mime = (string) @finfo_file( $finfo, $file['tmp_name'] );
			@finfo_close( $finfo );
		}
	}
	if ( $mime !== '' && strpos( $mime, 'video/' ) !== 0 && strpos( $mime, 'application/octet-stream' ) !== 0 ) {
		return new WP_Error( 'dp_upload', 'Nieprawidłowy typ pliku wideo.' );
	}
	$ext  = $is_webm ? 'webm' : 'mp4';
	$dest = trailingslashit( $dir ) . 'video-zeby.' . $ext;
	if ( ! @move_uploaded_file( $file['tmp_name'], $dest ) ) {
		return new WP_Error( 'dp_upload', 'Nie udało się zapisać nagrania.' );
	}
	@chmod( $dest, 0600 );
	return array(
		'file'  => basename( $dest ),
		'mime'  => $is_webm ? 'video/webm' : 'video/mp4',
		'bytes' => (int) @filesize( $dest ),
	);
}

add_action( 'wp_ajax_dp_engine01_submit', 'dp_engine01_ajax_submit' );
add_action( 'wp_ajax_nopriv_dp_engine01_submit', 'dp_engine01_ajax_submit' );
function dp_engine01_ajax_submit() {
	/* v0.2.1: gdy POST przekroczy post_max_size, PHP opróżnia $_POST/$_FILES — czytelny komunikat zamiast „sesja wygasła” */
	$post_max = dp_engine01_ini_bytes( ini_get( 'post_max_size' ) );
	$cont_len = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
	if ( $post_max > 0 && $cont_len > $post_max ) {
		wp_send_json_error( array( 'message' => 'Nagranie przekracza limit serwera (post_max_size = ' . ini_get( 'post_max_size' ) . '). Skróć nagranie lub zwiększ limit na hostingu.' ), 413 );
	}
	dp_engine01_verify_nonce();
	dp_engine01_rate_limit( 'submit', (int) apply_filters( 'dp_engine01_submit_limit', 10 ), HOUR_IN_SECONDS );

	if ( ! empty( $_POST['dp_hp'] ) ) {
		wp_send_json_error( array( 'message' => 'Żądanie odrzucone.' ), 400 );
	}
	$consent_contact = dp_engine01_post_bool( 'consent_contact' );
	$consent_photos  = dp_engine01_post_bool( 'consent_photos' );
	if ( ! $consent_contact || ! $consent_photos ) {
		wp_send_json_error( array( 'message' => 'Wymagane są obie zgody (kontakt oraz udostępnienie nagrania i dossier gabinetowi).' ), 400 );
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

	if ( empty( $_FILES['dp_video'] ) || ! isset( $_FILES['dp_video']['error'] ) || (int) $_FILES['dp_video']['error'] === UPLOAD_ERR_NO_FILE ) {
		dp_engine01_rm_dir( $paths['dir'] );
		wp_send_json_error( array( 'message' => 'Brak nagrania — wróć do kroku 1 i nagraj film.' ), 400 );
	}
	$video = dp_engine01_store_video( $_FILES['dp_video'], $paths['dir'] );
	if ( is_wp_error( $video ) ) {
		dp_engine01_rm_dir( $paths['dir'] );
		wp_send_json_error( array( 'message' => $video->get_error_message() ), 400 );
	}
	$video = dp_engine01_postprocess_video( $paths['dir'], $video );

	if ( empty( $_FILES['dp_poster'] ) || ! isset( $_FILES['dp_poster']['error'] ) || (int) $_FILES['dp_poster']['error'] === UPLOAD_ERR_NO_FILE ) {
		dp_engine01_rm_dir( $paths['dir'] );
		wp_send_json_error( array( 'message' => 'Brak klatki nagrania (poster) — nagraj film ponownie.' ), 400 );
	}
	$poster = dp_engine01_store_image( $_FILES['dp_poster'], 'poster-zeby', $paths['dir'] );
	if ( is_wp_error( $poster ) ) {
		dp_engine01_rm_dir( $paths['dir'] );
		wp_send_json_error( array( 'message' => $poster->get_error_message() ), 400 );
	}

	/* v0.4: bez wyciągania klatek — tylko poster (lekarz sam zatrzymuje wideo w dowolnym miejscu) */
	$meta = json_decode( isset( $_POST['media_meta'] ) && ! is_array( $_POST['media_meta'] ) ? wp_unslash( $_POST['media_meta'] ) : '', true );
	if ( ! is_array( $meta ) ) {
		$meta = array();
	}

	$qc    = array();
	$raw_qc = isset( $_POST['qc_video'] ) && ! is_array( $_POST['qc_video'] ) ? json_decode( wp_unslash( $_POST['qc_video'] ), true ) : null;
	if ( is_array( $raw_qc ) ) {
		$qc = array(
			'ok'        => ! empty( $raw_qc['ok'] ),
			'issues'    => isset( $raw_qc['issues'] ) ? array_values( array_map( 'sanitize_key', array_slice( (array) $raw_qc['issues'], 0, 8 ) ) ) : array(),
			'duration'  => isset( $raw_qc['duration'] ) ? round( (float) $raw_qc['duration'], 2 ) : null,
			'scenario'  => isset( $raw_qc['scenario'] ) ? sanitize_key( $raw_qc['scenario'] ) : '',
			'self_ok'   => ! empty( $raw_qc['self_ok'] ),
			'phases_ok' => ! empty( $raw_qc['phases_ok'] ),
			'samples'   => array(),
		);
		$raw_samples = isset( $raw_qc['samples'] ) ? $raw_qc['samples'] : ( isset( $raw_qc['frames'] ) ? $raw_qc['frames'] : array() );
		if ( is_array( $raw_samples ) ) {
			foreach ( array_slice( $raw_samples, 0, 30 ) as $rf ) {
				if ( ! is_array( $rf ) ) {
					continue;
				}
				$qc['samples'][] = array(
					't'          => isset( $rf['t'] ) ? round( (float) $rf['t'], 2 ) : null,
					'brightness' => isset( $rf['brightness'] ) ? (int) $rf['brightness'] : 0,
					'sharpness'  => isset( $rf['sharpness'] ) ? (int) $rf['sharpness'] : 0,
					'ok'         => ! empty( $rf['ok'] ),
				);
			}
		}
	}

	/* v0.13 (Etap A): obserwacje ze skanu twarzy (kamera przednia; do serwera trafiają tylko liczby) */
	$face_obs = array();
	if ( isset( $_POST['face_obs'] ) && ! is_array( $_POST['face_obs'] ) ) {
		$face_obs = dp_engine01_face_obs( json_decode( wp_unslash( $_POST['face_obs'] ), true ) );
	}

	$session        = preg_replace( '/[^a-zA-Z0-9\-]/', '', dp_engine01_post_val( 'session_id', 64 ) );
	$retention_days = dp_engine01_retention_days();
	$now            = current_time( 'mysql' );
	$until          = date( 'Y-m-d H:i:s', strtotime( $now ) + ( $retention_days * DAY_IN_SECONDS ) );

	$term       = get_term_by( 'slug', $in['city'], 'miasto' );
	$city_label = ( $term && ! is_wp_error( $term ) ) ? $term->name : $in['city'];

	$source = isset( $meta['source'] ) ? sanitize_key( $meta['source'] ) : 'browser';
	if ( ! in_array( $source, array( 'browser', 'upload' ), true ) ) {
		$source = 'browser';
	}
	$duration = isset( $meta['duration'] ) ? round( (float) $meta['duration'], 2 ) : null;
	$width    = isset( $meta['width'] ) ? (int) $meta['width'] : 0;
	$height   = isset( $meta['height'] ) ? (int) $meta['height'] : 0;
	$scenario = dp_engine01_scenario_id( $in );

	$media = array(
		'type'       => 'video',
		'source'     => $source,
		'file'       => $video['file'],
		'mime'       => $video['mime'],
		'bytes'      => $video['bytes'],
		'duration_s' => $duration,
		'width'      => $width,
		'height'     => $height,
		'poster'     => $poster['file'],
		'scenario'   => $scenario,
		'transcoded' => ! empty( $video['transcoded'] ),
		'qc'         => $qc,
	);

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

	/* E4.5: rabat DentPilot wybranego gabinetu dla usługi pacjenta (do dossier/panelu/raportu) */
	$chosen_info = dp_engine01_placowka_info( $clinic->ID );
	$chosen_disc = 0;
	if ( $chosen_info && ! empty( $chosen_info['partner'] ) ) {
		foreach ( (array) $triage['service_keys'] as $want ) {
			if ( ! empty( $chosen_info['discounts'][ $want ] ) ) {
				$chosen_disc = (int) $chosen_info['discounts'][ $want ];
				break;
			}
		}
		if ( $chosen_disc <= 0 && ! empty( $chosen_info['cashback'] ) ) {
			$chosen_disc = (int) $chosen_info['cashback'];
		}
	}

	$token   = wp_generate_password( 40, false, false );
	$dossier = array(
		'version'         => DP_ENGINE01_VERSION,
		'created_at'      => $now,
		'session_id'      => $session,
		'city'            => $in['city'],
		'city_label'      => $city_label,
		'interview'       => $in,
		'scenario'        => $scenario,
		'triage'          => $triage,
		'procedure'       => $triage['procedure'],
		'price'           => $triage['price'],
		'partner_discount' => array(
			'pct'           => (int) $chosen_disc,
			'service_label' => $triage['service_label'],
		),
		'media'           => $media,
		'observations'    => $face_obs,
		'consents'        => array(
			'contact'      => true,
			'media_share'  => true,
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
	update_post_meta( $lead_id, 'dp_media_json', wp_slash( wp_json_encode( $media, JSON_UNESCAPED_UNICODE ) ) );
	update_post_meta( $lead_id, 'dp_session', $session );
	update_post_meta( $lead_id, 'dp_city', $city_label );
	update_post_meta( $lead_id, 'dp_service', $triage['service_label'] );
	update_post_meta( $lead_id, 'dp_urgency', $triage['urgency'] );
	update_post_meta( $lead_id, 'dp_partner_discount', (int) $chosen_disc );
	update_post_meta( $lead_id, 'dp_clinic_id', (int) $clinic->ID );
	update_post_meta( $lead_id, 'dp_contact_name', $name );
	update_post_meta( $lead_id, 'dp_contact_phone', $phone );
	update_post_meta( $lead_id, 'dp_contact_email', $email );
	update_post_meta( $lead_id, 'dp_consent_contact_at', $now );
	update_post_meta( $lead_id, 'dp_consent_media_at', $now );
	update_post_meta( $lead_id, 'dp_retention_until', $until );
	update_post_meta( $lead_id, 'dp_ip_hash', wp_hash( dp_engine01_client_ip() ) );

	/* v0.4: kaskada sekwencyjna — kolejka gabinetów (wybrany pierwszy) + timeout + token pacjenta */
	$patient_token = wp_generate_password( 32, false, false );
	$queue         = array( (int) $clinic->ID );
	$cand          = dp_engine01_find_cabinets( $in['city'], $triage['service_keys'], ! empty( $in['nfz'] ), null, null, 8 );
	if ( ! empty( $cand['cabinets'] ) && is_array( $cand['cabinets'] ) ) {
		foreach ( $cand['cabinets'] as $cc ) {
			if ( ! empty( $cc['id'] ) && ! in_array( (int) $cc['id'], $queue, true ) ) {
				$queue[] = (int) $cc['id'];
			}
		}
	}
	$timeout_min = dp_engine01_escalation_minutes( $triage['urgency'] );
	$timeout_at  = date( 'Y-m-d H:i:s', strtotime( $now ) + ( $timeout_min * MINUTE_IN_SECONDS ) );
	update_post_meta( $lead_id, 'dp_patient_token', $patient_token );
	update_post_meta( $lead_id, 'dp_dispatch_status', 'wyslane' );
	update_post_meta( $lead_id, 'dp_queue', wp_json_encode( array_slice( $queue, 0, 8 ) ) );
	update_post_meta( $lead_id, 'dp_queue_index', 0 );
	update_post_meta( $lead_id, 'dp_timeout_at', $timeout_at );

	/* E2: powiadomienie e-mail (krótkie + link do panelu; brak SMTP nie blokuje zapisu dossier) */
	if ( apply_filters( 'dp_engine01_notify', true, $lead_id ) ) {
		dp_engine01_notify_clinic( $lead_id );
	}

	wp_send_json_success(
		array(
			'ref'             => 'DP-' . $lead_id . '-' . strtoupper( substr( preg_replace( '/[^a-zA-Z0-9]/', '', $session ), 0, 6 ) ),
			'retention_until' => $until,
			'clinic'          => array( 'title' => get_the_title( $clinic ), 'url' => get_permalink( $clinic ) ),
			'status_url'      => home_url( '/analiza-ai/status/' ) . '?lead=' . (int) $lead_id . '&k=' . rawurlencode( $patient_token ),
			'message'         => 'Nagranie i dossier zapisane prywatnie. Wybrany gabinet skontaktuje się telefonicznie w sprawie terminu. Zgody możesz wycofać — dossier zostanie usunięte.',
		)
	);
}





/* -------------------------------------------------------------------------
 * 6. Podgląd dossier dla gabinetu: token + noindex + audyt + HTTP Range
 *    what=json|video|poster|frame-N|report (+ legacy what=zeby)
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
	if ( $what === 'report' ) {
		header( 'Content-Type: text/html; charset=utf-8' );
		echo dp_engine01_report_html( $lead, $token );
		exit;
	}

	$paths = dp_engine01_private_dir( (string) get_post_meta( $lead, 'dp_dossier_dir', true ) );
	$media = json_decode( (string) get_post_meta( $lead, 'dp_media_json', true ), true );
	if ( is_array( $media ) ) {
		if ( $what === 'video' && ! empty( $media['file'] ) ) {
			$file = $paths['dir'] . '/' . basename( (string) $media['file'] );
			if ( is_file( $file ) ) {
				dp_engine01_stream_file( $file, isset( $media['mime'] ) ? (string) $media['mime'] : 'video/webm', basename( $file ) );
			}
		} elseif ( $what === 'poster' && ! empty( $media['poster'] ) ) {
			$file = $paths['dir'] . '/' . basename( (string) $media['poster'] );
			if ( is_file( $file ) ) {
				dp_engine01_send_image( $file, 'poster-zeby.jpg' );
			}
		} elseif ( preg_match( '/^frame-(\d+)$/', $what, $fm ) ) {
			$idx = (int) $fm[1];
			if ( isset( $media['frames'][ $idx ]['file'] ) ) {
				$file = $paths['dir'] . '/' . basename( (string) $media['frames'][ $idx ]['file'] );
				if ( is_file( $file ) ) {
					dp_engine01_send_image( $file, 'klatka-' . $idx . '.jpg' );
				}
			}
		}
		wp_die( 'Brak pliku.', 'Brak pliku', array( 'response' => 404 ) );
	}

	/* Legacy v0.1: zdjęcia w `dp_photos_json` (what=zeby|dziasla|gardlo) */
	$photos = json_decode( (string) get_post_meta( $lead, 'dp_photos_json', true ), true );
	if ( is_array( $photos ) && ! empty( $photos[ $what ]['file'] ) ) {
		$file = $paths['dir'] . '/' . basename( (string) $photos[ $what ]['file'] );
		if ( is_file( $file ) ) {
			dp_engine01_send_image( $file, $what . '.jpg' );
		}
	}
	wp_die( 'Brak zasobu.', 'Brak zasobu', array( 'response' => 404 ) );
}

function dp_engine01_send_image( $file, $name ) {
	header( 'Content-Type: image/jpeg' );
	header( 'Content-Disposition: inline; filename="' . preg_replace( '/[^a-z0-9\-\.]/i', '', (string) $name ) . '"' );
	header( 'Content-Length: ' . (string) filesize( $file ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $file );
	exit;
}

/* Stream pliku z obsługą HTTP Range (206) — warunek zatrzymywania klatki w <video> */
function dp_engine01_stream_file( $file, $mime, $name ) {
	$size = (int) @filesize( $file );
	if ( $size <= 0 ) {
		wp_die( 'Brak pliku.', 'Brak pliku', array( 'response' => 404 ) );
	}
	$start = 0;
	$end   = $size - 1;
	$range = isset( $_SERVER['HTTP_RANGE'] ) ? (string) $_SERVER['HTTP_RANGE'] : '';
	if ( $range !== '' && preg_match( '/bytes=(\d*)-(\d*)/', $range, $m ) ) {
		if ( $m[1] !== '' ) {
			$start = (int) $m[1];
		} elseif ( $m[2] !== '' ) {
			$start = max( 0, $size - (int) $m[2] );
		}
		if ( $m[1] !== '' && $m[2] !== '' ) {
			$end = (int) $m[2];
		}
		if ( $start > $end || $start >= $size ) {
			status_header( 416 );
			header( 'Content-Range: bytes */' . $size );
			exit;
		}
		if ( $end >= $size ) {
			$end = $size - 1;
		}
		status_header( 206 );
		header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . $size );
	} else {
		status_header( 200 );
	}
	header( 'Accept-Ranges: bytes' );
	header( 'Content-Type: ' . $mime );
	header( 'Content-Disposition: inline; filename="' . preg_replace( '/[^a-z0-9\-\.]/i', '', (string) $name ) . '"' );
	header( 'Content-Length: ' . (string) ( $end - $start + 1 ) );
	header( 'X-Content-Type-Options: nosniff' );
	$fp = @fopen( $file, 'rb' );
	if ( ! $fp ) {
		exit;
	}
	fseek( $fp, $start );
	$left = $end - $start + 1;
	while ( $left > 0 && ! feof( $fp ) ) {
		$chunk = (int) min( 65536, $left );
		echo fread( $fp, $chunk );
		$left -= $chunk;
		flush();
	}
	fclose( $fp );
	exit;
}

/* Raport HTML dla gabinetu (pod tokenem; do druku / jako podstawa maila w E2) */
function dp_engine01_report_html( $lead, $token ) {
	$dossier = json_decode( (string) get_post_meta( $lead, 'dp_dossier_json', true ), true );
	$media   = json_decode( (string) get_post_meta( $lead, 'dp_media_json', true ), true );
	$dossier = is_array( $dossier ) ? $dossier : array();
	$in      = isset( $dossier['interview'] ) && is_array( $dossier['interview'] ) ? $dossier['interview'] : array();
	$triage  = isset( $dossier['triage'] ) && is_array( $dossier['triage'] ) ? $dossier['triage'] : array();
	$contact = isset( $dossier['contact'] ) && is_array( $dossier['contact'] ) ? $dossier['contact'] : array();
	$clinic  = isset( $dossier['clinic'] ) && is_array( $dossier['clinic'] ) ? $dossier['clinic'] : array();
	$symptoms  = dp_engine01_symptoms();
	$durations = dp_engine01_durations();
	$base      = add_query_arg(
		array(
			'action' => 'dp_engine01_dossier',
			'lead'   => (int) $lead,
			't'      => rawurlencode( $token ),
		),
		admin_url( 'admin-post.php' )
	);
	$u = function ( $what ) use ( $base ) {
		return add_query_arg( 'what', $what, $base );
	};

	$html  = '<!DOCTYPE html><html lang="pl"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow">';
	$html .= '<meta name="viewport" content="width=device-width,initial-scale=1"><title>Dossier ' . esc_html( get_the_title( $lead ) ) . '</title>';
	$html .= '<style>body{font-family:system-ui,Arial,sans-serif;color:#0f2a44;margin:0;padding:20px;line-height:1.45;max-width:900px}';
	$html .= 'h1{font-size:20px}h2{font-size:16px;margin:20px 0 6px}table{border-collapse:collapse;width:100%;font-size:14px}td,th{border:1px solid #dbe3ea;padding:6px 8px;text-align:left;vertical-align:top}';
	$html .= 'th{background:#f4f8fb;width:180px}.note{font-size:12px;color:#5a7184}video{max-width:100%;border-radius:8px;background:#000}';
	$html .= '.frames{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px}.frames figure{margin:0;font-size:12px}.frames img{width:100%;border-radius:6px;display:block}';
	$html .= '@media print{body{padding:0}}</style></head><body>';
	$html .= '<h1>Wstępne dossier — ' . esc_html( (string) ( $clinic['title'] ?? '' ) ) . '</h1>';
	$html .= '<p class="note">Dokument roboczy (trial R&amp;D). ' . esc_html( (string) ( $dossier['disclaimer'] ?? dp_engine01_disclaimer() ) ) . '</p>';

	$html .= '<h2>Pacjent i zgody</h2><table>';
	$html .= '<tr><th>Imię i nazwisko</th><td>' . esc_html( (string) ( $contact['name'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Telefon</th><td>' . esc_html( (string) ( $contact['phone'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>E-mail</th><td>' . esc_html( (string) ( $contact['email'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Miasto</th><td>' . esc_html( (string) ( $dossier['city_label'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Zgody</th><td>kontakt: ' . ( ! empty( $dossier['consents']['contact'] ) ? 'tak' : 'nie' ) . ' · nagranie/dossier: ' . ( ! empty( $dossier['consents']['media_share'] ) ? 'tak' : 'nie' ) . ' (' . esc_html( (string) ( $dossier['consents']['granted_at'] ?? '' ) ) . ')</td></tr>';
	$html .= '<tr><th>Retencja do</th><td>' . esc_html( (string) ( $dossier['retention_until'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Data zgłoszenia</th><td>' . esc_html( (string) ( $dossier['created_at'] ?? '' ) ) . '</td></tr>';
	$html .= '</table>';

	$html .= '<h2>Wywiad</h2><table>';
	$html .= '<tr><th>Objaw</th><td>' . esc_html( isset( $symptoms[ $in['symptom'] ?? '' ] ) ? $symptoms[ $in['symptom'] ] : (string) ( $in['symptom'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Od kiedy</th><td>' . esc_html( isset( $durations[ $in['duration'] ?? '' ] ) ? $durations[ $in['duration'] ] : (string) ( $in['duration'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Ból</th><td>' . (int) ( $in['pain'] ?? 0 ) . '/10' . ( ! empty( $in['night_pain'] ) ? ' (ból w nocy)' : '' ) . '</td></tr>';
	$map_sw = array( 'brak' => 'brak', 'miejscowy' => 'miejscowy', 'twarzy_szyi' => 'twarzy/szyi' );
	$map_fv = array( 'brak' => 'brak', 'podgoraczkowa' => 'stan podgorączkowy', 'goraczka' => 'gorączka ≥38°C' );
	$map_tr = array( 'brak' => 'brak', 'uraz_zeba' => 'uraz zęba', 'zab_wybity' => 'ząb wybity', 'uraz_szczeki' => 'uraz szczęki/twarzy' );
	$map_bl = array( 'brak' => 'brak', 'lekkie' => 'lekkie', 'nie_do_zatamowania' => 'nie do zatamowania' );
	$map_ag = array( 'dorosly' => 'dorosły', 'dziecko' => 'dziecko' );
	$html  .= '<tr><th>Obrzęk</th><td>' . esc_html( $map_sw[ $in['swelling'] ?? 'brak' ] ?? '' ) . '</td></tr>';
	$html  .= '<tr><th>Gorączka</th><td>' . esc_html( $map_fv[ $in['fever'] ?? 'brak' ] ?? '' ) . '</td></tr>';
	$html  .= '<tr><th>Uraz</th><td>' . esc_html( $map_tr[ $in['trauma'] ?? 'brak' ] ?? '' ) . '</td></tr>';
	$html  .= '<tr><th>Krwawienie</th><td>' . esc_html( $map_bl[ $in['bleeding'] ?? 'brak' ] ?? '' ) . '</td></tr>';
	$flags  = array();
	if ( ! empty( $in['trismus'] ) ) {
		$flags[] = 'szczękościsk';
	}
	if ( ! empty( $in['breathing'] ) ) {
		$flags[] = 'trudność w połykaniu/oddychaniu';
	}
	if ( ! empty( $in['rapid_swelling'] ) ) {
		$flags[] = 'szybko narastający obrzęk';
	}
	$html  .= '<tr><th>Objawy alarmowe</th><td>' . esc_html( $flags ? implode( ', ', $flags ) : 'nie zgłoszono' ) . '</td></tr>';
	$html  .= '<tr><th>Pacjent</th><td>' . esc_html( $map_ag[ $in['age_group'] ?? 'dorosly' ] ?? '' ) . ( ! empty( $in['nfz'] ) ? ' · preferencja NFZ' : '' ) . '</td></tr>';
	if ( ! empty( $in['description'] ) ) {
		$html .= '<tr><th>Opis pacjenta</th><td>' . esc_html( (string) $in['description'] ) . '</td></tr>';
	}
	$html .= '</table>';

	$html .= '<h2>Wstępna kwalifikacja (nie diagnoza — do weryfikacji przez lekarza)</h2><table>';
	$html .= '<tr><th>Obszar</th><td>' . esc_html( (string) ( $triage['service_label'] ?? '' ) ) . ' · specjalista: ' . esc_html( (string) ( $triage['specialist'] ?? '' ) ) . '</td></tr>';
	$html .= '<tr><th>Pilność</th><td>' . esc_html( (string) ( $triage['urgency'] ?? '' ) ) . '</td></tr>';
	if ( ! empty( $triage['price'] ) ) {
		$html .= '<tr><th>Widełki orientacyjne</th><td>' . (int) $triage['price']['min'] . '–' . (int) $triage['price']['max'] . ' zł (' . esc_html( (string) ( $triage['price']['tier'] ?? '' ) ) . ')</td></tr>';
	}
	if ( ! empty( $dossier['partner_discount']['pct'] ) ) {
		$html .= '<tr><th>Rabat DentPilot</th><td>' . (int) $dossier['partner_discount']['pct'] . '% na ' . esc_html( (string) ( $dossier['partner_discount']['service_label'] ?? '' ) ) . ' — do zastosowania w gabinecie (program partnerski)</td></tr>';
	}
	if ( ! empty( $triage['procedure'] ) ) {
		$html .= '<tr><th>Czas / materiały</th><td>' . esc_html( (string) ( $triage['procedure']['time'] ?? '' ) ) . ' · ' . esc_html( (string) ( $triage['procedure']['materials'] ?? '' ) ) . '</td></tr>';
	}
	if ( ! empty( $triage['summary'] ) ) {
		$html .= '<tr><th>Podsumowanie</th><td>' . esc_html( (string) $triage['summary'] ) . '</td></tr>';
	}
	if ( ! empty( $triage['notes'] ) && is_array( $triage['notes'] ) ) {
		$html .= '<tr><th>Uwagi</th><td>' . esc_html( implode( ' ', $triage['notes'] ) ) . '</td></tr>';
	}
	$html .= '</table>';

	/* v0.13 (Etap A): wstępne obserwacje ze skanu twarzy (analiza na telefonie; do weryfikacji) */
	if ( ! empty( $dossier['observations'] ) && is_array( $dossier['observations'] ) ) {
		$lv_map = array( 'brak' => 'w normie', 'widoczna' => 'widoczna', 'znaczna' => 'znaczna' );
		$html  .= '<h2>Wstępne obserwacje (do weryfikacji przez lekarza)</h2><table>';
		foreach ( $dossier['observations'] as $ob ) {
			if ( ! is_array( $ob ) ) {
				continue;
			}
			$task_lbl = ( 'smile' === ( $ob['task'] ?? '' ) ) ? 'uśmiech' : 'twarz (spokój)';
			$lv       = (string) ( $ob['level'] ?? '' );
			$lv_lbl   = isset( $lv_map[ $lv ] ) ? $lv_map[ $lv ] : $lv;
			$side_lbl = ( 'L' === ( $ob['side'] ?? '' ) ) ? 'strona lewa' : ( ( 'R' === ( $ob['side'] ?? '' ) ) ? 'strona prawa' : '—' );
			$html    .= '<tr><th>' . esc_html( $task_lbl ) . '</th><td>asymetria: ' . esc_html( $lv_lbl ) . ' (' . esc_html( (string) ( $ob['asym'] ?? '—' ) ) . ', ' . esc_html( $side_lbl ) . ') — wstępna obserwacja z analizy na telefonie, do weryfikacji przez lekarza</td></tr>';
		}
		$html .= '</table>';
	}

	$html .= '<h2>Nagranie (możesz zatrzymać dowolną klatkę)</h2>';
	if ( is_array( $media ) && ! empty( $media['file'] ) ) {
		$html .= '<video controls preload="metadata" playsinline poster="' . esc_url( $u( 'poster' ) ) . '">';
		$html .= '<source src="' . esc_url( $u( 'video' ) ) . '" type="' . esc_attr( (string) ( $media['mime'] ?? 'video/webm' ) ) . '">';
		$html .= 'Przeglądarka nie obsługuje wideo.</video>';
		$html .= '<p class="note">Czas: ' . esc_html( (string) ( $media['duration_s'] ?? '—' ) ) . ' s · ' . (int) ( $media['width'] ?? 0 ) . '×' . (int) ( $media['height'] ?? 0 ) . ' · źródło: ' . esc_html( (string) ( $media['source'] ?? '' ) ) . ' · plik: ' . esc_html( (string) $media['file'] ) . '</p>';
		if ( ! empty( $media['frames'] ) && is_array( $media['frames'] ) ) {
			$html .= '<h2>Klatki wybrane automatycznie (bez klasyfikacji treści — do weryfikacji)</h2><div class="frames">';
			foreach ( $media['frames'] as $idx => $fr ) {
				$html .= '<figure><img src="' . esc_url( $u( 'frame-' . (int) $idx ) ) . '" alt="Klatka ' . (int) $idx . '"><figcaption>klatka @ t=' . esc_html( (string) ( $fr['t'] ?? '?' ) ) . ' s</figcaption></figure>';
			}
			$html .= '</div>';
		}
		if ( ! empty( $media['qc'] ) && is_array( $media['qc'] ) ) {
			$qc_ok  = ! empty( $media['qc']['ok'] );
			$issues = isset( $media['qc']['issues'] ) ? (array) $media['qc']['issues'] : array();
			$html  .= '<p class="note">QC techniczne nagrania: ' . ( $qc_ok ? 'OK' : 'ostrzeżenia — ' . esc_html( implode( ', ', $issues ) ) ) . '</p>';
		}
	} else {
		$html .= '<p class="note">Brak nagrania (dossier w formacie v0.1 ze zdjęciami).</p>';
	}

	$html .= '<p class="note">Dostęp tokenowy — nie przekazuj linku osobom trzecim. Po dacie retencji pliki są automatycznie usuwane.</p>';
	return $html . '</body></html>';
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
 * 7. Frontend: shortcode [dentpilot_analiza_ai] — CTA + pełnoekranowy overlay
 *    v0.4: wywiad → nagranie wg scenariusza objawu (tylna kamera, głos + metryki),
 *    walidacja → wynik + gabinety (sortowanie, Google) → zgody → wyślij → status
 * ---------------------------------------------------------------------- */

add_shortcode( 'dentpilot_analiza_ai', 'dp_engine01_render' );
function dp_engine01_render() {
	$nonce = wp_create_nonce( 'dp_engine01_triage' );
	$ajax  = admin_url( 'admin-ajax.php' );
	/* v0.8 (E3-G): self-hostowane pliki asystenta kadru (MediaPipe Tasks Vision + Face Landmarker) */
	/* v0.13.2: wykrywanie katalogu modelu — preferuj .../faceguide/1/ (wersjonowany), a gdy go nie ma: .../faceguide/ */
	$fg_rel  = '/uploads/dp-models/faceguide/1/';
	$fg_root = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ( ABSPATH . 'wp-content' );
	if ( ! file_exists( $fg_root . $fg_rel . 'vision_bundle.mjs' ) && file_exists( $fg_root . '/uploads/dp-models/faceguide/vision_bundle.mjs' ) ) {
		$fg_rel = '/uploads/dp-models/faceguide/';
	}
	$fg_base = trailingslashit( (string) apply_filters( 'dp_engine01_faceguide_base', content_url( $fg_rel ) ) );
	$chip_sym = array(
		'bol_zeba'        => 'Ból zęba',
		'kanalowe_ropien' => 'Kanałowe / ropień',
		'zab_madrosc'     => 'Ząb mądrości',
		'dziasla'         => 'Dziąsła / krwawienie',
		'kamien'          => 'Kamień / higienizacja',
		'brak_zeba'       => 'Brak zęba / implant',
		'proteza'         => 'Proteza / korona',
		'zgryz'           => 'Zgryz / aparat',
		'estetyka'        => 'Estetyka',
		'rtg'             => 'RTG / CBCT',
		'inny'            => 'Inne',
	);
	$chip_dur = array(
		'dzis'            => 'Od dziś',
		'1-3dni'          => '1–3 dni',
		'4-7dni'          => '4–7 dni',
		'1-4tyg'          => '1–4 tyg.',
		'powzej_miesiaca' => '> miesiąc',
	);
	ob_start();
	?>
<div class="dp-eng-launch">
	<button type="button" class="dp-eng-cta" id="dp-eng-open">Rozpocznij wstępną analizę</button>
	<p class="dp-eng-launch-note">Wstępna kwalifikacja stomatologiczna — <strong>nie diagnoza, nie porada medyczna</strong>. Najlepiej działa na telefonie (krótkie nagranie kamerą).</p>
</div>

<div class="dp-eng" id="dp-eng" hidden data-ajax="<?php echo esc_url( $ajax ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-faceguide="<?php echo esc_url( $fg_base ); ?>">
	<div class="dp-eng-bar">
		<strong>Wstępna kwalifikacja stomatologiczna</strong>
		<span class="dp-eng-bar-btns">
			<button type="button" class="dp-eng-x" id="dp-eng-voice" aria-pressed="true" aria-label="Głos lektora włączony — wyłącz" title="Wyłącz głos lektora">🔊</button>
			<button type="button" class="dp-eng-x" id="dp-eng-close" aria-label="Zamknij badanie">✕</button>
		</span>
	</div>
	<div class="dp-eng-body">

		<div class="dp-eng-card dp-eng-step" data-step="0">
			<h2>Zanim zaczniemy</h2>
			<ul class="dp-eng-list">
				<li><strong>To nie diagnoza ani porada medyczna</strong> — lekarz samodzielnie ocenia nagranie i stan pacjenta.</li>
				<li>Najpierw krótki wywiad, potem <strong>nagranie wideo 20–40 s</strong> według wskazówek dobranych do Twojego problemu. Nagranie zostaje w pamięci przeglądarki i <strong>nie jest wysyłane na serwer</strong> do momentu Twoich zgód.</li>
				<li>Bez konta, sesja anonimowa.</li>
				<li>W nagłych przypadkach (obrzęk z gorączką, trudność w oddychaniu, uraz, niepohamowane krwawienie) dzwoń <strong>112/999</strong> lub zgłoś się na SOR.</li>
				<li><strong>Lektor czyta instrukcje na głos</strong> — możesz go wyłączyć przyciskiem <strong>🔊</strong> w prawym górnym rogu.</li>
			</ul>
			<button type="button" class="dp-eng-btn" data-go="1">Dalej: wywiad</button>
		</div>

		<div class="dp-eng-card dp-eng-step" data-step="1" hidden>
			<h3>Krok 1: Wywiad</h3>
			<p class="dp-eng-note">Wywiad decyduje o tym, co pokażesz w nagraniu — system dobierze wskazówki do Twojego objawu.</p>
			<form id="dp-eng-interview" class="dp-eng-form" onsubmit="return false;">
				<p class="dp-eng-label">Główny objaw *</p>
				<div class="dp-eng-chips" role="radiogroup" aria-label="Główny objaw">
					<?php foreach ( $chip_sym as $k => $lbl ) : ?>
						<label class="dp-chip"><input type="radio" name="symptom" value="<?php echo esc_attr( $k ); ?>"<?php echo ( $k === 'bol_zeba' ) ? ' checked' : ''; ?>><span><?php echo esc_html( $lbl ); ?></span></label>
					<?php endforeach; ?>
				</div>

				<p class="dp-eng-label">Od kiedy *</p>
				<div class="dp-eng-chips" role="radiogroup" aria-label="Od kiedy">
					<?php foreach ( $chip_dur as $k => $lbl ) : ?>
						<label class="dp-chip"><input type="radio" name="duration" value="<?php echo esc_attr( $k ); ?>"<?php echo ( $k === 'dzis' ) ? ' checked' : ''; ?>><span><?php echo esc_html( $lbl ); ?></span></label>
					<?php endforeach; ?>
				</div>

				<label class="dp-eng-field">Ból (0–10): <output id="dp-eng-pain-val">0</output>
					<input type="range" name="pain" min="0" max="10" step="1" value="0" id="dp-eng-pain">
				</label>

				<div class="dp-eng-city">
					<p class="dp-eng-label">Miasto *</p>
					<p class="dp-eng-city-cur" id="dp-eng-city-current">Wpisz miasto poniżej</p>
					<input type="text" id="dp-eng-city-q" class="dp-eng-city-input" placeholder="Wpisz miasto (min. 2 znaki)" autocomplete="off">
					<div class="dp-eng-city-list" id="dp-eng-city-list" hidden></div>
					<input type="hidden" name="city" id="dp-eng-city" value="">
				</div>

				<div class="dp-eng-grid">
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
				</div>
				<label class="dp-eng-full">Opis (opcjonalnie, maks. 500 znaków)
					<textarea name="description" maxlength="500" rows="3" placeholder="np. boli ząb po prawej stronie przy gryzieniu, od 3 dni"></textarea>
				</label>
			</form>
			<div class="dp-eng-nav">
				<button type="button" class="dp-eng-btn2" data-go="0">Wstecz</button>
				<button type="button" class="dp-eng-btn" id="dp-eng-to-rec">Dalej: nagranie</button>
			</div>
		</div>

		<div class="dp-eng-card dp-eng-step" data-step="2" hidden>
			<h3>Krok 2: Skan twarzy</h3>
			<p class="dp-eng-note" id="dp-eng-face-note">Krótki skan twarzy (kamera przednia, <strong>bez nagrywania</strong>). Obraz jest analizowany tylko na Twoim telefonie — na serwer trafiają wyłącznie liczby (np. asymetria policzków).</p>
			<div class="dp-eng-rec-actions" id="dp-eng-face-actions">
				<button type="button" class="dp-eng-btn" id="dp-eng-face-start">Rozpocznij skan twarzy</button>
				<button type="button" class="dp-eng-btn2" id="dp-eng-face-skip">Pomiń skan — przejdź do nagrania ust</button>
			</div>
			<div class="dp-eng-rec-stage dp-eng-face-mirror" id="dp-eng-face-stage" hidden>
				<div class="dp-eng-video-wrap dp-eng-face-frame">
					<video id="dp-eng-face-live" playsinline autoplay muted></video>
					<div class="dp-eng-face-oval" id="dp-eng-face-oval" aria-hidden="true"></div>
				</div>
				<div class="dp-eng-cue" id="dp-eng-face-cue" aria-live="polite"></div>
				<button type="button" class="dp-eng-btn2" id="dp-eng-face-stop">Przerwij skan</button>
			</div>
			<ol class="dp-eng-face-steps" id="dp-eng-face-steps">
				<li>Trzymaj telefon na wysokości twarzy, około 40 cm od niej.</li>
				<li>Dopasuj twarz do <strong>zielonej elipsy</strong> na ekranie.</li>
				<li>Patrz prosto w kamerę i nie ruszaj głową.</li>
				<li>Jeśli usłyszysz „uśmiechnij się” — uśmiechnij się i pokaż zęby.</li>
			</ol>
			<p class="dp-eng-note" id="dp-eng-face-result"></p>
			<div class="dp-eng-nav">
				<button type="button" class="dp-eng-btn2" data-go="1">Wstecz: wywiad</button>
				<button type="button" class="dp-eng-btn" id="dp-eng-face-next">Dalej: nagranie ust</button>
			</div>
		</div>

		<div class="dp-eng-card dp-eng-step" data-step="3" hidden>
			<h3 id="dp-eng-scn-title">Krok 3: Nagranie</h3>
			<p class="dp-eng-note" id="dp-eng-scn-intro"></p>
			<div class="dp-eng-desktop" id="dp-eng-desktop" hidden>
				<p><strong>Dokończ na telefonie</strong> — zeskanuj kod QR:</p>
				<div class="dp-eng-qr" id="dp-eng-qr"></div>
				<p class="dp-eng-note">Link dla telefonu: <span id="dp-eng-qr-url"></span></p>
				<button type="button" class="dp-eng-btn2" id="dp-eng-copy">Kopiuj link</button>
				<p class="dp-eng-note">Możesz też wgrać plik wideo nagrany aparatem telefonu:</p>
				<label class="dp-eng-btn2 dp-eng-file">Wgraj plik wideo<input type="file" accept="video/*" data-video-file="upload" hidden></label>
			</div>

			<ul class="dp-eng-phases" id="dp-eng-phases"></ul>

			<div class="dp-eng-rec-actions" id="dp-eng-rec-actions">
				<button type="button" class="dp-eng-btn" id="dp-eng-rec-start">Nagraj film (tylna kamera + lampa)</button>
			</div>
			<p class="dp-eng-note" id="dp-eng-light-note">Lampa błyskowa świeci jasno i może podrażnić oczy — możesz przymknąć oczy na czas nagrywania.</p>

			<div class="dp-eng-rec-stage" id="dp-eng-rec-stage" hidden>
				<div class="dp-eng-video-wrap">
					<video id="dp-eng-live" playsinline autoplay muted></video>
				</div>
				<div class="dp-eng-recdot" id="dp-eng-recdot" hidden><span></span>Nagrywanie</div>
				<div class="dp-eng-cue" id="dp-eng-cue" aria-live="polite"></div>
				<div class="dp-eng-progress"><span id="dp-eng-prog-bar"></span></div>
				<div class="dp-eng-ind" id="dp-eng-ind" aria-hidden="true">
					<div class="dp-eng-ind-row"><span class="dp-eng-ind-lbl">Światło</span><span class="dp-eng-ind-bar"><span id="dp-eng-ind-light"></span></span></div>
					<div class="dp-eng-ind-row"><span class="dp-eng-ind-lbl">Ostrość</span><span class="dp-eng-ind-bar"><span id="dp-eng-ind-sharp"></span></span></div>
					<div class="dp-eng-ind-row"><span class="dp-eng-ind-lbl">Kadr (zęby)</span><span class="dp-eng-ind-bar"><span id="dp-eng-ind-frame"></span></span></div>
				</div>
				<button type="button" class="dp-eng-btn2" id="dp-eng-rec-stop">Zatrzymaj nagrywanie</button>
			</div>

			<div id="dp-eng-preview-zone" hidden>
				<video id="dp-eng-preview" controls playsinline></video>
				<div class="dp-eng-qc" id="dp-eng-qc"></div>
				<div id="dp-eng-validation" class="dp-eng-validation"></div>
				<button type="button" class="dp-eng-btn2" id="dp-eng-retake">Nagraj ponownie</button>
			</div>

			<p class="dp-eng-note" id="dp-eng-rec-msg"></p>
			<label class="dp-eng-check"><input type="checkbox" id="dp-eng-v-accept"> Akceptuję ostrzeżenia walidacji (nagranie może być nieczytelne dla lekarza)</label>
			<div class="dp-eng-nav">
				<button type="button" class="dp-eng-btn2" data-go="2">Wstecz: skan twarzy</button>
				<button type="button" class="dp-eng-btn" id="dp-eng-to-result">Dalej: gabinety</button>
			</div>
		</div>

		<div class="dp-eng-card dp-eng-step" data-step="4" hidden>
			<h3>Krok 4: Wstępna kwalifikacja i gabinety</h3>
			<div id="dp-eng-result"></div>
			<div class="dp-eng-sortbar" id="dp-eng-sortbar" hidden>
				<p class="dp-eng-label">Pokaż gabinety według:</p>
				<div class="dp-eng-sort-chips" id="dp-eng-sort-chips" role="group" aria-label="Sortowanie gabinetów">
					<button type="button" class="dp-sort-chip is-active" data-sort="best" aria-pressed="true">Rekomendowane</button>
					<button type="button" class="dp-sort-chip" data-sort="distance" aria-pressed="false">Najbliżej</button>
					<button type="button" class="dp-sort-chip" data-sort="nfz" aria-pressed="false">Z umową NFZ</button>
				</div>
				<p class="dp-eng-label">Rabat DentPilot (co najmniej):</p>
				<div class="dp-eng-chips" id="dp-eng-disc-chips" role="group" aria-label="Filtr rabatu DentPilot">
					<label class="dp-chip"><input type="checkbox" value="3"><span>3% taniej</span></label>
					<label class="dp-chip"><input type="checkbox" value="5"><span>5% taniej</span></label>
					<label class="dp-chip"><input type="checkbox" value="10"><span>10% taniej</span></label>
				</div>
			</div>
			<div id="dp-eng-cabs" class="dp-eng-cabs"></div>
			<button type="button" class="dp-eng-btn2 dp-eng-more" id="dp-eng-cabs-more" hidden>Załaduj więcej wyników</button>
			<div id="dp-eng-cabs-notice" class="dp-eng-note"></div>
			<div class="dp-eng-nav">
				<button type="button" class="dp-eng-btn2" data-go="3">Wstecz</button>
				<button type="button" class="dp-eng-btn" id="dp-eng-to-consent">Wybierz gabinet i przekaż dossier</button>
			</div>
		</div>

		<div class="dp-eng-card dp-eng-step" data-step="5" hidden>
			<h3>Krok 5: Zgody i przekazanie dossier</h3>
			<p class="dp-eng-note">Nagranie, poster i wywiad trafią wyłącznie do wybranego gabinetu. Retencja: 30 dni, potem automatyczne usunięcie. Nagranie jest wysyłane dopiero po kliknięciu „Wyślij dossier”.</p>
			<form id="dp-eng-consent" class="dp-eng-form" onsubmit="return false;">
				<p class="dp-eng-label">Gabinet (wybierz jednym kliknięciem) *</p>
				<div class="dp-eng-clinic-opts" id="dp-eng-clinic-opts" role="radiogroup" aria-label="Wybór gabinetu"></div>
				<input type="hidden" name="clinic" id="dp-eng-clinic" value="">
				<div class="dp-eng-grid">
					<label>Imię i nazwisko (opcjonalnie)<input type="text" name="c_name" maxlength="80" autocomplete="name"></label>
					<label>Telefon *<input type="tel" name="c_phone" required placeholder="np. 600 100 200" autocomplete="tel" inputmode="tel"></label>
					<label>E-mail (opcjonalnie)<input type="email" name="c_email" maxlength="120" autocomplete="email"></label>
				</div>
				<div class="dp-eng-hp" aria-hidden="true"><label>Strona www <input type="text" name="dp_hp" tabindex="-1" autocomplete="off"></label></div>
				<label class="dp-eng-check"><input type="checkbox" name="consent_contact" value="1" required> <span><strong>Zgoda 1 (kontakt):</strong> zgadzam się na kontakt telefoniczny lub e-mail w sprawie tego zgłoszenia.</span></label>
				<label class="dp-eng-check"><input type="checkbox" name="consent_photos" value="1" required> <span><strong>Zgoda 2 (nagranie i dossier):</strong> zgadzam się na przesłanie nagrania i opisu wyłącznie do wybranego gabinetu (dane zdrowotne — art. 9 RODO).</span></label>
				<p class="dp-eng-note">Zgody możesz wycofać i zażądać usunięcia dossier — skontaktuj się z DentPilot.pl.</p>
			</form>
			<div class="dp-eng-nav">
				<button type="button" class="dp-eng-btn2" data-go="4">Wstecz</button>
				<button type="button" class="dp-eng-btn" id="dp-eng-submit">Wyślij dossier do gabinetu</button>
			</div>
			<div id="dp-eng-final"></div>
		</div>

		<div class="dp-eng-gmodal" id="dp-eng-gmodal" hidden>
			<div class="dp-eng-gmodal-box" role="dialog" aria-modal="true" aria-label="Opinie Google">
				<div class="dp-eng-gmodal-head"><strong>Opinie Google</strong><button type="button" class="dp-eng-btn2" id="dp-eng-gmodal-close">Zamknij</button></div>
				<iframe id="dp-eng-gmap" title="Opinie Google — mapa" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
				<p class="dp-eng-note">Mapa i opinie ładują się z Google dopiero po kliknięciu — DentPilot nie pobiera ani nie zapisuje ocen. <a id="dp-eng-gmap-open" href="https://www.google.com/maps" target="_blank" rel="noopener nofollow">Otwórz w Google Maps (nowa karta)</a></p>
			</div>
		</div>

		<style>
		html.dp-eng-lock, html.dp-eng-lock body{overflow:hidden!important}
		.dp-eng-launch{text-align:center;margin:10px 0}
		.dp-eng-cta{background:#0284c7;color:#fff;border:0;border-radius:12px;padding:16px 28px;font-weight:800;font-size:18px;cursor:pointer;min-height:52px}
		.dp-eng-launch-note{font-size:13px;color:#5a7184;margin:8px 0 0}
		.dp-eng{position:fixed;inset:0;z-index:99999;background:#f4f8fb;overflow-y:auto;-webkit-overflow-scrolling:touch;color:#0f2a44;font-family:inherit;padding-bottom:env(safe-area-inset-bottom)}
		.dp-eng[hidden]{display:none!important}
		.dp-eng-bar{position:sticky;top:0;z-index:3;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#0f2a44;color:#fff;padding:10px 14px;padding-top:calc(10px + env(safe-area-inset-top))}
		.dp-eng-bar strong{font-size:14px;line-height:1.25}
		.dp-eng-x{background:rgba(255,255,255,.15);color:#fff;border:0;border-radius:8px;width:44px;height:44px;font-size:18px;cursor:pointer}
		.dp-eng-body{max-width:720px;margin:0 auto;padding:12px 12px 40px}
		.dp-eng-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin-bottom:12px;box-shadow:0 3px 10px rgba(15,42,68,.04)}
		.dp-eng h2{margin:0 0 10px;font-size:20px}
		.dp-eng h3{margin:0 0 10px;font-size:18px}
		.dp-eng h4{margin:16px 0 6px;font-size:15px}
		.dp-eng-list{margin:0 0 14px 18px;padding:0;font-size:14px;line-height:1.6}
		.dp-eng-note{font-size:13px;color:#5a7184;margin:6px 0}
		.dp-eng-desktop{background:#f8fafc;border:1px dashed #94a3b8;border-radius:10px;padding:12px;margin:10px 0;text-align:center}
		.dp-eng-qr canvas{width:190px;height:190px;max-width:60vw;background:#fff;border-radius:8px}
		.dp-eng-phases{margin:8px 0;padding:0 0 0 18px;font-size:13px;color:#334155;line-height:1.5}
		.dp-eng-phases li.done{color:#166534;text-decoration:line-through}
		.dp-eng-phases li.active{color:#0f2a44;font-weight:700}
		.dp-eng-rec-actions{display:flex;flex-direction:column;gap:8px;align-items:stretch}
		.dp-eng-rec-stage{background:#0b1220;border-radius:10px;padding:8px}
		.dp-eng-video-wrap{background:#000;border-radius:8px;overflow:hidden;display:flex;justify-content:center}
		.dp-eng-video-wrap video{width:100%;max-height:52vh;object-fit:cover}
		.dp-eng-face-mirror video{transform:scaleX(-1)}
		.dp-eng-bar-btns{display:flex;gap:8px;align-items:center}
		.dp-eng-face-frame{position:relative}
		.dp-eng-face-oval{position:absolute;left:20%;top:6%;width:60%;height:88%;border:4px dashed rgba(255,255,255,.75);border-radius:50%;pointer-events:none;box-sizing:border-box;transition:border-color .2s,box-shadow .2s}
		.dp-eng-face-oval.ok{border-style:solid;border-color:#22c55e;box-shadow:0 0 0 5px rgba(34,197,94,.3)}
		.dp-eng-face-oval.warn{border-color:#f59e0b}
		.dp-eng-face-steps{margin:8px 0 12px;padding-left:22px;font-size:15px;line-height:1.5}
		.dp-eng-face-steps li{margin:4px 0}
		.dp-eng-recdot{display:flex;align-items:center;gap:6px;color:#fca5a5;font-size:12px;font-weight:700;margin:2px 0 4px;letter-spacing:.3px;text-transform:uppercase}
		.dp-eng-recdot[hidden]{display:none!important}
		.dp-eng-recdot span{width:10px;height:10px;border-radius:50%;background:#ef4444;animation:dp-eng-pulse 1.2s infinite}
		@keyframes dp-eng-pulse{0%{opacity:1;transform:scale(1)}50%{opacity:.35;transform:scale(.8)}100%{opacity:1;transform:scale(1)}}
		.dp-eng-cue{min-height:42px;color:#fff;font-size:14px;font-weight:600;text-align:center;padding:8px 4px;line-height:1.35}
		.dp-eng-progress{height:6px;background:#1e293b;border-radius:4px;overflow:hidden;margin:4px 0 8px}
		.dp-eng-progress span{display:block;height:100%;width:0;background:#38bdf8}
		.dp-eng-ind{display:grid;gap:4px;margin:6px 0 8px}
		.dp-eng-ind-row{display:flex;align-items:center;gap:8px;font-size:12px;color:#cbd5e1}
		.dp-eng-ind-lbl{flex:0 0 96px}
		.dp-eng-ind-bar{flex:1;height:8px;background:#1e293b;border-radius:4px;overflow:hidden}
		.dp-eng-ind-bar span{display:block;height:100%;width:0;background:#64748b;transition:width .25s ease,background .25s ease}
		.dp-eng-ind-bar span.ok{background:#22c55e}
		.dp-eng-ind-bar span.warn{background:#f59e0b}
		#dp-eng-preview{width:100%;max-height:52vh;border-radius:8px;background:#000}
		.dp-eng-qc{font-size:13px;margin:8px 0;color:#64748b}
		.dp-eng-qc.ok{color:#166534}
		.dp-eng-qc.warn{color:#92400e}
		.dp-eng-validation{font-size:13px;margin:10px 0 18px}
		.dp-eng-validation .v-ok{color:#166534}
		.dp-eng-validation .v-bad{color:#b91c1c;font-weight:700}
		.dp-eng-validation .dp-eng-check{margin:0 0 12px;padding:4px 0}
		.dp-eng-validation .dp-eng-check:last-child{margin-bottom:4px}
		.dp-eng-validation .dp-eng-note{margin:12px 0 8px}
		#dp-eng-retake{display:block;width:100%;margin:14px 0 20px}
		.dp-eng-btn{background:#0284c7;color:#fff;border:0;border-radius:10px;padding:14px 18px;font-weight:700;font-size:16px;cursor:pointer;min-height:48px}
		.dp-eng-btn:hover{background:#0369a1}
		.dp-eng-btn[disabled]{opacity:.5;cursor:not-allowed}
		.dp-eng-btn2{background:#eef4fa;color:#0f2a44;border:1px solid #cbd8e3;border-radius:10px;padding:12px 14px;font-weight:600;font-size:15px;cursor:pointer;min-height:44px}
		.dp-eng-btn2:hover{background:#e2ecf5}
		.dp-eng-file{display:inline-flex;align-items:center;justify-content:center;text-align:center}
		.dp-eng-nav{display:flex;justify-content:space-between;gap:10px;margin-top:14px;position:sticky;bottom:0;background:#fff;padding:8px 0 calc(8px + env(safe-area-inset-bottom))}
		.dp-eng-label{font-weight:700;font-size:14px;margin:14px 0 6px;color:#334155}
		.dp-eng-chips{display:flex;flex-wrap:wrap;gap:8px}
		.dp-chip{position:relative;display:inline-flex}
		.dp-chip input{position:absolute;opacity:0;width:1px;height:1px}
		.dp-chip span{display:inline-flex;align-items:center;min-height:44px;padding:8px 14px;border:1px solid #cbd8e3;border-radius:999px;background:#fafcfe;font-size:14px;font-weight:600;color:#334155;cursor:pointer}
		.dp-chip input:checked + span{background:#0284c7;border-color:#0284c7;color:#fff}
		.dp-chip input:focus-visible + span{outline:2px solid #0369a1;outline-offset:2px}
		.dp-eng-field{display:block;font-weight:600;font-size:14px;color:#334155;margin:14px 0 6px}
		.dp-eng-field input[type=range]{width:100%;margin-top:8px}
		.dp-eng-city{margin:14px 0 6px}
		.dp-eng-city-cur{font-size:14px;font-weight:700;color:#166534;margin:0 0 6px}
		.dp-eng-city-input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #cbd8e3;border-radius:10px;font-size:16px;background:#fafcfe}
		.dp-eng-city-list{margin-top:6px;border:1px solid #cbd8e3;border-radius:10px;overflow:hidden;background:#fff}
		.dp-eng-city-item{display:block;width:100%;text-align:left;background:#fff;border:0;border-bottom:1px solid #eef2f7;padding:12px 14px;font-size:15px;color:#0f2a44;cursor:pointer}
		.dp-eng-city-item:hover{background:#f1f7fd}
		.dp-eng-grid{display:grid;grid-template-columns:1fr;gap:10px;margin:10px 0}
		.dp-eng-form label{display:block;font-weight:600;font-size:13px;color:#334155;margin-bottom:6px}
		.dp-eng-form input[type=text],.dp-eng-form input[type=tel],.dp-eng-form input[type=email],.dp-eng-form select,.dp-eng-form textarea{width:100%;box-sizing:border-box;padding:11px 10px;border:1px solid #cbd8e3;border-radius:10px;font-size:16px;background:#fafcfe;font-weight:400;margin-top:4px}
		.dp-eng-full{display:block;margin-bottom:10px}
		.dp-eng-clinic-opts{display:grid;gap:8px;margin:6px 0 12px}
		.dp-clinic-opt{display:block;width:100%;text-align:left;background:#fafcfe;border:1px solid #cbd8e3;border-radius:10px;padding:12px 14px;font-size:15px;color:#0f2a44;cursor:pointer;min-height:48px}
		.dp-clinic-opt:hover{background:#f1f7fd}
		.dp-clinic-opt.is-active{border-color:#0284c7;box-shadow:0 0 0 1px #0284c7;background:#e0f2fe}
		.dp-clinic-opt:focus-visible{outline:2px solid #0369a1;outline-offset:2px}
		.dp-clinic-opt-name{display:block;font-weight:700}
		.dp-clinic-opt-meta{display:block;font-size:13px;color:#475569;margin-top:2px}
		.dp-eng-checks{display:flex;flex-direction:column;gap:8px;margin:12px 0}
		.dp-eng-check{display:flex!important;align-items:flex-start;gap:8px;font-weight:500!important;font-size:14px!important;line-height:1.4}
		.dp-eng-check input{width:20px;height:20px;margin-top:1px;flex:0 0 auto}
		.dp-eng-hp{position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden}
		.dp-eng-alert{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px;color:#991b1b;font-size:14px}
		.dp-eng-ok{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;color:#166534;font-size:14px}
		.dp-eng-err{color:#b91c1c;font-weight:600;font-size:14px}
		.dp-eng-summary{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;font-size:14px}
		.dp-eng-summary p{margin:4px 0}
		.dp-eng-sortbar{margin:10px 0;font-size:14px}
		.dp-eng-sortbar .dp-eng-label{margin-top:0}
		.dp-eng-sort-chips{display:flex;flex-wrap:wrap;gap:8px}
		.dp-sort-chip{display:inline-flex;align-items:center;min-height:44px;padding:8px 14px;border:1px solid #cbd8e3;border-radius:999px;background:#fafcfe;font-size:14px;font-weight:600;color:#334155;cursor:pointer}
		.dp-sort-chip.is-active{background:#0284c7;border-color:#0284c7;color:#fff}
		.dp-sort-chip:focus-visible{outline:2px solid #0369a1;outline-offset:2px}
		.dp-eng-cabs{display:grid;gap:10px}
		.dp-eng-more{display:block;width:100%;margin:8px 0 4px}
		.dp-eng-more[hidden]{display:none!important}
		.dp-eng-cab{border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;font-size:14px;background:#fff}
		.dp-eng-cab.is-sel{border-color:#0284c7;box-shadow:0 0 0 1px #0284c7}
		.dp-eng-cab p{margin:3px 0;color:#475569}
		.dp-eng-cab-name{font-weight:700;font-size:15px;color:#0284c7;text-decoration:none}
		.dp-eng-badges{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0}
		.dp-eng-badge{font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;background:#eef4fa;color:#0f2a44}
		.dp-eng-badge.nfz{background:#dcfce7;color:#166534}
		.dp-eng-badge.promo{background:#fff7ed;color:#9a3412}
		.dp-eng-badge.decl{background:#e0f2fe;color:#075985}
		.dp-eng-glink{display:inline-flex;align-items:center;min-height:44px;padding:10px 14px;border:1px solid #cbd8e3;border-radius:10px;background:#eef4fa;color:#0f2a44;font-weight:600;font-size:14px;text-decoration:none;margin:4px 0}
		.dp-eng-glink:hover{background:#e2ecf5}
		.dp-eng-gmodal{position:fixed;inset:0;z-index:100000;background:rgba(15,42,68,.65);display:flex;align-items:center;justify-content:center;padding:12px}
		.dp-eng-gmodal[hidden]{display:none!important}
		.dp-eng-gmodal-box{background:#fff;border-radius:14px;width:100%;max-width:760px;max-height:88vh;display:flex;flex-direction:column;overflow:hidden}
		.dp-eng-gmodal-head{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid #e2e8f0}
		.dp-eng-gmodal iframe{width:100%;flex:1;min-height:420px;border:0}
		.dp-eng-gmodal p{padding:8px 14px;margin:0}
		@media(min-width:700px){.dp-eng-grid{grid-template-columns:1fr 1fr}.dp-eng-rec-actions{flex-direction:row;flex-wrap:wrap;align-items:center}}
		@media(max-width:699px){.dp-eng-body{padding:10px 10px 30px}}

		</style>

		<script>
		(function () {
			var root = document.getElementById('dp-eng');
			if (!root) { return; }
			if (root.parentNode !== document.body) { document.body.appendChild(root); }
			var launch = document.getElementById('dp-eng-open');
			var AJAX = root.getAttribute('data-ajax');
			var NONCE = root.getAttribute('data-nonce');
			var FG_BASE = root.getAttribute('data-faceguide') || '';
			var steps = root.querySelectorAll('.dp-eng-step');
			var isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
			var state = { media: null, result: null, cabinets: [], sort: 'best', lat: null, lon: null, city: '', cityLabel: '', session: '', qrDone: false, qrUrl: '', scenarioId: 'ogolny', scenario: null, selfChecks: [], located: false, recStats: null, hasMore: false, total: 0, discTier: 0, faceObs: [], voiceOff: false, helloSpoken: false, ivSpoken: false };

			function randCode(len) {
				var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
				var out = '';
				var buf = new Uint8Array(len);
				try { (window.crypto || window.msCrypto).getRandomValues(buf); } catch (e) { for (var k = 0; k < len; k++) { buf[k] = Math.floor(Math.random() * 256); } }
				for (var i = 0; i < len; i++) { out += chars.charAt(buf[i] % chars.length); }
				return out;
			}
			var urlSession = (location.search.match(/[?&]sesja=([A-Za-z0-9]{6,40})/) || [])[1] || '';
			state.session = urlSession || randCode(8);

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
				return { brightness: Math.round(brightness), sharpness: Math.round(sharpness), issues: issues, ok: issues.length === 0 };
			}
			/* DP-QC-END */

			/* DP-GUIDE-START */
			/* v0.8.1 (E3-G): czysta ocena kadru z markerów twarzy (MediaPipe Face Mesh 478 pkt) + metryk zębów.
			   landmarks: tablica {x,y} (0..1) lub null; stats: { luma, toothRatio, toothAll, toothCx, toothCy }; zwraca { state, msg, ok }. */
			function dpGuideMoveMsg(dx, dy) {
				var h = '';
				var v = '';
				if (dx < -0.12) { h = 'w lewo'; } else if (dx > 0.12) { h = 'w prawo'; }
				if (dy < -0.12) { v = 'w górę'; } else if (dy > 0.12) { v = 'w dół'; }
				if (h && v) { return 'Przesuń telefon ' + h + ' i ' + v + '.'; }
				if (h) { return 'Przesuń telefon ' + h + '.'; }
				if (v) { return 'Przesuń telefon ' + v + '.'; }
				return '';
			}
			function dpGuideEval(landmarks, stats, elapsedMs) {
				var st = stats || {};
				var el = (typeof elapsedMs === 'number') ? elapsedMs : 0;
				var lm = (landmarks && landmarks.length > 300) ? landmarks : null;
				var hasTeeth = (typeof st.toothRatio === 'number') && st.toothRatio >= 0.12;
				if (!lm) {
					if (typeof st.luma === 'number' && st.luma < 45) {
						return { state: 'dark', msg: 'Jest ciemno. Włącz lampę lub obróć się w stronę światła.', ok: false };
					}
					var tAll = (typeof st.toothAll === 'number') ? st.toothAll : (typeof st.toothRatio === 'number' ? st.toothRatio : 0);
					/* v0.8.1: zęby widoczne w kadrze (także poza środkiem) — kieruj na ich środek ciężkości */
					if (tAll >= 0.03) {
						var tcx = (typeof st.toothCx === 'number') ? st.toothCx : 0.5;
						var tcy = (typeof st.toothCy === 'number') ? st.toothCy : 0.5;
						var dirMsg = dpGuideMoveMsg(tcx - 0.5, tcy - 0.5);
						if (dirMsg !== '') {
							return { state: 'move', msg: dirMsg, ok: false };
						}
						if (hasTeeth) {
							return { state: 'ok_close', msg: 'Dobrze — trzymaj tak.', ok: true };
						}
						return { state: 'closer', msg: 'Przybliż trochę telefon do ust.', ok: false };
					}
					/* v0.8.1: brak twarzy — naprzemiennie: obiektyw w górnym rogu / odległość */
					if (el > 4000 && (Math.floor(el / 5000) % 2 === 1)) {
						return { state: 'no_face', msg: 'Kamera jest w górnym rogu telefonu — skieruj tym rogiem na usta, a nie środkiem telefonu.', ok: false };
					}
					return { state: 'no_face', msg: 'Skieruj telefon na usta, około czterdziestu centymetrów od twarzy.', ok: false };
				}
				var mL = lm[61], mR = lm[291], up = lm[13], dn = lm[14];
				if (!mL || !mR || !up || !dn) {
					return { state: 'no_face', msg: 'Skieruj telefon na usta.', ok: false };
				}
				var minX = 1, maxX = 0, minY = 1, maxY = 0;
				for (var i = 0; i < lm.length; i++) {
					var px = lm[i].x, py = lm[i].y;
					if (px < minX) { minX = px; }
					if (px > maxX) { maxX = px; }
					if (py < minY) { minY = py; }
					if (py > maxY) { maxY = py; }
				}
				/* twarz ucięta przy krawędzi kadru → markery tracą twarz; jeśli zęby już w kadrze — OK */
				if (minX < 0.015 || maxX > 0.985 || minY < 0.015 || maxY > 0.985) {
					if (hasTeeth) {
						return { state: 'ok_close', msg: 'Dobrze — trzymaj tak.', ok: true };
					}
					return { state: 'too_close', msg: 'Odsuń trochę telefon od twarzy.', ok: false };
				}
				var mw = Math.abs(mR.x - mL.x);
				var cx = (mL.x + mR.x) / 2;
				var cy = (up.y + dn.y) / 2;
				var dx = cx - 0.5;
				var dy = cy - 0.5;
				if (dx < -0.12) { return { state: 'move_left', msg: 'Przesuń telefon w lewo.', ok: false }; }
				if (dx > 0.12) { return { state: 'move_right', msg: 'Przesuń telefon w prawo.', ok: false }; }
				if (dy < -0.12) { return { state: 'move_up', msg: 'Podnieś telefon wyżej.', ok: false }; }
				if (dy > 0.12) { return { state: 'move_down', msg: 'Opuść telefon niżej.', ok: false }; }
				var openRatio = (mw > 0.001) ? (Math.abs(dn.y - up.y) / mw) : 0;
				if (openRatio < 0.12) { return { state: 'open_mouth', msg: 'Otwórz usta.', ok: false }; }
				if (mw < 0.09) { return { state: 'closer', msg: 'Przybliż trochę telefon do ust.', ok: false }; }
				return { state: 'ok', msg: 'Dobrze — trzymaj tak.', ok: true };
			}
			/* DP-GUIDE-END */

			/* DP-FACE-START */
			/* v0.13 (Etap A): czysta ocena twarzy z markerów (MediaPipe Face Landmarker 478 pkt).
			   landmarks: tablica {x,y,z} (0..1) lub null; opts: { task: 'neutral' | 'smile' };
			   zwraca { ok, frontal, task, asym, side, level, msg }. Wstępna obserwacja — nie diagnoza. */
			function dpFaceLevel(asym) {
				if (typeof asym !== 'number' || isNaN(asym)) { return ''; }
				if (asym >= 0.12) { return 'znaczna'; }
				if (asym >= 0.05) { return 'widoczna'; }
				return 'brak';
			}
			function dpFaceEval(landmarks, opts) {
				var o = opts || {};
				var task = (o.task === 'smile') ? 'smile' : 'neutral';
				var lm = (landmarks && landmarks.length > 400) ? landmarks : null;
				if (!lm) {
					return { ok: false, frontal: false, task: task, asym: null, side: '', level: '', msg: 'Nie widzę twarzy — trzymaj telefon na wysokości twarzy, około czterdziestu centymetrów.', frame: { cx: 0, cy: 0, w: 0, h: 0, fit: false, move: '' } };
				}
				var eL = lm[33], eR = lm[263], nT = lm[1], ch = lm[152];
				if (!eL || !eR || !nT || !ch) {
					return { ok: false, frontal: false, task: task, asym: null, side: '', level: '', msg: 'Nie widzę całej twarzy — odsuń trochę telefon.', frame: { cx: 0, cy: 0, w: 0, h: 0, fit: false, move: '' } };
				}
				var eyeMidX = (eL.x + eR.x) / 2;
				var eyeMidY = (eL.y + eR.y) / 2;
				var eyeW = Math.abs(eR.x - eL.x);
				if (eyeW < 0.05) {
					return { ok: false, frontal: false, task: task, asym: null, side: '', level: '', msg: 'Przybliż telefon do twarzy.', frame: { cx: 0, cy: 0, w: 0, h: 0, fit: false, move: 'closer' } };
				}
				var dNL = Math.abs(nT.x - eL.x), dNR = Math.abs(eR.x - nT.x);
				var yaw = Math.abs(dNL - dNR) / Math.max(dNL + dNR, 0.0001);
				var roll = Math.abs(Math.atan2(eR.y - eL.y, eR.x - eL.x)) * 180 / Math.PI;
				var faceH = Math.abs(ch.y - eyeMidY);
				var pitch = (faceH > 0.0001) ? (nT.y - eyeMidY) / faceH : 0.5;
				if (yaw > 0.22 || roll > 12 || pitch < 0.28 || pitch > 0.78) {
					return { ok: false, frontal: false, task: task, asym: null, side: '', level: '', msg: 'Patrz prosto w kamerę i trzymaj głowę nieruchomo.', frame: { cx: 0, cy: 0, w: 0, h: 0, fit: false, move: '' } };
				}
				/* v0.13.3: kadrowanie — czy twarz mieści się w elipsie (bbox 478 pkt) + kierunek korekty */
				var bMinX = 1, bMaxX = 0, bMinY = 1, bMaxY = 0;
				for (var bi = 0; bi < lm.length; bi++) {
					var bx = lm[bi].x, by = lm[bi].y;
					if (bx < bMinX) { bMinX = bx; }
					if (bx > bMaxX) { bMaxX = bx; }
					if (by < bMinY) { bMinY = by; }
					if (by > bMaxY) { bMaxY = by; }
				}
				var fW = bMaxX - bMinX, fH = bMaxY - bMinY;
				var fCx = (bMinX + bMaxX) / 2, fCy = (bMinY + bMaxY) / 2;
				var move = '';
				if (fW < 0.30) { move = 'closer'; }
				else if (fW > 0.72) { move = 'farther'; }
				else if (fCx < 0.42) { move = 'left'; }
				else if (fCx > 0.58) { move = 'right'; }
				else if (fCy < 0.40) { move = 'up'; }
				else if (fCy > 0.60) { move = 'down'; }
				var frameMsg = { closer: 'Przybliż telefon do twarzy.', farther: 'Odsuń trochę telefon od twarzy.', left: 'Przesuń telefon w lewo.', right: 'Przesuń telefon w prawo.', up: 'Podnieś telefon wyżej.', down: 'Opuść telefon niżej.' };
				var frame = { cx: Math.round(fCx * 1000) / 1000, cy: Math.round(fCy * 1000) / 1000, w: Math.round(fW * 1000) / 1000, h: Math.round(fH * 1000) / 1000, fit: (move === ''), move: move };
				var xMid = function (y) {
					if (Math.abs(ch.y - eyeMidY) < 0.0001) { return eyeMidX; }
					return eyeMidX + (ch.x - eyeMidX) * ((y - eyeMidY) / (ch.y - eyeMidY));
				};
				var pairs = (task === 'smile')
					? [[61, 291]]
					: [[234, 454], [93, 323], [132, 361], [58, 288], [172, 397], [136, 365], [150, 379], [149, 378], [176, 400], [148, 377]];
				var ratios = [], sumL = 0, sumR = 0;
				for (var i = 0; i < pairs.length; i++) {
					var a = lm[pairs[i][0]], b = lm[pairs[i][1]];
					if (!a || !b) { continue; }
					var dL = Math.abs(xMid(a.y) - a.x);
					var dR = Math.abs(b.x - xMid(b.y));
					var den = dL + dR;
					if (den < 0.0001) { continue; }
					ratios.push(Math.abs(dL - dR) / den);
					sumL += dL;
					sumR += dR;
				}
				if (!ratios.length) {
					return { ok: false, frontal: true, task: task, asym: null, side: '', level: '', msg: 'Nie udało się zmierzyć — spróbuj ponownie.', frame: frame };
				}
				ratios.sort(function (x, y) { return y - x; });
				var asym = (ratios.length > 1) ? (ratios[0] + ratios[1]) / 2 : ratios[0];
				asym = Math.round(asym * 1000) / 1000;
				var level = dpFaceLevel(asym);
				/* obraz z kamery przedniej nie jest lustrzany → lewa strona obrazu = prawa strona pacjenta */
				var side = (sumL > sumR) ? 'R' : ((sumR > sumL) ? 'L' : '');
				var msg = 'Twarz symetryczna w normie.';
				if (level === 'widoczna') {
					msg = 'Widoczna asymetria okolicy ' + (side === 'R' ? 'prawej' : 'lewej') + ' — wstępna obserwacja, do weryfikacji przez lekarza.';
				} else if (level === 'znaczna') {
					msg = 'Znaczna asymetria okolicy ' + (side === 'R' ? 'prawej' : 'lewej') + ' — wstępna obserwacja, do weryfikacji przez lekarza.';
				}
				if (move !== '') { msg = frameMsg[move] || 'Dopasuj twarz do elipsy.'; }
				return { ok: true, frontal: true, task: task, asym: asym, side: side, level: level, msg: msg, frame: frame };
			}
			function dpFaceAgg(samples, task) {
				var list = [];
				if (samples && samples.length) {
					for (var i = 0; i < samples.length; i++) {
						var s = samples[i];
						if (s && s.ok && s.frontal && typeof s.asym === 'number' && !isNaN(s.asym)) { list.push(s); }
					}
				}
				if (!list.length) { return null; }
				var vals = list.map(function (s) { return s.asym; }).sort(function (a, b) { return a - b; });
				var mid = Math.floor(vals.length / 2);
				var med = (vals.length % 2) ? vals[mid] : (vals[mid - 1] + vals[mid]) / 2;
				med = Math.round(med * 1000) / 1000;
				var cR = 0, cL = 0;
				list.forEach(function (s) { if (s.side === 'R') { cR++; } else if (s.side === 'L') { cL++; } });
				var side = (cR > cL) ? 'R' : ((cL > cR) ? 'L' : '');
				return { task: (task === 'smile') ? 'smile' : 'neutral', asym: med, side: side, level: dpFaceLevel(med), n: list.length };
			}
			/* DP-FACE-END */

			function qcLabel(code) {
				var map = { ciemne: 'zbyt ciemne', przeswietlone: 'prześwietlone', nieostre: 'nieostre', rozdzielczosc: 'za niska rozdzielczość', brak_danych: 'brak danych', nieczytelne: 'nieczytelne', za_krotkie: 'za krótkie', fazy: 'nie wszystkie fazy' };
				return map[code] || code;
			}

			/* DP-QR-START */
			function dpQrMatrix(text) {
				var bytes = [];
				for (var i = 0; i < text.length; i++) {
					var c = text.charCodeAt(i);
					if (c < 128) { bytes.push(c); }
					else if (c < 2048) { bytes.push(192 | (c >> 6), 128 | (c & 63)); }
					else { bytes.push(224 | (c >> 12), 128 | ((c >> 6) & 63), 128 | (c & 63)); }
				}
				if (bytes.length > 62) { return null; }
				var size = 33;
				var dataCw = 64;
				var ecCw = 18;
				var blocks = 2;
				var blockLen = 32;
				var bits = [];
				function pushBits(val, len) { for (var k = len - 1; k >= 0; k--) { bits.push((val >> k) & 1); } }
				pushBits(4, 4);
				pushBits(bytes.length, 8);
				for (i = 0; i < bytes.length; i++) { pushBits(bytes[i], 8); }
				var capBits = dataCw * 8;
				var term = 0;
				while (term < 4 && bits.length < capBits) { bits.push(0); term++; }
				while (bits.length % 8 !== 0) { bits.push(0); }
				var dataBytes = [];
				for (i = 0; i < bits.length; i += 8) {
					var b = 0;
					for (var j = 0; j < 8; j++) { b = (b << 1) | bits[i + j]; }
					dataBytes.push(b);
				}
				var toggle = 0;
				while (dataBytes.length < dataCw) { dataBytes.push(toggle ? 0x11 : 0xEC); toggle ^= 1; }
				var EXP = [];
				var LOG = [];
				var x = 1;
				for (i = 0; i < 255; i++) { EXP[i] = x; LOG[x] = i; x <<= 1; if (x & 0x100) { x ^= 0x11D; } }
				for (i = 255; i < 512; i++) { EXP[i] = EXP[i - 255]; }
				function mul(a, bb) { if (a === 0 || bb === 0) { return 0; } return EXP[LOG[a] + LOG[bb]]; }
				var gen = [1];
				for (i = 0; i < ecCw; i++) {
					var alpha = EXP[i];
					var q = [gen[0]];
					for (j = 1; j < gen.length; j++) { q[j] = gen[j] ^ mul(alpha, gen[j - 1]); }
					q.push(mul(alpha, gen[gen.length - 1]));
					gen = q;
				}
				function rsEc(block) {
					var res = block.slice();
					var k;
					for (k = 0; k < ecCw; k++) { res.push(0); }
					for (k = 0; k < block.length; k++) {
						var coef = res[k];
						if (coef !== 0) {
							for (var t = 0; t < gen.length; t++) { res[k + t] ^= mul(gen[t], coef); }
						}
					}
					return res.slice(block.length);
				}
				var dblocks = [];
				var eblocks = [];
				for (var bi = 0; bi < blocks; bi++) {
					var chunk = dataBytes.slice(bi * blockLen, (bi + 1) * blockLen);
					dblocks.push(chunk);
					eblocks.push(rsEc(chunk));
				}
				var cw = [];
				for (i = 0; i < blockLen; i++) { for (bi = 0; bi < blocks; bi++) { cw.push(dblocks[bi][i]); } }
				for (i = 0; i < ecCw; i++) { for (bi = 0; bi < blocks; bi++) { cw.push(eblocks[bi][i]); } }
				var m = [];
				var fixed = [];
				for (var r = 0; r < size; r++) {
					m.push([]);
					fixed.push([]);
					for (var c2 = 0; c2 < size; c2++) { m[r].push(0); fixed[r].push(false); }
				}
				function setF(rr, cc, v) { m[rr][cc] = v ? 1 : 0; fixed[rr][cc] = true; }
				function finder(r0, c0) {
					for (var rr = -1; rr <= 7; rr++) {
						for (var cc = -1; cc <= 7; cc++) {
							var r = r0 + rr;
							var c = c0 + cc;
							if (r < 0 || c < 0 || r >= size || c >= size) { continue; }
							var inside = rr >= 0 && rr <= 6 && cc >= 0 && cc <= 6;
							var dark = inside && (rr === 0 || rr === 6 || cc === 0 || cc === 6 || (rr >= 2 && rr <= 4 && cc >= 2 && cc <= 4));
							setF(r, c, dark);
						}
					}
				}
				finder(0, 0);
				finder(0, size - 7);
				finder(size - 7, 0);
				for (i = 8; i < size - 8; i++) { setF(6, i, i % 2 === 0); setF(i, 6, i % 2 === 0); }
				var centers = [6, 26];
				for (var ca = 0; ca < centers.length; ca++) {
					for (var cb = 0; cb < centers.length; cb++) {
						var cr = centers[ca];
						var cc2 = centers[cb];
						if (fixed[cr][cc2]) { continue; }
						for (var ar = -2; ar <= 2; ar++) {
							for (var ac = -2; ac <= 2; ac++) {
								setF(cr + ar, cc2 + ac, Math.max(Math.abs(ar), Math.abs(ac)) !== 1);
							}
						}
					}
				}
				setF(size - 8, 8, true);
				for (i = 0; i <= 8; i++) { if (i !== 6) { fixed[8][i] = true; fixed[i][8] = true; } }
				for (i = 0; i < 8; i++) { fixed[8][size - 1 - i] = true; fixed[size - 1 - i][8] = true; }
				var totalBits = cw.length * 8;
				var bitIdx = 0;
				function getBit(k) { return (cw[k >> 3] >> (7 - (k & 7))) & 1; }
				var up = true;
				for (var col = size - 1; col > 0; col -= 2) {
					if (col === 6) { col = 5; }
					for (var k2 = 0; k2 < size; k2++) {
						var rr2 = up ? (size - 1 - k2) : k2;
						for (var dx = 0; dx < 2; dx++) {
							var cc3 = col - dx;
							if (!fixed[rr2][cc3]) {
								m[rr2][cc3] = bitIdx < totalBits ? getBit(bitIdx) : 0;
								bitIdx++;
							}
						}
					}
					up = !up;
				}
				function maskBit(k, r, c) {
					switch (k) {
						case 0: return (r + c) % 2 === 0;
						case 1: return r % 2 === 0;
						case 2: return c % 3 === 0;
						case 3: return (r + c) % 3 === 0;
						case 4: return (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0;
						case 5: return ((r * c) % 2) + ((r * c) % 3) === 0;
						case 6: return (((r * c) % 2) + ((r * c) % 3)) % 2 === 0;
						default: return (((r + c) % 2) + ((r * c) % 3)) % 2 === 0;
					}
				}
				function applyMask(k) {
					for (var r = 0; r < size; r++) {
						for (var c = 0; c < size; c++) {
							if (!fixed[r][c] && maskBit(k, r, c)) { m[r][c] ^= 1; }
						}
					}
				}
				function formatBits(k) {
					var data = k;
					var d = data << 10;
					for (var i2 = 4; i2 >= 0; i2--) {
						if (d & (1 << (i2 + 10))) { d ^= 0x537 << i2; }
					}
					return ((data << 10) | d) ^ 0x5412;
				}
				function placeFormat(fbits) {
					for (var i2 = 0; i2 < 15; i2++) {
						var v = (fbits >> i2) & 1;
						if (i2 < 6) { setF(8, i2, v); }
						else if (i2 === 6) { setF(8, 7, v); }
						else if (i2 === 7) { setF(8, 8, v); }
						else if (i2 === 8) { setF(7, 8, v); }
						else { setF(14 - i2, 8, v); }
						if (i2 < 8) { setF(8, size - 1 - i2, v); }
						else { setF(size - 15 + i2, 8, v); }
					}
				}
				function penalty() {
					var p = 0;
					var r, c, run;
					for (r = 0; r < size; r++) {
						run = 1;
						for (c = 1; c < size; c++) {
							if (m[r][c] === m[r][c - 1]) { run++; if (run === 5) { p += 3; } else if (run > 5) { p += 1; } } else { run = 1; }
						}
					}
					for (c = 0; c < size; c++) {
						run = 1;
						for (r = 1; r < size; r++) {
							if (m[r][c] === m[r - 1][c]) { run++; if (run === 5) { p += 3; } else if (run > 5) { p += 1; } } else { run = 1; }
						}
					}
					for (r = 0; r < size - 1; r++) {
						for (c = 0; c < size - 1; c++) {
							var v = m[r][c];
							if (v === m[r][c + 1] && v === m[r + 1][c] && v === m[r + 1][c + 1]) { p += 3; }
						}
					}
					return p;
				}
				var bestK = 0;
				var bestP = null;
				for (var mk = 0; mk < 8; mk++) {
					applyMask(mk);
					var pv = penalty();
					if (bestP === null || pv < bestP) { bestP = pv; bestK = mk; }
					applyMask(mk);
				}
				applyMask(bestK);
				placeFormat(formatBits(bestK));
				return { size: size, modules: m, mask: bestK };

			}
			/* DP-QR-END */

			function drawQr(el, text) {
				var mat = null;
				try { mat = dpQrMatrix(text); } catch (e) { mat = null; }
				if (!mat) { el.textContent = ''; return false; }
				var qz = 4;
				var scale = 6;
				var total = mat.size + qz * 2;
				var c = document.createElement('canvas');
				c.width = total * scale;
				c.height = total * scale;
				var ctx = c.getContext('2d');
				ctx.fillStyle = '#ffffff';
				ctx.fillRect(0, 0, c.width, c.height);
				ctx.fillStyle = '#000000';
				for (var r = 0; r < mat.size; r++) {
					for (var cc = 0; cc < mat.size; cc++) {
						if (mat.modules[r][cc]) { ctx.fillRect((cc + qz) * scale, (r + qz) * scale, scale, scale); }
					}
				}
				el.innerHTML = '';
				el.appendChild(c);
				return true;
			}

			var voice = null;
			/* v0.6: preferuj spokojniejszy głos pl-PL; jeśli w telefonie jest jeden — zostaje ten sam */
			var VOICE_PREF = ['microsoft marek', 'microsoft paulina', 'google polski', 'polish'];
			function pickVoice() {
				try {
					if (!window.speechSynthesis) { return; }
					var vs = speechSynthesis.getVoices() || [];
					var pl = [];
					for (var i = 0; i < vs.length; i++) {
						if (/^pl/i.test(vs[i].lang) || /polish/i.test(vs[i].name)) { pl.push(vs[i]); }
					}
					if (!pl.length) { voice = null; return; }
					for (var k = 0; k < VOICE_PREF.length; k++) {
						for (var j = 0; j < pl.length; j++) {
							if (String(pl[j].name || '').toLowerCase().indexOf(VOICE_PREF[k]) > -1) { voice = pl[j]; return; }
						}
					}
					voice = pl[0];
				} catch (e) {}
			}
			if (window.speechSynthesis) {
				pickVoice();
				try { speechSynthesis.onvoiceschanged = pickVoice; } catch (e) {}
			}
			function showCue(text) {
				var box = document.getElementById('dp-eng-cue');
				if (box) { box.textContent = text; }
			}
			/* v0.6: kolejka mowy — zdania nie przerywają się nawzajem (cancel tylko w speechStop / speakNow) */
			var speechQ = [];
			var speechBusy = false;
			function speechEstimate(text) {
				return Math.max(1800, Math.min(12000, Math.round((String(text || '').length / 12) * 1000)));
			}
			function speak(text, cb) {
				showCue(text);
				if (state.voiceOff || !window.speechSynthesis || !window.SpeechSynthesisUtterance) {
					if (cb) { setTimeout(cb, state.voiceOff ? 600 : 900); }
					return;
				}
				speechQ.push({ text: String(text), cb: cb || null });
				pumpSpeech();
			}
			function pumpSpeech() {
				if (speechBusy || !speechQ.length) { return; }
				var item = speechQ.shift();
				speechBusy = true;
				var done = false;
				var finish = function () {
					if (done) { return; }
					done = true;
					speechBusy = false;
					if (item.cb) { try { item.cb(); } catch (e) {} }
					setTimeout(pumpSpeech, 80);
				};
				try {
					var u = new SpeechSynthesisUtterance(item.text);
					u.lang = 'pl-PL';
					if (voice) { u.voice = voice; }
					/* v0.6: spokojniejszy lektor — wolniejsze tempo i niższy ton */
					u.rate = 0.88;
					u.pitch = 0.95;
					u.volume = 1;
					u.onend = finish;
					u.onerror = finish;
					speechSynthesis.speak(u);
					try { speechSynthesis.resume(); } catch (e) {}
					setTimeout(function () { try { speechSynthesis.resume(); } catch (e) {} }, 300);
					setTimeout(finish, speechEstimate(item.text) + 1800);
				} catch (e) {
					finish();
				}
			}
			/* v0.6: natychmiastowa wypowiedź (tylko „Koniec nagrywania”) — czyści kolejkę, żeby komunikat był wyraźny */
			function speakNow(text, cb) {
				speechQ = [];
				var had = speechBusy;
				speechBusy = false;
				try { if (window.speechSynthesis) { speechSynthesis.cancel(); } } catch (e) {}
				if (had) { setTimeout(function () { speak(text, cb); }, 90); }
				else { speak(text, cb); }
			}
			function speechStop() {
				speechQ = [];
				speechBusy = false;
				try { if (window.speechSynthesis) { speechSynthesis.cancel(); } } catch (e) {}
			}
			/* v0.13.3: głos bez zmiany tekstu cue (skan twarzy, wywiad, powitanie) — respektuje wyciszenie */
			function sayVoice(text) {
				if (state.voiceOff || !text || !window.speechSynthesis || !window.SpeechSynthesisUtterance) { return; }
				speechQ.push({ text: String(text), cb: null });
				pumpSpeech();
			}
			/* v0.8 (E3-G): asystent kadru — leniwe ładowanie Face Landmarkera (self-host, bez CDN, obraz nie opuszcza telefonu) */
			var fg = { state: 'idle', landmarker: null, lastRun: 0, lastVideoTime: -1, lastEval: null, okSince: 0, lastCue: 0 };
			function loadFaceGuide() {
				if (fg.state === 'ready' || fg.state === 'loading' || fg.state === 'off') { return; }
				if (!FG_BASE || !window.WebAssembly || !window.fetch) { fg.state = 'off'; return; }
				fg.state = 'loading';
				var modRef = null;
				var make = function (fileset, delegate) {
					return modRef.FaceLandmarker.createFromOptions(fileset, {
						baseOptions: { modelAssetPath: FG_BASE + 'face_landmarker.task', delegate: delegate },
						runningMode: 'VIDEO',
						numFaces: 1,
						outputFaceBlendshapes: false,
						outputFacialTransformationMatrixes: false
					});
				};
				import(FG_BASE + 'vision_bundle.mjs').then(function (mod) {
					modRef = mod;
					return mod.FilesetResolver.forVisionTasks(FG_BASE + 'wasm');
				}).then(function (fileset) {
					return make(fileset, 'GPU').catch(function () { return make(fileset, 'CPU'); });
				}).then(function (lm) {
					fg.landmarker = lm;
					fg.state = 'ready';
				}).catch(function () { fg.state = 'off'; });
			}
			var fgCv = null;
			function guideStats(live) {
				if (!fgCv) { fgCv = document.createElement('canvas'); fgCv.width = 64; fgCv.height = 36; }
				var ctx = fgCv.getContext('2d');
				try { ctx.drawImage(live, 0, 0, 64, 36); } catch (e) { return null; }
				var d;
				try { d = ctx.getImageData(0, 0, 64, 36).data; } catch (e) { return null; }
				var n = 64 * 36, sum = 0, cTooth = 0, cCount = 0, allTooth = 0, sx = 0, sy = 0;
				for (var i = 0, p = 0; i < n; i++, p += 4) {
					var r = d[p], g = d[p + 1], b = d[p + 2];
					var l = 0.299 * r + 0.587 * g + 0.114 * b;
					sum += l;
					var xi = i % 64, yi = Math.floor(i / 64);
					var mx = Math.max(r, g, b), mn = Math.min(r, g, b);
					var sat = mx ? (mx - mn) / mx : 0;
					var isTooth = (l > 140 && sat < 0.28);
					if (isTooth) { allTooth++; sx += xi; sy += yi; }
					if (xi >= 12 && xi < 52 && yi >= 7 && yi < 29) {
						cCount++;
						if (isTooth) { cTooth++; }
					}
				}
				return {
					luma: sum / n,
					toothRatio: cCount ? cTooth / cCount : 0,
					toothAll: allTooth / n,
					toothCx: allTooth ? (sx / allTooth) / 64 : 0.5,
					toothCy: allTooth ? (sy / allTooth) / 36 : 0.5
				};
			}
			function faceGuideTick(now, elapsedMs) {
				if (fg.state !== 'ready' || !fg.landmarker) { return null; }
				var live = document.getElementById('dp-eng-live');
				if (!live || !live.videoWidth) { return null; }
				if (now - fg.lastRun < 350) { return fg.lastEval; }
				fg.lastRun = now;
				var lms = null;
				try {
					if (live.currentTime !== fg.lastVideoTime) {
						fg.lastVideoTime = live.currentTime;
						var res = fg.landmarker.detectForVideo(live, now);
						lms = (res && res.faceLandmarks && res.faceLandmarks.length) ? res.faceLandmarks[0] : null;
					}
				} catch (e) { lms = null; }
				var stats = guideStats(live);
				var elapsed = (typeof elapsedMs === 'number') ? elapsedMs : (rec.capturing ? (Date.now() - rec.startAt) : 0);
				fg.lastEval = dpGuideEval(lms, stats || {}, elapsed);
				return fg.lastEval;
			}
			/* v0.8: faza „Ustawienie kadru” — prowadzimy głosem; po ~1,2 s stabilnego OK start nagrywania */
			function preRoll(startedAt) {
				if (!rec.stream || rec.capturing) { return; }
				var now = Date.now();
				var t0 = startedAt || now;
				var elapsed = now - t0;
				var ev = (fg.state === 'ready') ? faceGuideTick(now, elapsed) : null;
				if (ev) {
					showCue(ev.msg);
					if (ev.ok) {
						if (!fg.okSince) { fg.okSince = now; vibrate(60); }
						if (now - fg.okSince >= 1200) {
							fg.okSince = 0;
							beginCapture();
							return;
						}
					} else {
						fg.okSince = 0;
						if (!speechBusy && !speechQ.length && (now - fg.lastCue > 3200)) {
							fg.lastCue = now;
							speak(ev.msg);
						}
					}
					if (elapsed > 15000) { beginCapture(); return; }
				} else if (elapsed > 3500 || fg.state === 'off') {
					beginCapture();
					return;
				}
				rec.timers.push(setTimeout(function () { preRoll(t0); }, 420));
			}
			/* v0.13 (Etap A): skan twarzy — kamera przednia, bez nagrywania; do serwera trafiają tylko obserwacje (liczby) */
			var face = { stream: null, running: false, tasks: [], idx: 0, samples: [], timers: [], lastRun: 0, lastVideoTime: -1, t0: 0, wait0: 0, lastCue: 0 };
			function faceTasks() {
				var sc = state.scenario || SCENARIOS.ogolny;
				return (sc.face && sc.face.tasks && sc.face.tasks.length) ? sc.face.tasks.slice() : ['neutral'];
			}
			function faceCue(msg) {
				var c = document.getElementById('dp-eng-face-cue');
				if (c) { c.textContent = msg || ''; }
			}
			function faceStopStream() {
				if (face.stream) {
					try { face.stream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
				}
				face.stream = null;
				try {
					var v = document.getElementById('dp-eng-face-live');
					if (v) { v.srcObject = null; }
				} catch (e) {}
			}
			function faceReset() {
				face.running = false;
				face.samples = [];
				face.idx = 0;
				face.lastRun = 0;
				face.lastVideoTime = -1;
				face.wait0 = 0;
				face.timers.forEach(function (t) { clearTimeout(t); });
				face.timers = [];
				faceStopStream();
				var st = document.getElementById('dp-eng-face-stage');
				if (st) { st.hidden = true; }
				var ac = document.getElementById('dp-eng-face-actions');
				if (ac) { ac.hidden = false; }
			}
			function faceFinish(skipped) {
				face.running = false;
				face.timers.forEach(function (t) { clearTimeout(t); });
				face.timers = [];
				faceStopStream();
				var st = document.getElementById('dp-eng-face-stage');
				if (st) { st.hidden = true; }
				var ac = document.getElementById('dp-eng-face-actions');
				if (ac) { ac.hidden = false; }
				var oval = document.getElementById('dp-eng-face-oval');
				if (oval) { oval.className = 'dp-eng-face-oval'; }
				var box = document.getElementById('dp-eng-face-result');
				if (box) {
					if (!state.faceObs.length) {
						if (fg.state === 'off') {
							box.textContent = 'Skan twarzy jest niedostępny (brak modelu analizy twarzy na serwerze) — pomijamy skan i przechodzimy do nagrania ust.';
						} else {
							box.textContent = skipped ? 'Skan twarzy pominięty — przechodzimy do nagrania ust.' : 'Skan twarzy nie zwrócił obserwacji (brak wyraźnej twarzy w kadrze).';
						}
					} else {
						box.textContent = 'Skan twarzy: ' + state.faceObs.map(function (o) {
							var tl = (o.task === 'smile') ? 'uśmiech' : 'twarz';
							var lv = (o.level === 'brak') ? 'w normie' : o.level;
							var sd = (o.side === 'R') ? ' (strona prawa)' : ((o.side === 'L') ? ' (strona lewa)' : '');
							return tl + ' — asymetria ' + lv + sd;
						}).join('; ') + '. To wstępna obserwacja — ocenia lekarz.';
					}
				}
				sayVoice(state.faceObs.length ? 'Skan twarzy zakończony. Naciśnij: dalej, nagranie ust.' : 'Skan twarzy pominięty. Możesz przejść do nagrania ust.');
			}
			function faceTaskDone() {
				var task = face.tasks[face.idx] || 'neutral';
				var obs = dpFaceAgg(face.samples, task);
				if (obs) { state.faceObs.push(obs); }
				face.samples = [];
				face.idx++;
				face.t0 = Date.now();
				if (face.idx < face.tasks.length) {
					var nxtMsg = (face.tasks[face.idx] === 'smile') ? 'Teraz uśmiechnij się i pokaż zęby.' : 'Patrz prosto w kamerę…';
					faceCue(nxtMsg);
					sayVoice(nxtMsg);
					face.timers.push(setTimeout(faceTick, 700));
					return;
				}
				faceFinish(false);
			}
			function faceTick() {
				if (!face.running) { return; }
				var now = Date.now();
				var elapsed = now - face.t0;
				var live = document.getElementById('dp-eng-face-live');
				var task = face.tasks[face.idx] || 'neutral';
				if (fg.state === 'off') { faceFinish(true); return; }
				if (fg.state !== 'ready') {
					/* v0.13.1: model jeszcze się ładuje — nie licz limitu zadania (max 12 s oczekiwania) */
					if (!face.wait0) { face.wait0 = now; }
					if (now - face.wait0 > 12000) { faceFinish(true); return; }
					face.t0 = now;
					faceCue('Przygotowuję analizę twarzy…');
					face.timers.push(setTimeout(faceTick, 250));
					return;
				}
				face.wait0 = 0;
				if (fg.state === 'ready' && fg.landmarker && live && live.videoWidth && (now - face.lastRun >= 350)) {
					face.lastRun = now;
					var lms = null;
					try {
						if (live.currentTime !== face.lastVideoTime) {
							face.lastVideoTime = live.currentTime;
							var res = fg.landmarker.detectForVideo(live, now);
							lms = (res && res.faceLandmarks && res.faceLandmarks.length) ? res.faceLandmarks[0] : null;
						}
					} catch (e) { lms = null; }
					var ev = dpFaceEval(lms, { task: task });
					faceCue(ev.msg);
					var oval = document.getElementById('dp-eng-face-oval');
					if (oval) {
						oval.className = 'dp-eng-face-oval' + ((ev.ok && ev.frontal && ev.frame && ev.frame.fit) ? ' ok' : (ev.frontal ? ' warn' : ''));
					}
					if (ev.msg && (now - face.lastCue > 3500) && !speechBusy && !speechQ.length) {
						face.lastCue = now;
						sayVoice(ev.msg);
					}
					if (ev.ok && ev.frontal && ev.frame && ev.frame.fit) {
						face.samples.push(ev);
						if (face.samples.length >= 8) { faceTaskDone(); return; }
					}
				}
				if (elapsed > 8000) { faceTaskDone(); return; }
				face.timers.push(setTimeout(faceTick, 250));
			}
			function faceStart() {
				if (face.running) { return; }
				var box = document.getElementById('dp-eng-face-result');
				if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
					state.faceObs = [];
					if (box) { box.textContent = 'Ta przeglądarka nie obsługuje kamery — pomijamy skan twarzy.'; }
					return;
				}
				renderScenario();
				face.tasks = faceTasks();
				face.idx = 0;
				face.samples = [];
				face.lastRun = 0;
				face.lastVideoTime = -1;
				face.wait0 = 0;
				state.faceObs = [];
				if (box) { box.textContent = ''; }
				loadFaceGuide();
				if (fg.state === 'off') {
					if (box) { box.textContent = 'Skan twarzy jest niedostępny (brak modelu analizy twarzy na serwerze) — pomijamy skan i przechodzimy do nagrania ust.'; }
					return;
				}
				var cu1 = { video: { facingMode: { ideal: 'user' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false };
				var cu2 = { video: true, audio: false };
				navigator.mediaDevices.getUserMedia(cu1).catch(function () { return navigator.mediaDevices.getUserMedia(cu2); }).then(function (stream) {
					face.stream = stream;
					var st = document.getElementById('dp-eng-face-stage');
					if (st) { st.hidden = false; }
					var live = document.getElementById('dp-eng-face-live');
					if (live) {
						live.srcObject = stream;
						try { var pl = live.play(); if (pl && pl.catch) { pl.catch(function () {}); } } catch (e) {}
					}
					var ac = document.getElementById('dp-eng-face-actions');
					if (ac) { ac.hidden = true; }
					face.running = true;
					face.t0 = Date.now();
					face.lastCue = 0;
					faceCue('Patrz prosto w kamerę…');
					sayVoice('Za chwilę zeskanuję Twoją twarz. Trzymaj telefon na wysokości twarzy, około czterdziestu centymetrów, i patrz prosto w kamerę. Dopasuj twarz do zielonej elipsy.');
					faceTick();
				}).catch(function (err) {
					state.faceObs = [];
					faceFinish(true);
					var en = (err && err.name) ? (' [' + err.name + ']') : '';
					if (box) { box.textContent = 'Nie udało się uruchomić przedniej kamery' + en + ' — pomijamy skan twarzy.'; }
				});
			}
			function vibrate(pattern) {
				try { if (navigator.vibrate) { navigator.vibrate(pattern); } } catch (e) {}
			}
			function el(tag, cls, text) {
				var e = document.createElement(tag);
				if (cls) { e.className = cls; }
				if (text !== undefined && text !== null) { e.textContent = String(text); }
				return e;
			}

			function ensureQr() {
				if (state.qrDone) { return; }
				var url = location.origin + location.pathname + '?sesja=' + encodeURIComponent(state.session);
				state.qrUrl = url;
				var urlEl = document.getElementById('dp-eng-qr-url');
				if (urlEl) { urlEl.textContent = url; }
				var box = document.getElementById('dp-eng-qr');
				if (box) { drawQr(box, url); }
				state.qrDone = true;
			}

			/* v0.5: wywiad z komputera na telefon (QR) — krótkotrwały transient 15 min po stronie serwera, bez PII */
			function saveHandoff() {
				if (isTouch || !state.session) { return; }
				var fd = new FormData(document.getElementById('dp-eng-interview'));
				fd.append('action', 'dp_engine01_handoff_set');
				fd.append('nonce', NONCE);
				fd.append('handoff', state.session);
				fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
			}
			function applyHandoff(d) {
				if (!d || !d.found || !d.interview) { return false; }
				var iv = d.interview;
				var f = document.getElementById('dp-eng-interview');
				if (!f) { return false; }
				var q = function (sel) { return f.querySelector(sel); };
				['symptom', 'duration'].forEach(function (name) {
					if (!iv[name]) { return; }
					var r = q('input[name="' + name + '"][value="' + String(iv[name]) + '"]');
					if (r) { r.checked = true; }
				});
				['swelling', 'fever', 'trauma', 'bleeding', 'age_group'].forEach(function (name) {
					var sel = q('[name="' + name + '"]');
					if (sel && iv[name]) { sel.value = String(iv[name]); }
				});
				['night_pain', 'trismus', 'breathing', 'rapid_swelling'].forEach(function (name) {
					var cb = q('[name="' + name + '"]');
					if (cb) { cb.checked = !!iv[name]; }
				});
				var p = document.getElementById('dp-eng-pain');
				var pv = document.getElementById('dp-eng-pain-val');
				if (p) { p.value = String(iv.pain || 0); }
				if (pv) { pv.textContent = String(iv.pain || 0); }
				var dsc = q('[name="description"]');
				if (dsc && iv.description) { dsc.value = String(iv.description); }
				if (iv.city) { setCity(String(iv.city), d.city_label || String(iv.city), '(przeniesione z komputera)'); }
				var msg = document.getElementById('dp-eng-rec-msg');
				if (msg) { msg.textContent = 'Wywiad przeniesiony z komputera — możesz go poprawić (Wstecz: wywiad).'; }
				return true;
			}
			function fetchHandoff(cb) {
				var fd = new FormData();
				fd.append('action', 'dp_engine01_handoff_get');
				fd.append('nonce', NONCE);
				fd.append('handoff', state.session);
				fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (j) { var ok = !!(j && j.success && applyHandoff(j.data)); if (cb) { cb(ok); } })
					.catch(function () { if (cb) { cb(false); } });
			}

			function show(n) {
				Array.prototype.forEach.call(steps, function (s) {
					s.hidden = parseInt(s.getAttribute('data-step'), 10) !== n;
				});
				if (n === 0 && !state.helloSpoken) {
					state.helloSpoken = true;
					sayVoice('Dzień dobry. To krótka wstępna analiza stomatologiczna. To nie diagnoza — nagranie ocenia lekarz. Zadam kilka pytań, potem zrobimy skan twarzy i krótkie nagranie ust. Mój głos możesz wyłączyć przyciskiem głośnika w prawym górnym rogu.');
				}
				if (n === 1 && !state.ivSpoken) {
					state.ivSpoken = true;
					sayVoice('Krok pierwszy: wywiad. Wybierz główny objaw, na przykład ból zęba. Potem wskaż, od kiedy trwa, i wybierz swoje miasto. Na końcu naciśnij: dalej, nagranie.');
				}
				if (n !== 3) { stopCapture('nav'); }
				if (n !== 2) { faceReset(); }
				if (n === 1 && !state.located) { locate(); }
				if (n === 2) { renderScenario(); }
				if (n === 3) {
					var desk = document.getElementById('dp-eng-desktop');
					if (desk && !isTouch) { desk.hidden = false; ensureQr(); saveHandoff(); }
					renderScenario();
				}
				if (n === 5) { renderClinicOpts(); }
				if (root.scrollTo) { root.scrollTo(0, 0); }
			}
			function openOverlay(n) {
				root.hidden = false;
				document.documentElement.className += ' dp-eng-lock';
				show(n);
				if (location.hash !== '#badanie') {
					try { history.pushState({ dpEng: 1 }, '', '#badanie'); } catch (e) { location.hash = '#badanie'; }
				}
			}
			function closeOverlay() {
				stopCapture('close');
				faceReset();
				speechStop();
				root.hidden = true;
				document.documentElement.className = document.documentElement.className.replace(/\s*dp-eng-lock/g, '');
				if (location.hash === '#badanie') {
					try { history.replaceState(null, '', location.pathname + location.search); } catch (e) { location.hash = ''; }
				}
			}
			if (launch) {
				launch.addEventListener('click', function () { openOverlay(state.city ? 1 : 0); });
			}
			document.getElementById('dp-eng-close').addEventListener('click', closeOverlay);
			document.addEventListener('keydown', function (e) {
				if (e.key !== 'Escape' || root.hidden) { return; }
				var gm = document.getElementById('dp-eng-gmodal');
				if (gm && !gm.hidden) { closeGoogle(); return; }
				closeOverlay();
			});
			/* v0.8.1: modal opinii Google — zamykanie przyciskiem, tłem i Esc */
			var gmodal = document.getElementById('dp-eng-gmodal');
			if (gmodal) {
				gmodal.addEventListener('click', function (ev) { if (ev.target === gmodal) { closeGoogle(); } });
			}
			var gclose = document.getElementById('dp-eng-gmodal-close');
			if (gclose) { gclose.addEventListener('click', closeGoogle); }
			window.addEventListener('popstate', function () {
				if (!root.hidden && location.hash !== '#badanie') { closeOverlay(); }
			});
			if (urlSession) {
				setTimeout(function () {
					fetchHandoff(function (found) {
						openOverlay(found ? 2 : 1);
						if (found) { locate(); }
					});
				}, 250);
			}

			var SCENARIOS = {
				bol_zeba: {
					title: 'Nagranie: ząb, który boli',
					face: { tasks: ['neutral'] },
					intro: 'Nagrywamy około 40 sekund. Trzymaj telefon spokojnie, tylną kamerą, z włączoną lampą. Będę mówił powoli, co robić.',
					min: 24, max: 60,
					phases: [
						{ text: 'Powoli otwórz usta.', gap: 2200 },
						{ text: 'Pokaż ząb, który boli — najpierw z przodu.', gap: 2600 },
						{ text: 'Wskaż palcem ten ząb.', gap: 2200 },
						{ text: 'Teraz powoli przesuń telefon na bok. Pokaż ten ząb z boku.', gap: 2600 },
						{ text: 'Delikatnie podnieś palcem wargę. Pokaż dziąsło przy tym zębie.', gap: 2600 },
						{ text: 'Przesuń telefon na drugą stronę. Pokaż zęby dla porównania.', gap: 2600 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2600 }
					],
					checks: ['Udało się pokazać ząb, który boli', 'Widać dziąsło przy tym zębie']
				},
				kanalowe_ropien: {
					title: 'Nagranie: kanałowe / ropień',
					face: { tasks: ['neutral'] },
					intro: 'Nagrywamy około 40 sekund. Pokażemy miejsce, które boli lub jest obrzęknięte, a potem okolicę gardła i szyi. Mówię powoli, co robić.',
					min: 24, max: 60,
					phases: [
						{ text: 'Powoli otwórz usta.', gap: 2200 },
						{ text: 'Pokaż ząb i dziąsło, które są najbardziej zmienione.', gap: 2600 },
						{ text: 'Wskaż palcem to miejsce.', gap: 2200 },
						{ text: 'Przesuń telefon na bok. Pokaż obrzęk lub dziąsło z boku.', gap: 2600 },
						{ text: 'Otwórz szeroko usta i powiedz A. Pokaż gardło.', gap: 2600 },
						{ text: 'Opuść telefon. Pokaż brodę oraz szyję z obu stron.', gap: 2600 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2600 }
					],
					checks: ['Pokazano zmienione miejsce', 'Pokazano gardło lub okolicę szyi']
				},
				dziasla: {
					title: 'Nagranie: dziąsła',
					face: { tasks: ['neutral'] },
					intro: 'Nagrywamy około 35 sekund. Pokażemy dziąsła z przodu i z boków. Mówię powoli, co robić.',
					min: 22, max: 55,
					phases: [
						{ text: 'Powoli otwórz usta.', gap: 2200 },
						{ text: 'Delikatnie odsłoń palcem wargę. Pokaż dziąsła z przodu.', gap: 2400 },
						{ text: 'Powoli przesuń palcem wzdłuż dziąseł w prawą stronę.', gap: 2400 },
						{ text: 'Teraz w lewo.', gap: 2200 },
						{ text: 'Pokaż dziąsło od strony języka, jeśli możesz.', gap: 2400 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2400 }
					],
					checks: ['Pokazano dziąsła z przodu', 'Pokazano dziąsła z obu stron']
				},
				ogolny: {
					title: 'Nagranie: przegląd jamy ustnej',
					face: { tasks: ['neutral'] },
					intro: 'Nagrywamy około 35 sekund. Pokażemy zęby z przodu, z boków i gardło. Mówię powoli, co robić.',
					min: 22, max: 55,
					phases: [
						{ text: 'Powoli otwórz usta. Pokaż zęby górne i dolne z przodu.', gap: 2400 },
						{ text: 'Powoli przesuń telefon na bok w prawo.', gap: 2400 },
						{ text: 'Teraz na bok w lewo.', gap: 2400 },
						{ text: 'Otwórz szeroko usta i pokaż gardło.', gap: 2400 },
						{ text: 'Zamknij usta i pokaż uśmiech.', gap: 2400 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2400 }
					],
					checks: ['Pokazano zęby z przodu', 'Pokazano boki i gardło']
				},
				brak_zeba: {
					title: 'Nagranie: brak zęba / implant',
					face: { tasks: ['neutral', 'smile'] },
					intro: 'Nagrywamy około 35 sekund. Pokażemy miejsce po brakującym zębie i sąsiednie zęby. Mówię powoli, co robić.',
					min: 22, max: 55,
					phases: [
						{ text: 'Powoli otwórz usta. Pokaż miejsce po brakującym zębie z przodu.', gap: 2400 },
						{ text: 'Wskaż palcem lukę po zębie.', gap: 2200 },
						{ text: 'Powoli przesuń telefon na bok. Pokaż lukę z profilu.', gap: 2400 },
						{ text: 'Zamknij zęby i pokaż cały łuk.', gap: 2400 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2400 }
					],
					checks: ['Pokazano lukę z przodu i z boku', 'Widać sąsiednie zęby']
				},
				proteza: {
					title: 'Nagranie: proteza / korona / most',
					face: { tasks: ['neutral', 'smile'] },
					intro: 'Nagrywamy około 35 sekund. Pokażemy protezę lub koronę z przodu, z boków oraz zgryz. Mówię powoli, co robić.',
					min: 22, max: 55,
					phases: [
						{ text: 'Powoli otwórz usta. Pokaż protezę, koronę lub most z przodu.', gap: 2400 },
						{ text: 'Powoli przesuń telefon na bok w prawo.', gap: 2400 },
						{ text: 'Teraz na bok w lewo.', gap: 2400 },
						{ text: 'Zamknij zęby. Pokaż zgryz.', gap: 2400 },
						{ text: 'Pokaż okoliczne dziąsła.', gap: 2400 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2400 }
					],
					checks: ['Pokazano protezę lub koronę', 'Widać zgryz']
				},
				zgryz: {
					title: 'Nagranie: zgryz / aparat',
					face: { tasks: ['neutral', 'smile'] },
					intro: 'Nagrywamy około 35 sekund. Pokażemy zgryz z przodu i z obu boków. Mówię powoli, co robić.',
					min: 22, max: 55,
					phases: [
						{ text: 'Zamknij zęby. Pokaż zgryz z przodu.', gap: 2400 },
						{ text: 'Powoli obróć głowę. Pokaż zgryz z prawego boku.', gap: 2400 },
						{ text: 'Teraz z lewego boku.', gap: 2400 },
						{ text: 'Pokaż zęby dolne bez zwarcia.', gap: 2400 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2400 }
					],
					checks: ['Pokazano zgryz z przodu', 'Pokazano oba boki']
				},
				estetyka: {
					title: 'Nagranie: estetyka / wybielanie',
					face: { tasks: ['neutral', 'smile'] },
					intro: 'Nagrywamy około 35 sekund. Najlepiej w świetle dziennym. Mówię powoli, co robić.',
					min: 22, max: 55,
					phases: [
						{ text: 'Uśmiechnij się. Pokaż zęby w zgryzie.', gap: 2400 },
						{ text: 'Powoli obróć głowę o czterdzieści pięć stopni w lewo.', gap: 2400 },
						{ text: 'Teraz o czterdzieści pięć stopni w prawo.', gap: 2400 },
						{ text: 'Pokaż zęby górne i dolne osobno.', gap: 2400 },
						{ text: 'Dobrze. Jeszcze chwilę. Za moment zakończę nagrywanie.', gap: 2400 }
					],
					checks: ['Pokazano uśmiech z przodu', 'Pokazano oba profile']
				},

			};

			function scenarioFor() {
				var f = document.getElementById('dp-eng-interview');
				var sym = 'inny';
				var night = false;
				try {
					var s = f.querySelector('input[name="symptom"]:checked');
					if (s) { sym = s.value; }
					var n = f.querySelector('input[name="night_pain"]');
					night = !!(n && n.checked);
				} catch (e) {}
				if (sym === 'bol_zeba' && night) { return 'kanalowe_ropien'; }
				var map = { bol_zeba: 'bol_zeba', kanalowe_ropien: 'kanalowe_ropien', dziasla: 'dziasla', brak_zeba: 'brak_zeba', proteza: 'proteza', zgryz: 'zgryz', estetyka: 'estetyka' };
				return map[sym] || 'ogolny';
			}
			function renderScenario() {
				state.scenarioId = scenarioFor();
				state.scenario = SCENARIOS[state.scenarioId] || SCENARIOS.ogolny;
				var sc = state.scenario;
				var t = document.getElementById('dp-eng-scn-title');
				var i = document.getElementById('dp-eng-scn-intro');
				var ul = document.getElementById('dp-eng-phases');
				if (t) { t.textContent = 'Krok 3: ' + sc.title; }
				if (i) { i.textContent = sc.intro; }
				if (ul) {
					ul.innerHTML = '';
					sc.phases.forEach(function (p) {
						var li = document.createElement('li');
						li.textContent = p.text;
						ul.appendChild(li);
					});
				}
			}

			var MIMES = ['video/mp4;codecs=avc1.42E01E', 'video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'];
			var rec = { stream: null, recorder: null, chunks: [], timers: [], torch: false, watch: null, lastHint: 0, capturing: false, startAt: 0, maxMs: 60000, endSaid: false };

			function clearTimers() {
				rec.timers.forEach(function (t) { clearTimeout(t); });
				rec.timers = [];
			}
			function pickMime() {
				if (!window.MediaRecorder) { return ''; }
				for (var i = 0; i < MIMES.length; i++) {
					try { if (MediaRecorder.isTypeSupported(MIMES[i])) { return MIMES[i]; } } catch (e) {}
				}
				return '';
			}
			function stopStream() {
				if (rec.stream) {
					try { rec.stream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
					rec.stream = null;
				}
				try { var live = document.getElementById('dp-eng-live'); if (live) { live.srcObject = null; } } catch (e) {}
			}
			function setRecDot(on) {
				var dot = document.getElementById('dp-eng-recdot');
				if (dot) { dot.hidden = !on; }
			}
			function hideStage() {
				var st = document.getElementById('dp-eng-rec-stage');
				if (st) { st.hidden = true; }
				if (rec.watch) { clearInterval(rec.watch); rec.watch = null; }
				setRecDot(false);
			}
			/* v0.6: reason = 'manual' | 'timer' | 'script' | 'nav' | 'close' | 'reset' — „Koniec nagrywania” mówimy tylko przy realnym końcu */
			function stopCapture(reason) {
				clearTimers();
				var was = rec.capturing;
				rec.capturing = false;
				setRecDot(false);
				if (was) {
					var sayEnd = (reason === undefined || reason === 'manual' || reason === 'timer' || reason === 'script');
					if (sayEnd && !rec.endSaid) {
						rec.endSaid = true;
						showCue('Koniec nagrywania');
						speakNow('Koniec nagrywania. Dziękuję.');
					}
					try {
						if (rec.recorder && rec.recorder.state !== 'inactive') { rec.recorder.stop(); return; }
					} catch (e) {}
				}
				if (rec.watch) { clearInterval(rec.watch); rec.watch = null; }
				stopStream();
				hideStage();
			}
			function setTorch(on) {
				if (!rec.stream) { return; }
				var track = null;
				try { track = rec.stream.getVideoTracks()[0]; } catch (e) {}
				if (!track || !track.applyConstraints) { return; }
				try { track.applyConstraints({ advanced: [{ torch: !!on }] }); } catch (e) {}
				rec.torch = !!on;
			}

			function startRec() {
				var msg = document.getElementById('dp-eng-rec-msg');
				if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
					msg.textContent = 'Ta przeglądarka nie nagrywa w przeglądarce — na telefonie spróbuj w innej przeglądarce, na komputerze wgraj plik wideo.';
					return;
				}
				stopCapture('reset');
				speechStop();
				msg.textContent = 'Uruchamiam tylną kamerę…';
				var exact = { video: { facingMode: { exact: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 }, frameRate: { ideal: 30 } }, audio: false };
				var loose = { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 }, frameRate: { ideal: 30 } }, audio: false };
				navigator.mediaDevices.getUserMedia(exact).catch(function () { return navigator.mediaDevices.getUserMedia(loose); }).then(function (stream) {
					/* v0.7: wyłącznie tylna kamera — przednia jest odrzucana (brak latarki, gorsze parametry) */
					var vtrack = null;
					try { vtrack = stream.getVideoTracks()[0]; } catch (e) {}
					var fset = '';
					try { fset = String((vtrack && vtrack.getSettings ? vtrack.getSettings().facingMode : '') || ''); } catch (e) {}
					var lname = String((vtrack && vtrack.label) || '').toLowerCase();
					var isFront = /front|facetime|selfie/.test(lname) || (fset !== '' && fset !== 'environment');
					if (isFront) {
						try { stream.getTracks().forEach(function (t) { t.stop(); }); } catch (e) {}
						msg.textContent = 'To urządzenie udostępnia tylko przednią kamerę — nagranie zębów wymaga tylnej kamery z lampą. Na telefonie użyj tylnej kamery, a na komputerze zeskanuj kod QR lub wgraj plik wideo.';
						return;
					}
					rec.stream = stream;
					var live = document.getElementById('dp-eng-live');
					live.srcObject = stream;
					document.getElementById('dp-eng-rec-stage').hidden = false;
					document.getElementById('dp-eng-rec-actions').hidden = true;
					document.getElementById('dp-eng-preview-zone').hidden = true;
					/* v0.7: lampa domyślnie włączona (ponawiamy, bo część telefonów zgłasza torch z opóźnieniem) */
					setTorch(true);
					rec.timers.push(setTimeout(function () { setTorch(true); }, 350));
					rec.timers.push(setTimeout(function () { setTorch(true); }, 900));
					/* v0.5: lekkie przybliżenie optyczne/cyfrowe, jeśli kamera je wspiera (zęby wypełniają kadr) */
					try {
						var track = stream.getVideoTracks()[0];
						var caps = track && track.getCapabilities ? track.getCapabilities() : null;
						if (caps && caps.zoom) {
							var zmin = caps.zoom.min !== undefined ? caps.zoom.min : 1;
							var zmax = caps.zoom.max !== undefined ? caps.zoom.max : 1;
							var want = Math.min(zmax, Math.max(zmin, 1.4));
							if (want > zmin) { track.applyConstraints({ advanced: [{ zoom: want }] }); }
						}
					} catch (e) {}
					var mime = pickMime();
					try {
						/* v0.5: 8 Mbps — więcej detalu na zębach i dziąsłach */
						rec.recorder = mime ? new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: 8000000 }) : new MediaRecorder(stream);
					} catch (e) {
						msg.textContent = 'Nie udało się uruchomić nagrywania — spróbuj ponownie lub wgraj plik wideo.';
						stopStream();
						hideStage();
						document.getElementById('dp-eng-rec-actions').hidden = false;
						return;
					}
					rec.chunks = [];
					rec.recorder.ondataavailable = function (e) { if (e.data && e.data.size) { rec.chunks.push(e.data); } };
					rec.recorder.onstop = function () { onRecStop(); };
					msg.textContent = '';
					/* v0.8: ładujemy asystenta kadru równolegle z zapowiedzią; po zapowiedzi faza „Ustawienie kadru” */
					loadFaceGuide();
					speak('Za chwilę zaczniemy nagrywanie. Kamera jest z tyłu telefonu, w górnym rogu, po przeciwnej stronie niż ekran. Skieruj tym górnym rogiem na usta, około trzydziestu do czterdziestu centymetrów od twarzy. Uwaga: lampa świeci jasno i może podrażnić oczy — możesz je przymknąć na czas nagrywania.', function () {
						if (!rec.stream) { return; }
						rec.timers.push(setTimeout(function () { preRoll(0); }, 700));
					});
				}).catch(function () {
					msg.textContent = 'Brak dostępu do tylnej kamery lub brak zgody. Na telefonie zezwól na kamerę i spróbuj ponownie, albo wgraj plik wideo.';
				});
			}
			function beginCapture() {
				if (!rec.recorder) { return; }
				try { rec.recorder.start(); } catch (e) { return; }
				rec.capturing = true;
				rec.endSaid = false;
				rec.startAt = Date.now();
				rec.lastHint = 0;
				fg.okSince = 0;
				fg.lastEval = null;
				fg.lastVideoTime = -1;
				state.recStats = { samples: 0, lightBad: 0, sharpBad: 0, frameBad: 0, lightSum: 0, sharpSum: 0, frameSum: 0 };
				vibrate(80);
				var sc = state.scenario || SCENARIOS.ogolny;
				var est = 0;
				(sc.phases || []).forEach(function (p) {
					est += speechEstimate(p.text) + (typeof p.gap === 'number' ? p.gap : 1800);
				});
				rec.maxMs = Math.max(15000, Math.min(75000, est + 2500));
				setRecDot(true);
				rec.watch = setInterval(watchMetrics, 600);
				rec.timers.push(setTimeout(function () { stopCapture('timer'); }, rec.maxMs));
				/* v0.6: wyraźny start — po skończeniu zapowiedzi odzywa się „Nagrywanie rozpoczęte”, potem sekwencja faz */
				speak('Nagrywanie rozpoczęte.', function () { runPhaseScript(); });
				updateProgress();
			}
			/* v0.6: fazy scenariusza sekwencyjnie — następne polecenie dopiero po skończeniu poprzedniego + pauza */
			function runPhaseScript() {
				var sc = state.scenario || SCENARIOS.ogolny;
				var lis = document.querySelectorAll('#dp-eng-phases li');
				var phases = sc.phases || [];
				var idx = 0;
				var mark = function (i) {
					Array.prototype.forEach.call(lis, function (li, i2) {
						li.className = i2 < i ? 'done' : (i2 === i ? 'active' : '');
					});
				};
				var nextPhase = function () {
					if (!rec.capturing) { return; }
					if (idx >= phases.length) {
						rec.timers.push(setTimeout(function () { stopCapture('script'); }, 2500));
						return;
					}
					var ph = phases[idx];
					mark(idx);
					var gap = (typeof ph.gap === 'number') ? ph.gap : 1800;
					idx++;
					speak(ph.text, function () {
						if (!rec.capturing) { return; }
						rec.timers.push(setTimeout(nextPhase, gap));
					});
				};
				nextPhase();
			}
			function updateProgress() {
				var bar = document.getElementById('dp-eng-prog-bar');
				if (!bar || !rec.capturing) { return; }
				var pct = Math.min(100, Math.round(((Date.now() - rec.startAt) / rec.maxMs) * 100));
				bar.style.width = pct + '%';
			}
			function setInd(id, pct, cls) {
				var node = document.getElementById(id);
				if (!node) { return; }
				node.style.width = Math.max(0, Math.min(100, Math.round(pct))) + '%';
				node.className = cls || '';
			}
			function watchMetrics() {
				updateProgress();
				var live = document.getElementById('dp-eng-live');
				if (!live || !live.videoWidth) { return; }
				/* v0.5: większa próbka 160×90, ostrość znormalizowana do jasności (niezależna od rozdzielczości), kadr = zęby w środku */
				var SW = 160, SH = 90;
				var c = document.createElement('canvas');
				c.width = SW;
				c.height = SH;
				var ctx = c.getContext('2d');
				try { ctx.drawImage(live, 0, 0, SW, SH); } catch (e) { return; }
				var d;
				try { d = ctx.getImageData(0, 0, SW, SH).data; } catch (e) { return; }
				var n = SW * SH;
				var sum = 0;
				var gray = new Float32Array(n);
				var cTooth = 0, cCount = 0;
				var x0 = Math.round(SW * 0.2), x1 = Math.round(SW * 0.8);
				var y0 = Math.round(SH * 0.2), y1 = Math.round(SH * 0.8);
				for (var i = 0, p = 0; i < n; i++, p += 4) {
					var r = d[p], g = d[p + 1], b = d[p + 2];
					var l = 0.299 * r + 0.587 * g + 0.114 * b;
					gray[i] = l;
					sum += l;
					var xi = i % SW, yi = Math.floor(i / SW);
					if (xi >= x0 && xi < x1 && yi >= y0 && yi < y1) {
						cCount++;
						var mx = Math.max(r, g, b), mn = Math.min(r, g, b);
						var sat = mx ? (mx - mn) / mx : 0;
						if (l > 140 && sat < 0.28) { cTooth++; }
					}
				}
				var luma = sum / n;
				var lapAbs = 0, cnt = 0;
				for (var y = 1; y < SH - 1; y++) {
					for (var x = 1; x < SW - 1; x++) {
						var idx = y * SW + x;
						var lap = 4 * gray[idx] - gray[idx - 1] - gray[idx + 1] - gray[idx - SW] - gray[idx + SW];
						lapAbs += lap < 0 ? -lap : lap;
						cnt++;
					}
				}
				var meanAbsLap = cnt ? lapAbs / cnt : 0;
				var sharp = Math.round((meanAbsLap / Math.max(20, luma)) * 1000);
				var toothRatio = cCount ? cTooth / cCount : 0;
				var elapsed = Date.now() - rec.startAt;
				var now = Date.now();
				var lightOk = luma >= 45 && luma <= 215;
				var sharpOk = sharp >= 60;
				var frameOk = toothRatio >= 0.12;
				setInd('dp-eng-ind-light', (luma / 128) * 100, lightOk ? 'ok' : 'warn');
				setInd('dp-eng-ind-sharp', (sharp / 150) * 100, sharpOk ? 'ok' : 'warn');
				setInd('dp-eng-ind-frame', (toothRatio / 0.35) * 100, frameOk ? 'ok' : 'warn');
				if (state.recStats) {
					state.recStats.samples++;
					if (!lightOk) { state.recStats.lightBad++; }
					if (!sharpOk) { state.recStats.sharpBad++; }
					if (elapsed > 5000 && !frameOk) { state.recStats.frameBad++; }
					state.recStats.lightSum += luma;
					state.recStats.sharpSum += sharp;
					state.recStats.frameSum += toothRatio;
				}
				/* v0.8: najpierw asystent kadru (markery twarzy), potem fallback na metryki zębów */
				if (speechBusy || speechQ.length > 0) { return; }
				if (now - rec.lastHint < 6000) { return; }
				if (fg.state === 'ready') {
					var fgev = faceGuideTick(now);
					if (fgev) {
						if (fgev.ok) { return; }
						rec.lastHint = now;
						speak(fgev.msg);
						return;
					}
				}
				if (luma < 45) { rec.lastHint = now; speak('Jest ciemno. Włącz lampę lub obróć się w stronę światła.'); }
				else if (luma > 215) { rec.lastHint = now; speak('Jest za jasno. Odsuń się od okna.'); }
				else if (!sharpOk) { rec.lastHint = now; speak('Obraz jest rozmyty. Przytrzymaj telefon nieruchomo.'); }
				else if (elapsed > 5000 && !frameOk) { rec.lastHint = now; speak('Przybliż telefon. Zęby powinny wypełniać środek kadru.'); }
			}
			function onRecStop() {
				var msg = document.getElementById('dp-eng-rec-msg');
				stopStream();
				hideStage();
				document.getElementById('dp-eng-rec-actions').hidden = false;
				var type = 'video/webm';
				try { type = (rec.recorder && rec.recorder.mimeType) || type; } catch (e) {}
				var blob = new Blob(rec.chunks, { type: type });
				rec.chunks = [];
				if (!blob.size) {
					msg.textContent = 'Nagranie nie powiodło się — spróbuj ponownie.';
					return;
				}
				processVideo(blob, 'browser');
			}
			document.getElementById('dp-eng-rec-start').addEventListener('click', startRec);
			document.getElementById('dp-eng-rec-stop').addEventListener('click', function () { stopCapture('manual'); });
			Array.prototype.forEach.call(document.querySelectorAll('#dp-eng input[type="file"][data-video-file]'), function (inp) {
				inp.addEventListener('change', function () {
					var f = inp.files && inp.files[0];
					if (!f) { return; }
					var src = inp.getAttribute('data-video-file') || 'upload';
					processVideo(f, src);
					inp.value = '';
				});
			});

			function seekTo(v, t) {
				return new Promise(function (resolve) {
					var done = false;
					var fin = function () {
						if (done) { return; }
						done = true;
						v.removeEventListener('seeked', fin);
						resolve();
					};
					v.addEventListener('seeked', fin);
					setTimeout(fin, 1500);
					try { v.currentTime = t; } catch (e) { fin(); }
				});
			}
			function processVideo(blob, source) {
				var msg = document.getElementById('dp-eng-rec-msg');
				msg.textContent = 'Analizuję nagranie (kontrola jakości)…';
				document.getElementById('dp-eng-preview-zone').hidden = true;
				var url = URL.createObjectURL(blob);
				var v = document.createElement('video');
				v.preload = 'auto';
				v.muted = true;
				v.playsInline = true;
				v.src = url;
				v.addEventListener('loadedmetadata', function () {
					var dur = isFinite(v.duration) ? v.duration : 0;
					if (dur && dur < 5) {
						msg.textContent = 'Nagranie jest za krótkie. Nagraj ponownie wg wskazówek.';
						URL.revokeObjectURL(url);
						return;
					}
					sampleVideo(v, url, blob, source, dur);
				});
				v.addEventListener('error', function () {
					msg.textContent = 'Nie udało się odczytać nagrania — spróbuj ponownie.';
					URL.revokeObjectURL(url);
				});
			}
			function sampleVideo(v, url, blob, source, dur) {
				var W = v.videoWidth || 640;
				var H = v.videoHeight || 480;
				var n = 6;
				var samples = [];
				var idx = 0;
				function next() {
					if (idx >= n) { capturePoster(v, url, blob, source, dur, W, H, samples); return; }
					var frac = n > 1 ? (idx / (n - 1)) : 0.5;
					var t = Math.max(0.2, Math.min(dur - 0.2, 0.3 + (dur - 0.6) * frac));
					idx++;
					seekTo(v, t).then(function () {
						var cw = v.videoWidth || W;
						var ch = v.videoHeight || H;
						var c = document.createElement('canvas');
						c.width = cw;
						c.height = ch;
						try { c.getContext('2d').drawImage(v, 0, 0, cw, ch); } catch (e) {}
						var sc = cw > 640 ? 640 : cw;
						var sh = cw > 640 ? Math.round(ch * 640 / cw) : ch;
						var small = document.createElement('canvas');
						small.width = sc;
						small.height = sh;
						try { small.getContext('2d').drawImage(c, 0, 0, sc, sh); } catch (e) {}
						var qc = { ok: true, brightness: 0, sharpness: 0, issues: [] };
						try { qc = dpQcScore(small.getContext('2d').getImageData(0, 0, sc, sh).data, sc, sh, cw, ch); } catch (e) {}
						samples.push({ t: Math.round(t * 10) / 10, qc: qc });
						next();
					});
				}
				next();
			}
			function capturePoster(v, url, blob, source, dur, W, H, samples) {
				var best = samples[0];
				samples.forEach(function (s) {
					if (s.qc.ok && !best.qc.ok) { best = s; } else if (s.qc.ok === best.qc.ok && s.qc.sharpness > best.qc.sharpness) { best = s; }
				});
				seekTo(v, best.t).then(function () {
					var cw = v.videoWidth || W;
					var ch = v.videoHeight || H;
					var c = document.createElement('canvas');
					c.width = cw;
					c.height = ch;
					try { c.getContext('2d').drawImage(v, 0, 0, cw, ch); } catch (e) {}
					var done = function (b) { finalizeMedia(url, blob, source, dur, cw, ch, samples, b, best.t); };
					if (c.toBlob) { c.toBlob(done, 'image/jpeg', 0.85); } else { done(null); }
				});
			}
			function finalizeMedia(url, blob, source, dur, W, H, samples, posterBlob, posterT) {
				var msg = document.getElementById('dp-eng-rec-msg');
				if (!posterBlob) {
					msg.textContent = 'Nie udało się zapisać podglądu nagrania — spróbuj ponownie.';
					URL.revokeObjectURL(url);
					return;
				}
				var okCount = 0;
				var issues = [];
				samples.forEach(function (s) {
					if (s.qc.ok) { okCount++; }
					(s.qc.issues || []).forEach(function (is) { if (issues.indexOf(is) === -1) { issues.push(is); } });
				});
				var dDur = Math.round(dur * 10) / 10;
				state.media = {
					blob: blob,
					url: url,
					source: source,
					mime: blob.type || 'video/webm',
					duration: dDur,
					width: W,
					height: H,
					posterBlob: posterBlob,
					posterT: posterT,
					qc: {
						ok: okCount >= Math.ceil(samples.length / 2),
						issues: issues,
						duration: dDur,
						samples: samples.map(function (s) { return { t: s.t, brightness: s.qc.brightness, sharpness: s.qc.sharpness, ok: s.qc.ok }; })
					}
				};
				showPreview();
			}
			function renderValidation() {
				var m = state.media;
				var sc = state.scenario || SCENARIOS.ogolny;
				var box = document.getElementById('dp-eng-validation');
				if (!box || !m) { return; }
				box.innerHTML = '';
				var durOk = m.duration >= sc.min;
				box.appendChild(el('div', durOk ? 'v-ok' : 'v-bad', (durOk ? 'Czas: OK' : 'Za krótkie nagranie') + ' — ' + m.duration + ' s (zalecane min. ' + sc.min + ' s)'));
				box.appendChild(el('div', m.qc.ok ? 'v-ok' : 'v-bad', m.qc.ok ? 'Jakość techniczna: OK' : 'Jakość — popraw: ' + m.qc.issues.map(qcLabel).join(', ')));
				var rs = state.recStats;
				if (rs && rs.samples > 0) {
					var pctL = Math.round((rs.lightBad / rs.samples) * 100);
					var pctS = Math.round((rs.sharpBad / rs.samples) * 100);
					var pctF = Math.round((rs.frameBad / rs.samples) * 100);
					var liveBad = pctL > 40 || pctS > 40 || pctF > 40;
					box.appendChild(el('div', liveBad ? 'v-bad' : 'v-ok', 'Wskaźniki na żywo: słabe światło ' + pctL + '%, rozmycie ' + pctS + '%, brak zębów w kadrze ' + pctF + '% próbek'));
				}
				box.appendChild(el('p', 'dp-eng-note', 'Potwierdź, co udało się pokazać (zaznacz):'));
				state.selfChecks = [];
				(sc.checks || []).forEach(function (txt, idx) {
					var lab = el('label', 'dp-eng-check');
					var cb = document.createElement('input');
					cb.type = 'checkbox';
					cb.id = 'dp-eng-self-' + idx;
					lab.appendChild(cb);
					lab.appendChild(el('span', '', txt));
					box.appendChild(lab);
					state.selfChecks.push(cb);
				});
			}
			function validationState() {
				var m = state.media;
				var sc = state.scenario || SCENARIOS.ogolny;
				var selfOk = true;
				(state.selfChecks || []).forEach(function (cb) { if (!cb.checked) { selfOk = false; } });
				var durOk = m.duration >= sc.min;
				var phasesOk = m.duration >= sc.min * 0.9;
				var qcOk = !!m.qc.ok;
				return { ok: durOk && qcOk && selfOk && phasesOk, durOk: durOk, qcOk: qcOk, selfOk: selfOk, phasesOk: phasesOk, issues: m.qc.issues || [] };
			}
			function showPreview() {
				var m = state.media;
				var zone = document.getElementById('dp-eng-preview-zone');
				var vid = document.getElementById('dp-eng-preview');
				vid.src = m.url;
				try { vid.load(); } catch (e) {}
				zone.hidden = false;
				document.getElementById('dp-eng-rec-actions').hidden = false;
				document.getElementById('dp-eng-rec-msg').textContent = '';
				var qbox = document.getElementById('dp-eng-qc');
				qbox.className = 'dp-eng-qc ' + (m.qc.ok ? 'ok' : 'warn');
				if (m.qc.ok) {
					qbox.textContent = 'Kontrola jakości: OK — ' + m.duration + ' s, ' + m.width + '×' + m.height + (m.mime.indexOf('webm') > -1 ? ' (WebM)' : '');
				} else {
					qbox.textContent = 'Kontrola jakości: ' + m.qc.issues.map(qcLabel).join(', ');
				}
				renderValidation();
			}
			document.getElementById('dp-eng-retake').addEventListener('click', function () {
				speechStop();
				if (state.media && state.media.url) { try { URL.revokeObjectURL(state.media.url); } catch (e) {} }
				state.media = null;
				state.selfChecks = [];
				document.getElementById('dp-eng-preview-zone').hidden = true;
				document.getElementById('dp-eng-rec-actions').hidden = false;
				document.getElementById('dp-eng-qc').textContent = '';
				document.getElementById('dp-eng-validation').innerHTML = '';
				document.getElementById('dp-eng-v-accept').checked = false;
				renderScenario();
			});

			function setCity(slug, label, note) {
				state.city = slug;
				state.cityLabel = label;
				var inp = document.getElementById('dp-eng-city');
				if (inp) { inp.value = slug; }
				var cur = document.getElementById('dp-eng-city-current');
				if (cur) { cur.textContent = 'Miasto: ' + label + (note ? ' ' + note : '') + ' (wpisz poniżej, aby zmienić)'; }
			}
			function setCityStatus(text) {
				var cur = document.getElementById('dp-eng-city-current');
				if (cur) { cur.textContent = text; }
			}
			function locate() {
				if (!navigator.geolocation) { if (!state.city) { setCityStatus('Wpisz miasto poniżej'); } return; }
				state.located = true;
				if (!state.city) { setCityStatus('Wykrywam lokalizację…'); }
				navigator.geolocation.getCurrentPosition(function (p) {
					state.lat = p.coords.latitude.toFixed(6);
					state.lon = p.coords.longitude.toFixed(6);
					var fd = new FormData();
					fd.append('action', 'dp_engine01_locate');
					fd.append('nonce', NONCE);
					fd.append('lat', state.lat);
					fd.append('lon', state.lon);
					fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' })
						.then(function (r) { return r.json(); })
						.then(function (j) {
							if (j && j.success && j.data && j.data.city) {
								var d = j.data.distance;
								if (!state.city) {
									setCity(j.data.city, j.data.city_label, (d !== null && d !== undefined) ? '(≈' + d + ' km)' : '');
								}
							} else if (!state.city) {
								setCityStatus('Nie rozpoznaliśmy miasta — wpisz je poniżej');
							}
						})
						.catch(function () { if (!state.city) { setCityStatus('Nie udało się ustalić miasta — wpisz je poniżej'); } });
				}, function () {
					if (!state.city) { setCityStatus('Brak zgody na lokalizację — wpisz miasto poniżej'); }
				}, { timeout: 5000, maximumAge: 300000 });
			}
			var cityTimer = null;
			var cityQ = document.getElementById('dp-eng-city-q');
			if (cityQ) {
				cityQ.addEventListener('input', function () {
					clearTimeout(cityTimer);
					var q = cityQ.value.trim();
					var list = document.getElementById('dp-eng-city-list');
					if (q.length < 2) { list.hidden = true; list.innerHTML = ''; return; }
					cityTimer = setTimeout(function () {
						var fd = new FormData();
						fd.append('action', 'dp_engine01_city_search');
						fd.append('nonce', NONCE);
						fd.append('q', q);
						fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' })
							.then(function (r) { return r.json(); })
							.then(function (j) {
								if (!j || !j.success) { return; }
								var items = (j.data && j.data.items) || [];
								list.innerHTML = '';
								if (!items.length) { list.hidden = true; return; }
								items.forEach(function (it) {
									var b = document.createElement('button');
									b.type = 'button';
									b.className = 'dp-eng-city-item';
									b.textContent = it.name + (it.count ? '' : ' (brak placówek)');
									b.addEventListener('click', function () {
										setCity(it.slug, it.name, '');
										list.hidden = true;
										cityQ.value = '';
									});
									list.appendChild(b);
								});
								list.hidden = false;
							})
							.catch(function () {});
					}, 250);
				});
			}
			var pain = document.getElementById('dp-eng-pain');
			if (pain) {
				pain.addEventListener('input', function () {
					document.getElementById('dp-eng-pain-val').textContent = pain.value;
				});
			}
			document.getElementById('dp-eng-to-rec').addEventListener('click', function () {
				var cityInp = document.getElementById('dp-eng-city');
				if (!cityInp || !cityInp.value) {
					alert('Wybierz miasto (wpisz min. 2 znaki i wybierz z listy).');
					return;
				}
				state.media = null;
				state.selfChecks = [];
				state.faceObs = [];
				document.getElementById('dp-eng-preview-zone').hidden = true;
				document.getElementById('dp-eng-rec-actions').hidden = false;
				document.getElementById('dp-eng-validation').innerHTML = '';
				document.getElementById('dp-eng-qc').textContent = '';
				document.getElementById('dp-eng-v-accept').checked = false;
				faceReset();
				show(2);
			});
			var faceStartBtn = document.getElementById('dp-eng-face-start');
			if (faceStartBtn) { faceStartBtn.addEventListener('click', faceStart); }
			var faceSkipBtn = document.getElementById('dp-eng-face-skip');
			if (faceSkipBtn) {
				faceSkipBtn.addEventListener('click', function () {
					state.faceObs = [];
					faceReset();
					var fbox = document.getElementById('dp-eng-face-result');
					if (fbox) { fbox.textContent = 'Skan twarzy pominięty — przechodzimy do nagrania ust.'; }
					sayVoice('Skan twarzy pominięty. Przechodzimy do nagrania ust.');
					show(3);
				});
			}
			var faceStopBtn = document.getElementById('dp-eng-face-stop');
			if (faceStopBtn) { faceStopBtn.addEventListener('click', function () { faceFinish(true); }); }
			var faceNextBtn = document.getElementById('dp-eng-face-next');
			if (faceNextBtn) {
				faceNextBtn.addEventListener('click', function () {
					faceReset();
					show(3);
				});
			}
			/* v0.13.3: przełącznik głosu lektora (wyciszenie dotyczy całego badania) */
			var voiceBtn = document.getElementById('dp-eng-voice');
			function updateVoiceBtn() {
				if (!voiceBtn) { return; }
				voiceBtn.textContent = state.voiceOff ? '🔇' : '🔊';
				voiceBtn.setAttribute('aria-pressed', state.voiceOff ? 'false' : 'true');
				voiceBtn.setAttribute('aria-label', state.voiceOff ? 'Głos lektora wyłączony — włącz' : 'Głos lektora włączony — wyłącz');
				voiceBtn.setAttribute('title', state.voiceOff ? 'Włącz głos lektora' : 'Wyłącz głos lektora');
			}
			if (voiceBtn) {
				voiceBtn.addEventListener('click', function () {
					state.voiceOff = !state.voiceOff;
					if (state.voiceOff) { speechStop(); }
					updateVoiceBtn();
				});
			}
			updateVoiceBtn();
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
			var toResultBtn = document.getElementById('dp-eng-to-result');
			toResultBtn.addEventListener('click', function () {
				if (!state.media || !state.media.posterBlob) {
					alert('Najpierw nagraj film (albo wgraj plik wideo).');
					return;
				}
				var v = validationState();
				var accept = document.getElementById('dp-eng-v-accept').checked;
				if (!v.ok && !accept) {
					var missing = [];
					if (!v.durOk) { missing.push('nagranie za krótkie (min. ' + (state.scenario ? state.scenario.min : 18) + ' s)'); }
					if (!v.qcOk) { missing.push('jakość: ' + (v.issues.length ? v.issues.map(qcLabel).join(', ') : 'nieczytelne')); }
					if (!v.selfOk) { missing.push('zaznacz potwierdzenia pokazanych ujęć'); }
					alert('Nagranie nie spełnia kryteriów: ' + missing.join('; ') + '. Nagraj ponownie wg wskazówek lub zaznacz akceptację ostrzeżeń.');
					return;
				}
				state.validation = v;
				toResultBtn.disabled = true;
				setSortChips('best');
				resetDiscount();
				state.hasMore = false;
				state.total = 0;
				var resBox = document.getElementById('dp-eng-result');
				resBox.innerHTML = '';
				resBox.appendChild(el('p', 'dp-eng-note', 'Liczę wstępną kwalifikację…'));
				show(4);
				/* v0.7: pierwsza strona wyników = 5 gabinetów (limit/offset) */
				var fdTriage = interviewData();
				fdTriage.append('sort', state.sort);
				fdTriage.append('limit', '5');
				fdTriage.append('offset', '0');
				fdTriage.append('discount', '0');
				fetch(AJAX, { method: 'POST', body: fdTriage, credentials: 'same-origin' })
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
						resBox.innerHTML = '';
						resBox.appendChild(el('p', 'dp-eng-err', e.message));
					})
					.then(function () { toResultBtn.disabled = false; });
			});

			function renderResult(data) {
				var box = document.getElementById('dp-eng-result');
				var sortbar = document.getElementById('dp-eng-sortbar');
				var cards = document.getElementById('dp-eng-cabs');
				var notice = document.getElementById('dp-eng-cabs-notice');
				var next = document.getElementById('dp-eng-to-consent');
				var sel = document.getElementById('dp-eng-clinic');
				setSortChips('best');
				box.innerHTML = '';
				cards.innerHTML = '';
				notice.textContent = '';
				var clinicOptsBox = document.getElementById('dp-eng-clinic-opts');
				if (clinicOptsBox) { clinicOptsBox.innerHTML = ''; }
				if (sel) { sel.value = ''; }
				var t = data.triage || {};
				if (t.red_flag) {
					sortbar.hidden = true;
					var rf = el('div', 'dp-eng-alert');
					rf.appendChild(el('strong', '', '⚠ Objaw wymagający pilnej pomocy'));
					rf.appendChild(el('p', '', t.emergency_text || ''));
					var ul = el('ul', '');
					Object.keys(t.red_flags || {}).forEach(function (k) { ul.appendChild(el('li', '', k + ': ' + (t.red_flags || {})[k])); });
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
				if (t.price) { head.appendChild(el('p', '', 'Orientacyjny koszt: ' + t.price.min + '–' + t.price.max + ' zł (widełki regionalne, do potwierdzenia w gabinecie)')); }
				if (t.procedure) { head.appendChild(el('p', '', 'Orientacyjny czas fotela: ' + t.procedure.time + ' · Materiały/sprzęt: ' + t.procedure.materials)); }
				if (t.summary) { head.appendChild(el('p', 'dp-eng-note', t.summary)); }
				(t.notes || []).forEach(function (n) { head.appendChild(el('p', 'dp-eng-note', '• ' + n)); });
				head.appendChild(el('p', 'dp-eng-note', t.disclaimer || ''));
				box.appendChild(head);
				box.appendChild(el('h4', '', 'Dopasowane gabinety' + (data.city_label ? ' — ' + data.city_label : '') + ' (wybierz jeden)'));
				state.cabinets = (data.cabinets || []).slice();
				state.triage = t;
				state.hasMore = !!data.has_more;
				state.total = (typeof data.total === 'number') ? data.total : state.cabinets.length;
				sortbar.hidden = state.cabinets.length < 2;
				notice.textContent = cabNotice(data, state.sort);
				renderCabs();
				updateMoreBtn();
				next.disabled = state.cabinets.length === 0;
			}
			/* v0.8.1: opinie Google w popupie (iframe ładowany dopiero po kliknięciu) — nie tracimy strony */
			function openGoogle(c) {
				var q = (String(c.title || '') + ' ' + String(c.address || '')).trim();
				var fr = document.getElementById('dp-eng-gmap');
				var ext = document.getElementById('dp-eng-gmap-open');
				if (fr) { fr.src = 'https://www.google.com/maps?q=' + encodeURIComponent(q) + '&output=embed&hl=pl&z=16'; }
				if (ext) { ext.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(q); }
				var m = document.getElementById('dp-eng-gmodal');
				if (m) { m.hidden = false; }
			}
			function closeGoogle() {
				var m = document.getElementById('dp-eng-gmodal');
				if (m) { m.hidden = true; }
				var fr = document.getElementById('dp-eng-gmap');
				if (fr) { fr.src = 'about:blank'; }
			}
			function renderCabs() {
				var wrap = document.getElementById('dp-eng-cabs');
				var t = state.triage || {};
				wrap.innerHTML = '';
				/* v0.5: kolejność i dobór gabinetów ustala serwer (sort + re-query), tu tylko renderujemy */
				var list = state.cabinets.slice();
				list.forEach(function (c) {
					var card = el('div', 'dp-eng-cab');
					card.setAttribute('data-id', String(c.id));
					var a = el('a', 'dp-eng-cab-name', c.title);
					a.href = c.url;
					a.target = '_blank';
					a.rel = 'noopener';
					card.appendChild(a);
					var badges = el('div', 'dp-eng-badges');
					if (c.nfz) { badges.appendChild(el('span', 'dp-eng-badge nfz', 'NFZ')); }
					if (c.distance !== null && c.distance !== undefined) { badges.appendChild(el('span', 'dp-eng-badge', '≈' + c.distance + ' km')); }
					if (c.declared) { badges.appendChild(el('span', 'dp-eng-badge decl', 'deklaruje usługę')); }
					if (c.discount_pct > 0) { badges.appendChild(el('span', 'dp-eng-badge promo', '-' + c.discount_pct + '%')); }
					else if (c.partner) { badges.appendChild(el('span', 'dp-eng-badge decl', 'gabinet partnerski')); }
					if (badges.childNodes.length) { card.appendChild(badges); }
					if (c.address) { card.appendChild(el('p', '', c.address)); }
					if (c.price_from !== null && c.price_from !== undefined && c.price_from > 0) {
						card.appendChild(el('p', 'dp-eng-note', 'cena gabinetu: od ' + c.price_from + ' zł' + (c.price_source === 'meta' || c.price_source === 'widelki' ? ' (deklaracja gabinetu)' : '') + ' — do potwierdzenia w gabinecie'));
					} else if (t.price) { card.appendChild(el('p', 'dp-eng-note', 'orientacyjnie od ' + t.price.min + ' zł (widełki regionalne, do potwierdzenia w gabinecie)')); }
					/* v0.10: wyraźny tag rabatu obok ceny — „z DentPilot −X%: Y zł” (rabat na usługę pacjenta) */
					if (c.discount_pct > 0) {
						if (c.price_after !== null && c.price_after !== undefined && c.price_from) {
							card.appendChild(el('p', 'dp-eng-note dp-eng-disc-tag', 'z DentPilot −' + c.discount_pct + '%: ' + c.price_after + ' zł (od ' + c.price_from + ' zł — rabat na ' + ((t.service_label) || 'wybraną usługę') + ', udziela gabinet)'));
						} else {
							card.appendChild(el('p', 'dp-eng-note dp-eng-disc-tag', 'z DentPilot −' + c.discount_pct + '% na ' + ((t.service_label) || 'wybraną usługę') + ' — udziela gabinet (program partnerski)'));
						}
					}
					var glink = el('a', 'dp-eng-glink', 'Opinie Google ↗');
					glink.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent((String(c.title || '') + ' ' + String(c.address || '')).trim());
					glink.target = '_blank';
					glink.rel = 'noopener nofollow';
					glink.addEventListener('click', function (ev) {
						ev.stopPropagation();
						if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) { return; }
						ev.preventDefault();
						openGoogle(c);
					});
					card.appendChild(glink);
					card.addEventListener('click', function () {
						var hidden = document.getElementById('dp-eng-clinic');
						if (hidden) { hidden.value = String(c.id); }
						highlightSel();
						markClinicOpts();
					});
					wrap.appendChild(card);
				});
				renderClinicOpts();
				highlightSel();
			}
			/* v0.6: wybór gabinetu w kroku 4 na przyciskach-kartach (zamiast listy rozwijanej) */
			function renderClinicOpts() {
				var wrap = document.getElementById('dp-eng-clinic-opts');
				var hidden = document.getElementById('dp-eng-clinic');
				if (!wrap || !hidden) { return; }
				var cur = String(hidden.value || '');
				wrap.innerHTML = '';
				state.cabinets.forEach(function (c) {
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'dp-clinic-opt';
					btn.setAttribute('data-id', String(c.id));
					btn.setAttribute('role', 'radio');
					btn.setAttribute('aria-checked', cur === String(c.id) ? 'true' : 'false');
					btn.appendChild(el('span', 'dp-clinic-opt-name', c.title));
					var meta = [];
					if (c.address) { meta.push(c.address); }
					if (c.nfz) { meta.push('NFZ'); }
					if (c.price_after !== null && c.price_after !== undefined && c.price_from) {
						meta.push('po rabacie ' + c.price_after + ' zł');
					} else if (c.price_from !== null && c.price_from !== undefined && c.price_from > 0) { meta.push('od ' + c.price_from + ' zł'); }
					if (c.discount_pct > 0) { meta.push('rabat ' + c.discount_pct + '%'); }
					if (c.distance !== null && c.distance !== undefined) { meta.push('≈' + c.distance + ' km'); }
					if (c.slot_days) { meta.push('termin w ciągu ' + c.slot_days + ' dni'); }
					if (meta.length) { btn.appendChild(el('span', 'dp-clinic-opt-meta', meta.join(' · '))); }
					btn.addEventListener('click', function () {
						hidden.value = String(c.id);
						markClinicOpts();
						highlightSel();
					});
					wrap.appendChild(btn);
				});
				if (!hidden.value && state.cabinets.length) { hidden.value = String(state.cabinets[0].id); }
				markClinicOpts();
				highlightSel();
			}
			function markClinicOpts() {
				var hidden = document.getElementById('dp-eng-clinic');
				var cur = hidden ? String(hidden.value || '') : '';
				Array.prototype.forEach.call(document.querySelectorAll('#dp-eng-clinic-opts .dp-clinic-opt'), function (b) {
					var on = b.getAttribute('data-id') === cur;
					b.className = on ? 'dp-clinic-opt is-active' : 'dp-clinic-opt';
					b.setAttribute('aria-checked', on ? 'true' : 'false');
				});
			}
			function highlightSel() {
				var hidden = document.getElementById('dp-eng-clinic');
				var cur = hidden ? String(hidden.value || '') : '';
				Array.prototype.forEach.call(document.querySelectorAll('#dp-eng-cabs .dp-eng-cab'), function (card) {
					card.className = card.getAttribute('data-id') === cur ? 'dp-eng-cab is-sel' : 'dp-eng-cab';
				});
			}
			/* v0.6: komunikat z liczbą gabinetów NFZ w mieście — czytelna odpowiedź „czy NFZ działa” */
			function cabNotice(data, sort) {
				var n = data.notice || '';
				if (sort === 'nfz') {
					var nfzTotal = (typeof data.nfz_total === 'number') ? data.nfz_total : null;
					var total = (typeof data.total === 'number') ? data.total : null;
					if (nfzTotal === 0) {
						n = 'W tym mieście nie znaleziono gabinetów z umową NFZ' + (total ? ' (sprawdzono ' + total + ' placówek)' : '') + ' — pokazujemy gabinety rekomendowane.';
					} else if (nfzTotal !== null) {
						n = 'Gabinetów z umową NFZ w tym mieście: ' + nfzTotal + '.' + (n ? ' ' + n : '');
					}
				}
				return n;
			}
			function updateMoreBtn() {
				var btn = document.getElementById('dp-eng-cabs-more');
				if (!btn) { return; }
				var rest = Math.max(0, (state.total || 0) - state.cabinets.length);
				var show = !!state.hasMore && rest > 0;
				btn.hidden = !show;
				if (show) { btn.textContent = 'Załaduj więcej wyników (' + rest + ')'; }
			}
			/* v0.7: jedno miejsce pobierania listy gabinetów (sort + limit + offset) */
			function cabinetsRequest(sort, offset, limit) {
				var fd = interviewData();
				fd.append('sort', sort || 'best');
				fd.append('limit', String(limit || 5));
				fd.append('offset', String(offset || 0));
				fd.append('discount', String(state.discTier || 0));
				return fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (j) {
						if (!j || !j.success || !j.data) { throw new Error('Nie udało się pobrać listy gabinetów.'); }
						return j.data;
					});
			}
			function resetDiscount() {
				state.discTier = 0;
				Array.prototype.forEach.call(document.querySelectorAll('#dp-eng-disc-chips input[type="checkbox"]'), function (cb) { cb.checked = false; });
			}
			function setSortChips(val) {
				state.sort = val;
				if (!sortChips) { return; }
				Array.prototype.forEach.call(sortChips.querySelectorAll('.dp-sort-chip'), function (b) {
					var on = b.getAttribute('data-sort') === val;
					b.className = on ? 'dp-sort-chip is-active' : 'dp-sort-chip';
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
			}
			function refetchCabinets() {
				var notice = document.getElementById('dp-eng-cabs-notice');
				notice.textContent = 'Szukam gabinetów…';
				cabinetsRequest(state.sort, 0, 5)
					.then(function (data) {
						state.cabinets = (data.cabinets || []).slice();
						state.triage = data.triage || state.triage;
						state.hasMore = !!data.has_more;
						state.total = (typeof data.total === 'number') ? data.total : state.cabinets.length;
						notice.textContent = cabNotice(data, state.sort);
						var sel = document.getElementById('dp-eng-clinic');
						if (sel) { sel.value = ''; }
						renderCabs();
						updateMoreBtn();
						document.getElementById('dp-eng-to-consent').disabled = state.cabinets.length === 0;
						document.getElementById('dp-eng-sortbar').hidden = state.cabinets.length < 2;
					})
					.catch(function (e) { notice.textContent = (e && e.message) || 'Nie udało się odświeżyć listy gabinetów.'; });
			}
			var sortChips = document.getElementById('dp-eng-sort-chips');
			if (sortChips) {
				sortChips.addEventListener('click', function (ev) {
					var btn = ev.target && ev.target.closest ? ev.target.closest('.dp-sort-chip') : null;
					if (!btn) { return; }
					var val = btn.getAttribute('data-sort') || 'best';
					if (val === state.sort) { return; }
					setSortChips(val);
					refetchCabinets();
				});
			}
			var moreBtn = document.getElementById('dp-eng-cabs-more');
			if (moreBtn) {
				moreBtn.addEventListener('click', function () {
					if (moreBtn.disabled) { return; }
					moreBtn.disabled = true;
					moreBtn.textContent = 'Ładuję…';
					cabinetsRequest(state.sort, state.cabinets.length, 5)
						.then(function (data) {
							var more = data.cabinets || [];
							state.cabinets = state.cabinets.concat(more);
							state.hasMore = !!data.has_more;
							if (typeof data.total === 'number') { state.total = data.total; }
							renderCabs();
						})
						.catch(function (e) { document.getElementById('dp-eng-cabs-notice').textContent = (e && e.message) || 'Nie udało się doładować gabinetów.'; })
						.then(function () { moreBtn.disabled = false; updateMoreBtn(); });
				});
			}
			/* E4.5: filtr rabatu DentPilot — „co najmniej” wybrany próg (min z zaznaczonych) */
			var discChips = document.getElementById('dp-eng-disc-chips');
			if (discChips) {
				discChips.addEventListener('change', function () {
					var tier = 0;
					Array.prototype.forEach.call(discChips.querySelectorAll('input[type="checkbox"]'), function (cb) {
						if (!cb.checked) { return; }
						var v = parseInt(cb.value, 10) || 0;
						if (v > 0 && (tier === 0 || v < tier)) { tier = v; }
					});
					state.discTier = tier;
					refetchCabinets();
				});
			}
			document.getElementById('dp-eng-clinic').addEventListener('change', function () { markClinicOpts(); highlightSel(); });

			document.getElementById('dp-eng-to-consent').addEventListener('click', function () {
				if (!state.result || !(state.cabinets || []).length) {
					alert('Brak gabinetów do wyboru.');
					return;
				}
				var hiddenClinic = document.getElementById('dp-eng-clinic');
				if (hiddenClinic && !hiddenClinic.value) { hiddenClinic.value = String(state.cabinets[0].id); }
				show(5);
				renderClinicOpts();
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
					alert('Zaznacz obie zgody (kontakt oraz nagranie/dossier).');
					return;
				}
				if (!state.media || !state.media.posterBlob) {
					alert('Brak nagrania — wróć do kroku 2 i nagraj film.');
					return;
				}
				var clinicVal = form.querySelector('[name="clinic"]') ? form.querySelector('[name="clinic"]').value : '';
				if (!clinicVal) {
					alert('Wybierz gabinet z listy (kliknij kartę gabinetu).');
					return;
				}
				btn.disabled = true;
				var fin = document.getElementById('dp-eng-final');
				fin.innerHTML = '';
				fin.appendChild(el('p', 'dp-eng-note', 'Wysyłam nagranie i dossier…'));

				var m = state.media;
				var v = state.validation || {};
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
				var qcOut = {
					ok: m.qc.ok,
					issues: m.qc.issues,
					duration: m.duration,
					scenario: state.scenarioId,
					self_ok: !!v.selfOk,
					phases_ok: !!v.phasesOk,
					live: state.recStats ? {
						samples: state.recStats.samples,
						light_bad: state.recStats.lightBad,
						sharp_bad: state.recStats.sharpBad,
						frame_bad: state.recStats.frameBad
					} : null,
					samples: m.qc.samples || []
				};
				fd.append('qc_video', JSON.stringify(qcOut));
				fd.append('face_obs', JSON.stringify(state.faceObs || []));
				fd.append('media_meta', JSON.stringify({
					source: m.source,
					duration: m.duration,
					width: m.width,
					height: m.height,
					scenario: state.scenarioId
				}));
				var ext = m.mime.indexOf('mp4') > -1 ? 'mp4' : 'webm';
				fd.append('dp_video', m.blob, 'video-zeby.' + ext);
				fd.append('dp_poster', m.posterBlob, 'poster-zeby.jpg');

				fetch(AJAX, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) {
						return r.json().catch(function () { throw new Error('Nieprawidłowa odpowiedź serwera.'); })
							.then(function (j) {
								if (!r.ok || !j.success) { throw new Error((j && j.data && j.data.message) || 'Błąd serwera.'); }
								return j.data;
							});
					})
					.then(function (data) {
						fin.innerHTML = '';
						var okBox = el('div', 'dp-eng-ok');
						okBox.appendChild(el('strong', '', 'Dossier przekazane (nr ' + (data.ref || '') + ')'));
						okBox.appendChild(el('p', '', data.message || ''));
						if (data.clinic && data.clinic.title) { okBox.appendChild(el('p', '', 'Gabinet: ' + data.clinic.title)); }
						if (data.retention_until) { okBox.appendChild(el('p', 'dp-eng-note', 'Automatyczne usunięcie dossier po: ' + data.retention_until + '.')); }
						if (data.status_url) {
							var sa = el('a', 'dp-eng-btn', 'Sprawdź status zgłoszenia');
							sa.href = data.status_url;
							sa.style.display = 'inline-block';
							sa.style.marginTop = '8px';
							sa.style.textDecoration = 'none';
							okBox.appendChild(sa);
						}
						fin.appendChild(okBox);
						btn.disabled = true;
					})
					.catch(function (e) {
						fin.innerHTML = '';
						fin.appendChild(el('p', 'dp-eng-err', e.message));
						btn.disabled = false;
					});
			});
			Array.prototype.forEach.call(root.querySelectorAll('[data-go]'), function (b) {
				b.addEventListener('click', function () {
					var n = parseInt(b.getAttribute('data-go'), 10);
					if (!isNaN(n)) { show(n); }
				});
			});
			document.getElementById('dp-eng-copy').addEventListener('click', function () {
				var url = state.qrUrl || '';
				var btn = this;
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(function () {
						btn.textContent = 'Skopiowano';
						setTimeout(function () { btn.textContent = 'Kopiuj link'; }, 1500);
					});
				} else {
					window.prompt('Skopiuj link:', url);
				}
			});












		})();
		</script>


	</div>
</div>
	<?php
	return ob_get_clean();
}



