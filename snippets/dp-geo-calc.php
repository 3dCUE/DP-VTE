<?php
/**
 * DP-GEO-CALC: Wzór Haversine'a i endpoint AJAX dla suwaków odległości i ceny
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Wzór Haversine'a do obliczania odległości w km
function dp_calculate_distance( $lat1, $lon1, $lat2, $lon2 ) {
    $earth_radius = 6371; // Promień Ziemi w km
    $dLat = deg2rad( $lat2 - $lat1 );
    $dLon = deg2rad( $lon2 - $lon1 );
    $a = sin( $dLat / 2 ) * sin( $dLat / 2 ) +
         cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) *
         sin( $dLon / 2 ) * sin( $dLon / 2 );
    $c = 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );
    return $earth_radius * $c; // Wynik w kilometrach
}

// Rejestracja akcji AJAX dla zalogowanych i niezalogowanych użytkowników
add_action( 'wp_ajax_dp_filter_clinics', 'dp_filter_clinics_ajax' );
add_action( 'wp_ajax_nopriv_dp_filter_clinics', 'dp_filter_clinics_ajax' );

function dp_filter_clinics_ajax() {
    $user_lat   = isset( $_POST['lat'] ) ? floatval( $_POST['lat'] ) : 0;
    $user_lon   = isset( $_POST['lon'] ) ? floatval( $_POST['lon'] ) : 0;
    $max_dist   = isset( $_POST['max_dist'] ) ? floatval( $_POST['max_dist'] ) : 50;
    $max_price  = isset( $_POST['max_price'] ) ? floatval( $_POST['max_price'] ) : 1000;
    $city_term  = isset( $_POST['city'] ) ? sanitize_text_field( $_POST['city'] ) : '';

    $args = array(
        'post_type'      => 'placowka',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    );

    if ( ! empty( $city_term ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'miasto',
                'field'    => 'slug',
                'terms'    => $city_term,
            ),
        );
    }

    $query = new WP_Query( $args );
    $results = array();

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            $post_id = get_the_ID();
            
            $lat = floatval( get_post_meta( $post_id, 'szerokosc_geo', true ) );
            $lon = floatval( get_post_meta( $post_id, 'dlugosc_geo', true ) );
            
            $distance = 0;
            if ( $user_lat !== 0 && $user_lon !== 0 && $lat !== 0 && $lon !== 0 ) {
                $distance = dp_calculate_distance( $user_lat, $user_lon, $lat, $lon );
                if ( $distance > $max_dist ) {
                    continue;
                }
            }

            $price = floatval( get_post_meta( $post_id, 'cena_konsultacja_od', true ) );
            if ( $price > 0 && $price > $max_price ) {
                continue;
            }

            $display_price = ( $price > 0 ) ? $price : 'Szacunkowa';

            $results[] = array(
                'id'       => $post_id,
                'title'    => get_the_title(),
                'permalink'=> get_permalink(),
                'address'  => get_post_meta( $post_id, 'adres', true ),
                'distance' => round( $distance, 1 ),
                'price'    => $display_price
            );
        }
        wp_reset_postdata();
    }

    wp_send_json_success( $results );
}
