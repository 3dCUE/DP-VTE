<?php
/**
 * DP-PANEL-01: Panel gabinetu (E2) — shortcode [dentpilot_panel_gabinetu] na stronie /panel-gabinetu/
 * Dostęp: link tokenowy z e-maila/powiadomienia: /panel-gabinetu/?lead=ID&t=TOKEN (ważny do końca retencji).
 * Współpracuje z DP-ENGINE-01 (endpointy what=video|poster|frame-N|json|report, dp_engine01_notify_clinic()).
 * Status docelowy: ACTIVE (E2)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wp_robots', 'dp_panel01_noindex' );
function dp_panel01_noindex( $robots ) {
	if ( isset( $_GET['lead'] ) && isset( $_GET['t'] ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

function dp_panel01_base_url() {
	return (string) apply_filters( 'dp_panel01_base_url', home_url( '/panel-gabinetu/' ) );
}

function dp_panel01_token_ok( $lead, $token ) {
	$lead = (int) $lead;
	if ( ! $lead || get_post_type( $lead ) !== 'dp_lead' ) {
		return false;
	}
	$stored = (string) get_post_meta( $lead, 'dp_dossier_token', true );
	return $stored !== '' && hash_equals( $stored, (string) $token );
}

function dp_panel01_url( $lead, $token ) {
	return add_query_arg(
		array(
			'lead' => (int) $lead,
			't'    => rawurlencode( (string) $token ),
		),
		dp_panel01_base_url()
	);
}

/* Akcje POST: zmiana statusu, ponowna wysyłka e-maila (init + redirect wg wzorca DP-SEC-01) */
add_action( 'init', 'dp_panel01_handle_post' );
function dp_panel01_handle_post() {
	if ( ! isset( $_POST['dp_panel_action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['dp_panel_action'] ) );
	if ( ! in_array( $action, array( 'set_status', 'email' ), true ) ) {
		wp_die( 'Nieprawidłowa akcja.', 400 );
	}
	$nonce = isset( $_POST['dp_panel_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_panel_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'dp_panel_action' ) ) {
		wp_die( 'Nieprawidłowy token bezpieczeństwa.', 403 );
	}
	$lead  = isset( $_POST['lead'] ) ? absint( $_POST['lead'] ) : 0;
	$token = isset( $_POST['t'] ) ? sanitize_text_field( wp_unslash( $_POST['t'] ) ) : '';
	if ( ! dp_panel01_token_ok( $lead, $token ) ) {
		wp_die( 'Brak dostępu.', 403 );
	}
	$back  = dp_panel01_url( $lead, $token );
	$until = (string) get_post_meta( $lead, 'dp_retention_until', true );
	if ( $until !== '' && strtotime( $until ) < time() ) {
		wp_safe_redirect( add_query_arg( 'dp_msg', 'expired', $back ) );
		exit;
	}
	if ( $action === 'set_status' ) {
		$st = isset( $_POST['dp_status'] ) ? sanitize_key( wp_unslash( $_POST['dp_status'] ) ) : '';
		if ( in_array( $st, array( 'nowe', 'w_kontakcie', 'umowione', 'odrzucone' ), true ) ) {
			update_post_meta( $lead, 'dp_status', $st );
			update_post_meta( $lead, 'dp_status_at', current_time( 'mysql' ) );
			wp_safe_redirect( add_query_arg( 'dp_msg', 'status', $back ) );
			exit;
		}
		wp_safe_redirect( add_query_arg( 'dp_msg', 'bad', $back ) );
		exit;
	}
	if ( $action === 'email' ) {
		$ok = function_exists( 'dp_engine01_notify_clinic' ) ? dp_engine01_notify_clinic( $lead, true ) : false;
		wp_safe_redirect( add_query_arg( 'dp_msg', $ok ? 'email_ok' : 'email_fail', $back ) );
		exit;
	}
}

add_shortcode( 'dentpilot_panel_gabinetu', 'dp_panel01_render' );
function dp_panel01_render() {
	$lead  = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
	$token = ( isset( $_GET['t'] ) && ! is_array( $_GET['t'] ) ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : '';

	$css  = '<style>.dp-panel{max-width:960px;margin:0 auto;font-family:inherit;color:#0f2a44;line-height:1.45}';
	$css .= '.dp-panel-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin-bottom:14px}';
	$css .= '.dp-panel h2{margin:0 0 8px;font-size:20px}.dp-panel h3{margin:16px 0 8px;font-size:16px}.dp-muted{font-size:13px;color:#5a7184}';
	$css .= '.dp-panel table{border-collapse:collapse;width:100%;font-size:14px}.dp-panel td,.dp-panel th{border:1px solid #dbe3ea;padding:6px 8px;text-align:left;vertical-align:top}.dp-panel th{background:#f4f8fb;width:170px;font-weight:600}';
	$css .= '.dp-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;background:#eef4fa;color:#0f2a44}.dp-badge.nowe{background:#fef3c7;color:#92400e}.dp-badge.umowione{background:#dcfce7;color:#166534}.dp-badge.odrzucone{background:#fee2e2;color:#991b1b}';
	$css .= '.dp-btn{display:inline-flex;align-items:center;background:#0284c7;color:#fff!important;border:0;border-radius:10px;padding:12px 16px;font-weight:700;font-size:15px;text-decoration:none;cursor:pointer;min-height:44px}.dp-btn.tel{background:#166534}';
	$css .= '.dp-btn2{background:#eef4fa;color:#0f2a44!important;border:1px solid #cbd8e3;border-radius:10px;padding:10px 14px;font-weight:600;font-size:14px;text-decoration:none;cursor:pointer}.dp-actions{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}';
	$css .= 'video{max-width:100%;border-radius:10px;background:#000}';
	$css .= '.dp-msg{padding:10px 14px;border-radius:10px;margin-bottom:12px;font-weight:600;font-size:14px;background:#e0f2fe;color:#075985}@media(max-width:600px){.dp-panel th{width:120px}}</style>';

	$out = '<div class="dp-panel">' . $css;

	if ( ! $lead || $token === '' ) {
		return $out . '<div class="dp-panel-card"><h2>Panel gabinetu</h2><p class="dp-muted">Brak parametrów dostępu. Otwórz link z powiadomienia e-mail.</p></div></div>';
	}
	if ( ! dp_panel01_token_ok( $lead, $token ) ) {
		return $out . '<div class="dp-panel-card"><h2>Panel gabinetu</h2><p class="dp-muted">Brak dostępu do dossier (nieprawidłowy link).</p></div></div>';
	}
	$until = (string) get_post_meta( $lead, 'dp_retention_until', true );
	if ( $until !== '' && strtotime( $until ) < time() ) {
		return $out . '<div class="dp-panel-card"><h2>Panel gabinetu</h2><p class="dp-muted">Dossier wygasło (retencja) i zostało usunięte.</p></div></div>';
	}

	$msg      = isset( $_GET['dp_msg'] ) ? sanitize_key( wp_unslash( $_GET['dp_msg'] ) ) : '';
	$messages = array(
		'status'     => 'Zapisano status obsługi.',
		'email_ok'   => 'Wysłano powiadomienie e-mail.',
		'email_fail' => 'Nie udało się wysłać e-maila (sprawdź konfigurację SMTP).',
		'bad'        => 'Nieprawidłowa wartość.',
		'expired'    => 'Dossier wygasło (retencja).',
	);
	if ( $msg !== '' && isset( $messages[ $msg ] ) ) {
		$out .= '<div class="dp-msg">' . esc_html( $messages[ $msg ] ) . '</div>';
	}

	$dossier = json_decode( (string) get_post_meta( $lead, 'dp_dossier_json', true ), true );
	$media   = json_decode( (string) get_post_meta( $lead, 'dp_media_json', true ), true );
	$dossier = is_array( $dossier ) ? $dossier : array();
	$media   = is_array( $media ) ? $media : array();
	$in      = isset( $dossier['interview'] ) && is_array( $dossier['interview'] ) ? $dossier['interview'] : array();
	$triage  = isset( $dossier['triage'] ) && is_array( $dossier['triage'] ) ? $dossier['triage'] : array();
	$contact = isset( $dossier['contact'] ) && is_array( $dossier['contact'] ) ? $dossier['contact'] : array();
	$clinic  = isset( $dossier['clinic'] ) && is_array( $dossier['clinic'] ) ? $dossier['clinic'] : array();
	$status  = (string) get_post_meta( $lead, 'dp_status', true );
	if ( $status === '' ) {
		$status = 'nowe';
	}
	$status_labels = array( 'nowe' => 'Nowe', 'w_kontakcie' => 'W kontakcie', 'umowione' => 'Umówione', 'odrzucone' => 'Odrzucone' );
	$base          = add_query_arg( array( 'action' => 'dp_engine01_dossier', 'lead' => (int) $lead, 't' => rawurlencode( $token ) ), admin_url( 'admin-post.php' ) );
	$m             = function ( $what ) use ( $base ) {
		return add_query_arg( 'what', $what, $base );
	};

	$phone_raw = (string) ( $contact['phone'] ?? '' );
	$phone_tel = preg_replace( '/[^0-9+]/', '', $phone_raw );
	$patient   = (string) ( $contact['name'] ?? '' );
	$views     = (int) get_post_meta( $lead, 'dp_views', true );

	$out .= '<div class="dp-panel-card">';
	$out .= '<h2>Dossier pacjenta — ' . esc_html( (string) ( $clinic['title'] ?? 'gabinet' ) ) . ' <span class="dp-badge ' . esc_attr( $status ) . '">' . esc_html( $status_labels[ $status ] ?? $status ) . '</span></h2>';
	$out .= '<p class="dp-muted">Zgłoszenie #' . (int) $lead . ' · ' . esc_html( (string) ( $dossier['created_at'] ?? '' ) ) . ' · miasto: ' . esc_html( (string) ( $dossier['city_label'] ?? '' ) ) . ' · wyświetlenia: ' . $views . '</p>';
	$out .= '<p class="dp-muted">Wstępna informacja z silnika DentPilot — <strong>nie diagnoza ani porada medyczna</strong>. Lekarz samodzielnie ocenia nagranie i stan pacjenta. Dane dostępne do: <strong>' . esc_html( $until !== '' ? $until : '—' ) . '</strong>.</p>';
	if ( 'nowe' === $status && (string) get_post_meta( $lead, 'dp_escalation_ready', true ) === '1' ) {
		$out .= '<p class="dp-msg" style="background:#fff7ed;color:#9a3412"><strong>Brak odpowiedzi w wyznaczonym czasie</strong> — pacjent może teraz wybrać kolejny gabinet (kaskada sekwencyjna).</p>';
	}
	$out .= '<div class="dp-actions">';
	if ( $phone_tel !== '' ) {
		$out .= '<a class="dp-btn tel" href="' . esc_attr( 'tel:' . $phone_tel ) . '">Zadzwoń: ' . esc_html( $phone_raw ) . '</a>';
	}
	$out .= '<a class="dp-btn2" href="' . esc_url( $m( 'report' ) ) . '" target="_blank" rel="noopener">Raport do druku</a>';
	$out .= '<a class="dp-btn2" href="' . esc_url( $m( 'json' ) ) . '" target="_blank" rel="noopener">JSON</a>';
	$out .= '</div></div>';

	$out .= '<div class="dp-panel-card"><h3>Pacjent i zgody</h3><table>';
	$out .= '<tr><th>Imię i nazwisko</th><td>' . esc_html( $patient !== '' ? $patient : '—' ) . '</td></tr>';
	$out .= '<tr><th>Telefon</th><td>' . esc_html( $phone_raw !== '' ? $phone_raw : '—' ) . '</td></tr>';
	$out .= '<tr><th>E-mail</th><td>' . esc_html( (string) ( $contact['email'] ?? '—' ) ) . '</td></tr>';
	$out .= '<tr><th>Zgody</th><td>kontakt: ' . ( ! empty( $dossier['consents']['contact'] ) ? 'tak' : 'nie' ) . ' · nagranie/dossier: ' . ( ! empty( $dossier['consents']['media_share'] ) ? 'tak' : 'nie' ) . ' (' . esc_html( (string) ( $dossier['consents']['granted_at'] ?? '' ) ) . ')</td></tr>';
	$out .= '</table></div>';

	/* Wywiad */
	$symptoms  = function_exists( 'dp_engine01_symptoms' ) ? dp_engine01_symptoms() : array();
	$durations = function_exists( 'dp_engine01_durations' ) ? dp_engine01_durations() : array();
	$map_sw    = array( 'brak' => 'brak', 'miejscowy' => 'miejscowy', 'twarzy_szyi' => 'twarzy/szyi' );
	$map_fv    = array( 'brak' => 'brak', 'podgoraczkowa' => 'stan podgorączkowy', 'goraczka' => 'gorączka ≥38°C' );
	$map_tr    = array( 'brak' => 'brak', 'uraz_zeba' => 'uraz zęba', 'zab_wybity' => 'ząb wybity', 'uraz_szczeki' => 'uraz szczęki/twarzy' );
	$map_bl    = array( 'brak' => 'brak', 'lekkie' => 'lekkie', 'nie_do_zatamowania' => 'nie do zatamowania' );
	$flags     = array();
	if ( ! empty( $in['trismus'] ) ) {
		$flags[] = 'szczękościsk';
	}
	if ( ! empty( $in['breathing'] ) ) {
		$flags[] = 'trudność w połykaniu/oddychaniu';
	}
	if ( ! empty( $in['rapid_swelling'] ) ) {
		$flags[] = 'szybko narastający obrzęk';
	}
	$out .= '<div class="dp-panel-card"><h3>Wywiad</h3><table>';
	$out .= '<tr><th>Objaw</th><td>' . esc_html( isset( $symptoms[ $in['symptom'] ?? '' ] ) ? $symptoms[ $in['symptom'] ] : (string) ( $in['symptom'] ?? '' ) ) . '</td></tr>';
	$out .= '<tr><th>Od kiedy</th><td>' . esc_html( isset( $durations[ $in['duration'] ?? '' ] ) ? $durations[ $in['duration'] ] : (string) ( $in['duration'] ?? '' ) ) . '</td></tr>';
	$out .= '<tr><th>Ból</th><td>' . (int) ( $in['pain'] ?? 0 ) . '/10' . ( ! empty( $in['night_pain'] ) ? ' (ból w nocy)' : '' ) . '</td></tr>';
	$out .= '<tr><th>Obrzęk / gorączka</th><td>' . esc_html( $map_sw[ $in['swelling'] ?? 'brak' ] ?? '' ) . ' / ' . esc_html( $map_fv[ $in['fever'] ?? 'brak' ] ?? '' ) . '</td></tr>';
	$out .= '<tr><th>Uraz / krwawienie</th><td>' . esc_html( $map_tr[ $in['trauma'] ?? 'brak' ] ?? '' ) . ' / ' . esc_html( $map_bl[ $in['bleeding'] ?? 'brak' ] ?? '' ) . '</td></tr>';
	$out .= '<tr><th>Objawy alarmowe</th><td>' . esc_html( $flags ? implode( ', ', $flags ) : 'nie zgłoszono' ) . '</td></tr>';
	$out .= '<tr><th>Pacjent</th><td>' . esc_html( ( 'dziecko' === ( $in['age_group'] ?? 'dorosly' ) ) ? 'dziecko / nastolatek' : 'dorosły' ) . ( ! empty( $in['nfz'] ) ? ' · preferencja NFZ' : '' ) . '</td></tr>';
	if ( ! empty( $in['description'] ) ) {
		$out .= '<tr><th>Opis pacjenta</th><td>' . esc_html( (string) $in['description'] ) . '</td></tr>';
	}
	$out .= '</table></div>';

	/* Wstępna kwalifikacja */
	$out .= '<div class="dp-panel-card"><h3>Wstępna kwalifikacja (do weryfikacji przez lekarza)</h3><table>';
	$out .= '<tr><th>Obszar</th><td>' . esc_html( (string) ( $triage['service_label'] ?? '' ) ) . ' · specjalista: ' . esc_html( (string) ( $triage['specialist'] ?? '' ) ) . '</td></tr>';
	$out .= '<tr><th>Pilność</th><td>' . esc_html( (string) ( $triage['urgency'] ?? '' ) ) . '</td></tr>';
	if ( ! empty( $triage['price'] ) ) {
		$out .= '<tr><th>Widełki orientacyjne</th><td>' . (int) $triage['price']['min'] . '–' . (int) $triage['price']['max'] . ' zł</td></tr>';
	}
	/* E4.5: rabat DentPilot wybranego gabinetu (program partnerski) — do zastosowania u pacjenta */
	$pdisc = (int) get_post_meta( $lead, 'dp_partner_discount', true );
	if ( $pdisc <= 0 && ! empty( $dossier['partner_discount']['pct'] ) ) {
		$pdisc = (int) $dossier['partner_discount']['pct'];
	}
	if ( $pdisc > 0 ) {
		$pdisc_label = isset( $dossier['partner_discount']['service_label'] ) ? (string) $dossier['partner_discount']['service_label'] : (string) ( $triage['service_label'] ?? '' );
		$out .= '<tr><th>Rabat DentPilot</th><td><strong>' . $pdisc . '% na ' . esc_html( $pdisc_label ) . '</strong> — do zastosowania w gabinecie (program partnerski; pacjent przyszedł z DentPilot).</td></tr>';
	}
	if ( ! empty( $triage['procedure'] ) ) {
		$out .= '<tr><th>Czas / materiały</th><td>' . esc_html( (string) ( $triage['procedure']['time'] ?? '' ) ) . ' · ' . esc_html( (string) ( $triage['procedure']['materials'] ?? '' ) ) . '</td></tr>';
	}
	if ( ! empty( $triage['summary'] ) ) {
		$out .= '<tr><th>Podsumowanie</th><td>' . esc_html( (string) $triage['summary'] ) . '</td></tr>';
	}
	$out .= '</table></div>';

	/* v0.13 (Etap A): wstępne obserwacje ze skanu twarzy (analiza na telefonie; do weryfikacji) */
	if ( ! empty( $dossier['observations'] ) && is_array( $dossier['observations'] ) ) {
		$lv_map = array( 'brak' => 'w normie', 'widoczna' => 'widoczna', 'znaczna' => 'znaczna' );
		$out   .= '<div class="dp-panel-card"><h3>Wstępne obserwacje (do weryfikacji przez lekarza)</h3><table>';
		foreach ( $dossier['observations'] as $ob ) {
			if ( ! is_array( $ob ) ) {
				continue;
			}
			$task_lbl = ( 'smile' === ( $ob['task'] ?? '' ) ) ? 'uśmiech' : 'twarz (spokój)';
			$lv       = (string) ( $ob['level'] ?? '' );
			$lv_lbl   = isset( $lv_map[ $lv ] ) ? $lv_map[ $lv ] : $lv;
			$side_lbl = ( 'L' === ( $ob['side'] ?? '' ) ) ? 'strona lewa' : ( ( 'R' === ( $ob['side'] ?? '' ) ) ? 'strona prawa' : '—' );
			$out     .= '<tr><th>' . esc_html( $task_lbl ) . '</th><td>asymetria: ' . esc_html( $lv_lbl ) . ' (' . esc_html( (string) ( $ob['asym'] ?? '—' ) ) . ', ' . esc_html( $side_lbl ) . ') — wstępna obserwacja z analizy na telefonie (Edge), do weryfikacji przez lekarza</td></tr>';
		}
		$out .= '</table></div>';
	}

	/* Nagranie (lekarz sam zatrzymuje w dowolnym miejscu) */
	$out .= '<div class="dp-panel-card"><h3>Nagranie pacjenta</h3>';
	if ( ! empty( $media['file'] ) ) {
		$out .= '<video controls preload="metadata" playsinline poster="' . esc_url( $m( 'poster' ) ) . '">';
		$out .= '<source src="' . esc_url( $m( 'video' ) ) . '" type="' . esc_attr( (string) ( $media['mime'] ?? 'video/webm' ) ) . '"></video>';
		$out .= '<p class="dp-muted">Czas: ' . esc_html( (string) ( $media['duration_s'] ?? '—' ) ) . ' s · ' . (int) ( $media['width'] ?? 0 ) . '×' . (int) ( $media['height'] ?? 0 ) . ' · źródło: ' . esc_html( (string) ( $media['source'] ?? '' ) ) . ( ! empty( $media['transcoded'] ) ? ' · przekonwertowane do MP4' : '' ) . ( ! empty( $media['scenario'] ) ? ' · scenariusz: ' . esc_html( (string) $media['scenario'] ) : '' ) . ' — zatrzymaj nagranie w dowolnym miejscu (pauza / spacja).</p>';
	} else {
		$out .= '<p class="dp-muted">Brak nagrania w dossier.</p>';
	}
	$out .= '</div>';

	/* Status obsługi + ponowna wysyłka e-maila */
	$nonce = wp_create_nonce( 'dp_panel_action' );
	$out  .= '<div class="dp-panel-card"><h3>Obsługa zgłoszenia</h3>';
	$out  .= '<form method="post" class="dp-actions" style="align-items:center">';
	$out  .= '<input type="hidden" name="dp_panel_action" value="set_status">';
	$out  .= '<input type="hidden" name="dp_panel_nonce" value="' . esc_attr( $nonce ) . '">';
	$out  .= '<input type="hidden" name="lead" value="' . (int) $lead . '">';
	$out  .= '<input type="hidden" name="t" value="' . esc_attr( $token ) . '">';
	$out  .= '<label>Status: <select name="dp_status">';
	foreach ( $status_labels as $sk => $sl ) {
		$out .= '<option value="' . esc_attr( $sk ) . '"' . ( $sk === $status ? ' selected' : '' ) . '>' . esc_html( $sl ) . '</option>';
	}
	$out .= '</select></label><button type="submit" class="dp-btn">Zapisz status</button></form>';
	$out .= '<form method="post" class="dp-actions">';
	$out .= '<input type="hidden" name="dp_panel_action" value="email">';
	$out .= '<input type="hidden" name="dp_panel_nonce" value="' . esc_attr( $nonce ) . '">';
	$out .= '<input type="hidden" name="lead" value="' . (int) $lead . '">';
	$out .= '<input type="hidden" name="t" value="' . esc_attr( $token ) . '">';
	$out .= '<button type="submit" class="dp-btn2">Wyślij ponownie powiadomienie e-mail</button></form>';
	$out .= '<p class="dp-muted">Link jest poufny — nie przekazuj go osobom trzecim. Po dacie retencji pliki i dossier są automatycznie usuwane.</p>';
	$out .= '</div>';


	return $out . '</div>';
}

