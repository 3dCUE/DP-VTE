<?php
/**
 * DP-SEC-01: Zarządzaj gabinetem (OTP + nonce + zapis pełnych danych)
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'dp_register_manage_security_hooks' );

function dp_register_manage_security_hooks() {
	if ( ! isset( $_POST['dp_manage_action'] ) ) {
		return;
	}

	$action = sanitize_key( wp_unslash( $_POST['dp_manage_action'] ) );
	if ( ! in_array( $action, array( 'send_otp', 'verify_otp', 'save_changes' ), true ) ) {
		wp_die( 'Nieprawidłowa akcja.', 400 );
	}

	if ( empty( $_POST['dp_manage_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_manage_nonce'] ) ), 'dp_manage_nonce_action' ) ) {
		wp_die( 'Nieprawidłowy token bezpieczeństwa.', 403 );
	}

	$ip  = dp_get_client_ip();
	// v0.9.2: honeypot sprawdzany dopiero po weryfikacji OTP (patrz niżej) — autofill przeglądarki nie może blokować ludzi z poprawnym kodem
	$hp_filled = ! empty( $_POST['dp_form_hp'] ) || ! empty( $_POST['dp_company_website_hp'] );
	$rl_key   = 'dp_rl_' . md5( $ip );
	$attempts = (int) get_transient( $rl_key );
	if ( $attempts >= 12 ) {
		if ( ! headers_sent() ) {
			header( 'Retry-After: 600' );
		}
		wp_die( 'Zbyt wiele prób. Spróbuj ponownie za kilka minut.', 429 );
	}
	set_transient( $rl_key, $attempts + 1, 10 * MINUTE_IN_SECONDS );

	$slug = isset( $_POST['dp_gabinet_slug'] ) ? sanitize_title( wp_unslash( $_POST['dp_gabinet_slug'] ) ) : '';
	$post = $slug ? get_page_by_path( $slug, OBJECT, 'placowka' ) : null;

	if ( ! $post ) {
		wp_die( 'Nie znaleziono wskazanej placówki.', 404 );
	}

	$redirect_base = add_query_arg( 'gabinet', rawurlencode( $slug ), home_url( '/zarzadzaj-gabinetem/' ) );
	$notice_key    = 'dp_notice_' . md5( $ip . '_' . $post->ID );

	$owner_email = sanitize_email( get_post_meta( $post->ID, 'owner_email', true ) );
	$req_email   = isset( $_POST['dp_owner_email'] ) ? sanitize_email( wp_unslash( $_POST['dp_owner_email'] ) ) : '';
	$otp_input   = isset( $_POST['dp_otp_code'] ) ? preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['dp_otp_code'] ) ) : '';

	if ( $action === 'send_otp' ) {
		// v0.9.2: przy wypełnionym honeypot (np. autofill) nie blokujemy twardo — czytelny komunikat i powrót do formularza
		if ( $hp_filled ) {
			set_transient( $notice_key, array( 'type' => 'err', 'text' => 'Pole techniczne formularza zostało wypełnione automatycznie. Odśwież stronę i kliknij „Wyślij kod OTP” ponownie.' ), 120 );
			wp_safe_redirect( $redirect_base );
			exit;
		}
		$target_email = $owner_email ? $owner_email : $req_email;
		if ( ! is_email( $target_email ) ) {
			set_transient( $notice_key, array( 'type' => 'err', 'text' => 'Podaj poprawny adres e-mail do weryfikacji.' ), 120 );
			wp_safe_redirect( $redirect_base );
			exit;
		}

		// Dodatkowy limit wysyłki OTP (max 4 na 15 min per placówka + IP)
		$otp_rl_key = 'dp_otp_rl_' . md5( $post->ID . '_' . $ip );
		$otp_sent   = (int) get_transient( $otp_rl_key );
		if ( $otp_sent >= 4 ) {
			set_transient( $notice_key, array( 'type' => 'err', 'text' => 'Limit wysyłki kodów OTP został wyczerpany. Spróbuj za 15 minut.' ), 120 );
			wp_safe_redirect( $redirect_base );
			exit;
		}
		set_transient( $otp_rl_key, $otp_sent + 1, 15 * MINUTE_IN_SECONDS );

		$code = (string) wp_rand( 100000, 999999 );
		$ttl  = 15 * MINUTE_IN_SECONDS;
		set_transient(
			'dp_otp_' . $post->ID . '_' . md5( strtolower( $target_email ) ),
			array(
				'hash'       => wp_hash_password( $code ),
				'tries'      => 0,
				'expires_at' => time() + $ttl,
			),
			$ttl
		);

		$sent = wp_mail(
			$target_email,
			'Kod weryfikacyjny DentPilot.pl – zarządzanie wizytówką',
			"Twój kod jednorazowy dla placówki „" . get_the_title( $post->ID ) . "”: " . $code . "\nKod jest ważny 15 minut."
		);

		if ( $sent ) {
			set_transient( $notice_key, array( 'type' => 'ok', 'text' => 'Wysłano 6-cyfrowy kod OTP na adres ' . $target_email . ' (w trybie testowym sprawdź też dymek TEST OTP).' ), 120 );
		} else {
			set_transient( $notice_key, array( 'type' => 'warn', 'text' => 'Kod OTP został wygenerowany, ale serwer nie potwierdził wysyłki wp_mail() (brak SMTP). Użyj kodu z dymka TEST OTP, jeśli jest aktywny.' ), 120 );
		}

		wp_safe_redirect( $redirect_base );
		exit;
	}
	/* v0.14.1: krok 2 — weryfikacja OTP; po poprawnym kodzie sesja edycji (30 min) i pokazanie formularza edycji */
	if ( $action === 'verify_otp' ) {
		$check_email = $owner_email ? $owner_email : $req_email;
		$otp_ok      = is_email( $check_email ) && strlen( $otp_input ) === 6 && dp_verify_otp( $post->ID, $check_email, $otp_input );
		if ( ! $otp_ok ) {
			if ( $hp_filled ) {
				wp_die( 'Żądanie odrzucone.', 403 );
			}
			set_transient( $notice_key, array( 'type' => 'err', 'text' => 'Nieprawidłowy lub wygasły kod OTP. Wyślij nowy kod i spróbuj ponownie.' ), 120 );
			wp_safe_redirect( $redirect_base );
			exit;
		}
		$edit_key = 'dp_edit_ok_' . $post->ID . '_' . md5( $ip );
		set_transient( $edit_key, array( 'email' => $check_email, 'exp' => time() + 30 * MINUTE_IN_SECONDS ), 30 * MINUTE_IN_SECONDS );
		set_transient( $notice_key, array( 'type' => 'ok', 'text' => 'Kod OTP poprawny — możesz edytować dane wizytówki (sesja 30 minut).' ), 120 );
		wp_safe_redirect( $redirect_base );
		exit;
	}

		if ( $action === 'save_changes' ) {
		$check_email = $owner_email ? $owner_email : $req_email;
		$edit_key    = 'dp_edit_ok_' . $post->ID . '_' . md5( $ip );
		$edit_sess   = get_transient( $edit_key );
		$sess_ok     = is_array( $edit_sess ) && ! empty( $edit_sess['email'] ) && strtolower( $edit_sess['email'] ) === strtolower( $check_email ) && (int) ( $edit_sess['exp'] ?? 0 ) >= time();
		$otp_ok      = ( strlen( $otp_input ) === 6 ) && is_email( $check_email ) && dp_verify_otp( $post->ID, $check_email, $otp_input );
		if ( ! is_email( $check_email ) || ( ! $sess_ok && ! $otp_ok ) ) {
			/* v0.9.2: twarda blokada tylko dla botów (honeypot + brak poprawnego OTP); człowiek z poprawnym kodem przechodzi */
			if ( $hp_filled ) {
				wp_die( 'Żądanie odrzucone.', 403 );
			}
			set_transient( $notice_key, array( 'type' => 'err', 'text' => 'Nieprawidłowy lub wygasły kod OTP. Wyślij nowy kod i spróbuj ponownie.' ), 120 );
			wp_safe_redirect( $redirect_base );
			exit;
		}

		$changes_meta = array();

		if ( isset( $_POST['dp_adres'] ) ) {
			$changes_meta['adres'] = sanitize_text_field( wp_unslash( $_POST['dp_adres'] ) );
		}
		if ( isset( $_POST['dp_kod_pocztowy'] ) ) {
			$zip                          = preg_replace( '/[^0-9\-]/', '', (string) wp_unslash( $_POST['dp_kod_pocztowy'] ) );
			$changes_meta['kod_pocztowy'] = sanitize_text_field( $zip );
		}
		if ( isset( $_POST['dp_telefon'] ) ) {
			$phone                   = preg_replace( '/[^0-9+\-\s()]/', '', (string) wp_unslash( $_POST['dp_telefon'] ) );
			$changes_meta['telefon'] = sanitize_text_field( trim( $phone ) );
		}

		// Harmonogram dni (jak w Google Business Profile) — aktualizujemy tylko gdy przesłano dp_hours lub 24/7
		$all_247 = ! empty( $_POST['dp_hours_247'] );
		if ( $all_247 || ( isset( $_POST['dp_hours'] ) && is_array( $_POST['dp_hours'] ) ) ) {
			$days = array(
				'mon' => 'Pn',
				'tue' => 'Wt',
				'wed' => 'Śr',
				'thu' => 'Cz',
				'fri' => 'Pt',
				'sat' => 'Sb',
				'sun' => 'Nd',
			);
			$schedule    = array();
			$summary     = array();
			$raw_days    = ( isset( $_POST['dp_hours'] ) && is_array( $_POST['dp_hours'] ) ) ? wp_unslash( $_POST['dp_hours'] ) : array();
			$has_24h     = false;
			$has_weekend = false;
			$open_to_20  = false;
			$open_to_22  = false;

			foreach ( $days as $k => $label ) {
				$row   = isset( $raw_days[ $k ] ) && is_array( $raw_days[ $k ] ) ? $raw_days[ $k ] : array();
				$mode  = $all_247 ? '247' : ( isset( $row['mode'] ) ? sanitize_key( $row['mode'] ) : 'closed' );
				$open  = isset( $row['open'] ) ? trim( (string) $row['open'] ) : '08:00';
				$close = isset( $row['close'] ) ? trim( (string) $row['close'] ) : '18:00';

				if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $open ) ) {
					$open = '08:00';
				}
				if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $close ) ) {
					$close = '18:00';
				}
				if ( ! in_array( $mode, array( 'open', '247', 'closed' ), true ) ) {
					$mode = 'closed';
				}

				$schedule[ $k ] = array(
					'mode'  => $mode,
					'open'  => $open,
					'close' => $close,
				);

				if ( $mode === '247' ) {
					$summary[]  = $label . ': 24/7';
					$has_24h    = true;
					$open_to_20 = true;
					$open_to_22 = true;
					if ( in_array( $k, array( 'sat', 'sun' ), true ) ) {
						$has_weekend = true;
					}
				} elseif ( $mode === 'open' ) {
					$summary[] = $label . ': ' . $open . '–' . $close;
					if ( in_array( $k, array( 'sat', 'sun' ), true ) ) {
						$has_weekend = true;
					}
					$open_minutes  = ( (int) substr( $open, 0, 2 ) * 60 ) + (int) substr( $open, 3, 2 );
					$close_minutes = ( (int) substr( $close, 0, 2 ) * 60 ) + (int) substr( $close, 3, 2 );
					// Zamknięcie o 00:00 lub po północy (np. 18:00–02:00)
					if ( $close_minutes === 0 || $close_minutes < $open_minutes ) {
						$close_minutes += 24 * 60;
					}
					if ( $close_minutes >= 20 * 60 ) {
						$open_to_20 = true;
					}
					if ( $close_minutes >= 22 * 60 ) {
						$open_to_22 = true;
					}
				} else {
					$summary[] = $label . ': zamknięte';
				}
			}

			$changes_meta['godziny_dni_json']  = wp_json_encode( $schedule, JSON_UNESCAPED_UNICODE );
			$changes_meta['godziny_otwarcia']  = sanitize_text_field( implode( ', ', $summary ) );
			$changes_meta['czy_24h']           = $has_24h ? '1' : '0';
			$changes_meta['czynne_w_weekendy'] = $has_weekend ? '1' : '0';
			$changes_meta['do_20']             = $open_to_20 ? '1' : '0';
			$changes_meta['do_22']             = $open_to_22 ? '1' : '0';
		}
					// Specjalizacje / usługi (zachowaj dotychczasowe, jeśli katalog nie jest jeszcze dostępny)
		if ( function_exists( 'dp_get_specs_catalog' ) && ( isset( $_POST['dp_specs'] ) || isset( $_POST['dp_specs_submitted'] ) ) ) {
			$allowed_specs = dp_get_specs_catalog();
			$raw_specs     = ( isset( $_POST['dp_specs'] ) && is_array( $_POST['dp_specs'] ) ) ? wp_unslash( $_POST['dp_specs'] ) : array();
			$saved_specs   = array();
			foreach ( $raw_specs as $s ) {
				$s = sanitize_key( $s );
				if ( isset( $allowed_specs[ $s ] ) ) {
					$saved_specs[] = $s;
				}
			}
			$changes_meta['specjalizacje'] = $saved_specs;
		}

		// E2: deklarowane zabiegi / sprzęt / czas do pierwszej wizyty (dla silnika doboru gabinetu)
		if ( isset( $_POST['dp_declared_submitted'] ) ) {
			$raw_decl = ( isset( $_POST['dp_services_declared'] ) && is_array( $_POST['dp_services_declared'] ) ) ? wp_unslash( $_POST['dp_services_declared'] ) : array();
			$decl     = array();
			foreach ( $raw_decl as $ds ) {
				$ds = sanitize_key( $ds );
				if ( $ds !== '' && preg_match( '/^[a-z0-9_]{2,40}$/', $ds ) && ! in_array( $ds, $decl, true ) ) {
					$decl[] = $ds;
				}
			}
			$changes_meta['dp_services_declared'] = array_slice( $decl, 0, 25 );

			$raw_eq = ( isset( $_POST['dp_equipment'] ) && is_array( $_POST['dp_equipment'] ) ) ? wp_unslash( $_POST['dp_equipment'] ) : array();
			$eq     = array();
			foreach ( $raw_eq as $ee ) {
				$ee = sanitize_key( $ee );
				if ( in_array( $ee, array( 'cbct', 'rtg', 'mikroskop', 'lampa', 'skaler', 'sedacja' ), true ) && ! in_array( $ee, $eq, true ) ) {
					$eq[] = $ee;
				}
			}
			$changes_meta['dp_equipment'] = $eq;

			/* v0.12: jedna lista usług — mirror do `specjalizacje` (dla listy/wizytówki) */
			$changes_meta['specjalizacje'] = $decl;
		}

		/* v0.12: checkbox „Gabinet ma umowę z NFZ” */
		if ( isset( $_POST['dp_nfz_submitted'] ) ) {
			$changes_meta['nfz'] = ! empty( $_POST['dp_nfz'] ) ? '1' : '0';
		}

		// Widełki cenowe za zabiegi (JSON) — aktualizujemy tylko gdy przesłano dp_prices
		if ( isset( $_POST['dp_prices'] ) && is_array( $_POST['dp_prices'] ) ) {
			$raw_prices = wp_unslash( $_POST['dp_prices'] );
			$prices_out = array();
			foreach ( $raw_prices as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$service = isset( $row['service'] ) ? sanitize_text_field( $row['service'] ) : '';
				$min_p   = isset( $row['min'] ) && $row['min'] !== '' ? max( 0, (int) $row['min'] ) : null;
				$max_p   = isset( $row['max'] ) && $row['max'] !== '' ? max( 0, (int) $row['max'] ) : null;
				if ( $service === '' && $min_p === null && $max_p === null ) {
					continue;
				}
				if ( $min_p !== null && $max_p !== null && $max_p < $min_p ) {
					$max_p = $min_p;
				}
				/* E4.5: rabat DentPilot per zabieg — tylko 0/3/5/10% */
				$disc_p = isset( $row['discount'] ) ? (int) $row['discount'] : 0;
				if ( ! in_array( $disc_p, array( 0, 3, 5, 10 ), true ) ) {
					$disc_p = 0;
				}
				$prices_out[] = array(
					'service'  => $service,
					'min'      => $min_p,
					'max'      => $max_p,
					'discount' => $disc_p,
				);
			}
			$changes_meta['cennik_widelki'] = wp_json_encode( $prices_out, JSON_UNESCAPED_UNICODE );
		}

		// Bezpieczne przejęcie: przy braku owner_email NIE nadpisujemy żywego wpisu przed akceptacją admina
		if ( ! $owner_email ) {
			update_post_meta( $post->ID, 'pending_owner_email', $check_email );
			update_post_meta( $post->ID, 'dp_claim_status', 'pending_review' );
			update_post_meta( $post->ID, 'dp_claim_requested_at', current_time( 'mysql' ) );
			update_post_meta( $post->ID, 'dp_pending_changes_json', wp_json_encode( $changes_meta, JSON_UNESCAPED_UNICODE ) );
			$status_note = 'Zgłoszenie przejęcia oraz proponowane zmiany zostały zapisane do moderacji. Wizytówka pozostaje aktywna w dotychczasowej wersji do czasu akceptacji.';
		} else {
			foreach ( $changes_meta as $meta_key => $meta_val ) {
				update_post_meta( $post->ID, $meta_key, $meta_val );
			}
			$status_note = 'Zapisano zmiany w wizytówce.';
		}

		delete_transient( 'dp_edit_ok_' . $post->ID . '_' . md5( $ip ) );
		set_transient( $notice_key, array( 'type' => 'ok', 'text' => $status_note ), 120 );
		wp_safe_redirect( $redirect_base );
		exit;
	}
}

if ( ! function_exists( 'dp_verify_otp' ) ) {
	function dp_verify_otp( $post_id, $email, $code ) {
		if ( strlen( $code ) !== 6 ) {
			return false;
		}
		$key  = 'dp_otp_' . $post_id . '_' . md5( strtolower( $email ) );
		$data = get_transient( $key );
		if ( ! is_array( $data ) || empty( $data['hash'] ) ) {
			return false;
		}
		$remaining = isset( $data['expires_at'] ) ? ( (int) $data['expires_at'] - time() ) : 15 * MINUTE_IN_SECONDS;
		if ( $remaining <= 0 ) {
			delete_transient( $key );
			return false;
		}
		if ( (int) $data['tries'] >= 5 ) {
			delete_transient( $key );
			return false;
		}
		if ( wp_check_password( $code, $data['hash'] ) ) {
			delete_transient( $key );
			return true;
		}
		$data['tries'] = (int) $data['tries'] + 1;
		set_transient( $key, $data, $remaining );
		return false;
	}
}

if ( ! function_exists( 'dp_get_client_ip' ) ) {
	function dp_get_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}
}