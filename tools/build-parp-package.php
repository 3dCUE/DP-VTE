<?php
/**
 * Składa pakiet dokumentów PARP (docs/parp/*.md) w jeden plik do druku:
 * docs/parp/_PAKIET-DO-DRUKU.md (spis treści + podziały stron).
 * Uruchomienie: php tools/build-parp-package.php
 */
$root = dirname( __DIR__ );
$dir  = $root . '/docs/parp';
$out  = $dir . '/_PAKIET-DO-DRUKU.md';

$files = array( 'README.md' );
for ( $i = 1; $i <= 11; $i++ ) {
	$prefix = sprintf( '%02d-', $i );
	foreach ( glob( $dir . '/' . $prefix . '*.md' ) as $f ) {
		$files[] = basename( $f );
	}
}

$toc   = array();
$parts = array();
foreach ( $files as $name ) {
	$path = $dir . '/' . $name;
	if ( ! is_file( $path ) ) {
		continue;
	}
	$md    = rtrim( (string) file_get_contents( $path ) );
	$title = $name;
	if ( preg_match( '/^#\s+(.+)$/m', $md, $m ) ) {
		$title = trim( $m[1] );
	}
	$anchor = preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_diacritics( $title ) ) );
	$toc[]  = '- [' . $title . '](#' . trim( $anchor, '-' ) . ') — `' . $name . '`';
	$parts[] = $md;
}

$header  = "# PAKIET DO DRUKU — DentPilot (MDR / PARP)\n\n";
$header .= '> Wersja: 0.1.1 · Data: ' . date( 'Y-m-d' ) . " · Status: SZKICE do weryfikacji prawnej i konsultanta MDR.\n";
$header .= "> Plik wygenerowany przez `tools/build-parp-package.php` — edytuj pliki źródłowe w `docs/parp/`, potem uruchom skrypt ponownie.\n\n";
$header .= "## Spis treści\n\n" . implode( "\n", $toc ) . "\n\n";
$header .= '<div style="page-break-after: always;"></div>' . "\n\n";

$sep   = "\n\n" . '<div style="page-break-after: always;"></div>' . "\n\n";
$body  = implode( $sep, $parts );
$body .= "\n\n---\n\n_Koniec pakietu · wygenerowano: " . date( 'Y-m-d H:i' ) . "_\n";

file_put_contents( $out, $header . $body );
echo 'Zapisano: ' . $out . ' (' . count( $parts ) . " dokumentów, " . strlen( $header . $body ) . " B)\n";

function remove_diacritics( $s ) {
	return strtr( (string) $s, array(
		'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
		'Ą' => 'A', 'Ć' => 'C', 'Ę' => 'E', 'Ł' => 'L', 'Ń' => 'N', 'Ó' => 'O', 'Ś' => 'S', 'Ź' => 'Z', 'Ż' => 'Z',
	) );
}
