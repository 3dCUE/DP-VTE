<?php
/**
 * DP-WIZ-01: Wizytówka gabinetu na froncie (single `placowka`).
 * - v1.3: badge'y: „Dane z rejestru publicznego” (dla nieprzejętych), „z DentPilot nawet X% taniej” (rabat z `cennik_widelki`), „Umowa z NFZ”;
 *   usunięte badge weryfikacji i programu partnerskiego; blok „Umów wizytę” (formularz → AJAX `dp_booking_submit` w DP-BOOK-01);
 * - dane z meta (aktualne po przejęciu wizytówki) zamiast surowych linii post_content z importu;
 * - fallback: pola z post_content (Adres, Godziny, NFZ, Telefon, Email, Strona, Cena <klucz> od, Specjalizacje).
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'DP_WIZ01_VERSION' ) ) {
	define( 'DP_WIZ01_VERSION', '1.4' );
}

if ( ! function_exists( 'dp_wiz01_catalog' ) ) {
	function dp_wiz01_catalog() {
		return array(
			'zachowawcza'             => 'Stomatologia zachowawcza',
			'endodoncja'              => 'Endodoncja (leczenie kanałowe)',
			'chirurgia'               => 'Chirurgia stomatologiczna',
			'periodontologia'         => 'Periodontologia',
			'higienizacja'            => 'Higienizacja i profilaktyka',
			'implantologia'           => 'Implantologia',
			'protetyka'               => 'Protetyka',
			'ortodoncja'              => 'Ortodoncja',
			'estetyczna'              => 'Stomatologia estetyczna',
			'stomatologia_dzieciecka' => 'Stomatologia dziecięca',
			'diagnostyka_rtg_cbct'    => 'RTG / CBCT',
			'sedacja_podtlenek'       => 'Sedacja / leczenie w znieczuleniu',
			'nagly_bol_dyzur'         => 'Nagły ból / wizyty awaryjne',
		);
	}
}

if ( ! function_exists( 'dp_wiz01_aliases' ) ) {
	function dp_wiz01_aliases() {
		return array(
			'zachowawczy'             => 'zachowawcza',
			'stomatologia_ogolna'     => 'zachowawcza',
			'konsultacja'             => 'zachowawcza',
			'endodoncja_mikroskopowa' => 'endodoncja',
			'ortodoncja_nakladkowa'   => 'ortodoncja',
			'estetyka_licowki'        => 'estetyczna',
			'wybielanie'              => 'estetyczna',
		);
	}
}

if ( ! function_exists( 'dp_wiz01_canon' ) ) {
	function dp_wiz01_canon( $key ) {
		$key = sanitize_key( $key );
		$ali = dp_wiz01_aliases();
		return isset( $ali[ $key ] ) ? $ali[ $key ] : $key;
	}
}

if ( ! function_exists( 'dp_wiz01_text' ) ) {
	function dp_wiz01_text( $content ) {
		$text = str_replace( array( '<br>', '<br/>', '<br />', '</p>', '</div>' ), "\n", (string) $content );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		return $text;
	}
}

if ( ! function_exists( 'dp_wiz01_field' ) ) {
	function dp_wiz01_field( $content, $labels ) {
		$text = dp_wiz01_text( $content );
		foreach ( (array) $labels as $label ) {
			if ( preg_match( '/^\s*' . preg_quote( $label, '/' ) . '\s*:\s*(.+?)\s*$/mi', $text, $m ) ) {
				return trim( $m[1] );
			}
		}
		return '';
	}
}

if ( ! function_exists( 'dp_wiz01_compact_hours' ) ) {
	/** v1.1: skleja dni o tych samych godzinach: Pn, Wt, Śr, Cz, Pt → „pn-pt: 08:00–18:00” (Sb / Nd osobno). */
	function dp_wiz01_compact_hours( $text ) {
		$text = trim( (string) $text );
		if ( $text === '' ) {
			return '';
		}
		$order = array( 'pn' => 0, 'wt' => 1, 'sr' => 2, 'czw' => 3, 'pt' => 4, 'sb' => 5, 'nd' => 6 );
		$alias = array(
			'pn' => 'pn', 'pon' => 'pn', 'poniedziałek' => 'pn', 'poniedzialek' => 'pn',
			'wt' => 'wt', 'wto' => 'wt', 'wtorek' => 'wt',
			'sr' => 'sr', 'śr' => 'sr', 'środa' => 'sr', 'sroda' => 'sr',
			'czw' => 'czw', 'cz' => 'czw', 'czwartek' => 'czw',
			'pt' => 'pt', 'pią' => 'pt', 'piatek' => 'pt', 'piątek' => 'pt',
			'sb' => 'sb', 'sob' => 'sb', 'sobota' => 'sb',
			'nd' => 'nd', 'niedz' => 'nd', 'niedziela' => 'nd',
		);
		$days = array();
		$raw  = array();
		foreach ( preg_split( '/[,;]+/', $text ) as $seg ) {
			$seg = trim( $seg );
			if ( $seg === '' ) {
				continue;
			}
			if ( ! preg_match( '/^([^\s:]+)\s*:\s*(.+)$/u', $seg, $m ) ) {
				$raw[] = $seg;
				continue;
			}
			$tok = mb_strtolower( trim( $m[1] ), 'UTF-8' );
			$val = trim( $m[2] );
			if ( $tok === 'pn-pt' || $tok === 'pn–pt' ) {
				foreach ( array( 'pn', 'wt', 'sr', 'czw', 'pt' ) as $d ) {
					$days[ $d ] = $val;
				}
				continue;
			}
			if ( isset( $alias[ $tok ] ) ) {
				$days[ $alias[ $tok ] ] = $val;
			} else {
				$raw[] = $seg;
			}
		}
		if ( empty( $days ) ) {
			return $text;
		}
		$seq = array();
		foreach ( $order as $d => $i ) {
			if ( isset( $days[ $d ] ) ) {
				$seq[] = array( $d, $days[ $d ] );
			}
		}
		$groups = array();
		foreach ( $seq as $pair ) {
			$last = count( $groups ) - 1;
			if ( $last >= 0 && $groups[ $last ][1] === $pair[1] && $order[ $groups[ $last ][2] ] + 1 === $order[ $pair[0] ] ) {
				$groups[ $last ][2] = $pair[0];
			} else {
				$groups[] = array( $pair[0], $pair[1], $pair[0] );
			}
		}
		$out = array();
		foreach ( $groups as $g ) {
			$from = $g[0];
			$to   = $g[2];
			$val  = $g[1];
			if ( $from === 'pn' && $to === 'pt' ) {
				$out[] = 'pn-pt: ' . $val;
			} elseif ( $from === $to ) {
				$out[] = $from . ': ' . $val;
			} else {
				$out[] = $from . '-' . $to . ': ' . $val;
			}
		}
		foreach ( $raw as $r ) {
			$out[] = $r;
		}
		return implode( ', ', $out );
	}
}

if ( ! function_exists( 'dp_wiz01_format_hours' ) ) {
	function dp_wiz01_format_hours( $text ) {
		$text = dp_wiz01_compact_hours( (string) $text );
		$text = trim( (string) $text );
		if ( $text === '' ) {
			return '';
		}
		$days  = array(
			'pn-pt' => 'Pn–Pt',
			'pn'    => 'Pn',
			'wt'    => 'Wt',
			'sr'    => 'Śr',
			'czw'   => 'Czw',
			'pt'    => 'Pt',
			'sb'    => 'Sb',
			'sob'   => 'Sb',
			'nd'    => 'Nd',
			'niedz' => 'Nd',
		);
		$parts = preg_split( '/[,;]+/', $text );
		$out   = array();
		foreach ( (array) $parts as $seg ) {
			$seg = trim( $seg );
			if ( $seg === '' ) {
				continue;
			}
			if ( preg_match( '/^([^\s:]+)\s*:\s*(.+)$/u', $seg, $m ) ) {
				$d     = strtolower( str_replace( ' ', '', $m[1] ) );
				$label = isset( $days[ $d ] ) ? $days[ $d ] : ucfirst( trim( $m[1] ) );
				$val   = trim( $m[2] );
				$val   = preg_replace( '/(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})/u', '$1–$2', $val );
				$out[] = $label . ': ' . $val;
			} else {
				$out[] = $seg;
			}
		}
		return implode( ', ', $out );
	}
}

if ( ! function_exists( 'dp_wiz01_price_rows' ) ) {
	/**
	 * Wiersze cennika: z `cennik_widelki` (JSON: service,min,max,discount) + fallback z treści („Cena <klucz> od: N”).
	 * Rabat liczony tylko dla gabinetu partnerskiego ($is_partner).
	 *
	 * @return array key => array( label, min, max, discount, after )
	 */
	function dp_wiz01_price_rows( $widelki, $content = '', $is_partner = false ) {
		$catalog = dp_wiz01_catalog();
		$rows    = array();

		$decoded = is_string( $widelki ) && $widelki !== '' ? json_decode( $widelki, true ) : ( is_array( $widelki ) ? $widelki : null );
		if ( is_array( $decoded ) ) {
			foreach ( $decoded as $r ) {
				if ( ! is_array( $r ) ) {
					continue;
				}
				$svc = isset( $r['service'] ) ? dp_wiz01_canon( $r['service'] ) : '';
				if ( $svc === '' || ! isset( $catalog[ $svc ] ) ) {
					continue;
				}
				$min  = ( isset( $r['min'] ) && $r['min'] !== '' && $r['min'] !== null ) ? max( 0, (int) $r['min'] ) : null;
				$max  = ( isset( $r['max'] ) && $r['max'] !== '' && $r['max'] !== null ) ? max( 0, (int) $r['max'] ) : null;
				$disc = isset( $r['discount'] ) ? (int) $r['discount'] : 0;
				if ( ! in_array( $disc, array( 0, 3, 5, 10 ), true ) || ! $is_partner ) {
					$disc = 0;
				}
				if ( $min === null && $max === null && $disc === 0 ) {
					continue;
				}
				if ( $min !== null && $max !== null && $max < $min ) {
					$max = $min;
				}
				$rows[ $svc ] = array(
					'label'    => $catalog[ $svc ],
					'min'      => $min,
					'max'      => $max,
					'discount' => $disc,
					'after'    => ( $min && $disc > 0 ) ? (int) round( $min * ( 100 - $disc ) / 100 ) : null,
				);
			}
		}

		if ( $content ) {
			$text = dp_wiz01_text( $content );
			if ( preg_match_all( '/^\s*Cena\s+([A-Za-z0-9_]+)\s+od\s*:\s*(\d+)/mi', $text, $m, PREG_SET_ORDER ) ) {
				foreach ( $m as $row ) {
					$svc = dp_wiz01_canon( $row[1] );
					$val = (int) $row[2];
					if ( ! isset( $catalog[ $svc ] ) || $val <= 0 ) {
						continue;
					}
					if ( ! isset( $rows[ $svc ] ) ) {
						$rows[ $svc ] = array( 'label' => $catalog[ $svc ], 'min' => $val, 'max' => null, 'discount' => 0, 'after' => null );
					} elseif ( $rows[ $svc ]['min'] === null || $val < $rows[ $svc ]['min'] ) {
						$rows[ $svc ]['min'] = $val;
						if ( $rows[ $svc ]['discount'] > 0 ) {
							$rows[ $svc ]['after'] = (int) round( $val * ( 100 - $rows[ $svc ]['discount'] ) / 100 );
						}
					}
				}
			}
		}
		return $rows;
	}
}

if ( ! function_exists( 'dp_wiz01_max_discount' ) ) {
	function dp_wiz01_max_discount( $rows ) {
		$max = 0;
		foreach ( (array) $rows as $r ) {
			if ( isset( $r['discount'] ) && (int) $r['discount'] > $max ) {
				$max = (int) $r['discount'];
			}
		}
		return $max;
	}
}

if ( ! function_exists( 'dp_wiz01_clean_content' ) ) {
	/** Usuwa z treści importu linie pól obsługiwanych przez wizytówkę (m.in. `Geo:`). */
	function dp_wiz01_clean_content( $content ) {
		$text = dp_wiz01_text( $content );
		$keep = array();
		$drop = '/^\s*(Adres|Godziny|Godziny otwarcia|NFZ|Umowa z NFZ|Telefon|Tel|Email|E-mail|Strona|WWW|Website|Geo|Specjalizacje|Zakres zabiegów|Cena\s+\S+\s+od)\s*:/i';
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			if ( preg_match( $drop, $line ) ) {
				continue;
			}
			if ( trim( $line ) !== '' ) {
				$keep[] = trim( $line );
			}
		}
		return implode( "\n", $keep );
	}
}
if ( ! function_exists( 'dp_wiz01_render' ) ) {
	function dp_wiz01_render( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		$content = (string) $post->post_content;
		/* v1.4 (v0.14): licznik wyświetleń wizytówki (panel kliniki) */
		if ( function_exists( 'dp_clinic01_bump' ) && ! is_admin() ) {
			dp_clinic01_bump( (int) $post_id, 'views' );
		}

		$owner_email = sanitize_email( get_post_meta( $post_id, 'owner_email', true ) );
		$claimed     = ( $owner_email !== '' );
		$is_partner  = (string) get_post_meta( $post_id, 'dp_partner', true ) === '1';
		$catalog     = dp_wiz01_catalog();

		$adres = trim( (string) get_post_meta( $post_id, 'adres', true ) );
		if ( $adres === '' ) {
			$adres = dp_wiz01_field( $content, array( 'Adres' ) );
		}
		$kod = trim( (string) get_post_meta( $post_id, 'kod_pocztowy', true ) );
		if ( $kod !== '' && $adres !== '' && strpos( $adres, $kod ) === false ) {
			$adres .= ' (' . $kod . ')';
		}
		/* v1.1: telefon gabinetu ukryty — kontakt wyłącznie przez DentPilot (bez omijania systemu) */
		$email  = dp_wiz01_field( $content, array( 'Email', 'E-mail' ) );
		$strona = dp_wiz01_field( $content, array( 'Strona', 'WWW', 'Website' ) );

		$godziny = trim( (string) get_post_meta( $post_id, 'godziny_otwarcia', true ) );
		if ( $godziny === '' ) {
			$godziny = dp_wiz01_field( $content, array( 'Godziny', 'Godziny otwarcia' ) );
		}
		$godziny_out = dp_wiz01_format_hours( $godziny );

		$meta_nfz = trim( (string) get_post_meta( $post_id, 'nfz', true ) );
		$cont_nfz = dp_wiz01_field( $content, array( 'NFZ', 'Umowa z NFZ' ) );
		$raw_nfz  = ( $claimed && $meta_nfz !== '' ) ? $meta_nfz : ( $cont_nfz !== '' ? $cont_nfz : $meta_nfz );
		$is_nfz   = in_array( strtolower( trim( (string) $raw_nfz ) ), array( '1', 'true', 'tak', 'yes', 't' ), true );

		/* v0.12: „Najbliższy termin” (dp_slot_days) usunięty — brak źródła danych */

		/* Ceny: po przejęciu wizytówki — cennik_widelki (z rabatem), wcześniej — ceny z treści importu. */
		$widelki  = $claimed ? get_post_meta( $post_id, 'cennik_widelki', true ) : '';
		$rows     = dp_wiz01_price_rows( $widelki, $content, $is_partner );
		$max_disc = $is_partner ? dp_wiz01_max_discount( $rows ) : 0;

		$badges   = array();
		/* v1.3 (v0.13): usunięte badge weryfikacji i programu partnerskiego — o programie świadczy rabat „z DentPilot nawet X% taniej”; dla nieprzejętych zostaje info o źródle danych */
		if ( ! $claimed ) {
			$badges[] = '<span class="dp-wiz-badge dp-wiz-grey">Dane z rejestru publicznego — niepotwierdzone przez gabinet</span>';
		}
		if ( $is_partner && $max_disc > 0 ) {
			$badges[] = '<span class="dp-wiz-badge dp-wiz-disc">z DentPilot nawet ' . (int) $max_disc . '% taniej</span>';
		}
		if ( $is_nfz ) {
			$badges[] = '<span class="dp-wiz-badge dp-wiz-nfz">Umowa z NFZ</span>';
		}

		$rows_html  = '<div class="dp-wiz-row"><span class="dp-wiz-k">Adres</span><span class="dp-wiz-v">' . esc_html( $adres !== '' ? $adres : '—' ) . '</span></div>';
		if ( $email !== '' ) {
			$rows_html .= '<div class="dp-wiz-row"><span class="dp-wiz-k">E-mail</span><span class="dp-wiz-v"><a href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></span></div>';
		}
		if ( $strona !== '' ) {
			$rows_html .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Strona</span><span class="dp-wiz-v"><a href="' . esc_url( $strona ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $strona ) . '</a></span></div>';
		}
		if ( $godziny_out !== '' ) {
			$rows_html .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Godziny</span><span class="dp-wiz-v">' . esc_html( $godziny_out ) . '</span></div>';
		}
		$rows_html .= '<div class="dp-wiz-row"><span class="dp-wiz-k">NFZ</span><span class="dp-wiz-v">' . ( $is_nfz ? 'tak — umowa z NFZ' : 'brak potwierdzonej umowy' ) . '</span></div>';

		$decl        = get_post_meta( $post_id, 'dp_services_declared', true );
		$decl        = is_array( $decl ) ? $decl : array();
		$decl_labels = array();
		foreach ( $decl as $dk ) {
			$dk = dp_wiz01_canon( $dk );
			if ( isset( $catalog[ $dk ] ) && ! in_array( $catalog[ $dk ], $decl_labels, true ) ) {
				$decl_labels[] = $catalog[ $dk ];
			}
		}
		if ( empty( $decl_labels ) ) {
			$spec_txt = dp_wiz01_field( $content, array( 'Specjalizacje', 'Zakres zabiegów' ) );
			if ( $spec_txt !== '' ) {
				foreach ( preg_split( '/[,;]+/', $spec_txt ) as $sp ) {
					$sk = dp_wiz01_canon( trim( $sp ) );
					if ( isset( $catalog[ $sk ] ) && ! in_array( $catalog[ $sk ], $decl_labels, true ) ) {
						$decl_labels[] = $catalog[ $sk ];
					}
				}
			}
		}
		if ( ! empty( $decl_labels ) ) {
			$rows_html .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Zakres</span><span class="dp-wiz-v">' . esc_html( implode( ', ', $decl_labels ) ) . '</span></div>';
		}

		$eq_map = array( 'cbct' => 'CBCT / tomograf', 'rtg' => 'RTG na miejscu', 'mikroskop' => 'Mikroskop', 'lampa' => 'Lampa / oświetlenie', 'skaler' => 'Skaler ultradźwiękowy', 'sedacja' => 'Sedacja / znieczulenie' );
		$eq     = get_post_meta( $post_id, 'dp_equipment', true );
		$eq     = is_array( $eq ) ? $eq : array();
		$eq_out = array();
		foreach ( $eq as $ek ) {
			$ek = sanitize_key( $ek );
			if ( isset( $eq_map[ $ek ] ) && ! in_array( $eq_map[ $ek ], $eq_out, true ) ) {
				$eq_out[] = $eq_map[ $ek ];
			}
		}
		if ( ! empty( $eq_out ) ) {
			$rows_html .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Sprzęt</span><span class="dp-wiz-v">' . esc_html( implode( ', ', $eq_out ) ) . '</span></div>';
		}

		$price_html = '';
		if ( ! empty( $rows ) ) {
			$price_html .= '<h3 class="dp-wiz-h3">Ceny zabiegów' . ( $is_partner ? ' (z rabatem DentPilot)' : '' ) . '</h3><div class="dp-wiz-prices">';
			foreach ( $rows as $r ) {
				$range = '';
				if ( $r['min'] !== null && $r['max'] !== null && (int) $r['max'] > (int) $r['min'] ) {
					$range = (int) $r['min'] . '–' . (int) $r['max'] . ' zł';
				} elseif ( $r['min'] !== null ) {
					$range = 'od ' . (int) $r['min'] . ' zł';
				} elseif ( $r['max'] !== null ) {
					$range = 'do ' . (int) $r['max'] . ' zł';
				}
				$line = '<span class="dp-wiz-svc">' . esc_html( $r['label'] ) . '</span> <strong>' . esc_html( $range ) . '</strong>';
				if ( $r['discount'] > 0 && $r['after'] !== null ) {
					$line .= ' <span class="dp-wiz-tag">z DentPilot &minus;' . (int) $r['discount'] . '%: <strong>' . (int) $r['after'] . ' zł</strong></span>';
				} elseif ( $r['discount'] > 0 ) {
					$line .= ' <span class="dp-wiz-tag">z DentPilot &minus;' . (int) $r['discount'] . '%</span>';
				}
				$price_html .= '<div class="dp-wiz-prow">' . $line . '</div>';
			}
			$price_html .= '<p class="dp-wiz-note">Ceny orientacyjne — ostateczna cena po badaniu w gabinecie. Rabat DentPilot udziela gabinet pacjentom, którzy przyszli z DentPilot (program partnerski).</p></div>';
		}

		$leftover   = dp_wiz01_clean_content( $content );
		$extra_html = $leftover !== '' ? '<div class="dp-wiz-extra">' . wpautop( esc_html( $leftover ) ) . '</div>' : '';
		$manage_url = home_url( '/zarzadzaj-gabinetem/?gabinet=' . rawurlencode( $post->post_name ) );

		$out  = '<style>
		.dp-wiz{margin:18px 0;font-family:inherit;color:#0f2a44}
		.dp-wiz-badges{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
		.dp-wiz-badge{display:inline-block;font-size:12px;font-weight:700;padding:4px 9px;border-radius:999px;line-height:1.4}
		.dp-wiz-ok{background:#dcfce7;color:#166534}
		.dp-wiz-grey{background:#f1f5f9;color:#475569;font-weight:600}
		.dp-wiz-partner{background:#ede9fe;color:#5b21b6}
		.dp-wiz-disc{background:#fef3c7;color:#92400e}
		.dp-wiz-nfz{background:#dcfce7;color:#166534}
		.dp-wiz-slot{background:#e0f2fe;color:#075985}
		.dp-wiz-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px 18px;margin-bottom:12px}
		.dp-wiz-row{display:flex;gap:10px;padding:5px 0;border-bottom:1px solid #f1f5f9;font-size:15px}
		.dp-wiz-row:last-child{border-bottom:0}
		.dp-wiz-k{min-width:86px;color:#64748b;font-weight:600;font-size:13px;text-transform:uppercase;letter-spacing:.02em;padding-top:2px}
		.dp-wiz-v{flex:1}
		.dp-wiz-v a{color:#0284c7;text-decoration:none;font-weight:600}
		.dp-wiz-h3{margin:0 0 8px;font-size:16px}
		.dp-wiz-prow{padding:4px 0;font-size:14px;border-bottom:1px dashed #e2e8f0}
		.dp-wiz-prow:last-of-type{border-bottom:0}
		.dp-wiz-svc{color:#334155}
		.dp-wiz-tag{display:inline-block;background:#fffbeb;border:1px solid #f59e0b;color:#92400e;font-weight:700;font-size:12px;padding:2px 7px;border-radius:6px;margin-left:6px}
		.dp-wiz-note{margin:8px 0 0;font-size:12px;color:#64748b}
		.dp-wiz-foot{display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center;font-size:12.5px;color:#64748b;margin-top:6px}
		.dp-wiz-manage{color:#0284c7;font-weight:700;text-decoration:none}
		.dp-wiz-extra{margin-top:10px;font-size:14px;color:#334155}
		</style>';

		$out .= '<div class="dp-wiz">';
		$out .= '<div class="dp-wiz-badges">' . implode( '', $badges ) . '</div>';
		$out .= '<div class="dp-wiz-card">' . $rows_html . '</div>';
		if ( $price_html !== '' ) {
			$out .= '<div class="dp-wiz-card">' . $price_html . '</div>';
		}
		$out .= $extra_html;
		$out .= '<div class="dp-wiz-foot"><span>' . ( $claimed ? 'Dane potwierdzone przez gabinet.' : 'Dane z rejestru publicznego (RPWDL/OSM) — potwierdź telefonicznie przed wizytą.' ) . '</span>';
		$out .= '<a class="dp-wiz-manage" href="' . esc_url( $manage_url ) . '" rel="nofollow">' . ( $claimed ? 'Zarządzaj wizytówką' : 'Zarządzaj / uzupełnij wizytówkę' ) . ' →</a></div>';
		$out .= '</div>';
		$out .= dp_wiz01_booking_html( $post_id );

		return $out;
	}
}

if ( ! function_exists( 'dp_wiz01_booking_html' ) ) {
	/** v1.3 (v0.13): „Umów wizytę” — zgłoszenie do gabinetu (AJAX `dp_booking_submit` w DP-BOOK-01). */
	function dp_wiz01_booking_html( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		$nonce  = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'dp_booking' ) : '';
		$ajax   = function_exists( 'admin_url' ) ? admin_url( 'admin-ajax.php' ) : '/wp-admin/admin-ajax.php';
		$ai_url = home_url( '/analiza-ai/' );
		$html   = '<div class="dp-wiz-card" id="umow">';
		$html  .= '<h3 class="dp-wiz-h3">Umów wizytę</h3>';
		$html  .= '<p class="dp-wiz-note" style="margin:0 0 10px;">Zostaw numer — gabinet otrzyma zgłoszenie i oddzwoni. Numer telefonu gabinetu nie jest publikowany, żeby zapytanie trafiło przez DentPilot.</p>';
		$html  .= '<form class="dp-book-form" data-ajax="' . esc_url( $ajax ) . '" data-nonce="' . esc_attr( $nonce ) . '" data-slug="' . esc_attr( $post->post_name ) . '">';
		$html  .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Imię *</span><span class="dp-wiz-v"><input type="text" name="dp_b_name" required maxlength="80" style="width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:8px;"></span></div>';
		$html  .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Telefon *</span><span class="dp-wiz-v"><input type="tel" name="dp_b_phone" required maxlength="24" style="width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:8px;"></span></div>';
		$html  .= '<div class="dp-wiz-row"><span class="dp-wiz-k">E-mail</span><span class="dp-wiz-v"><input type="email" name="dp_b_email" maxlength="120" style="width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:8px;"></span></div>';
		$html  .= '<div class="dp-wiz-row"><span class="dp-wiz-k">Termin</span><span class="dp-wiz-v"><input type="text" name="dp_b_note" maxlength="120" placeholder="np. w tym tygodniu po 16:00" style="width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:8px;"></span></div>';
		$html  .= '<div class="dp-wiz-row" style="border-bottom:0;"><span class="dp-wiz-k">Pole techniczne</span><span class="dp-wiz-v"><input type="text" name="dp_form_hp" tabindex="-1" autocomplete="off" style="display:none;"></span></div>';
		$html  .= '<label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#334155;margin:8px 0;"><input type="checkbox" name="dp_b_consent" value="1" required> Zgadzam się na przekazanie mojego imienia i numeru telefonu wybranemu gabinetowi w celu oddzwonienia (zgoda na kontakt).</label>';
		$html  .= '<p style="margin:10px 0 0;"><button type="submit" style="background:#0284c7;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:700;cursor:pointer;">Wyślij zgłoszenie</button></p>';
		$html  .= '<p class="dp-book-msg" style="margin:8px 0 0;font-weight:700;color:#166534;"></p>';
		$html  .= '</form>';
		$html  .= '<p class="dp-wiz-note">Chcesz przyspieszyć? <a href="' . esc_url( $ai_url ) . '" style="font-weight:700;color:#0284c7;">Zrób analizę AI</a> i wyślij gabinetowi kompletne dossier (wywiad + nagranie) — gabinet oddzwoni z gotową wyceną.</p>';
		$html  .= '</div>';
		$js     = '<script>(function(){document.querySelectorAll(".dp-book-form").forEach(function(f){if(f.dataset.bound){return;}f.dataset.bound="1";f.addEventListener("submit",function(ev){ev.preventDefault();var msg=f.querySelector(".dp-book-msg");var fd=new FormData(f);fd.append("action","dp_booking_submit");fd.append("nonce",f.dataset.nonce);fd.append("dp_gabinet_slug",f.dataset.slug);msg.textContent="Wysyłam…";fetch(f.dataset.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){if(j&&j.success&&j.data&&j.data.msg){msg.style.color="#166534";msg.textContent=j.data.msg;f.querySelectorAll("input,button").forEach(function(el){if(el.name!=="dp_form_hp"){el.disabled=true;}});}else{msg.style.color="#b91c1c";msg.textContent=(j&&j.data&&j.data.msg)?j.data.msg:"Nie udało się wysłać zgłoszenia.";}}).catch(function(){msg.style.color="#b91c1c";msg.textContent="Błąd połączenia — spróbuj ponownie.";});});});})();</script>';
		return $html . $js;
	}
}

if ( ! function_exists( 'dp_wiz01_content_filter' ) ) {
	function dp_wiz01_content_filter( $content ) {
		if ( is_admin() || ! is_singular( 'placowka' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return $content;
		}
		$html = dp_wiz01_render( $post_id );
		return $html !== '' ? $html : $content;
	}
}
add_filter( 'the_content', 'dp_wiz01_content_filter', 20 );





