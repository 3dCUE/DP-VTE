<?php
/**
 * DP-STATUS-01: Strona statusu pacjenta + kaskada sekwencyjna (E2.1, v0.4)
 * Shortcode: [dentpilot_status] na stronie /analiza-ai/status/?lead=ID&k=TOKEN_PACJENTA
 * Wymaga DP-ENGINE-01 v0.4 (meta: dp_patient_token, dp_queue, dp_queue_index, dp_timeout_at,
 * dp_escalation_ready, dp_dispatch_status + dp_engine01_notify_clinic()).
 * Status docelowy: ACTIVE (E2.1)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dp_status01_base_url() {
	return (string) apply_filters( 'dp_status01_base_url', home_url( '/analiza-ai/status/' ) );
}

function dp_status01_url( $lead, $k ) {
	return add_query_arg(
		array(
			'lead' => (int) $lead,
			'k'    => rawurlencode( (string) $k ),
		),
		dp_status01_base_url()
	);
}

add_filter( 'wp_robots', 'dp_status01_noindex' );
function dp_status01_noindex( $robots ) {
	if ( isset( $_GET['lead'] ) && isset( $_GET['k'] ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

function dp_status01_token_ok( $lead, $k ) {
	$lead = (int) $lead;
	if ( ! $lead || get_post_type( $lead ) !== 'dp_lead' ) {
		return false;
	}
	$stored = (string) get_post_meta( $lead, 'dp_patient_token', true );
	return $stored !== '' && hash_equals( $stored, (string) $k );
}

function dp_status01_is_ready( $lead ) {
	$status = (string) get_post_meta( $lead, 'dp_status', true );
	if ( $status === 'odrzucone' ) {
		return true;
	}
	if ( (string) get_post_meta( $lead, 'dp_escalation_ready', true ) === '1' ) {
		return true;
	}
	$timeout = (string) get_post_meta( $lead, 'dp_timeout_at', true );
	return ( $timeout !== '' && strtotime( $timeout ) <= time() );
}

function dp_status01_state( $lead ) {
	$status = (string) get_post_meta( $lead, 'dp_status', true );
	if ( $status === '' ) {
		$status = 'nowe';
	}
	$labels = array(
		'nowe'        => 'Oczekiwanie na kontakt gabinetu',
		'w_kontakcie' => 'Gabinet potwierdził kontakt',
		'umowione'    => 'Wizyta umówiona',
		'odrzucone'   => 'Gabinet nie może przyjąć zgłoszenia',
	);
	$clinic  = (int) get_post_meta( $lead, 'dp_clinic_id', true );
	$timeout = (string) get_post_meta( $lead, 'dp_timeout_at', true );
	$left    = $timeout !== '' ? max( 0, strtotime( $timeout ) - time() ) : 0;
	$queue   = json_decode( (string) get_post_meta( $lead, 'dp_queue', true ), true );
	$idx     = (int) get_post_meta( $lead, 'dp_queue_index', true );
	$more    = is_array( $queue ) && count( $queue ) > ( $idx + 1 );
	return array(
		'status'       => $status,
		'label'        => isset( $labels[ $status ] ) ? $labels[ $status ] : $status,
		'clinic'       => $clinic ? get_the_title( $clinic ) : '',
		'ready'        => dp_status01_is_ready( $lead ),
		'minutes_left' => (int) ceil( $left / 60 ),
		'more'         => $more,
		'escalations'  => (int) get_post_meta( $lead, 'dp_escalations', true ),
	);
}

/* POST: eskalacja do następnego gabinetu (kaskada sekwencyjna) */
add_action( 'init', 'dp_status01_handle_post' );
function dp_status01_handle_post() {
	if ( ! isset( $_POST['dp_status_action'] ) ) {
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['dp_status_action'] ) );
	if ( $action !== 'escalate' ) {
		wp_die( 'Nieprawidłowa akcja.', 400 );
	}
	$nonce = isset( $_POST['dp_status_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_status_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'dp_status_action' ) ) {
		wp_die( 'Nieprawidłowy token bezpieczeństwa.', 403 );
	}
	$lead = isset( $_POST['lead'] ) ? absint( $_POST['lead'] ) : 0;
	$k    = isset( $_POST['k'] ) ? sanitize_text_field( wp_unslash( $_POST['k'] ) ) : '';
	if ( ! dp_status01_token_ok( $lead, $k ) ) {
		wp_die( 'Brak dostępu.', 403 );
	}
	$back  = dp_status01_url( $lead, $k );
	$until = (string) get_post_meta( $lead, 'dp_retention_until', true );
	if ( $until !== '' && strtotime( $until ) < time() ) {
		wp_safe_redirect( add_query_arg( 'dp_msg', 'expired', $back ) );
		exit;
	}
	$status = (string) get_post_meta( $lead, 'dp_status', true );
	if ( in_array( $status, array( 'w_kontakcie', 'umowione' ), true ) ) {
		wp_safe_redirect( add_query_arg( 'dp_msg', 'already', $back ) );
		exit;
	}
	if ( ! dp_status01_is_ready( $lead ) ) {
		wp_safe_redirect( add_query_arg( 'dp_msg', 'wait', $back ) );
		exit;
	}
	$queue = json_decode( (string) get_post_meta( $lead, 'dp_queue', true ), true );
	$idx   = (int) get_post_meta( $lead, 'dp_queue_index', true );
	$next  = 0;
	$found = -1;
	if ( is_array( $queue ) && count( $queue ) > ( $idx + 1 ) ) {
		for ( $i = $idx + 1; $i < count( $queue ); $i++ ) {
			$cand = get_post( (int) $queue[ $i ] );
			if ( $cand && $cand->post_type === 'placowka' && $cand->post_status === 'publish' ) {
				$next  = (int) $queue[ $i ];
				$found = $i;
				break;
			}
		}
	}
	if ( ! $next || $found < 0 ) {
		wp_safe_redirect( add_query_arg( 'dp_msg', 'no_more', $back ) );
		exit;
	}
	$now     = current_time( 'mysql' );
	$urg     = (string) get_post_meta( $lead, 'dp_urgency', true );
	$minutes = function_exists( 'dp_engine01_escalation_minutes' ) ? dp_engine01_escalation_minutes( $urg ) : 15;
	$timeout = date( 'Y-m-d H:i:s', strtotime( $now ) + ( $minutes * MINUTE_IN_SECONDS ) );
	$prev    = (int) get_post_meta( $lead, 'dp_clinic_id', true );

	update_post_meta( $lead, 'dp_queue_index', $found );
	update_post_meta( $lead, 'dp_clinic_id', $next );
	update_post_meta( $lead, 'dp_status', '' );
	update_post_meta( $lead, 'dp_status_at', $now );
	delete_post_meta( $lead, 'dp_escalation_ready' );
	update_post_meta( $lead, 'dp_timeout_at', $timeout );
	update_post_meta( $lead, 'dp_escalations', ( (int) get_post_meta( $lead, 'dp_escalations', true ) ) + 1 );
	$log = json_decode( (string) get_post_meta( $lead, 'dp_dispatch_log', true ), true );
	$log = is_array( $log ) ? $log : array();
	$log[] = array( 'at' => $now, 'from' => $prev, 'to' => $next );
	update_post_meta( $lead, 'dp_dispatch_log', wp_json_encode( $log ) );

	if ( function_exists( 'dp_engine01_notify_clinic' ) ) {
		dp_engine01_notify_clinic( $lead, true );
	}
	wp_safe_redirect( add_query_arg( 'dp_msg', 'escalated', $back ) );
	exit;
}

/* AJAX: odświeżanie statusu (poll co 30 s) */
add_action( 'wp_ajax_dp_status01_poll', 'dp_status01_ajax_poll' );
add_action( 'wp_ajax_nopriv_dp_status01_poll', 'dp_status01_ajax_poll' );
function dp_status01_ajax_poll() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'dp_status_poll' ) ) {
		wp_send_json_error( array( 'message' => 'Sesja wygasła.' ), 403 );
	}
	$lead = isset( $_POST['lead'] ) ? absint( $_POST['lead'] ) : 0;
	$k    = isset( $_POST['k'] ) ? sanitize_text_field( wp_unslash( $_POST['k'] ) ) : '';
	if ( ! dp_status01_token_ok( $lead, $k ) ) {
		wp_send_json_error( array( 'message' => 'Brak dostępu.' ), 403 );
	}
	wp_send_json_success( dp_status01_state( $lead ) );
}

add_shortcode( 'dentpilot_status', 'dp_status01_render' );
function dp_status01_render() {
	$lead = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
	$k    = ( isset( $_GET['k'] ) && ! is_array( $_GET['k'] ) ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';

	$css  = '<style>.dp-st{max-width:640px;margin:0 auto;font-family:inherit;color:#0f2a44;line-height:1.5}';
	$css .= '.dp-st-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;margin-bottom:14px}';
	$css .= '.dp-st h2{margin:0 0 8px;font-size:20px}.dp-st h3{margin:0 0 8px;font-size:16px}';
	$css .= '.dp-st .dp-muted{font-size:13px;color:#5a7184}.dp-st .dp-status{font-size:18px;font-weight:800;margin:8px 0}';
	$css .= '.dp-st .ok{color:#166534}.dp-st .wait{color:#92400e}.dp-st .bad{color:#991b1b}';
	$css .= '.dp-st .dp-btn{display:inline-flex;align-items:center;justify-content:center;background:#0284c7;color:#fff;border:0;border-radius:10px;padding:13px 18px;font-weight:700;font-size:16px;cursor:pointer;min-height:48px;text-decoration:none}';
	$css .= '.dp-st .dp-alert{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px;color:#991b1b;font-size:14px;margin-top:10px}';
	$css .= '</style>';

	$out = '<div class="dp-st">' . $css;

	if ( ! $lead || $k === '' ) {
		return $out . '<div class="dp-st-card"><h2>Status zgłoszenia</h2><p class="dp-muted">Brak parametrów dostępu. Otwórz link ze strony potwierdzenia zgłoszenia.</p></div></div>';
	}
	if ( ! dp_status01_token_ok( $lead, $k ) ) {
		return $out . '<div class="dp-st-card"><h2>Status zgłoszenia</h2><p class="dp-muted">Nieprawidłowy link statusu.</p></div></div>';
	}
	$until = (string) get_post_meta( $lead, 'dp_retention_until', true );
	if ( $until !== '' && strtotime( $until ) < time() ) {
		return $out . '<div class="dp-st-card"><h2>Status zgłoszenia</h2><p class="dp-muted">Zgłoszenie wygasło (retencja 30 dni) i zostało usunięte.</p></div></div>';
	}

	$msg      = isset( $_GET['dp_msg'] ) ? sanitize_key( wp_unslash( $_GET['dp_msg'] ) ) : '';
	$messages = array(
		'escalated' => 'Zgłoszenie zostało wysłane do kolejnego gabinetu.',
		'already'   => 'Gabinet już potwierdził kontakt — nie trzeba wysyłać dalej.',
		'wait'      => 'Jeszcze poczekaj — gabinet ma czas na kontakt.',
		'no_more'   => 'Brak kolejnych gabinetów w kolejce.',
		'expired'   => 'Zgłoszenie wygasło (retencja).',
	);
	$state = dp_status01_state( $lead );
	$nonce = wp_create_nonce( 'dp_status_action' );

	$out .= '<div class="dp-st-card">';
	$out .= '<h2>Status Twojego zgłoszenia</h2>';
	$out .= '<p class="dp-muted">Zgłoszenie #' . (int) $lead . ' · gabinet: <strong id="dp-st-clinic">' . esc_html( $state['clinic'] !== '' ? $state['clinic'] : '—' ) . '</strong></p>';
	$cls  = ( 'umowione' === $state['status'] || 'w_kontakcie' === $state['status'] ) ? 'ok' : ( 'odrzucone' === $state['status'] ? 'bad' : 'wait' );
	$out .= '<p class="dp-status ' . esc_attr( $cls ) . '" id="dp-st-label">' . esc_html( $state['label'] ) . '</p>';
	if ( $msg !== '' && isset( $messages[ $msg ] ) ) {
		$out .= '<p class="dp-muted"><strong>' . esc_html( $messages[ $msg ] ) . '</strong></p>';
	}
	$out .= '<p class="dp-muted" id="dp-st-note">';
	if ( 'nowe' === $state['status'] ) {
		if ( $state['ready'] ) {
			$out .= 'Gabinet nie potwierdził jeszcze kontaktu. Możesz wysłać zgłoszenie do kolejnego gabinetu.';
		} else {
			$out .= 'Gabinet ma czas na kontakt: jeszcze około ' . (int) $state['minutes_left'] . ' min. Strona odświeża się automatycznie.';
		}
	} elseif ( 'w_kontakcie' === $state['status'] ) {
		$out .= 'Gabinet potwierdził kontakt — powinien zadzwonić na podany numer.';
	} elseif ( 'umowione' === $state['status'] ) {
		$out .= 'Termin wizyty został ustalony.';
	} else {
		$out .= 'Gabinet nie może przyjąć zgłoszenia — możesz wysłać je do kolejnego.';
	}
	$out .= '</p>';

	$showEsc = $state['ready'] && $state['more'] && ! in_array( $state['status'], array( 'w_kontakcie', 'umowione' ), true );
	$out    .= '<form method="post" id="dp-st-esc" style="margin-top:10px"' . ( $showEsc ? '' : ' hidden' ) . '>';
	$out    .= '<input type="hidden" name="dp_status_action" value="escalate">';
	$out    .= '<input type="hidden" name="dp_status_nonce" value="' . esc_attr( $nonce ) . '">';
	$out    .= '<input type="hidden" name="lead" value="' . (int) $lead . '">';
	$out    .= '<input type="hidden" name="k" value="' . esc_attr( $k ) . '">';
	$out    .= '<button type="submit" class="dp-btn">Wyślij dossier do następnego gabinetu</button>';
	$out    .= '</form>';
	if ( ! $state['more'] && 'nowe' === $state['status'] ) {
		$out .= '<p class="dp-muted">To był ostatni gabinet w kolejce dla wybranego miasta.</p>';
	}
	$out .= '<div class="dp-alert"><strong>Sprawa pilna?</strong> Jeśli ból jest silny, pojawił się obrzęk twarzy/szyi, gorączka, trudność w oddychaniu lub uraz — dzwoń <strong>112/999</strong> lub zgłoś się na SOR / stomatologiczną pomoc doraźną.</div>';
	$out .= '</div>';

	$out .= '<div class="dp-st-card"><h3>Co dalej?</h3><ul class="dp-muted" style="margin:0 0 0 18px;padding:0">';
	$out .= '<li>Gabinet skontaktuje się telefonicznie na numer podany w zgłoszeniu.</li>';
	$out .= '<li>Jeśli gabinet nie potwierdzi kontaktu w wyznaczonym czasie, pojawi się przycisk „Wyślij dossier do następnego gabinetu”.</li>';
	$out .= '<li>Dossier (nagranie, wywiad) jest dostępne dla gabinetu tylko przez poufny link i zostanie automatycznie usunięte po dacie retencji (' . esc_html( $until !== '' ? $until : '—' ) . ').</li>';
	$out .= '</ul></div>';

	$js  = '<script>(function(){';
	$js .= 'var lead=' . (int) $lead . ',k=' . wp_json_encode( $k ) . ',nonce=' . wp_json_encode( wp_create_nonce( 'dp_status_poll' ) ) . ',ajax=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';';
	$js .= 'function refresh(){var fd=new FormData();fd.append("action","dp_status01_poll");fd.append("nonce",nonce);fd.append("lead",String(lead));fd.append("k",k);fetch(ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){if(!j||!j.success||!j.data){return;}var d=j.data;var lab=document.getElementById("dp-st-label");if(lab){lab.textContent=d.label;lab.className="dp-status "+(d.status==="umowione"||d.status==="w_kontakcie"?"ok":(d.status==="odrzucone"?"bad":"wait"));}var cl=document.getElementById("dp-st-clinic");if(cl&&d.clinic){cl.textContent=d.clinic;}var note=document.getElementById("dp-st-note");var esc=document.getElementById("dp-st-esc");var ready=!!d.ready&&d.status!=="w_kontakcie"&&d.status!=="umowione";if(esc){esc.hidden=!(ready&&d.more);}if(note){if(d.status==="nowe"){note.textContent=ready?"Gabinet nie potwierdził jeszcze kontaktu. Możesz wysłać zgłoszenie do kolejnego gabinetu.":"Gabinet ma czas na kontakt: jeszcze około "+d.minutes_left+" min. Strona odświeża się automatycznie.";}else if(d.status==="w_kontakcie"){note.textContent="Gabinet potwierdził kontakt — powinien zadzwonić na podany numer.";}else if(d.status==="umowione"){note.textContent="Termin wizyty został ustalony.";}else{note.textContent="Gabinet nie może przyjąć zgłoszenia — możesz wysłać je do kolejnego.";}}}).catch(function(){});}';
	$js .= 'refresh();setInterval(refresh,30000);';
	$js .= '})();</script>';
	$out .= $js;

	return $out . '</div>';
}


