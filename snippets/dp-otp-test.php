<?php
/**
 * DP-OTP-TEST: Tymczasowy podgląd ostatniego kodu OTP tylko dla admina
 * Status docelowy: INACTIVE / DELETE AFTER TEST
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wp_mail', 'dp_otp_test_capture_mail', 10, 1 );
function dp_otp_test_capture_mail( $args ) {
	if ( empty( $args['subject'] ) || strpos( $args['subject'], 'Kod weryfikacyjny DentPilot.pl' ) === false ) {
		return $args;
	}
	if ( preg_match( '/\b(\d{6})\b/', (string) $args['message'], $m ) ) {
		set_transient( 'dp_last_test_otp', $m[1], 15 * MINUTE_IN_SECONDS );
	}
	return $args;
}

add_action( 'loop_start', 'dp_otp_test_show_banner' );
add_action( 'wp_footer', 'dp_otp_test_show_banner' );
function dp_otp_test_show_banner() {
	static $shown = false;
	if ( $shown || ! is_page( 'zarzadzaj-gabinetem' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$code = get_transient( 'dp_last_test_otp' );
	if ( ! $code ) {
		return;
	}
	$shown = true;
	echo '<div style="position:fixed;bottom:16px;right:16px;z-index:99999;background:#0f172a;color:#38bdf8;padding:12px 16px;border-radius:10px;font-family:monospace;font-size:15px;box-shadow:0 6px 20px rgba(0,0,0,.3);">TEST OTP: <strong>' . esc_html( $code ) . '</strong></div>';
}