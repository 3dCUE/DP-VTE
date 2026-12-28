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
ok( '0.2.1' === DP_ENGINE01_VERSION, 'wersja 0.2.1' );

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

echo 'Testy DP-ENGINE-01 (reguly PHP): pass=' . $pass . ' fail=' . $fail . "\n";
exit( $fail > 0 ? 1 : 0 );

