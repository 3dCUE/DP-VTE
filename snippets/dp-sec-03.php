<?php
/**
 * DP-SEC-03: Ochrona AJAX wyszukiwarki (rate limiting per IP)
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'dp_sec03_guard_ajax_search', 5 );

function dp_sec03_guard_ajax_search() {
	if ( ! wp_doing_ajax() ) {
		return;
	}

	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
	if ( $action === '' ) {
		return;
	}

	// Lista chronionych akcji AJAX
	$protected_actions = array(
		'dp_search_clinics',
		'dentpilot_wyszukiwarka',
		'dp_search_placowki',
		'dentpilot_search',
	);

	if ( ! in_array( $action, $protected_actions, true ) ) {
		return;
	}

	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';

	// Limit: max 60 zapytań na minutę z jednego IP
	$rl_key = 'dp_ajax_rl_' . md5( $ip . '_' . $action );
	$count  = (int) get_transient( $rl_key );

	if ( $count >= 60 ) {
		if ( ! headers_sent() ) {
			header( 'Retry-After: 60' );
		}
		wp_send_json_error(
			array( 'message' => 'Zbyt wiele zapytań. Odczekaj chwilę i spróbuj ponownie.' ),
			429
		);
	}

	set_transient( $rl_key, $count + 1, MINUTE_IN_SECONDS );
}