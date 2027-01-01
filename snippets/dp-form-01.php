<?php
/**
 * DP-FORM-01: Shortcode formularza zarządzania wizytówką DentPilot.pl (rekonstrukcja)
 * Współpracuje z DP-SEC-01 (POST: dp_manage_action, dp_manage_nonce, dp_gabinet_slug,
 * dp_owner_email, dp_otp_code, dp_adres, dp_kod_pocztowy, dp_telefon, dp_hours[],
 * dp_specs[], dp_prices[], honeypot dp_company_website_hp).
 * Shortcode: [dentpilot_zarzadzaj_gabinetem]
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dp_form01_get_post' ) ) {
	function dp_form01_get_post( $slug ) {
		$slug = sanitize_title( (string) $slug );
		if ( $slug === '' ) {
			return null;
		}
		$post = get_page_by_path( $slug, OBJECT, 'placowka' );
		if ( ! $post || $post->post_type !== 'placowka' ) {
			return null;
		}
		return $post;
	}
}

if ( ! function_exists( 'dp_form01_clean' ) ) {
	function dp_form01_clean( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		return ( $value === 'NULL' ) ? '' : $value;
	}
}

if ( ! function_exists( 'dp_form01_extract' ) ) {
	function dp_form01_extract( $content, $labels ) {
		$text = str_replace( array( '<br>', '<br/>', '<br />', '</p>', '</div>' ), "\n", (string) $content );
		$text = wp_strip_all_tags( $text );
		foreach ( (array) $labels as $label ) {
			if ( preg_match( '/^\s*' . preg_quote( $label, '/' ) . '\s*:\s*(.+)$/imu', $text, $m ) ) {
				return trim( $m[1] );
			}
		}
		return '';
	}
}

if ( ! function_exists( 'dp_form01_normalize_time' ) ) {
	function dp_form01_normalize_time( $time ) {
		if ( preg_match( '/(\d{1,2}):(\d{2})/', (string) $time, $m ) ) {
			$h = (int) $m[1];
			$i = (int) $m[2];
			if ( $h >= 0 && $h <= 23 && $i >= 0 && $i <= 59 ) {
				return sprintf( '%02d:%02d', $h, $i );
			}
		}
		return '';
	}
}

if ( ! function_exists( 'dp_form01_parse_hours' ) ) {
	function dp_form01_parse_hours( $post ) {
		$default = array();
		foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri' ) as $d ) {
			$default[ $d ] = array( 'mode' => 'open', 'open' => '08:00', 'close' => '18:00' );
		}
		foreach ( array( 'sat', 'sun' ) as $d ) {
			$default[ $d ] = array( 'mode' => 'closed', 'open' => '08:00', 'close' => '18:00' );
		}

		$raw_json = get_post_meta( $post->ID, 'godziny_dni_json', true );
		if ( is_string( $raw_json ) && $raw_json !== '' ) {
			$decoded = json_decode( $raw_json, true );
			if ( is_array( $decoded ) ) {
				foreach ( $default as $day => $row ) {
					if ( isset( $decoded[ $day ] ) && is_array( $decoded[ $day ] ) ) {
						$mode = dp_form01_clean( $decoded[ $day ]['mode'] ?? '' );
						if ( ! in_array( $mode, array( 'open', '247', 'closed' ), true ) ) {
							$mode = 'closed';
						}
						$open  = dp_form01_normalize_time( $decoded[ $day ]['open'] ?? '08:00' );
						$close = dp_form01_normalize_time( $decoded[ $day ]['close'] ?? '18:00' );
						$default[ $day ] = array( 'mode' => $mode, 'open' => $open ? $open : '08:00', 'close' => $close ? $close : '18:00' );
					}
				}
				return $default;
			}
		}

		$txt = dp_form01_clean( get_post_meta( $post->ID, 'godziny_otwarcia', true ) );
		if ( $txt === '' ) {
			$txt = dp_form01_extract( $post->post_content, array( 'Godziny', 'Godziny otwarcia' ) );
		}
		if ( $txt === '' ) {
			return $default;
		}
		$lower = mb_strtolower( $txt, 'UTF-8' );
		if ( preg_match( '/24\s*\/\s*7|cał(?:ą|a)\s+dob|24\s*h/u', $lower ) ) {
			foreach ( $default as $day => $row ) {
				$default[ $day ] = array( 'mode' => '247', 'open' => '00:00', 'close' => '00:00' );
			}
			return $default;
		}
		$lower      = preg_replace( '/(?<!\d)(\d{1,2})[.,](\d{2})(?!\d)/u', '$1:$2', $lower );
		$day_groups = array(
			'pn-pt' => array( 'mon', 'tue', 'wed', 'thu', 'fri' ),
			'pn'    => array( 'mon' ),
			'wt'    => array( 'tue' ),
			'śr'    => array( 'wed' ),
			'sr'    => array( 'wed' ),
			'czw'   => array( 'thu' ),
			'pt'    => array( 'fri' ),
			'sb'    => array( 'sat' ),
			'sob'   => array( 'sat' ),
			'nd'    => array( 'sun' ),
			'niedz' => array( 'sun' ),
		);
		foreach ( preg_split( '/[,;]+/', $lower ) as $seg ) {
			$seg = trim( $seg );
			if ( $seg === '' || ! preg_match( '/^([a-ząćęłńóśźż\-]+)\s*:\s*(.+)$/u', $seg, $sm ) ) {
				continue;
			}
			$days_part = $sm[1];
			$value     = trim( $sm[2] );
			if ( ! isset( $day_groups[ $days_part ] ) ) {
				continue;
			}
			if ( preg_match( '/zamkni|nieczyn|wolne/u', $value ) ) {
				foreach ( $day_groups[ $days_part ] as $day ) {
					$default[ $day ]['mode'] = 'closed';
				}
				continue;
			}
			if ( preg_match( '/(\d{1,2}:\d{2})\s*[–\-]\s*(\d{1,2}:\d{2})/u', $value, $tm ) ) {
				$open  = dp_form01_normalize_time( $tm[1] );
				$close = dp_form01_normalize_time( $tm[2] );
				if ( $open && $close ) {
					foreach ( $day_groups[ $days_part ] as $day ) {
						$default[ $day ] = array( 'mode' => 'open', 'open' => $open, 'close' => $close );
					}
				}
			}
		}
		return $default;
	}
}

if ( ! function_exists( 'dp_form01_parse_specs' ) ) {
	function dp_form01_parse_specs( $raw, $catalog ) {
		$out = array();
		if ( is_string( $raw ) && $raw !== '' ) {
			if ( is_serialized( $raw ) ) {
				$maybe = @unserialize( $raw );
				$raw   = is_array( $maybe ) ? $maybe : explode( ',', $raw );
			} else {
				$raw = explode( ',', $raw );
			}
		}
		if ( is_array( $raw ) ) {
			$aliases = array(
				'zachowawcza' => 'stomatologia_ogolna',
				'zachowawczy' => 'stomatologia_ogolna',
				'stomatologia' => 'stomatologia_ogolna',
				'estetyczna'  => 'estetyka_licowki',
			);
			foreach ( $raw as $token ) {
				$k = sanitize_key( (string) $token );
				if ( isset( $aliases[ $k ] ) ) {
					$k = $aliases[ $k ];
				}
				if ( $k !== '' && isset( $catalog[ $k ] ) && ! in_array( $k, $out, true ) ) {
					$out[] = $k;
				}
			}
		}
		return $out;
	}
}

if ( ! function_exists( 'dp_form01_get_specs' ) ) {
	function dp_form01_get_specs( $post, $catalog ) {
		$keys = dp_form01_parse_specs( get_post_meta( $post->ID, 'specjalizacje', true ), $catalog );
		if ( empty( $keys ) ) {
			$keys = dp_form01_parse_specs( get_post_meta( $post->ID, 'zakres_zabiegow', true ), $catalog );
		}
		if ( empty( $keys ) ) {
			$keys = dp_form01_parse_specs( dp_form01_extract( $post->post_content, array( 'Specjalizacje' ) ), $catalog );
		}
		return $keys;
	}
}

if ( ! function_exists( 'dp_form01_get_prices' ) ) {
	function dp_form01_get_prices( $post, $catalog ) {
		$rows = array();
		$raw  = get_post_meta( $post->ID, 'cennik_widelki', true );
		if ( is_string( $raw ) && $raw !== '' ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$service = dp_form01_clean( $row['service'] ?? '' );
					if ( $service === '' ) {
						continue;
					}
					$key = sanitize_key( $service );
					if ( ! isset( $catalog[ $key ] ) ) {
						foreach ( $catalog as $ck => $cl ) {
							if ( mb_strtolower( $cl, 'UTF-8' ) === mb_strtolower( $service, 'UTF-8' ) ) {
								$key = $ck;
								break;
							}
						}
					}
					if ( ! isset( $catalog[ $key ] ) ) {
						continue;
					}
					$min = ( isset( $row['min'] ) && $row['min'] !== null && $row['min'] !== '' ) ? max( 0, (int) $row['min'] ) : '';
					$max = ( isset( $row['max'] ) && $row['max'] !== null && $row['max'] !== '' ) ? max( 0, (int) $row['max'] ) : '';
					/* E4.5: rabat DentPilot per zabieg (0/3/5/10%) */
					$disc = isset( $row['discount'] ) ? (int) $row['discount'] : 0;
					if ( ! in_array( $disc, array( 0, 3, 5, 10 ), true ) ) {
						$disc = 0;
					}
					$rows[ $key ] = array( 'min' => $min, 'max' => $max, 'discount' => $disc );
				}
			}
		}
		foreach ( $catalog as $key => $label ) {
			if ( isset( $rows[ $key ] ) ) {
				continue;
			}
			$val = dp_form01_extract( $post->post_content, array( 'Cena ' . $key . ' od' ) );
			$min = ( is_numeric( $val ) && (int) $val > 0 ) ? (int) $val : '';
			$rows[ $key ] = array( 'min' => $min, 'max' => '', 'discount' => 0 );
		}
		return $rows;
	}
}

if ( ! function_exists( 'dp_form01_pop_notice' ) ) {
	function dp_form01_pop_notice( $post_id ) {
		if ( ! function_exists( 'dp_get_client_ip' ) ) {
			return null;
		}
		$key    = 'dp_notice_' . md5( dp_get_client_ip() . '_' . $post_id );
		$notice = get_transient( $key );
		if ( $notice ) {
			delete_transient( $key );
		}
		return is_array( $notice ) ? $notice : null;
	}
}

if ( ! function_exists( 'dp_form01_edit_session' ) ) {
	/** v0.14.1: sesja edycji po poprawnym OTP (transient 30 min, per IP+placówka). */
	function dp_form01_edit_session( $post_id ) {
		if ( ! function_exists( 'dp_get_client_ip' ) ) {
			return null;
		}
		$s = get_transient( 'dp_edit_ok_' . (int) $post_id . '_' . md5( dp_get_client_ip() ) );
		if ( ! is_array( $s ) || empty( $s['email'] ) || empty( $s['exp'] ) || (int) $s['exp'] < time() ) {
			return null;
		}
		return $s;
	}
}

if ( ! function_exists( 'dp_form01_catalog' ) ) {
	function dp_form01_catalog() {
		if ( function_exists( 'dp_get_specs_catalog' ) ) {
			return dp_get_specs_catalog();
		}
		return array(
			'stomatologia_ogolna' => 'Stomatologia ogólna',
			'ortodoncja'          => 'Ortodoncja',
			'chirurgia'           => 'Chirurgia stomatologiczna',
			'protetyka'           => 'Protetyka',
			'endodoncja'          => 'Endodoncja (kanałowe)',
			'higienizacja'        => 'Higienizacja i profilaktyka',
			'wybielanie'          => 'Wybielanie zębów',
		);
	}
}

if ( ! function_exists( 'dp_form01_render' ) ) {
	function dp_form01_render( $atts = array() ) {
		$catalog  = dp_form01_catalog();
		$base_url = get_permalink( get_queried_object_id() );
		if ( ! $base_url ) {
			$base_url = home_url( '/zarzadzaj-gabinetem/' );
		}
		$slug = isset( $_GET['gabinet'] ) ? sanitize_title( wp_unslash( $_GET['gabinet'] ) ) : '';
		$post = ( $slug !== '' ) ? dp_form01_get_post( $slug ) : null;

		$out  = '<div class="dp-form01" id="dp-form01">';
		$out .= '<style>
		.dp-form01{max-width:900px;margin:0 auto;font-family:inherit;color:#0f2a44}
		.dp-form01-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:26px;margin-bottom:22px;box-shadow:0 3px 10px rgba(15,42,68,.04)}
		.dp-form01 h3{margin:0 0 10px;font-size:20px}
		.dp-form01 h4{margin:30px 0 10px;padding-top:14px;border-top:1px solid #eef2f7;font-size:16px}
		.dp-form01-meta{margin:0 0 6px;color:#475569;font-size:14px}
		.dp-form01 label{display:block;font-weight:600;font-size:13px;margin:0 0 4px;color:#334155}
		.dp-form01 input[type="text"],.dp-form01 input[type="email"],.dp-form01 input[type="number"],.dp-form01 input[type="time"],.dp-form01 select{width:100%;box-sizing:border-box;padding:9px 10px;border:1px solid #cbd8e3;border-radius:8px;font-size:14px;background:#fafcfe}
		.dp-form01-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:10px}
		.dp-form01-hours-row{display:grid;grid-template-columns:110px 120px 1fr 1fr;gap:8px;align-items:center;margin-bottom:6px}
		.dp-form01-hours-row span{font-size:13px;font-weight:600;color:#334155}
		.dp-form01-checks{display:flex;flex-wrap:wrap;gap:8px 16px;margin-bottom:10px}
		.dp-form01-checks label{display:flex;align-items:center;gap:6px;font-weight:500}
		.dp-form01-price-row{display:grid;grid-template-columns:1fr 130px auto;gap:10px;align-items:center;margin-bottom:6px;padding:8px 10px;border-radius:8px}
		.dp-form01-price-row:nth-child(even){background:#f8fafc}
		.dp-form01-price-row span{font-size:15px;font-weight:700;color:#0f2a44}
		.dp-form01-disc{display:inline-flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
		.dp-form01-disc label{display:inline-flex;align-items:center;gap:4px;font-weight:600;font-size:12.5px;background:#fff;border:1px solid #cbd5e1;border-radius:999px;padding:3px 8px;margin:0;cursor:pointer;white-space:nowrap}
		.dp-form01-247{display:flex;align-items:center;gap:8px;margin:12px 0 2px;font-weight:700;color:#0f2a44;font-size:14px}
		.dp-form01-hours.is-247{opacity:.4;pointer-events:none}
		.dp-form01-nfz{display:flex;align-items:center;gap:8px;font-weight:700;margin:6px 0 2px;padding:9px 10px;border:1px solid #cbd8e3;border-radius:8px;background:#fafcfe;cursor:pointer}
		.dp-form01-btn{background:#0284c7;color:#fff;border:0;border-radius:8px;padding:11px 20px;font-weight:700;font-size:15px;cursor:pointer}
		.dp-form01-btn:hover{background:#0369a1}
		.dp-form01-notice{padding:12px 14px;border-radius:8px;margin-bottom:14px;font-weight:600;font-size:14px}
		.dp-form01-notice.ok{background:#dcfce7;color:#166534}
		.dp-form01-notice.err{background:#fee2e2;color:#991b1b}
		.dp-form01-notice.warn{background:#fef3c7;color:#92400e}
		.dp-form01-hp{display:none}
		.dp-form01-search{display:flex;gap:8px;margin:10px 0}
		.dp-form01-search input{flex:1}
		.dp-form01-results{margin:12px 0 0;padding-left:18px}
		.dp-form01-results li{margin-bottom:6px}
		.dp-form01-hint{font-size:12px;color:#64748b;margin:10px 0 0}
		@media(max-width:700px){.dp-form01-grid{grid-template-columns:1fr}.dp-form01-hours-row{grid-template-columns:1fr 1fr}.dp-form01-price-row{grid-template-columns:1fr 1fr}}
		</style>';

		if ( ! $post ) {
			$query = isset( $_GET['dp_szukaj'] ) ? sanitize_text_field( wp_unslash( $_GET['dp_szukaj'] ) ) : '';
			$out  .= '<div class="dp-form01-card">';
			$out  .= '<h3>Znajdź swoją wizytówkę</h3>';
			$out  .= '<p class="dp-form01-meta">Wpisz nazwę gabinetu lub adres, aby przejść do formularza zarządzania wizytówką. Możesz też użyć linku „Zarządzaj wizytówką” z listy gabinetów.</p>';
			$out  .= '<form method="get" action="' . esc_url( $base_url ) . '" class="dp-form01-search">';
			$out  .= '<input type="text" name="dp_szukaj" value="' . esc_attr( $query ) . '" placeholder="np. nazwa gabinetu lub ulica">';
			$out  .= '<button type="submit" class="dp-form01-btn">Szukaj</button></form>';
			if ( $query !== '' ) {
				$found = get_posts( array( 'post_type' => 'placowka', 'post_status' => 'publish', 's' => $query, 'posts_per_page' => 20 ) );
				if ( empty( $found ) ) {
					$out .= '<p class="dp-form01-meta">Nie znaleziono placówek dla podanej frazy.</p>';
				} else {
					$out .= '<ul class="dp-form01-results">';
					foreach ( $found as $p ) {
						$link = add_query_arg( 'gabinet', $p->post_name, $base_url );
						$addr = dp_form01_clean( get_post_meta( $p->ID, 'adres', true ) );
						if ( $addr === '' ) {
							$addr = dp_form01_extract( $p->post_content, array( 'Adres' ) );
						}
						$out .= '<li><a href="' . esc_url( $link ) . '">' . esc_html( get_the_title( $p ) ) . '</a>';
						if ( $addr !== '' ) {
							$out .= ' — <span>' . esc_html( $addr ) . '</span>';
						}
						$out .= '</li>';
					}
					$out .= '</ul>';
				}
			}
			$out .= '</div></div>';
			return $out;
		}

		$post_id      = $post->ID;
		$title        = get_the_title( $post );
		$adres        = dp_form01_clean( get_post_meta( $post_id, 'adres', true ) );
		if ( $adres === '' ) {
			$adres = dp_form01_extract( $post->post_content, array( 'Adres' ) );
		}
		$kod          = dp_form01_clean( get_post_meta( $post_id, 'kod_pocztowy', true ) );
		if ( $kod === '' && preg_match( '/\b\d{2}-\d{3}\b/', $adres, $km ) ) {
			$kod = $km[0];
		}
		$telefon      = dp_form01_clean( get_post_meta( $post_id, 'telefon', true ) );
		$owner_email  = sanitize_email( get_post_meta( $post_id, 'owner_email', true ) );
		$claim_status = dp_form01_clean( get_post_meta( $post_id, 'dp_claim_status', true ) );
		$hours        = dp_form01_parse_hours( $post );
		$spec_keys    = dp_form01_get_specs( $post, $catalog );
		$prices       = dp_form01_get_prices( $post, $catalog );
		$notice       = dp_form01_pop_notice( $post_id );
		$edit_sess    = dp_form01_edit_session( $post_id );
		$edit_ok      = ! empty( $edit_sess );
		$form_action  = add_query_arg( 'gabinet', $post->post_name, $base_url );
		$nonce        = wp_create_nonce( 'dp_manage_nonce_action' );
		$days         = array(
			'mon' => 'Poniedziałek',
			'tue' => 'Wtorek',
			'wed' => 'Środa',
			'thu' => 'Czwartek',
			'fri' => 'Piątek',
			'sat' => 'Sobota',
			'sun' => 'Niedziela',
		);

		$is247 = (string) get_post_meta( $post_id, 'czy_24h', true ) === '1';
		if ( ! $is247 ) {
			$cnt247 = 0;
			foreach ( $days as $dkey => $dlbl ) {
				if ( isset( $hours[ $dkey ]['mode'] ) && $hours[ $dkey ]['mode'] === '247' ) {
					$cnt247++;
				}
			}
			$is247 = ( $cnt247 === 7 );
		}
		$meta_nfz = trim( (string) get_post_meta( $post_id, 'nfz', true ) );
		$cont_nfz = strtolower( trim( (string) dp_form01_extract( $post->post_content, array( 'NFZ', 'Umowa z NFZ' ) ) ) );
		$nfz_now  = ( $meta_nfz !== '' )
			? in_array( strtolower( $meta_nfz ), array( '1', 'tak', 'yes', 'true', 't' ), true )
			: in_array( $cont_nfz, array( '1', 'tak', 'yes', 'true', 't' ), true );

		if ( $notice && ! empty( $notice['text'] ) ) {
			$ntype = in_array( $notice['type'] ?? '', array( 'ok', 'warn', 'err' ), true ) ? $notice['type'] : 'warn';
			$out  .= '<div class="dp-form01-notice ' . esc_attr( $ntype ) . '">' . esc_html( $notice['text'] ) . '</div>';
		}

		$out .= '<div class="dp-form01-card">';
		$out .= '<h3>' . esc_html( $title ) . '</h3>';
		if ( $adres !== '' ) {
			$out .= '<p class="dp-form01-meta">' . esc_html( $adres ) . '</p>';
		}
		if ( $claim_status === 'pending_review' ) {
			$out .= '<div class="dp-form01-notice warn">Zgłoszenie przejęcia tej wizytówki oczekuje na moderację.</div>';
		}
		if ( $owner_email !== '' ) {
			$out .= '<p class="dp-form01-meta">Wizytówka jest już przypisana do właściciela — zmiany wymagają kodu OTP wysłanego na zapisany adres e-mail.</p>';
		} else {
			$out .= '<p class="dp-form01-meta">Aby przejąć wizytówkę lub zaproponować zmiany, wyślij kod weryfikacyjny OTP na swój e-mail.</p>';
		}
		$out .= '</div>';

		/* v0.14.1: bez weryfikacji OTP pokazujemy TYLKO wysyłkę kodu i pole OTP — opcje edycji dopiero po weryfikacji */
		if ( ! $edit_ok ) {
			$out .= '<div class="dp-form01-card">';
			$out .= '<h3>Krok 1: Wyślij kod weryfikacyjny</h3>';
			$out .= '<form method="post" action="' . esc_url( $form_action ) . '" class="dp-form01-form" autocomplete="off">';
			$out .= '<input type="hidden" name="dp_manage_action" value="send_otp">';
			$out .= '<input type="hidden" name="dp_manage_nonce" value="' . esc_attr( $nonce ) . '">';
			$out .= '<input type="hidden" name="dp_gabinet_slug" value="' . esc_attr( $post->post_name ) . '">';
			$out .= '<div class="dp-form01-hp" style="display:none" aria-hidden="true"><label>Pole techniczne <input type="text" name="dp_form_hp" tabindex="-1" autocomplete="off"></label></div>';
			if ( $owner_email === '' ) {
				$out .= '<label for="dp_owner_email_send">Twój adres e-mail *</label>';
				$out .= '<input id="dp_owner_email_send" type="email" name="dp_owner_email" required placeholder="np. kontakt@gabinet.pl">';
			}
			$out .= '<p><button type="submit" class="dp-form01-btn">Wyślij kod OTP</button></p>';
			$out .= '</form></div>';

			$out .= '<div class="dp-form01-card">';
			$out .= '<h3>Krok 2: Podaj kod OTP</h3>';
			$out .= '<form method="post" action="' . esc_url( $form_action ) . '" class="dp-form01-form" autocomplete="off">';
			$out .= '<input type="hidden" name="dp_manage_action" value="verify_otp">';
			$out .= '<input type="hidden" name="dp_manage_nonce" value="' . esc_attr( $nonce ) . '">';
			$out .= '<input type="hidden" name="dp_gabinet_slug" value="' . esc_attr( $post->post_name ) . '">';
			$out .= '<div class="dp-form01-hp" style="display:none" aria-hidden="true"><label>Pole techniczne <input type="text" name="dp_form_hp" tabindex="-1" autocomplete="off"></label></div>';
			$out .= '<div class="dp-form01-grid">';
			if ( $owner_email === '' ) {
				$out .= '<div><label for="dp_owner_email_verify">E-mail użyty do weryfikacji *</label><input id="dp_owner_email_verify" type="email" name="dp_owner_email" required></div>';
			}
			$out .= '<div><label for="dp_otp_code">Kod OTP (6 cyfr) *</label><input id="dp_otp_code" type="text" name="dp_otp_code" maxlength="6" inputmode="numeric" pattern="\d{6}" required></div>';
			$out .= '</div>';
			$out .= '<p><button type="submit" class="dp-form01-btn">Zweryfikuj kod</button></p>';
			$out .= '<p class="dp-form01-hint">Po poprawnym kodzie zobaczysz formularz edycji danych wizytówki.</p>';
			$out .= '</form></div></div>';
			return $out;
		}

		$out .= '<div class="dp-form01-card">';
		$out .= '<h3>Edytuj dane wizytówki</h3>';
		$out .= '<p class="dp-form01-meta">Kod OTP zweryfikowany — sesja edycji ważna 30 minut.</p>';
		$out .= '<form method="post" action="' . esc_url( $form_action ) . '" class="dp-form01-form" autocomplete="off">';
		$out .= '<input type="hidden" name="dp_manage_action" value="save_changes">';
		$out .= '<input type="hidden" name="dp_manage_nonce" value="' . esc_attr( $nonce ) . '">';
		$out .= '<input type="hidden" name="dp_gabinet_slug" value="' . esc_attr( $post->post_name ) . '">';
		$out .= '<input type="hidden" name="dp_owner_email" value="' . esc_attr( $edit_sess['email'] ) . '">';
		$out .= '<div class="dp-form01-hp" style="display:none" aria-hidden="true"><label>Pole techniczne <input type="text" name="dp_form_hp" tabindex="-1" autocomplete="off"></label></div>';

		$out .= '<h4>Dane placówki</h4>';
		$out .= '<div class="dp-form01-grid">';
		$out .= '<div><label>Adres</label><input type="text" name="dp_adres" value="' . esc_attr( $adres ) . '"></div>';
		$out .= '<div><label>Kod pocztowy</label><input type="text" name="dp_kod_pocztowy" value="' . esc_attr( $kod ) . '"></div>';
		$out .= '<div><label>Telefon</label><input type="text" name="dp_telefon" value="' . esc_attr( $telefon ) . '"></div>';
		$out .= '</div>';
		$out .= '<label class="dp-form01-nfz"><input type="checkbox" name="dp_nfz" value="1"' . ( $nfz_now ? ' checked' : '' ) . '> Gabinet ma umowę z NFZ</label>';
		$out .= '<input type="hidden" name="dp_nfz_submitted" value="1">';

		$out .= '<h4>Godziny otwarcia</h4>';
		$out .= '<div class="dp-form01-hours" id="dp-form01-hours">';
		foreach ( $days as $day => $label ) {
			$row      = isset( $hours[ $day ] ) ? $hours[ $day ] : array( 'mode' => 'closed', 'open' => '08:00', 'close' => '18:00' );
			$row_mode = ( isset( $row['mode'] ) && $row['mode'] === '247' ) ? 'open' : ( isset( $row['mode'] ) ? $row['mode'] : 'closed' );
			$out     .= '<div class="dp-form01-hours-row">';
			$out     .= '<span>' . esc_html( $label ) . '</span>';
			$out     .= '<select name="dp_hours[' . esc_attr( $day ) . '][mode]">';
			foreach ( array( 'open' => 'Otwarte', 'closed' => 'Zamknięte' ) as $val => $lbl ) {
				$out .= '<option value="' . esc_attr( $val ) . '"' . selected( $row_mode, $val, false ) . '>' . esc_html( $lbl ) . '</option>';
			}
			$out .= '</select>';
			$out .= '<input type="time" name="dp_hours[' . esc_attr( $day ) . '][open]" value="' . esc_attr( $row['open'] ) . '">';
			$out .= '<input type="time" name="dp_hours[' . esc_attr( $day ) . '][close]" value="' . esc_attr( $row['close'] ) . '">';
			$out .= '</div>';
		}
		$out .= '</div>';
		$out .= '<label class="dp-form01-247"><input type="checkbox" id="dp-form01-h247" name="dp_hours_247" value="1"' . ( $is247 ? ' checked' : '' ) . '> Czynne 24/7 — wszystkie dni (godziny powyżej nieaktywne)</label>';
		$out .= '<script>(function(){var cb=document.getElementById("dp-form01-h247"),box=document.getElementById("dp-form01-hours");if(!cb||!box){return;}function sync(){box.classList.toggle("is-247",cb.checked);box.querySelectorAll("select,input").forEach(function(el){el.disabled=cb.checked;});}cb.addEventListener("change",sync);sync();})();</script>';

		$out .= '<h4>Zakres zabiegów (zaznacz wszystkie wykonywane zabiegi)</h4>';
		$out .= '<input type="hidden" name="dp_declared_submitted" value="1">';
		$decl_now = get_post_meta( $post_id, 'dp_services_declared', true );
		if ( ! is_array( $decl_now ) || empty( $decl_now ) ) {
			$decl_now = dp_form01_parse_specs( $decl_now, $catalog );
		}
		if ( empty( $decl_now ) ) {
			$decl_now = $spec_keys;
		}
		$out .= '<div class="dp-form01-checks">';
		foreach ( $catalog as $dk => $dl ) {
			$out .= '<label><input type="checkbox" name="dp_services_declared[]" value="' . esc_attr( $dk ) . '"' . ( in_array( $dk, $decl_now, true ) ? ' checked' : '' ) . '> ' . esc_html( $dl ) . '</label>';
		}
		$out .= '</div>';
		$eq_map  = array( 'cbct' => 'CBCT / tomograf', 'rtg' => 'RTG na miejscu', 'mikroskop' => 'Mikroskop', 'lampa' => 'Lampa / oświetlenie', 'skaler' => 'Skaler ultradźwiękowy', 'sedacja' => 'Sedacja / znieczulenie' );
		$eq_now  = get_post_meta( $post_id, 'dp_equipment', true );
		$eq_now  = is_array( $eq_now ) ? $eq_now : array();
		$out    .= '<div class="dp-form01-checks">';
		foreach ( $eq_map as $ek => $el ) {
			$out .= '<label><input type="checkbox" name="dp_equipment[]" value="' . esc_attr( $ek ) . '"' . ( in_array( $ek, $eq_now, true ) ? ' checked' : '' ) . '> ' . esc_html( $el ) . '</label>';
		}
		$out     .= '</div>';

		$out .= '<h4>Widełki cenowe (opcjonalnie, PLN)</h4>';
		$out .= '<p class="dp-form01-hint">Rabat DentPilot: wybierz rabat dla pacjentów DentPilot przy każdym zabiegu (dotyczy gabinetów w programie partnerskim — aktywacja po stronie DentPilot).</p>';
		$out .= '<div class="dp-form01-prices">';
		$pi = 0;
		foreach ( $catalog as $key => $label ) {
			$row  = isset( $prices[ $key ] ) ? $prices[ $key ] : array( 'min' => '', 'max' => '', 'discount' => 0 );
			$disc = isset( $row['discount'] ) ? (int) $row['discount'] : 0;
			$out .= '<div class="dp-form01-price-row">';
			$out .= '<span>' . esc_html( $label ) . '</span>';
			$out .= '<input type="hidden" name="dp_prices[' . $pi . '][service]" value="' . esc_attr( $key ) . '">';
			$out .= '<input type="number" min="0" step="1" name="dp_prices[' . $pi . '][min]" value="' . esc_attr( (string) $row['min'] ) . '" placeholder="od (zł)" aria-label="' . esc_attr( 'Cena od (zł): ' . $label ) . '">';
			/* v0.12: rabat DentPilot per zabieg — radioboxy w linii: bez / −3% / −5% / −10% */
			$out .= '<div class="dp-form01-disc" role="radiogroup" aria-label="' . esc_attr( 'Rabat DentPilot: ' . $label ) . '">';
			foreach ( array( 0 => 'bez rabatu', 3 => '&minus;3%', 5 => '&minus;5%', 10 => '&minus;10%' ) as $dv => $dl ) {
				$out .= '<label><input type="radio" name="dp_prices[' . $pi . '][discount]" value="' . esc_attr( (string) $dv ) . '"' . checked( $disc, $dv, false ) . '> ' . $dl . '</label>';
			}
			$out .= '</div>';
			$out .= '</div>';
			$pi++;
		}
		$out .= '</div>';

		$out .= '<p><button type="submit" class="dp-form01-btn">Zapisz zmiany</button></p>';
		$out .= '<p class="dp-form01-hint">Po zapisie zmiany dla nieprzejętej wizytówki trafiają do moderacji (akceptacja w panelu admina).</p>';
		$out .= '</form></div></div>';

		return $out;
	}
}

add_shortcode( 'dentpilot_zarzadzaj_gabinetem', 'dp_form01_render' );

