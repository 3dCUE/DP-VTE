<?php
/**
 * DP-IMPORT-01 (v2): Synchronizacja współrzędnych Geo z post_content po imporcie WP All Import.
 * Zastępuje legacy wersję (stary plik CSV). Współpracuje z DP-LIST-01 (data-lat/data-lon).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'pmxi_saved_post', 'dp_import01_sync_geo_meta', 10, 3 );

function dp_import01_sync_geo_meta( $post_id, $xml_node = null, $is_update = false ) {
	if ( get_post_type( $post_id ) !== 'placowka' ) {
		return;
	}
	$content = get_post_field( 'post_content', $post_id );
	if ( ! is_string( $content ) || $content === '' ) {
		return;
	}
	$text = str_replace( array( '<br>', '<br/>', '<br />', '</p>', '</div>' ), "\n", $content );
	$text = wp_strip_all_tags( $text );
	if ( preg_match( '/^\s*(?:Geo|Współrzędne|Wspolrzedne)\s*:\s*(-?\d+(?:[.,]\d+)?)\s*[,;]\s*(-?\d+(?:[.,]\d+)?)\s*$/imu', $text, $m ) ) {
		$lat = floatval( str_replace( ',', '.', $m[1] ) );
		$lon = floatval( str_replace( ',', '.', $m[2] ) );
		if ( $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180 && ( 0 != $lat || 0 != $lon ) ) {
			update_post_meta( $post_id, 'szerokosc_geo', $lat );
			update_post_meta( $post_id, 'dlugosc_geo', $lon );
		}
	}
}
