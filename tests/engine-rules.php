<?php
/**
 * Harness PHP (CLI) dla DP-ENGINE-01: zaślepki funkcji WP + testy czystych funkcji silnika.
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

define( 'ABSPATH', __DIR__ . '/' );

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function apply_filters( $tag, $value ) { return $value; }
function get_transient() { return false; }
function set_transient() {}
function delete_transient() {}
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_title( $t ) { return trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( remove_accents( (string) $t ) ) ), '-' ); }
function sanitize_text_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_textarea_field( $t ) { return trim( strip_tags( (string) $t ) ); }
function sanitize_email( $e ) { return filter_var( (string) $e, FILTER_VALIDATE_EMAIL ) ? (string) $e : ''; }
function wp_unslash( $v ) { return $v; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function is_serialized() { return false; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function remove_accents( $s ) {
	$map = array( 'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z', 'Ą' => 'A', 'Ć' => 'C', 'Ę' => 'E', 'Ł' => 'L', 'Ń' => 'N', 'Ó' => 'O', 'Ś' => 'S', 'Ź' => 'Z', 'Ż' => 'Z' );
	return strtr( (string) $s, $map );
}
/* Stubs dla E2 (powiadomienie e-mail / link do panelu) */
function get_post_type( $id = 0 ) { return (int) $id === 99 ? 'dp_lead' : 'post'; }
function get_post( $id = 0 ) { return null; }
function is_email( $e ) { return (bool) filter_var( (string) $e, FILTER_VALIDATE_EMAIL ); }
function get_option( $k ) { return 'admin_email' === $k ? 'admin@dentpilot.test' : ''; }
function home_url( $p = '' ) { return 'https://dentpilot.pl' . $p; }
function admin_url( $p = '' ) { return 'https://dentpilot.pl/wp-admin/' . ltrim( (string) $p, '/' ); }
function add_query_arg( $args, $url = '' ) {
	$sep   = strpos( (string) $url, '?' ) === false ? '?' : '&';
	$parts = array();
	foreach ( (array) $args as $k => $v ) {
		$parts[] = $k . '=' . $v;
	}
	return $url . $sep . implode( '&', $parts );
}
function current_time( $t = 'mysql' ) { return '2026-12-28 20:00:00'; }
function wp_mail( $to, $subject, $message, $headers = '' ) {
	$GLOBALS['dp_mail'] = array( 'to' => $to, 'subject' => $subject, 'message' => $message );
	return true;
}
function get_post_meta( $id, $key = '', $single = false ) {
	return isset( $GLOBALS['dp_meta'][ $key ] ) ? $GLOBALS['dp_meta'][ $key ] : '';
}
function update_post_meta( $id, $key, $value ) {
	$GLOBALS['dp_meta'][ $key ] = $value;
	return true;
}

require __DIR__ . '/../snippets/dp-engine-01.php';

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

/* 0. Sanity: wersja */
ok( '0.13.1' === DP_ENGINE01_VERSION, 'wersja 0.13.1' );

/* 1. Red flagi */
$rf = dp_engine01_evaluate(
	array(
		'symptom' => 'inny', 'duration' => 'dzis', 'pain' => 4, 'night_pain' => false,
		'swelling' => 'twarzy_szyi', 'fever' => 'goraczka', 'trauma' => 'brak',
		'bleeding' => 'brak', 'trismus' => false, 'breathing' => false,
		'rapid_swelling' => false, 'age_group' => 'dorosly', 'nfz' => false,
		'city' => 'warszawa', 'description' => '',
	)
);
ok( true === $rf['red_flag'], 'RF-01 red_flag' );
ok( isset( $rf['red_flags']['RF-01'] ), 'RF-01 w red_flags' );
ok( 'emergency' === $rf['urgency'], 'RF-01 urgency emergency' );
ok( null === $rf['price'] && array() === $rf['service_keys'], 'RF-01 brak wyceny/uslug' );

$tri = dp_engine01_red_flags(
	array(
		'swelling' => 'brak', 'fever' => 'brak', 'trauma' => 'brak', 'bleeding' => 'brak',
		'pain' => 5, 'trismus' => true, 'breathing' => false, 'rapid_swelling' => false,
	)
);
ok( isset( $tri['RF-02'] ), 'RF-02 szczekoscisk' );

$tr = dp_engine01_red_flags(
	array(
		'swelling' => 'brak', 'fever' => 'brak', 'trauma' => 'zab_wybity', 'bleeding' => 'brak',
		'pain' => 1, 'trismus' => false, 'breathing' => false, 'rapid_swelling' => false,
	)
);
ok( isset( $tr['RF-04'] ), 'RF-04 uraz/zab wybity' );

$bl = dp_engine01_red_flags(
	array(
		'swelling' => 'brak', 'fever' => 'brak', 'trauma' => 'brak', 'bleeding' => 'nie_do_zatamowania',
		'pain' => 1, 'trismus' => false, 'breathing' => false, 'rapid_swelling' => false,
	)
);
ok( isset( $bl['RF-05'] ), 'RF-05 krwawienie' );

$p8 = dp_engine01_red_flags(
	array(
		'swelling' => 'miejscowy', 'fever' => 'brak', 'trauma' => 'brak', 'bleeding' => 'brak',
		'pain' => 8, 'trismus' => false, 'breathing' => false, 'rapid_swelling' => false,
	)
);
ok( isset( $p8['RF-06'] ), 'RF-06 bol >=8 z obrzekiem' );

/* 2. Mapowanie objaw → usługa (bez red flag) */
$base = array(
	'symptom' => 'bol_zeba', 'duration' => '1-3dni', 'pain' => 3, 'night_pain' => false,
	'swelling' => 'brak', 'fever' => 'brak', 'trauma' => 'brak', 'bleeding' => 'brak',
	'trismus' => false, 'breathing' => false, 'rapid_swelling' => false,
	'age_group' => 'dorosly', 'nfz' => false, 'city' => 'warszawa', 'description' => '',
);
$r1 = dp_engine01_evaluate( $base );
ok( false === $r1['red_flag'], 'evaluate bez red flag' );
ok( 'zachowawcza' === $r1['primary_service'], 'bol_zeba → zachowawcza' );
ok( array( 'zachowawcza', 'endodoncja' ) === $r1['service_keys'], 'bol_zeba fallback keys' );
ok( 'planowa' === $r1['urgency'], 'urgency planowa (bol 3)' );
ok( array( 'min' => 300, 'max' => 600, 'tier' => 'warszawa' ) === $r1['price'], 'cena zachowawcza warszawa 300-600' );
ok( false !== strpos( $r1['summary'], 'nie diagnoza' ), 'summary z disclaimerem' );
ok( '30–60 min' === $r1['procedure']['time'], 'procedura zachowawcza czas' );

$night = $base;
$night['night_pain'] = true;
$r2 = dp_engine01_evaluate( $night );
ok( 'endodoncja' === $r2['primary_service'], 'bol nocny → endodoncja' );
ok( array( 'endodoncja', 'zachowawcza' ) === $r2['service_keys'], 'night keys' );
ok( 1200 === $r2['price']['min'] && 2800 === $r2['price']['max'], 'endodoncja warszawa 1200-2800' );

$kid = $base;
$kid['age_group'] = 'dziecko';
$r3 = dp_engine01_evaluate( $kid );
ok( 'stomatologia_dzieciecka' === $r3['primary_service'], 'dziecko → stomatologia_dzieciecka' );
ok( in_array( 'zachowawcza', $r3['service_keys'], true ), 'dziecko: zachowawcza w fallbackach' );

$imp = $base;
$imp['symptom'] = 'brak_zeba';
$r4 = dp_engine01_evaluate( $imp );
ok( 'implantologia' === $r4['primary_service'], 'brak zeba → implantologia' );
ok( false !== strpos( implode( ' ', $r4['notes'] ), 'CBCT' ), 'nota CBCT dla implantologii' );

$pil = $base;
$pil['pain'] = 8;
$r5 = dp_engine01_evaluate( $pil );
ok( 'pilna' === $r5['urgency'], 'bol 8 bez red flag → pilna' );

/* 3. Tiery cen i miasta */
ok( 'major_metro' === dp_engine01_city_tier( 'krakow' ), 'tier krakow' );
ok( 'standard' === dp_engine01_city_tier( 'piaseczno' ), 'tier piaseczno' );
$std = dp_engine01_price( 'endodoncja', 'standard' );
ok( array( 'min' => 700, 'max' => 1800 ) === $std, 'cena endodoncja standard' );
ok( null === dp_engine01_price( 'nie_ma', 'warszawa' ), 'nieznana usluga → null' );

/* 4. Pomocnicze */
ok( 134217728 === dp_engine01_ini_bytes( '128M' ), 'ini_bytes 128M' );
ok( 1073741824 === dp_engine01_ini_bytes( '1G' ), 'ini_bytes 1G' );
ok( 524288 === dp_engine01_ini_bytes( '512K' ), 'ini_bytes 512K' );
ok( 0 === dp_engine01_ini_bytes( '' ), 'ini_bytes pusty' );
ok( 'lodz' === dp_engine01_norm( 'Łódź' ), 'norm Lodz' );
ok( array( 'zachowawcza', 'endodoncja' ) === dp_engine01_canonical_services( 'zachowawczy, endodoncja_mikroskopowa, bzdura' ), 'canonical_services aliasy' );
ok( 0.0 === round( dp_engine01_haversine( 52.2297, 21.0122, 52.2297, 21.0122 ), 3 ), 'haversine 0 km' );
$d = dp_engine01_haversine( 52.2297, 21.0122, 50.0647, 19.9450 );
ok( $d > 250 && $d < 260, 'haversine Warszawa-Krakow ~252 km (jest ' . round( $d, 1 ) . ')' );
ok( 'ul. Testowa 1' === dp_engine01_extract( 'Adres: ul. Testowa 1<br>NFZ: 1', array( 'Adres' ) ), 'extract Adres' );
ok( '1' === dp_engine01_extract( 'Adres: ul. Testowa 1<br>NFZ: 1', array( 'NFZ' ) ), 'extract NFZ' );

/* 5. Odczyt wywiadu z $_POST (enumeracje + clamp bolu) */
$_POST = array( 'symptom' => 'bol_zeba', 'duration' => '4-7dni', 'pain' => '99', 'swelling' => 'twarzy_szyi', 'fever' => 'goraczka', 'trauma' => 'bzdura', 'age_group' => 'dziecko', 'nfz' => '1', 'city' => 'Warszawa', 'description' => str_repeat( 'x', 600 ) );
$in = dp_engine01_read_interview();
ok( 'bol_zeba' === $in['symptom'], 'read_interview symptom' );
ok( 10 === $in['pain'], 'read_interview clamp pain=10' );
ok( 'brak' === $in['trauma'], 'read_interview zly enum → brak' );
ok( true === $in['nfz'], 'read_interview nfz bool' );
ok( 'warszawa' === $in['city'], 'read_interview city slug' );
ok( 500 === mb_strlen( $in['description'], 'UTF-8' ), 'read_interview przyciecie opisu do 500' );

/* 6. E2: link do panelu + powiadomienie e-mail (krótkie, bez danych medycznych) */
ok( 'https://dentpilot.pl/panel-gabinetu/?lead=99&t=TOKEN123' === dp_engine01_panel_url( 99, 'TOKEN123' ), 'panel_url' );
$GLOBALS['dp_meta'] = array(
	'dp_dossier_token'   => 'TOKEN123',
	'dp_clinic_id'       => 123,
	'dp_city'            => 'Warszawa',
	'dp_contact_phone'   => '600 100 200',
	'dp_contact_name'    => 'Jan Testowy',
	'dp_retention_until' => '2027-01-27 20:00:00',
	'owner_email'        => 'gabinet@example.test',
);
$GLOBALS['dp_mail'] = null;
ok( true === dp_engine01_notify_clinic( 99 ), 'notify_clinic wyslane' );
ok( 'gabinet@example.test' === $GLOBALS['dp_mail']['to'], 'notify → owner_email gabinetu' );
ok( false !== strpos( $GLOBALS['dp_mail']['subject'], 'Warszawa' ), 'notify subject z miastem' );
ok( false !== strpos( $GLOBALS['dp_mail']['message'], 'https://dentpilot.pl/panel-gabinetu/?lead=99&t=TOKEN123' ), 'notify link do panelu' );
ok( false !== strpos( $GLOBALS['dp_mail']['message'], '600 100 200' ), 'notify telefon pacjenta' );
ok( false === strpos( $GLOBALS['dp_mail']['message'], 'zachowawcza' ), 'notify bez uslugi medycznej' );
ok( false === strpos( $GLOBALS['dp_mail']['message'], 'RF-' ), 'notify bez red flag' );
ok( false === strpos( $GLOBALS['dp_mail']['message'], 'bol_zeba' ), 'notify bez objawu' );
ok( '1' === $GLOBALS['dp_meta']['dp_notify_sent'], 'notify zapis dp_notify_sent' );
/* Drugi call bez force nie wysyła ponownie (dp_notify_sent=1) */
$GLOBALS['dp_mail'] = null;
ok( true === dp_engine01_notify_clinic( 99 ), 'notify idempotentne' );
ok( null === $GLOBALS['dp_mail'], 'notify nie wysyla drugi raz' );
/* Brak owner_email → fallback do admin_email */
unset( $GLOBALS['dp_meta']['owner_email'] );
$GLOBALS['dp_meta']['dp_notify_sent'] = '0';
ok( true === dp_engine01_notify_clinic( 99 ), 'notify fallback' );
ok( 'admin@dentpilot.test' === $GLOBALS['dp_mail']['to'], 'notify fallback → admin' );
ok( false !== strpos( $GLOBALS['dp_mail']['subject'], 'brak e-maila gabinetu' ), 'notify fallback subject' );

/* 7. v0.4: scenariusze nagrania, timeout eskalacji, dedupe gabinetów */
ok( 'bol_zeba' === dp_engine01_scenario_id( array( 'symptom' => 'bol_zeba', 'night_pain' => false ) ), 'scenario bol_zeba' );
ok( 'kanalowe_ropien' === dp_engine01_scenario_id( array( 'symptom' => 'bol_zeba', 'night_pain' => true ) ), 'scenario bol_zeba+noc → kanalowe' );
ok( 'ogolny' === dp_engine01_scenario_id( array( 'symptom' => 'kamien' ) ), 'scenario kamien → ogolny' );
ok( 'ogolny' === dp_engine01_scenario_id( array( 'symptom' => 'nieznany' ) ), 'scenario nieznany → ogolny' );
ok( 'estetyka' === dp_engine01_scenario_id( array( 'symptom' => 'estetyka' ) ), 'scenario estetyka' );
ok( 'dziasla' === dp_engine01_scenario_id( array( 'symptom' => 'dziasla' ) ), 'scenario dziasla' );
ok( 5 === dp_engine01_escalation_minutes( 'pilna', 12 ), 'timeout pilna = 5 min' );
ok( 15 === dp_engine01_escalation_minutes( 'planowa', 12 ), 'timeout planowa dzien = 15 min' );
ok( 15 === dp_engine01_escalation_minutes( 'planowa', 8 ), 'timeout planowa 8:00 = 15 min' );
ok( 60 === dp_engine01_escalation_minutes( 'planowa', 3 ), 'timeout planowa noc = 60 min' );
ok( 60 === dp_engine01_escalation_minutes( 'planowa', 22 ), 'timeout planowa 22:00 = 60 min' );
ok( 'klinika x|testowa 1' === dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'ul. Testowa 1' ) ), 'dedupe key normalizacja (bez prefiksu ul.)' );
ok( dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'ul. Testowa 1' ) ) === dp_engine01_dedupe_key( array( 'title' => 'klinika x', 'address' => 'ul. testowa 1' ) ), 'dedupe key identyczny' );
/* v0.5: dedupe odporny na prefiksy, lok., część po przecinku */
ok( dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'ul. Testowa 1' ) ) === dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'Al. Testowa 1, 00-001 Warszawa' ) ), 'dedupe: ul. == Al. bez miasta' );
ok( dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'ul. Testowa 1 lok. 5' ) ) === dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'Testowa 1 m. 12' ) ), 'dedupe: lok./m. pomijane' );
ok( dp_engine01_dedupe_key( array( 'title' => 'Klinika X', 'address' => 'Os. Słoneczne 3/4' ) ) === 'klinika x|sloneczne 3/4', 'dedupe: prefiks os. i numer z lokalem' );
ok( 'klinika x|1' === dp_engine01_title_number_key( array( 'title' => 'Klinika X', 'address' => 'ul. Testowa 1, 00-001 Warszawa' ) ), 'title_number_key tytul+numer' );
ok( '' === dp_engine01_title_number_key( array( 'title' => '', 'address' => 'ul. Testowa 1' ) ), 'title_number_key bez tytulu → pusty' );
ok( '' === dp_engine01_title_number_key( array( 'title' => 'Klinika X', 'address' => 'brak numeru' ) ), 'title_number_key bez numeru → pusty' );

/* 8. v0.6: sortowanie gabinetów — czysta funkcja dp_engine01_apply_sort (m.in. NFZ) */
$mk_cab = function ( $id, $nfz, $slot, $dist, $score, $matched ) {
	return array(
		'score'   => $score,
		'matched' => $matched,
		'info'    => array( 'id' => $id, 'title' => 'Gabinet ' . $id, 'nfz' => $nfz, 'slot_days' => $slot, 'distance' => $dist, 'address' => 'Testowa ' . $id ),
	);
};
$cab_rows = array(
	$mk_cab( 1, false, null, null, 9, true ),
	$mk_cab( 2, true, 4, 12.5, 8, true ),
	$mk_cab( 3, true, 1, 3.2, 7, false ),
	$mk_cab( 4, true, null, null, 6, false ),
	$mk_cab( 5, true, 2, 8.0, 5, false ),
);
$ids_of = function ( $res ) {
	return array_map( function ( $x ) { return $x['info']['id']; }, $res['rows'] );
};
$res = dp_engine01_apply_sort( $cab_rows, 'nfz', null, null, 3 );
ok( array( 2, 3, 4 ) === $ids_of( $res ), 'apply_sort nfz: tylko gabinety NFZ, limit 3, kolejność wg score' );
ok( '' === $res['notice'], 'apply_sort nfz: brak komunikatu gdy wynik >= limit' );
ok( 'nfz' === $res['sort'], 'apply_sort: zwraca sort' );
$res = dp_engine01_apply_sort( $cab_rows, 'nfz', null, null, 5 );
ok( 4 === count( $res['rows'] ) && false !== strpos( $res['notice'], '4 gabinet' ), 'apply_sort nfz: komunikat o mniejszej liczbie NFZ' );
$res = dp_engine01_apply_sort( array( $mk_cab( 1, false, 1, null, 5, true ), $mk_cab( 2, false, null, null, 4, true ) ), 'nfz', null, null, 3 );
ok( 0 === count( $res['rows'] ) && false !== strpos( $res['notice'], 'Brak gabinetów z umową NFZ' ), 'apply_sort nfz: brak NFZ → pusty wynik + komunikat' );
$res = dp_engine01_apply_sort( $cab_rows, 'slot', null, null, 3 );
ok( 'best' === $res['sort'] && 3 === count( $res['rows'] ), 'apply_sort: slot usunięty → best' );
$res = dp_engine01_apply_sort( $cab_rows, 'distance', null, null, 3 );
ok( 0 === count( $res['rows'] ) && false !== strpos( $res['notice'], 'lokalizacji' ), 'apply_sort distance: bez lokalizacji → komunikat' );
$res = dp_engine01_apply_sort( $cab_rows, 'distance', 52.2, 21.0, 3 );
ok( array( 3, 5, 2 ) === $ids_of( $res ), 'apply_sort distance: rosnąco po odległości' );
$res = dp_engine01_apply_sort( $cab_rows, 'best', null, null, 2 );
ok( array( 1, 2 ) === $ids_of( $res ), 'apply_sort best: pierwsze wg score' );
$res = dp_engine01_apply_sort( $cab_rows, 'bzdura', null, null, 2 );
ok( 'best' === $res['sort'] && array( 1, 2 ) === $ids_of( $res ), 'apply_sort: nieznany sort → best' );

/* 9. v0.7: dedupe v3 (Adent), ceny gabinetów, sortowanie po cenie i paginacja */
ok( 'klinika x' === dp_engine01_base_title( array( 'title' => 'Klinika X – Marszałkowska' ) ), 'base_title ucina dopisek po myślniku' );
ok( 'testowa 1' === dp_engine01_address_key( array( 'address' => 'ul. Testowa 1 lok. 5, 00-001 Warszawa' ) ), 'address_key bez prefiksu/lok./miasta' );
$adent_rows = array(
	array( 'score' => 9, 'matched' => true, 'info' => array( 'id' => 1, 'title' => 'Adent', 'address' => 'ul. Kwiatowa 5, Warszawa' ) ),
	array( 'score' => 8, 'matched' => true, 'info' => array( 'id' => 2, 'title' => 'Adent – Kwiatowa', 'address' => 'Kwiatowa 5' ) ),
	array( 'score' => 7, 'matched' => true, 'info' => array( 'id' => 3, 'title' => 'Adent', 'address' => 'ul. Słoneczna 9, Warszawa' ) ),
);
$ded = dp_engine01_dedupe_rows( $adent_rows );
ok( 2 === count( $ded ), 'dedupe_rows: Adent (ten sam adres) => 1 wpis, inna lokalizacja osobno' );
ok( array( 1, 3 ) === array_map( function ( $x ) { return $x['info']['id']; }, $ded ), 'dedupe_rows: zostaje pierwszy (najlepszy score)' );

$content_p = 'Adres: ul. Testowa 1<br>Cena konsultacja od: 200<br>Cena higienizacja od: 300<br>Cena endodoncja od: 1200<br>NFZ: 1';
$prices_p  = dp_engine01_prices_from_content( $content_p );
ok( 300 === $prices_p['higienizacja'] && 1200 === $prices_p['endodoncja'], 'prices_from_content: klucze kanoniczne' );
ok( ! isset( $prices_p['chirurgia'] ), 'prices_from_content: brak pozycji => brak klucza' );

$price_rows = array(
	array( 'score' => 5, 'matched' => true, 'info' => array( 'id' => 11, 'title' => 'B', 'price_from' => 500 ) ),
	array( 'score' => 9, 'matched' => true, 'info' => array( 'id' => 12, 'title' => 'A', 'price_from' => 300 ) ),
	array( 'score' => 7, 'matched' => true, 'info' => array( 'id' => 13, 'title' => 'C', 'price_from' => 300 ) ),
	array( 'score' => 6, 'matched' => true, 'info' => array( 'id' => 14, 'title' => 'D', 'price_from' => null ) ),
);
$res = dp_engine01_apply_sort( $price_rows, 'price', null, null, 2 );
ok( array( 12, 13 ) === $ids_of( $res ), 'apply_sort price: rosnąco po cenie (remis wg score)' );
ok( 3 === $res['total'], 'apply_sort price: total = liczba gabinetów z ceną' );
$res = dp_engine01_apply_sort( $price_rows, 'price', null, null, 2, 2 );
ok( array( 11 ) === $ids_of( $res ), 'apply_sort price: offset=2 => kolejna strona' );
$uni_rows = array(
	array( 'score' => 5, 'matched' => true, 'info' => array( 'id' => 21, 'title' => 'A', 'price_from' => 300 ) ),
	array( 'score' => 4, 'matched' => true, 'info' => array( 'id' => 22, 'title' => 'B', 'price_from' => 300 ) ),
);
$res = dp_engine01_apply_sort( $uni_rows, 'price', null, null, 5 );
ok( false !== strpos( $res['notice'], 'jednakowe' ), 'apply_sort price: komunikat przy jednakowych cenach' );
$res = dp_engine01_apply_sort( array( $mk_cab( 1, false, null, null, 5, true ) ), 'price', null, null, 5 );
ok( 0 === count( $res['rows'] ) && false !== strpos( $res['notice'], 'nie mają podanych cen' ), 'apply_sort price: brak cen => komunikat' );

/* 10. v0.8.1: dedupe adresów z ukośnikiem (AGADENT 16A/A vs 16A./A) */
ok( dp_engine01_address_key( array( 'address' => 'ul. Zawiszy 16A./A' ) ) === dp_engine01_address_key( array( 'address' => 'ul. Zawiszy 16A/A' ) ), 'address_key: 16A./A == 16A/A' );
ok( 'zawiszy 16a/a' === dp_engine01_address_key( array( 'address' => 'ul. Zawiszy 16A./A, Warszawa' ) ), 'address_key: zapis z ukośnikiem' );
$agadent_rows = array(
	array( 'score' => 9, 'matched' => true, 'info' => array( 'id' => 31, 'title' => 'AGADENT', 'address' => 'ul. Zawiszy 16A/A' ) ),
	array( 'score' => 8, 'matched' => true, 'info' => array( 'id' => 32, 'title' => 'AGADENT', 'address' => 'ul. Zawiszy 16A./A' ) ),
);
$ded2 = dp_engine01_dedupe_rows( $agadent_rows );
ok( 1 === count( $ded2 ) && 31 === $ded2[0]['info']['id'], 'dedupe_rows: AGADENT 16A/A i 16A./A => 1 wpis' );

/* 11. E4.5 (v0.9): rabaty DentPilot — cennik_widelki.discount, cena po rabacie, filtr „co najmniej” */
$disc_map = dp_engine01_discounts_from_widelki( array(
	array( 'service' => 'higienizacja', 'min' => 300, 'max' => 550, 'discount' => 10 ),
	array( 'service' => 'implantologia', 'min' => 4500, 'max' => 8000, 'discount' => 3 ),
	array( 'service' => 'chirurgia', 'min' => 550, 'max' => 1200, 'discount' => 5 ),
	array( 'service' => 'protetyka', 'min' => 1800, 'max' => 3500, 'discount' => 7 ),
) );
ok( 10 === $disc_map['higienizacja'] && 3 === $disc_map['implantologia'] && 5 === $disc_map['chirurgia'], 'discounts_from_widelki: 3/5/10' );
ok( ! isset( $disc_map['protetyka'] ), 'discounts_from_widelki: niedozwolony rabat (7%) pomijany' );
ok( 270 === dp_engine01_price_after_discount( 300, 10 ), 'price_after_discount 300-10% = 270' );
ok( 4365 === dp_engine01_price_after_discount( 4500, 3 ), 'price_after_discount 4500-3% = 4365' );
ok( 300 === dp_engine01_price_after_discount( 300, 0 ), 'price_after_discount bez rabatu = cena' );
ok( null === dp_engine01_price_after_discount( 0, 10 ), 'price_after_discount brak ceny = null' );
$disc_rows = array(
	array( 'score' => 9, 'matched' => true, 'info' => array( 'id' => 41, 'title' => 'Zero', 'discount_pct' => 0 ) ),
	array( 'score' => 8, 'matched' => true, 'info' => array( 'id' => 42, 'title' => 'Trzy', 'discount_pct' => 3 ) ),
	array( 'score' => 7, 'matched' => true, 'info' => array( 'id' => 43, 'title' => 'Dziesiec', 'discount_pct' => 10 ) ),
	array( 'score' => 6, 'matched' => true, 'info' => array( 'id' => 44, 'title' => 'Piec', 'discount_pct' => 5 ) ),
);
$res = dp_engine01_apply_discount_filter( $disc_rows, 5 );
ok( array( 43, 44 ) === $ids_of( $res ) && true === $res['applied'], 'discount_filter 5%: gabinety 10% i 5%, wyższy rabat najpierw' );
$res = dp_engine01_apply_discount_filter( $disc_rows, 10 );
ok( array( 43 ) === $ids_of( $res ), 'discount_filter 10%: tylko gabinet 10%' );
$res = dp_engine01_apply_discount_filter( $disc_rows, 0 );
ok( 4 === count( $res['rows'] ) && false === $res['applied'], 'discount_filter 0: bez filtra' );
$res = dp_engine01_apply_discount_filter( array( $disc_rows[0], $disc_rows[1] ), 5 );
ok( 2 === count( $res['rows'] ) && false === $res['applied'] && false !== strpos( $res['notice'], 'Brak gabinetów z rabatem co najmniej 5%' ), 'discount_filter: brak trafień => wszystkie + komunikat' );

/* 12. v0.13 (Etap A): sanityzacja obserwacji skanu twarzy (dp_engine01_face_obs) */
$fo = dp_engine01_face_obs( array(
	array( 'task' => 'neutral', 'asym' => 0.0734, 'side' => 'r', 'level' => 'widoczna', 'n' => 8 ),
	array( 'task' => 'smile', 'asym' => 0.2, 'side' => 'L', 'level' => 'znaczna', 'n' => 6 ),
	array( 'task' => 'xss', 'asym' => 0.1, 'side' => 'R', 'level' => 'brak', 'n' => 1 ),
	array( 'task' => 'neutral', 'asym' => 5, 'side' => 'X', 'level' => 'hack', 'n' => 500 ),
) );
ok( 3 === count( $fo ), 'face_obs: nieznane zadanie odrzucone (3 z 4)' );
ok( 'neutral' === $fo[0]['task'] && 0.073 === $fo[0]['asym'] && 'R' === $fo[0]['side'] && 'widoczna' === $fo[0]['level'] && 8 === $fo[0]['n'], 'face_obs: poprawna obserwacja (asym 0.073, strona R)' );
ok( 'smile' === $fo[1]['task'] && 0.2 === $fo[1]['asym'] && 'L' === $fo[1]['side'] && 'znaczna' === $fo[1]['level'], 'face_obs: uśmiech' );
ok( null === $fo[2]['asym'] && '' === $fo[2]['side'] && 'brak' === $fo[2]['level'] && 99 === $fo[2]['n'], 'face_obs: wartości poza zakresem klamrowane' );
ok( array() === dp_engine01_face_obs( 'nie-tablica' ), 'face_obs: nie-tablica => pusta lista' );

echo 'Testy DP-ENGINE-01 (reguly PHP): pass=' . $pass . ' fail=' . $fail . "\n";
exit( $fail > 0 ? 1 : 0 );

