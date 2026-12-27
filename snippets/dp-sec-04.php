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