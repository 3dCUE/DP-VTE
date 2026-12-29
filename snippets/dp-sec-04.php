<?php
/**
 * DP-SEC-04: Nagłówki bezpieczeństwa HTTP i blokada XML-RPC
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Wyłączenie XML-RPC
add_filter( 'xmlrpc_enabled', '__return_false' );

// 2. Ukrycie wersji WordPressa w kodzie strony
remove_action( 'wp_head', 'wp_generator' );

// 3. Podstawowe nagłówki bezpieczeństwa HTTP (dla front-endu; spójne z .htaccess)
add_action( 'send_headers', 'dp_sec04_send_security_headers' );

function dp_sec04_send_security_headers() {
	if ( headers_sent() || is_admin() ) {
		return;
	}

	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: geolocation=(self), microphone=(), camera=(self)' );
}

// 4. Ukrycie nagłówka X-Powered-By (wersja PHP) — front i admin
add_action( 'send_headers', 'dp_sec04_remove_powered_by', 0 );
add_action( 'admin_init', 'dp_sec04_remove_powered_by' );
function dp_sec04_remove_powered_by() {
	if ( ! headers_sent() ) {
		header_remove( 'X-Powered-By' );
	}
}