<?php
/**
 * DP-SCHEMA-01: JSON-LD Dentist dla wizytówek + atrybucja OSM (ODbL) w stopce.
 * v2 (v0.10): JSON-LD preferuje meta (adres, telefon, godziny_otwarcia) — dane aktualne po przejęciu wizytówki.
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dp_schema_placowka_jsonld' ) ) {
	function dp_schema_placowka_jsonld() {
		if ( ! is_singular( 'placowka' ) ) {
			return;
		}
		$post_id = get_queried_object_id();
		$title   = get_the_title( $post_id );
		$url     = get_permalink( $post_id );
		$content = (string) get_post_field( 'post_content', $post_id );

		$adres = trim( (string) get_post_meta( $post_id, 'adres', true ) );
		if ( $adres === '' && preg_match( '/Adres:\s*(.+?)<br>/i', $content, $m ) ) {
			$adres = trim( wp_strip_all_tags( $m[1] ) );
		}
		$street = $adres;
		$postal = '';
		$city   = '';
		if ( preg_match( '/^(.+?),\s*(\d{2}-\d{3})\s+(.+)$/u', $adres, $am ) ) {
			$street = trim( $am[1] );
			$postal = trim( $am[2] );
			$city   = trim( $am[3] );
		}
		if ( $city === '' ) {
			$terms = wp_get_post_terms( $post_id, 'miasto', array( 'fields' => 'names' ) );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$city = $terms[0];
			}
		}

		$lat = floatval( get_post_meta( $post_id, 'szerokosc_geo', true ) );
		$lon = floatval( get_post_meta( $post_id, 'dlugosc_geo', true ) );
		if ( ( $lat == 0 || $lon == 0 ) && preg_match( '/Geo:\s*(-?\d+(?:[.,]\d+)?)\s*,\s*(-?\d+(?:[.,]\d+)?)/', $content, $gm ) ) {
			$lat = floatval( str_replace( ',', '.', $gm[1] ) );
			$lon = floatval( str_replace( ',', '.', $gm[2] ) );
		}

		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Dentist',
			'@id'      => $url . '#dentist',
			'name'     => $title,
			'url'      => $url,
			'address'  => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $street,
				'postalCode'      => $postal,
				'addressLocality' => $city,
				'addressCountry'  => 'PL',
			),
		);
		if ( $lat != 0 && $lon != 0 ) {
			$data['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $lat,
				'longitude' => $lon,
			);
		}
		$telefon_meta = trim( (string) get_post_meta( $post_id, 'telefon', true ) );
		if ( $telefon_meta !== '' ) {
			$data['telephone'] = $telefon_meta;
		} elseif ( preg_match( '/Telefon:\s*([^<]+)/i', $content, $m ) ) {
			$data['telephone'] = trim( $m[1] );
		}
		if ( preg_match( '/Email:\s*([^<]+)/i', $content, $m ) ) {
			$data['email'] = trim( $m[1] );
		}
		if ( preg_match( '/Strona:\s*([^<]+)/i', $content, $m ) ) {
			$data['sameAs'] = array( trim( $m[1] ) );
		}
		$hours_raw = trim( (string) get_post_meta( $post_id, 'godziny_otwarcia', true ) );
		if ( $hours_raw === '' && preg_match( '/Godziny:\s*([^<]+)/i', $content, $hm ) ) {
			$hours_raw = trim( $hm[1] );
		}
		if ( $hours_raw !== '' ) {
			$map   = array( 'pn-pt' => 'Mo-Fr', 'pn' => 'Mo', 'wt' => 'Tu', 'sr' => 'We', 'czw' => 'Th', 'pt' => 'Fr', 'sb' => 'Sa', 'sob' => 'Sa', 'nd' => 'Su', 'niedz' => 'Su' );
			$hours = array();
			foreach ( preg_split( '/[,;]+/', strtolower( $hours_raw ) ) as $seg ) {
				if ( preg_match( '/^\s*(pn-pt|pn|wt|sr|czw|pt|sb|sob|nd|niedz)\s*:\s*(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})\s*$/u', $seg, $sm ) ) {
					$hours[] = $map[ $sm[1] ] . ' ' . $sm[2] . '-' . $sm[3];
				}
			}
			if ( ! empty( $hours ) ) {
				$data['openingHours'] = $hours;
			}
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'dp_schema_placowka_jsonld', 30 );

if ( ! function_exists( 'dp_osm_footer_attribution' ) ) {
	function dp_osm_footer_attribution() {
		echo '<div style="text-align:center;font-size:12px;color:#64748b;padding:10px 12px;">Dane geolokalizacyjne i kontaktowe: © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" style="color:#64748b;text-decoration:underline;">OpenStreetMap contributors</a> (ODbL)</div>';
	}
}
add_action( 'wp_footer', 'dp_osm_footer_attribution', 20 );
