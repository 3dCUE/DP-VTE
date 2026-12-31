<?php
/**
 * DP-BOOK-01: „Umów wizytę” — zgłoszenie z wizytówki gabinetu (AJAX `dp_booking_submit`).
 * Zapisuje zgłoszenie jako wpis `dp_lead` (meta `dp_booking=1`, `dp_clinic_id`) i powiadamia gabinet e-mailem
 * (hook `dp_booking_notify` przygotowany pod przyszłą bramkę SMS).
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'DP_BOOK01_VERSION' ) ) {
	define( 'DP_BOOK01_VERSION', '1.0' );
}

add_action( 'wp_ajax_dp_booking_submit', 'dp_book01_submit' );
add_action( 'wp_ajax_nopriv_dp_booking_submit', 'dp_book01_submit' );
function dp_book01_submit() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'dp_booking' ) ) {
		wp_send_json_error( array( 'msg' => 'Sesja wygasła — odśwież stronę i spróbuj ponownie.' ) );
	}
	if ( ! empty( $_POST['dp_form_hp'] ) ) {
		wp_send_json_error( array( 'msg' => 'Żądanie odrzucone.' ) );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	$key = 'dp_book_rl_' . md5( $ip );
	$cnt = (int) get_transient( $key );
	if ( $cnt >= 8 ) {
		wp_send_json_error( array( 'msg' => 'Za dużo zgłoszeń — spróbuj ponownie za kilka minut.' ) );
	}
	set_transient( $key, $cnt + 1, 10 * MINUTE_IN_SECONDS );

	$slug   = isset( $_POST['dp_gabinet_slug'] ) ? sanitize_title( wp_unslash( $_POST['dp_gabinet_slug'] ) ) : '';
	$clinic = $slug !== '' ? get_page_by_path( $slug, OBJECT, 'placowka' ) : null;
	if ( ! $clinic || $clinic->post_status !== 'publish' ) {
		wp_send_json_error( array( 'msg' => 'Nie znaleziono gabinetu.' ) );
	}
	$name    = isset( $_POST['dp_b_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_b_name'] ) ) : '';
	$phone   = isset( $_POST['dp_b_phone'] ) ? preg_replace( '/[^0-9+]/', '', (string) wp_unslash( $_POST['dp_b_phone'] ) ) : '';
	$email   = isset( $_POST['dp_b_email'] ) ? sanitize_email( wp_unslash( $_POST['dp_b_email'] ) ) : '';
	$note    = isset( $_POST['dp_b_note'] ) ? sanitize_text_field( wp_unslash( $_POST['dp_b_note'] ) ) : '';
	$consent = ! empty( $_POST['dp_b_consent'] );
	if ( mb_strlen( $name ) < 2 || strlen( preg_replace( '/\D/', '', $phone ) ) < 9 || ! $consent ) {
		wp_send_json_error( array( 'msg' => 'Uzupełnij imię, telefon i zaznacz zgodę na kontakt.' ) );
	}

	$lead_id = wp_insert_post(
		array(
			'post_type'   => 'dp_lead',
			'post_status' => 'publish',
			'post_title'  => 'Rezerwacja: ' . get_the_title( $clinic ) . ' — ' . $name,
		),
		true
	);
	if ( is_wp_error( $lead_id ) || ! $lead_id ) {
		wp_send_json_error( array( 'msg' => 'Nie udało się zapisać zgłoszenia — spróbuj ponownie.' ) );
	}
	update_post_meta( $lead_id, 'dp_booking', '1' );
	update_post_meta( $lead_id, 'dp_clinic_id', (int) $clinic->ID );
	update_post_meta( $lead_id, 'dp_contact_name', $name );
	update_post_meta( $lead_id, 'dp_contact_phone', $phone );
	if ( $email !== '' ) {
		update_post_meta( $lead_id, 'dp_contact_email', $email );
	}
	if ( $note !== '' ) {
		update_post_meta( $lead_id, 'dp_booking_note', $note );
	}
	update_post_meta( $lead_id, 'dp_booking_at', current_time( 'mysql' ) );
	update_post_meta( $lead_id, 'dp_status', 'nowe' );
	update_post_meta( $lead_id, 'dp_service', 'Rezerwacja wizyty' );

	/* powiadomienie gabinetu (mail) + hook pod przyszłą bramkę SMS */
	$to = sanitize_email( get_post_meta( $clinic->ID, 'owner_email', true ) );
	if ( ! is_email( $to ) && preg_match( '/Email:\s*([^\s<]+)/i', (string) $clinic->post_content, $m ) ) {
		$to = sanitize_email( $m[1] );
	}
	if ( ! is_email( $to ) ) {
		$to = sanitize_email( get_option( 'admin_email' ) );
	}
	$subject = 'Nowe zgłoszenie „Umów wizytę” — ' . get_the_title( $clinic );
	$body    = "Nowe zgłoszenie z wizytówki DentPilot:\n\n"
		. 'Imię: ' . $name . "\n"
		. 'Telefon: ' . $phone . "\n"
		. ( $email !== '' ? 'E-mail: ' . $email . "\n" : '' )
		. ( $note !== '' ? 'Preferowany termin: ' . $note . "\n" : '' )
		. "\nZgoda na kontakt: tak (kontakt w sprawie wizyty).\n"
		. 'Zgłoszenie #' . $lead_id . ' — oddzwoń do pacjenta.';
	$sent = is_email( $to ) ? wp_mail( $to, $subject, $body ) : false;
	update_post_meta( $lead_id, 'dp_notify_sent', $sent ? '1' : '0' );
	update_post_meta( $lead_id, 'dp_notify_to', $to );
	do_action( 'dp_booking_notify', $lead_id, (int) $clinic->ID, array( 'name' => $name, 'phone' => $phone, 'email' => $email, 'note' => $note ) );

	wp_send_json_success( array( 'msg' => 'Dziękujemy! Gabinet otrzyma zgłoszenie i oddzwoni pod numer ' . $phone . '. Chcesz przyspieszyć? Zrób analizę AI i wyślij gabinetowi kompletne dossier.' ) );
}
