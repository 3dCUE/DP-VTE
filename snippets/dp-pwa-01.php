<?php
/**
 * DP-PWA-01: PWA dla /analiza-ai/ — manifest, service worker (offline shell), ikona, rejestracja.
 * Serwuje z roota: /manifest.webmanifest, /sw.js, /dp-icon.svg (template_redirect).
 * Status docelowy: ACTIVE (E2)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'DP_PWA01_VERSION' ) ) {
	define( 'DP_PWA01_VERSION', '1.1' );
}

function dp_pwa01_app_path() {
	return (string) wp_parse_url( home_url( '/analiza-ai/' ), PHP_URL_PATH );
}

function dp_pwa01_is_app_page() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	$app = dp_pwa01_app_path();
	return $app !== '' && strpos( $uri, $app ) === 0;
}

function dp_pwa01_rel_path() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	$home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home !== '' && strpos( $uri, $home ) === 0 ) {
		$uri = substr( $uri, strlen( $home ) );
	}
	return '/' . ltrim( $uri, '/' );
}

function dp_pwa01_icon_url() {
	$icon = function_exists( 'get_site_icon_url' ) ? (string) get_site_icon_url( 192 ) : '';
	return $icon !== '' ? $icon : home_url( '/dp-icon.svg' );
}

function dp_pwa01_icon_svg() {
	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" rx="96" fill="#0f2a44"/><path d="M256 104c-38 0-60 22-94 22-30 0-50 24-50 72 0 52 20 72 30 114 10 44 16 100 38 100 22 0 22-62 42-62s20 62 42 62c22 0 28-56 38-100 10-42 30-62 30-114 0-48-20-72-50-72-34 0-56-22-94-22z" fill="#ffffff"/></svg>';
}

function dp_pwa01_manifest() {
	$icons = array();
	$s512  = function_exists( 'get_site_icon_url' ) ? (string) get_site_icon_url( 512 ) : '';
	$s192  = function_exists( 'get_site_icon_url' ) ? (string) get_site_icon_url( 192 ) : '';
	if ( $s512 !== '' ) {
		$icons[] = array( 'src' => $s192 !== '' ? $s192 : $s512, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' );
		$icons[] = array( 'src' => $s512, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' );
	} else {
		$icons[] = array( 'src' => home_url( '/dp-icon.svg' ), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any maskable' );
	}
	return array(
		'name'             => 'DentPilot — wstępna kwalifikacja stomatologiczna',
		'short_name'       => 'DentPilot',
		'description'      => 'Wstępna kwalifikacja stomatologiczna (trial R&D — nie diagnoza).',
		'lang'             => 'pl',
		'start_url'        => home_url( '/analiza-ai/' ),
		'scope'            => home_url( '/' ),
		'display'          => 'standalone',
		'background_color' => '#f4f8fb',
		'theme_color'      => '#0f2a44',
		'icons'            => $icons,
	);
}

/* Service worker: minimalny i bezpieczny — tylko nawigacja na /analiza-ai/ (network-first + offline shell). */
function dp_pwa01_sw() {
	$ver   = defined( 'DP_PWA01_VERSION' ) ? DP_PWA01_VERSION : '1';
	$start = home_url( '/analiza-ai/' );
	$icon  = home_url( '/dp-icon.svg' );
	$js    = "/* DentPilot SW v" . $ver . " */\n";
	$js   .= "var CACHE='dp-pwa-" . $ver . "';\n";
	$js   .= 'var START=' . wp_json_encode( $start ) . ";\n";
	$js   .= 'var ICON=' . wp_json_encode( $icon ) . ";\n";
	$js   .= "self.addEventListener('install',function(e){self.skipWaiting();e.waitUntil(caches.open(CACHE).then(function(c){return c.addAll([START,ICON]);}).catch(function(){}));});\n";
	$js   .= "self.addEventListener('activate',function(e){e.waitUntil(caches.keys().then(function(ks){return Promise.all(ks.filter(function(k){return k.indexOf('dp-pwa-')===0&&k!==CACHE;}).map(function(k){return caches.delete(k);}));}).then(function(){return self.clients.claim();}));});\n";
	$js   .= "self.addEventListener('fetch',function(e){var r=e.request;if(r.method!=='GET'){return;}var u=new URL(r.url);if(u.origin!==self.location.origin){return;}var sp=new URL(START,self.location.origin).pathname;if(u.pathname===sp){e.respondWith(fetch(r).then(function(res){var cp=res.clone();caches.open(CACHE).then(function(c){c.put(START,cp);});return res;}).catch(function(){return caches.match(START);}));}});\n";
	return $js;
}

add_action( 'template_redirect', 'dp_pwa01_serve', 1 );
function dp_pwa01_serve() {
	$rel = dp_pwa01_rel_path();
	if ( $rel === '/manifest.webmanifest' ) {
		status_header( 200 );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode( dp_pwa01_manifest(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}
	if ( $rel === '/sw.js' ) {
		status_header( 200 );
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );
		header( 'Cache-Control: no-cache' );
		echo dp_pwa01_sw();
		exit;
	}
	if ( $rel === '/dp-icon.svg' ) {
		status_header( 200 );
		header( 'Content-Type: image/svg+xml; charset=utf-8' );
		header( 'Cache-Control: public, max-age=86400' );
		echo dp_pwa01_icon_svg();
		exit;
	}
}

add_action( 'wp_head', 'dp_pwa01_head', 5 );
function dp_pwa01_head() {
	if ( ! dp_pwa01_is_app_page() ) {
		return;
	}
	echo '<link rel="manifest" href="' . esc_url( home_url( '/manifest.webmanifest' ) ) . '">' . "\n";
	echo '<meta name="theme-color" content="#0f2a44">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( dp_pwa01_icon_url() ) . '">' . "\n";
}

add_action( 'wp_footer', 'dp_pwa01_register_sw', 99 );
function dp_pwa01_register_sw() {
	if ( ! dp_pwa01_is_app_page() ) {
		return;
	}
	echo '<script>if("serviceWorker" in navigator){window.addEventListener("load",function(){navigator.serviceWorker.register(' . wp_json_encode( home_url( '/sw.js' ) ) . ',{scope:' . wp_json_encode( home_url( '/' ) ) . '}).catch(function(){});});}</script>' . "\n";
}
