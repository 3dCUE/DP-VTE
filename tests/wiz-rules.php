<?php
/**
 * Harness PHP (CLI) dla DP-WIZ-01: zaślepki funkcji WP + testy czystych funkcji wizytówki.
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

define( 'ABSPATH', __DIR__ . '/' );

function add_action() {}
function add_filter() {}
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_email( $e ) { return filter_var( (string) $e, FILTER_VALIDATE_EMAIL ) ? (string) $e : ''; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return (string) $s; }
function home_url( $p = '' ) { return 'https://dentpilot.pl' . $p; }
function admin_url( $p = '' ) { return 'https://dentpilot.pl/wp-admin/' . ltrim( (string) $p, '/' ); }
function wp_create_nonce( $a = -1 ) { return 'NONCE123'; }
function wpautop( $t ) { return '<p>' . $t . '</p>'; }
function is_admin() { return false; }
function is_singular( $pt = '' ) { return ! empty( $GLOBALS['dp_wiz_singular'] ); }
function in_the_loop() { return ! empty( $GLOBALS['dp_wiz_loop'] ); }
function is_main_query() { return ! empty( $GLOBALS['dp_wiz_main'] ); }
function get_the_ID() { return isset( $GLOBALS['dp_wiz_id'] ) ? $GLOBALS['dp_wiz_id'] : 0; }
function get_post( $id = 0 ) {
	$GLOBALS['dp_wiz_id'] = (int) $id;
	if ( empty( $GLOBALS['dp_wiz_post'] ) ) {
		return null;
	}
	$p = new stdClass();
	$p->ID           = (int) $id;
	$p->post_name    = 'test-gabinet';
	$p->post_content = $GLOBALS['dp_wiz_post'];
	return $p;
}
function get_post_meta( $id, $key = '', $single = false ) {
	return isset( $GLOBALS['dp_wiz_meta'][ $key ] ) ? $GLOBALS['dp_wiz_meta'][ $key ] : '';
}

require __DIR__ . '/../snippets/dp-wiz-01.php';

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) {
		$pass++;
	} else {
		$fail++;
		echo 'FAIL ' . $label . "\n";
	}
}

/* 1. Kanoniczne klucze usług */
ok( 'zachowawcza' === dp_wiz01_canon( 'zachowawczy' ), 'canon: zachowawczy -> zachowawcza' );
ok( 'zachowawcza' === dp_wiz01_canon( 'konsultacja' ), 'canon: konsultacja -> zachowawcza' );
ok( 'endodoncja' === dp_wiz01_canon( 'endodoncja_mikroskopowa' ), 'canon: endodoncja_mikroskopowa -> endodoncja' );
ok( 'estetyczna' === dp_wiz01_canon( 'wybielanie' ), 'canon: wybielanie -> estetyczna' );
ok( 'higienizacja' === dp_wiz01_canon( 'higienizacja' ), 'canon: bez zmian' );

/* 2. Godziny (v1.1: sklejanie dni Pn..Pt → Pn–Pt) */
ok( 'Pn–Pt: 08:00–18:00, Sb: 09:00–14:00, Nd: nieczynne' === dp_wiz01_format_hours( 'pn-pt: 08:00-18:00, sb: 09:00-14:00, nd: nieczynne' ), 'format_hours: dni + myślniki en' );
ok( 'Pn–Pt: 08:00–18:00, Sb: 09:00–14:00, Nd: zamknięte' === dp_wiz01_format_hours( 'Pn: 08:00–18:00, Wt: 08:00–18:00, Śr: 08:00–18:00, Cz: 08:00–18:00, Pt: 08:00–18:00, Sb: 09:00–14:00, Nd: zamknięte' ), 'format_hours: dni osobno (meta) → sklejone Pn–Pt' );
ok( 'pn-pt: 09:00-17:00' === dp_wiz01_compact_hours( 'pn: 09:00-17:00, wt: 09:00-17:00, sr: 09:00-17:00, czw: 09:00-17:00, pt: 09:00-17:00' ), 'compact_hours: pn..pt → pn-pt' );
ok( '' === dp_wiz01_format_hours( '   ' ), 'format_hours: puste -> puste' );

/* 3. Ceny z cennik_widelki + rabat tylko dla partnera */
$widelki = json_encode( array(
	array( 'service' => 'higienizacja', 'min' => 300, 'max' => 550, 'discount' => 10 ),
	array( 'service' => 'implantologia', 'min' => 4500, 'max' => 8000, 'discount' => 3 ),
	array( 'service' => 'protetyka', 'min' => 1800, 'max' => 3500, 'discount' => 7 ),
), JSON_UNESCAPED_UNICODE );
$rows = dp_wiz01_price_rows( $widelki, '', true );
ok( isset( $rows['higienizacja'] ) && 300 === $rows['higienizacja']['min'] && 550 === $rows['higienizacja']['max'], 'price_rows: higienizacja 300-550' );
ok( 10 === $rows['higienizacja']['discount'] && 270 === $rows['higienizacja']['after'], 'price_rows: rabat 10% => 270 zł' );
ok( 'Higienizacja i profilaktyka' === $rows['higienizacja']['label'], 'price_rows: etykieta usługi' );
ok( 3 === $rows['implantologia']['discount'] && 4365 === $rows['implantologia']['after'], 'price_rows: 4500-3% = 4365' );
ok( 0 === $rows['protetyka']['discount'] && null === $rows['protetyka']['after'], 'price_rows: niedozwolony rabat 7% => 0' );
ok( 10 === dp_wiz01_max_discount( $rows ), 'max_discount: 10' );
$rows_np = dp_wiz01_price_rows( $widelki, '', false );
ok( 0 === $rows_np['higienizacja']['discount'] && null === $rows_np['higienizacja']['after'], 'price_rows: nie-partner => bez rabatu' );

/* 4. Fallback z treści importu (Cena <klucz> od), aliasy i minimum */
$content = 'Adres: ul. Testowa 1, 00-001 Warszawa<br>Godziny: pn-pt: 08:00-18:00<br>NFZ: 1<br>'
	. 'Cena konsultacja od: 200<br>Cena zachowawcza od: 300<br>Cena zachowawczy od: 350<br>'
	. 'Cena endodoncja od: 1200<br>Cena wybielanie od: 850<br>Geo: 52.1,21.2<br>Specjalizacje: zachowawcza';
$rows_c = dp_wiz01_price_rows( '', $content, false );
ok( 200 === $rows_c['zachowawcza']['min'], 'price_rows fallback: zachowawcza = min(200,300,350)' );
ok( 1200 === $rows_c['endodoncja']['min'], 'price_rows fallback: endodoncja 1200' );
ok( 850 === $rows_c['estetyczna']['min'], 'price_rows fallback: wybielanie -> estetyczna 850' );

/* 5. Widelki + treść: widelki mają pierwszeństwo, treść uzupełnia brakujące */
$mix = dp_wiz01_price_rows( $widelki, $content, true );
ok( 300 === $mix['higienizacja']['min'], 'price_rows mix: higienizacja z widelki' );
ok( 1200 === $mix['endodoncja']['min'], 'price_rows mix: endodoncja z treści' );
ok( 270 === $mix['higienizacja']['after'], 'price_rows mix: rabat zachowany' );

/* 6. Czyszczenie treści importu (Geo itd.) */
$clean = dp_wiz01_clean_content( $content . '<br>Dodatkowy opis gabinetu.' );
ok( false === strpos( $clean, 'Geo:' ), 'clean_content: usuwa Geo' );
ok( false === strpos( $clean, 'Adres:' ), 'clean_content: usuwa Adres' );
ok( false !== strpos( $clean, 'Dodatkowy opis gabinetu.' ), 'clean_content: zachowuje resztę' );

/* 7. Render: badge'y weryfikacji/partnera/rabatu + dane z meta + brak Geo */
$GLOBALS['dp_wiz_post'] = $content;
$GLOBALS['dp_wiz_meta'] = array(
	'owner_email'          => 'jan@gabinet.test',
	'dp_partner'           => '1',
	'cennik_widelki'       => $widelki,
	'adres'                => 'ul. Nowa 5, 00-002 Warszawa',
	'telefon'              => '+48 501 100 200',
	'godziny_otwarcia'     => 'pn-pt: 09:00-17:00, sb: zamknięte',
	'nfz'                  => '1',
	'dp_services_declared' => array( 'higienizacja', 'implantologia' ),
	'dp_equipment'         => array( 'cbct', 'mikroskop' ),
);
$html = dp_wiz01_render( 123 );
ok( false === strpos( $html, 'Wizytówka zweryfikowana' ), 'render: bez badge „Wizytówka zweryfikowana” (usunięte)' );
ok( false === strpos( $html, 'Program partnerski DentPilot' ), 'render: bez badge „Program partnerski DentPilot” (usunięte)' );
ok( false === strpos( $html, 'Dane z rejestru publicznego' ), 'render: przejęta wizytówka bez badge rejestru' );
ok( false !== strpos( $html, 'Umów wizytę' ), 'render: blok „Umów wizytę”' );
ok( false !== strpos( $html, 'dp_booking_submit' ), 'render: formularz wysyła dp_booking_submit' );
ok( false !== strpos( $html, '/analiza-ai/' ), 'render: link „Zrób analizę AI”' );
ok( false !== strpos( $html, 'z DentPilot nawet 10% taniej' ), 'render: badge „z DentPilot nawet 10% taniej”' );
ok( false !== strpos( $html, 'z DentPilot &minus;10%: <strong>270 zł' ), 'render: tag rabatu przy cenie higienizacji (270 zł)' );
ok( false !== strpos( $html, 'z DentPilot &minus;3%: <strong>4365 zł' ), 'render: tag rabatu przy cenie implantologii (3%)' );
ok( 1 === substr_count( $html, 'z DentPilot &minus;10%' ), 'render: rabat 10% tylko przy usłudze z rabatem 10%' );
ok( false !== strpos( $html, '270 zł' ), 'render: cena po rabacie 270 zł' );
ok( false !== strpos( $html, 'ul. Nowa 5' ), 'render: adres z meta (aktualny)' );
ok( false === strpos( $html, '+48 501 100 200' ), 'render: telefon ukryty (mimo meta telefon)' );
ok( false === strpos( $html, 'tel:' ), 'render: brak linku tel:' );
ok( false !== strpos( $html, 'Pn–Pt: 09:00–17:00' ), 'render: godziny sformatowane' );
ok( false === strpos( $html, 'Najbliższy termin' ), 'render: bez „Najbliższy termin” (usunięte)' );
ok( false !== strpos( $html, 'CBCT / tomograf' ), 'render: sprzęt' );
ok( false !== strpos( $html, 'Zarządzaj wizytówką' ), 'render: link zarządzaj' );
ok( false === strpos( $html, 'Geo:' ), 'render: brak Geo w treści' );
ok( false === strpos( $html, 'ul. Testowa 1' ), 'render: stary adres z treści nie wyświetlany' );

/* 8. Render: gabinet nieprzejęty — brak badge „zweryfikowana”, jest „Dane z rejestru” */
$GLOBALS['dp_wiz_meta'] = array();
$html2 = dp_wiz01_render( 123 );
ok( false === strpos( $html2, 'Wizytówka zweryfikowana' ), 'render unclaimed: brak badge zweryfikowana' );
ok( false !== strpos( $html2, 'Dane z rejestru publicznego' ), 'render unclaimed: badge rejestru' );
ok( false !== strpos( $html2, 'Zarządzaj / uzupełnij wizytówkę' ), 'render unclaimed: link uzupełnij' );

/* 9. Filtr the_content: tylko single placowka w głównej pętli */
$GLOBALS['dp_wiz_singular'] = true;
$GLOBALS['dp_wiz_loop']     = true;
$GLOBALS['dp_wiz_main']     = true;
$GLOBALS['dp_wiz_id']       = 123;
$GLOBALS['dp_wiz_meta']     = array( 'owner_email' => 'jan@gabinet.test' );
$filtered = dp_wiz01_content_filter( 'ORYGINAŁ' );
ok( false !== strpos( $filtered, 'dp-wiz' ), 'content_filter: podmienia treść na wizytówkę' );
$GLOBALS['dp_wiz_singular'] = false;
ok( 'ORYGINAŁ' === dp_wiz01_content_filter( 'ORYGINAŁ' ), 'content_filter: poza single placowka bez zmian' );

echo 'Testy DP-WIZ-01 (wizytówka PHP): pass=' . $pass . ' fail=' . $fail . "\n";
exit( $fail > 0 ? 1 : 0 );
