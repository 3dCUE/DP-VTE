<?php
/**
 * DP-GEO-PRICE-FILTER: Obsługa suwaka odległości i ceny dla stron miast
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Rejestracja pól meta dla geolokalizacji i cen
add_action( 'init', 'dp_register_geo_price_meta' );
function dp_register_geo_price_meta() {
    $meta_fields = array(
        'szerokosc_geo' => 'number',
        'dlugosc_geo'   => 'number',
        'cena_konsultacja_od' => 'number',
        'is_claimed'    => 'boolean' // flaga czy gabinet przejęty
    );

    foreach ( $meta_fields as $field => $type ) {
        register_post_meta( 'placowka', $field, array(
            'show_in_rest' => true,
            'single'       => true,
            'type'         => $type,
            'auth_callback' => function() {
                return current_user_can( 'edit_posts' );
            }
        ) );
    }
}
