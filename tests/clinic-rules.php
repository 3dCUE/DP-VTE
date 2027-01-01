<?php
/**
 * Harness PHP (CLI) dla DP-CLINIC-01: zaślepki WP + testy czystych funkcji panelu kliniki.
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );
define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( (string) $t ) ), '-' ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return (string) $s; }
function home_url( $p = '' ) { return 'https://dentpilot.pl' . $p; }
function admin_url( $p = '' ) { return 'https://dentpilot.pl/wp-admin/' . ltrim( (string) $p, '/' ); }
function add_query_arg( $args, $url = '' ) {
	$sep = strpos( (string) $url, '?' ) === false ? '?' : '&';
	$p   = array();
	foreach ( (array) $args as $k => $v ) { $p[] = $k . '=' . $v; }
	return $url . $sep . implode( '&', $p );
}
function current_time( $type = 'mysql' ) {
	return $type === 'Y-m-d' ? '2026-12-29' : '2026-12-29 12:00:00';
}
function get_post_meta( $id, $key = '', $single = false ) {
	return isset( $GLOBALS['dp_cl_meta'][ $id ][ $key ] ) ? $GLOBALS['dp_cl_meta'][ $id ][ $key ] : '';
}
function update_post_meta( $id, $key, $value ) {
	$GLOBALS['dp_cl_meta'][ $id ][ $key ] = $value;
	return true;
}
function wp_generate_password( $len = 12, $special = true, $extra = false ) {
	static $n = 0;
	$n++;
	$seed = str_repeat( dechex( $n ) . 'abcdef0123456789', 20 );
	return substr( str_replace( '0', dechex( $n + 3 ), $seed ), 0, (int) $len );
}

require __DIR__ . '/../snippets/dp-clinic-01.php';

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; } else { $fail++; echo 'FAIL ' . $label . "\n"; }
}

/* 1. Okres */
ok( 7 === dp_clinic01_period_days( 7 ), 'period_days: 7' );
ok( 30 === dp_clinic01_period_days( 30 ), 'period_days: 30' );
ok( 90 === dp_clinic01_period_days( '90' ), 'period_days: 90 (string)' );
ok( 30 === dp_clinic01_period_days( 15 ), 'period_days: niedozwolone 15 → 30' );
ok( 30 === dp_clinic01_period_days( 'abc' ), 'period_days: śmieci → 30' );

/* 2. Etykiety statusów */
ok( 'Nowe' === dp_clinic01_status_label( 'nowe' ), 'status: nowe' );
ok( 'Umówione' === dp_clinic01_status_label( 'umowione' ), 'status: umowione' );
ok( 'Odrzucone' === dp_clinic01_status_label( 'odrzucone' ), 'status: odrzucone' );
ok( 'Nowe' === dp_clinic01_status_label( 'cokolwiek' ), 'status: nieznany → Nowe' );

/* 3. Token panelu */
$GLOBALS['dp_cl_meta'] = array();
$t1 = dp_clinic01_token( 7, true );
ok( strlen( $t1 ) === 32, 'token: 32 znaki' );
ok( $t1 === dp_clinic01_token( 7 ), 'token: stabilny (z meta)' );
ok( '' === dp_clinic01_token( 8 ), 'token: brak bez create' );
$t8 = dp_clinic01_token( 8, true );
ok( strlen( $t8 ) === 32 && $t8 !== $t1, 'token: unikalny per placówka' );

/* 4. Liczniki (views/results + dziennik) */
$GLOBALS['dp_cl_meta'] = array();
dp_clinic01_bump( 11, 'views' );
dp_clinic01_bump( 11, 'views' );
dp_clinic01_bump( 11, 'results' );
ok( 2 === (int) get_post_meta( 11, 'dp_stat_views', true ), 'bump: views=2' );
ok( 1 === (int) get_post_meta( 11, 'dp_stat_results', true ), 'bump: results=1' );
$d = get_post_meta( 11, 'dp_stat_daily', true );
ok( is_array( $d ) && 2 === (int) $d['2026-12-29']['views'] && 1 === (int) $d['2026-12-29']['results'], 'bump: dziennik 2026-12-29' );
dp_clinic01_bump( 11, 'nieznany' );
ok( 2 === (int) get_post_meta( 11, 'dp_stat_views', true ), 'bump: nieznany klucz ignorowany' );

/* 5. Robots noindex przy parametrach panelu */
$_GET = array( 'gabinet' => 'x', 'k' => 'y' );
$r = dp_clinic01_robots( array() );
ok( ! empty( $r['noindex'] ) && ! empty( $r['nofollow'] ), 'robots: noindex/nofollow przy ?gabinet&k' );
$_GET = array();
$r = dp_clinic01_robots( array( 'index' => true ) );
ok( ! isset( $r['noindex'] ), 'robots: bez parametrów bez zmian' );

echo 'Testy DP-CLINIC-01 (panel kliniki PHP): pass=' . $pass . ' fail=' . $fail . "\n";
exit( $fail > 0 ? 1 : 0 );
