<?php
/**
 * DP-LIST-01: Lista gabinetów i nowoczesny panel filtrów (v7.12 - odstęp w wierszach usług, cena zawsze do prawej, krótkie przyciski stopki w jednej linii)
 * v7.12 (v0.13.4): wiersz usługi na flex z `gap:8px` (nazwa i cena się nie stykają); cena bez rabatu też do prawej; stopka: „Dojazd”, „Umów wizytę”, „Edytuj” w jednej linii.
 * v7.9 (v0.13): karty bez badge weryfikacji i programu partnerskiego; wiersz usługi: „od X zł” + chip „z DentPilot −Y%” (bez ceny po rabacie);
 *       zebra wierszy usług; stopka cen: „Ceny minimalne gabinetu” dla przejętych (regionalne dla nieprzejętych); link „Umów wizytę” → wizytówka#umow.
 * v7.8 (v0.12.2): kolejność źródeł usług: `dp_services_declared` → `specjalizacje` → `zakres_zabiegow` → treść (backfill działa na filtrach);
 *       karty: scalanie wariantów podrzędnych (endodoncja_mikroskopowa → endodoncja itd.) i priorytet kolejności usług.
 * Zmiany v7: flagi godzin (HH:MM + H.MM), data-niedziela, NFZ z post_content dla nieprzejętych,
 * poprawione parsowanie cen (Cena <klucz> od), pomijanie nieznanych specjalizacji.
 * v7.1: dp_list_parse_spec_list (odporność na puste/śmieciowe meta SCF specjalizacje).
 * v7.2: funkcja główna przemianowana na dp_render_gabinetow_v7 + guard function_exists
 *       (zapobiega "Cannot redeclare" przy starym snippecie DP-LIST-01 v6).
 * v7.6: badge'y weryfikacji i programu partnerskiego (usunięte w v7.9) + rabat DentPilot z `cennik_widelki`, ceny z cennik_widelki po przejęciu,
 *       telefon z meta `telefon` (wycofane w v7.7 — telefon ukryty).
 * v7.7 (v0.11): kolejność kart — gabinety w programie partnerskim najpierw (alfabetycznie), potem pozostałe;
 *       godziny sklejane (Pn–Pt / Sb / Nd); numer telefonu ukryty (kontakt przez DentPilot); tag rabatu przy cenie usługi.
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'dp_list_extract_content_field' ) ) {
	function dp_list_extract_content_field( $content, $labels ) {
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

if ( ! function_exists( 'dp_list_plural_placowka' ) ) {
	function dp_list_plural_placowka( $n ) {
		$n = abs( (int) $n );
		if ( $n === 1 ) {
			return 'placówka';
		}
		$mod10  = $n % 10;
		$mod100 = $n % 100;
		if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
			return 'placówki';
		}
		return 'placówek';
	}
}

if ( ! function_exists( 'dp_list_normalize_hours_text' ) ) {
	function dp_list_normalize_hours_text( $hours_text ) {
		$txt = mb_strtolower( trim( (string) $hours_text ), 'UTF-8' );
		$txt = preg_replace( '/(?<!\d)(\d{1,2})[.,](\d{2})(?!\d)/u', '$1:$2', $txt );
		return $txt;
	}
}

if ( ! function_exists( 'dp_list_pick_flag' ) ) {
	function dp_list_pick_flag( $meta_val, $inferred_val, $prefer_meta ) {
		$meta_val = (string) $meta_val;
		$has_meta = ( $meta_val === '1' || $meta_val === '0' );
		if ( $prefer_meta && $has_meta ) {
			return $meta_val;
		}
		if ( $inferred_val === '1' ) {
			return '1';
		}
		return $has_meta ? $meta_val : (string) $inferred_val;
	}
}

if ( ! function_exists( 'dp_list_parse_spec_list' ) ) {
	function dp_list_parse_spec_list( $raw, $services_map ) {
		$out = array();
		if ( is_string( $raw ) && $raw !== '' ) {
			if ( is_serialized( $raw ) ) {
				$maybe = @unserialize( $raw );
				$raw   = is_array( $maybe ) ? $maybe : explode( ',', $raw );
			} else {
				$raw = explode( ',', $raw );
			}
		}
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $token ) {
			$k = sanitize_key( (string) $token );
			if ( $k !== '' && isset( $services_map[ $k ] ) && ! in_array( $k, $out, true ) ) {
				$out[] = $k;
			}
		}
		return $out;
	}
}
if ( ! function_exists( 'dp_list_parse_widelki' ) ) {
	/**
	 * v7.6: parsuje `cennik_widelki` (JSON: service,min,max,discount) -> kanoniczne klucze usług.
	 * Zwraca array key => array( 'min' => int|null, 'max' => int|null, 'discount' => int ).
	 */
	function dp_list_parse_widelki( $raw ) {
		$out = array();
		$decoded = is_string( $raw ) && $raw !== '' ? json_decode( $raw, true ) : ( is_array( $raw ) ? $raw : null );
		if ( ! is_array( $decoded ) ) {
			return $out;
		}
		$aliases = array(
			'zachowawczy'             => 'zachowawcza',
			'stomatologia_ogolna'     => 'zachowawcza',
			'konsultacja'             => 'zachowawcza',
			'endodoncja_mikroskopowa' => 'endodoncja',
			'ortodoncja_nakladkowa'   => 'ortodoncja',
			'estetyka_licowki'        => 'estetyczna',
			'wybielanie'              => 'estetyczna',
		);
		foreach ( $decoded as $row ) {
			if ( ! is_array( $row ) || empty( $row['service'] ) ) {
				continue;
			}
			$key = sanitize_key( (string) $row['service'] );
			if ( isset( $aliases[ $key ] ) ) {
				$key = $aliases[ $key ];
			}
			if ( $key === '' ) {
				continue;
			}
			$min  = ( isset( $row['min'] ) && $row['min'] !== '' && $row['min'] !== null ) ? max( 0, (int) $row['min'] ) : null;
			$max  = ( isset( $row['max'] ) && $row['max'] !== '' && $row['max'] !== null ) ? max( 0, (int) $row['max'] ) : null;
			$disc = isset( $row['discount'] ) ? (int) $row['discount'] : 0;
			if ( ! in_array( $disc, array( 0, 3, 5, 10 ), true ) ) {
				$disc = 0;
			}
			$out[ $key ] = array( 'min' => $min, 'max' => $max, 'discount' => $disc );
		}
		return $out;
	}
}



if ( ! function_exists( 'dp_list_infer_hours_flags' ) ) {
	function dp_list_infer_hours_flags( $hours_text ) {
		$flags = array(
			'f247'      => '0',
			'weekend'   => '0',
			'niedziela' => '0',
			'do16'      => '0',
			'do18'      => '0',
			'do20'      => '0',
			'do22'      => '0',
		);
		$txt = dp_list_normalize_hours_text( $hours_text );
		if ( $txt === '' ) {
			return $flags;
		}

		if ( preg_match( '/24\s*\/\s*7|cał(?:ą|a)\s+dob(?:ę|e)|\b24\s*h\b/u', $txt ) ) {
			return array(
				'f247'      => '1',
				'weekend'   => '1',
				'niedziela' => '1',
				'do16'      => '1',
				'do18'      => '1',
				'do20'      => '1',
				'do22'      => '1',
			);
		}

		$segments = preg_split( '/[,;]+/', $txt );
		$closed   = '/zamkni|nieczyn|wolne|brak\s+zaj/iu';
		foreach ( (array) $segments as $seg ) {
			$has_time = (bool) preg_match( '/\d{1,2}\s*:\s*[0-5]\d/', $seg );
			if ( ! $has_time ) {
				continue;
			}
			if ( preg_match( '/\b(?:sb|sob|sobot\w*)\b/u', $seg ) && ! preg_match( $closed, $seg ) ) {
				$flags['weekend'] = '1';
			}
			if ( preg_match( '/\b(?:nd|niedz|niedziel\w*)\b/u', $seg ) && ! preg_match( $closed, $seg ) ) {
				$flags['weekend']   = '1';
				$flags['niedziela'] = '1';
			}
		}
		if ( strpos( $txt, 'weekend' ) !== false && ! preg_match( '/weekend[^,;]*(?:zamkni|nieczyn)/u', $txt ) ) {
			$flags['weekend'] = '1';
		}

		if ( preg_match( '/\b(1[6-9]|2[0-3])\s*:\s*[0-5]\d\b/', $txt ) ) {
			$flags['do16'] = '1';
		}
		if ( preg_match( '/\b(1[8-9]|2[0-3])\s*:\s*[0-5]\d\b/', $txt ) ) {
			$flags['do18'] = '1';
		}
		if ( preg_match( '/\b(2[0-3])\s*:\s*[0-5]\d\b/', $txt ) ) {
			$flags['do20'] = '1';
		}
		if ( preg_match( '/\b(2[2-3])\s*:\s*[0-5]\d\b/', $txt ) ) {
			$flags['do22'] = '1';
		}
		if ( preg_match( '/[–\-]\s*(?:0[0-5])\s*:\s*[0-5]\d\b/u', $txt ) ) {
			$flags['do16'] = '1';
			$flags['do18'] = '1';
			$flags['do20'] = '1';
			$flags['do22'] = '1';
		}

		return $flags;
	}
}

if ( ! function_exists( 'dp_list_compact_hours' ) ) {
	/** v7.7: skleja dni o tych samych godzinach (Pn..Pt → „pn-pt: 08:00-18:00”, Sb / Nd osobno). */
	function dp_list_compact_hours( $text ) {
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

if ( ! function_exists( 'dp_format_bulletproof_hours' ) ) {
	function dp_format_bulletproof_hours( $hours_text ) {
		$txt = dp_list_compact_hours( $hours_text );

		if ( $txt === '' || mb_stripos( $txt, 'zamknięcie' ) !== false || mb_strpos( $txt, ':' ) === false ) {
			return 'Pn–Pt: 08:00–18:00';
		}

		if ( preg_match( '/24\s*\/\s*7|cał(?:ą|a)\s+dob(?:ę|e)|\b24\s*h\b/iu', $txt ) ) {
			return '<span style="color:#16a34a; font-weight:700;">Czynne 24/7</span>';
		}

		$pretty = dp_list_normalize_hours_text( $txt );
		$days   = array(
			'pn'    => 'Pn',
			'wt'    => 'Wt',
			'sr'    => 'Śr',
			'czw'   => 'Czw',
			'pt'    => 'Pt',
			'sb'    => 'Sb',
			'sob'   => 'Sob',
			'niedz' => 'Niedz',
			'nd'    => 'Nd',
		);
		/* v7.7: zakresy dni (np. pn-pt, wt-pt) → „Pn–Pt” */
		$pretty = preg_replace_callback(
			'/\b([a-z]+)\s*-\s*([a-z]+)\b/u',
			function ( $m ) use ( $days ) {
				if ( isset( $days[ $m[1] ], $days[ $m[2] ] ) ) {
					return $days[ $m[1] ] . '–' . $days[ $m[2] ];
				}
				return $m[0];
			},
			$pretty
		);
		$pretty = preg_replace_callback(
			'/\b(pn|wt|sr|czw|pt|sb|sob|niedz|nd)\b/u',
			function ( $m ) use ( $days ) {
				return isset( $days[ $m[1] ] ) ? $days[ $m[1] ] : $m[1];
			},
			$pretty
		);
		$pretty = preg_replace( '/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/u', '$1–$2', $pretty );
		return esc_html( $pretty );
	}
}

add_shortcode( 'dentpilot_lista_gabinetow', 'dp_render_gabinetow_v7' );

if ( ! function_exists( 'dp_render_gabinetow_v7' ) ) {
function dp_render_gabinetow_v7( $atts ) {
	$atts        = shortcode_atts( array( 'miasto' => '', 'limit' => -1 ), $atts, 'dentpilot_lista_gabinetow' );
	$miasto_attr = trim( sanitize_text_field( $atts['miasto'] ) );
	$slug_arg    = $miasto_attr !== '' ? sanitize_title( $miasto_attr ) : '';
	$ctx_post    = get_post();
	if ( ! $ctx_post ) {
		$ctx_post = get_queried_object();
	}
	if ( $slug_arg === '' && $ctx_post && ! empty( $ctx_post->post_name ) ) {
		$slug_arg = sanitize_title( $ctx_post->post_name );
	}
	$term = $slug_arg !== '' ? get_term_by( 'slug', $slug_arg, 'miasto' ) : false;
	if ( ! $term && $miasto_attr !== '' ) {
		$term = get_term_by( 'name', $miasto_attr, 'miasto' );
	}
	$term_ok    = ( $term && ! is_wp_error( $term ) );
	$city_label = $term_ok ? $term->name : ( $miasto_attr !== '' ? ucfirst( $miasto_attr ) : ucfirst( str_replace( '-', ' ', $slug_arg ) ) );
	if ( $city_label === '' ) {
		$city_label = 'brak danych';
	}
	$args = array(
		'post_type'      => 'placowka',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $atts['limit'],
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	$q     = null;
	$total = 0;
	if ( $term_ok ) {
		$args['tax_query'] = array(
			array(
				'taxonomy'         => 'miasto',
				'field'            => 'term_id',
				'terms'            => (int) $term->term_id,
				'include_children' => true,
			),
		);
		$q     = new WP_Query( $args );
		$total = (int) $q->found_posts;
	}
	$noun = dp_list_plural_placowka( $total );

	if ( ! $term_ok || $total === 0 ) {
		$msg   = $term_ok
			? 'Brak placówek w tej lokalizacji. Trwa aktywacja bazy — sprawdź inne miasto lub zgłoś swój gabinet.'
			: 'Nie znaleziono danych dla tej lokalizacji. Wybierz miasto z listy lub zgłoś swój gabinet.';
		$html  = '<div class="dp-wrap" id="dp-lista-box">';
		$html .= '<div class="dp-counter-bar"><div class="dp-counter-big"><span id="dp-cnt">0</span> <span id="dp-noun">placówek</span></div><div class="dp-counter-txt">miasto: <strong>' . esc_html( $city_label ) . '</strong></div></div>';
		$html .= '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px;color:#334155;">' . esc_html( $msg ) . ' <a href="' . esc_url( home_url( '/dla-gabinetow/' ) ) . '" style="color:#0284c7;font-weight:700;">Zgłoś gabinet</a></div>';
		$html .= '</div>';
		return $html;
	}

	$services_map = array(
		'zachowawcza'             => array( 'label' => 'Stomatologia zachowawcza', 'min' => 200, 'max' => 800, 'step' => 50, 'default' => 600, 'fallback_price' => 300 ),
		'zachowawczy'             => array( 'label' => 'Stomatologia zachowawcza', 'min' => 200, 'max' => 800, 'step' => 50, 'default' => 600, 'fallback_price' => 300 ),
		'stomatologia_ogolna'     => array( 'label' => 'Stomatologia zachowawcza', 'min' => 200, 'max' => 800, 'step' => 50, 'default' => 600, 'fallback_price' => 300 ),
		'endodoncja'              => array( 'label' => 'Endodoncja (Leczenie Kanałowe)', 'min' => 600, 'max' => 3000, 'step' => 100, 'default' => 2200, 'fallback_price' => 900 ),
		'endodoncja_mikroskopowa' => array( 'label' => 'Endodoncja mikroskopowa', 'min' => 800, 'max' => 3500, 'step' => 100, 'default' => 2500, 'fallback_price' => 1100 ),
		'chirurgia'               => array( 'label' => 'Chirurgia stomatologiczna', 'min' => 400, 'max' => 2500, 'step' => 100, 'default' => 1800, 'fallback_price' => 550 ),
		'periodontologia'         => array( 'label' => 'Periodontologia', 'min' => 300, 'max' => 2500, 'step' => 50, 'default' => 1200, 'fallback_price' => 500 ),
		'implantologia'           => array( 'label' => 'Implantologia', 'min' => 3000, 'max' => 8000, 'step' => 200, 'default' => 6000, 'fallback_price' => 4500 ),
		'protetyka'               => array( 'label' => 'Protetyka', 'min' => 1500, 'max' => 5000, 'step' => 200, 'default' => 4000, 'fallback_price' => 1800 ),
		'ortodoncja'              => array( 'label' => 'Ortodoncja', 'min' => 2000, 'max' => 12000, 'step' => 500, 'default' => 9000, 'fallback_price' => 2500 ),
		'ortodoncja_nakladkowa'   => array( 'label' => 'Ortodoncja nakładkowa (alignery)', 'min' => 4000, 'max' => 14000, 'step' => 500, 'default' => 10000, 'fallback_price' => 5000 ),
		'estetyczna'              => array( 'label' => 'Stomatologia estetyczna', 'min' => 600, 'max' => 3500, 'step' => 100, 'default' => 2600, 'fallback_price' => 650 ),
		'estetyka_licowki'        => array( 'label' => 'Stomatologia estetyczna / licówki', 'min' => 800, 'max' => 4000, 'step' => 100, 'default' => 3000, 'fallback_price' => 900 ),
		'wybielanie'              => array( 'label' => 'Wybielanie zębów', 'min' => 800, 'max' => 1800, 'step' => 100, 'default' => 1200, 'fallback_price' => 850 ),
		'higienizacja'            => array( 'label' => 'Higienizacja i profilaktyka', 'min' => 250, 'max' => 600, 'step' => 50, 'default' => 400, 'fallback_price' => 300 ),
		'stomatologia_dziecieca'  => array( 'label' => 'Stomatologia dziecięca', 'min' => 200, 'max' => 500, 'step' => 50, 'default' => 350, 'fallback_price' => 250 ),
		'diagnostyka_rtg_cbct'    => array( 'label' => 'Diagnostyka RTG', 'min' => 100, 'max' => 400, 'step' => 50, 'default' => 250, 'fallback_price' => 150 ),
		'sedacja_podtlenek'       => array( 'label' => 'Sedacja / leczenie w znieczuleniu', 'min' => 300, 'max' => 1500, 'step' => 50, 'default' => 600, 'fallback_price' => 500 ),
		'nagly_bol_dyzur'         => array( 'label' => 'Nagły ból / wizyty awaryjne', 'min' => 150, 'max' => 600, 'step' => 50, 'default' => 350, 'fallback_price' => 250 ),
	);

	$html  = '<div class="dp-wrap" id="dp-lista-box">';
	$html .= '<div class="dp-counter-bar"><div class="dp-counter-big"><span id="dp-cnt">' . esc_html( $total ) . '</span> <span id="dp-noun">' . esc_html( $noun ) . '</span></div><div class="dp-counter-txt">miasto: <strong>' . esc_html( $city_label ) . '</strong></div></div>';

	$html .= '<div class="dp-filter-bar">';
	$html .= '<div class="dp-top-search-row" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">';
	$html .= '<input type="search" id="dp-q" class="dp-input" placeholder="Szukaj gabinetu po nazwie lub adresie..." style="margin-bottom:0; flex:1; min-width:260px;">';
	$html .= '<label style="font-weight:700; color:#166534; background:#dcfce7; padding:8px 14px; border-radius:8px; display:flex; align-items:center; gap:6px; cursor:pointer;"><input type="checkbox" class="dp-cb" value="nfz" style="accent-color:#166534;"> Gabinet ma umowę z NFZ</label>';
	$html .= '</div>';

	$html .= '<div class="dp-panel-heading">Wybierz dziedzinę i sprawdź ceny:</div>';
	$html .= '<div class="dp-spec-bar" role="group" aria-label="Zabiegi">';
	$top_categories = array( 'zachowawcza', 'endodoncja', 'chirurgia', 'implantologia', 'protetyka', 'ortodoncja', 'estetyczna' );
    $html .= '<button type="button" class="dp-spec-btn is-active" data-service="all">Wszystkie zabiegi</button>';
    foreach ( $top_categories as $tc_key ) {
        if ( isset( $services_map[ $tc_key ] ) ) {
            $info = $services_map[ $tc_key ];
            $html .= '<button type="button" class="dp-spec-btn" data-service="' . esc_attr( $tc_key ) . '" data-min="' . esc_attr( $info['min'] ) . '" data-max="' . esc_attr( $info['max'] ) . '" data-step="' . esc_attr( $info['step'] ) . '" data-default="' . esc_attr( $info['default'] ) . '">' . esc_html( $info['label'] ) . '</button>';
        }
    }
    $html .= '</div>';

    $html .= '<div class="dp-sliders-grid">';
	$html .= '<div class="dp-slider-wrap"><div class="dp-slider-head"><span id="dp-price-label" style="font-size:15px; font-weight:700; color:#0f2a44;">Wybierz zabieg, aby filtrować po cenie</span><strong id="dp-price-val" style="color:#0284c7; font-size:16px;">—</strong></div><input type="range" id="dp-price-slider" min="200" max="800" value="600" step="50" class="dp-range" disabled></div>';
	$html .= '<div class="dp-slider-wrap"><div class="dp-slider-head"><span style="font-size:15px; font-weight:700; color:#0f2a44;">Maks. odległość gabinetu od Ciebie:</span><strong id="dp-dist-val" style="color:#0284c7; font-size:16px;">20 km</strong></div><input type="range" id="dp-dist-slider" min="1" max="30" value="20" step="1" class="dp-range"></div>';
	$html .= '</div>';
    $html .= '<p id="dp-geo-status" style="font-size:12px; color:#64748b; margin:-6px 0 12px 0;"></p>';

    $html .= '<div class="dp-panel-heading" style="margin-top:18px;">Godziny pracy gabinetów</div>';
	$html .= '<div class="dp-checks" style="margin-top:8px;">';
	$html .= '<label><input type="checkbox" class="dp-cb" value="do16"> Czynne do 16:00</label>';
	$html .= '<label><input type="checkbox" class="dp-cb" value="do18"> Czynne do 18:00</label>';
	$html .= '<label><input type="checkbox" class="dp-cb" value="do20"> Czynne do 20:00</label>';
	$html .= '<label><input type="checkbox" class="dp-cb" value="do22"> Czynne do 22:00</label>';
	$html .= '<label><input type="checkbox" class="dp-cb" value="weekend"> Czynne w soboty</label>';
	$html .= '<label><input type="checkbox" class="dp-cb" value="niedziela"> Czynne w niedziele</label>';
	$html .= '<label><input type="checkbox" class="dp-cb" value="f247"> 24/7</label>';
	$html .= '</div>';
	$html .= '</div>';

	if ( $q->have_posts() ) {
		$html .= '<div class="dp-grid" id="dp-grid">';
		/* v7.7: najpierw gabinety w programie partnerskim (alfabetycznie), potem pozostałe (alfabetycznie) */
		$partner_posts = array();
		$other_posts   = array();
		foreach ( $q->posts as $p_obj ) {
			if ( (string) get_post_meta( $p_obj->ID, 'dp_partner', true ) === '1' ) {
				$partner_posts[] = $p_obj;
			} else {
				$other_posts[] = $p_obj;
			}
		}
		foreach ( array_merge( $partner_posts, $other_posts ) as $p_obj ) {
			$pid     = (int) $p_obj->ID;
			$title   = get_the_title( $p_obj );
			$slug    = get_post_field( 'post_name', $pid );
			$content = get_post_field( 'post_content', $pid );

			// Adres z meta lub post_content
			$adres = trim( (string) get_post_meta( $pid, 'adres', true ) );
			if ( $adres === '' ) {
				$adres = dp_list_extract_content_field( $content, array( 'Adres' ) );
			}
			if ( $adres === '' ) {
				$adres = 'Adres weryfikowany w gabinecie';
			}

			// Godziny z meta lub post_content
			$godziny = trim( (string) get_post_meta( $pid, 'godziny_otwarcia', true ) );
			if ( $godziny === '' ) {
				$godziny = dp_list_extract_content_field( $content, array( 'Godziny', 'Godziny otwarcia' ) );
			}
			$clean_hours = dp_format_bulletproof_hours( $godziny );
			/* v7.7: numer telefonu ukryty — kontakt wyłącznie przez DentPilot (bez omijania systemu) */
			$telefon = '';
			$email   = dp_list_extract_content_field( $content, array( 'Email', 'E-mail' ) );
			$strona  = dp_list_extract_content_field( $content, array( 'Strona', 'WWW', 'Website' ) );

			// NFZ: dla nieprzejętych wizytówek priorytet ma post_content (import),
			// po przejęciu wizytówki (owner_email) – meta.
			$meta_nfz    = trim( (string) get_post_meta( $pid, 'nfz', true ) );
			$content_nfz = trim( (string) dp_list_extract_content_field( $content, array( 'NFZ', 'Umowa z NFZ' ) ) );
			$owner_email = trim( (string) get_post_meta( $pid, 'owner_email', true ) );
			if ( $owner_email !== '' && $meta_nfz !== '' ) {
				$raw_nfz = $meta_nfz;
			} elseif ( $content_nfz !== '' ) {
				$raw_nfz = $content_nfz;
			} elseif ( $meta_nfz !== '' ) {
				$raw_nfz = $meta_nfz;
			} else {
				$raw_nfz = trim( (string) get_post_meta( $pid, 'kontrakt_nfz', true ) );
			}
			$nfz_val = strtolower( trim( (string) $raw_nfz ) );
			$is_nfz  = ( $nfz_val === '1' || $nfz_val === 'true' || $nfz_val === 'tak' || $nfz_val === 'yes' || $nfz_val === 't' ) ? '1' : '0';

			/* v7.6 (E4.5): program partnerski + rabat DentPilot z cennik_widelki */
			$is_partner  = (string) get_post_meta( $pid, 'dp_partner', true ) === '1';
			$widelki     = dp_list_parse_widelki( get_post_meta( $pid, 'cennik_widelki', true ) );
			$widelki_use = ( $owner_email !== '' ) ? $widelki : array();
			$card_disc   = 0;
			$card_discs  = array();
			if ( $is_partner ) {
				foreach ( $widelki as $wkey => $wrow ) {
					if ( ! empty( $wrow['discount'] ) ) {
						$card_discs[ $wkey ] = (int) $wrow['discount'];
						if ( (int) $wrow['discount'] > $card_disc ) {
							$card_disc = (int) $wrow['discount'];
						}
					}
				}
			}

			$lat = floatval( get_post_meta( $pid, 'szerokosc_geo', true ) );
			$lon = floatval( get_post_meta( $pid, 'dlugosc_geo', true ) );

			// Ceny: po przejęciu wizytówki cennik_widelki (min) → meta cena_<klucz> → post_content "Cena <klucz> od" (+ zgodność wstecz)
			$prices_data  = array();
			$zach_keys    = array( 'zachowawcza', 'zachowawczy', 'stomatologia_ogolna' );
			$w_aliases    = array( 'zachowawczy' => 'zachowawcza', 'stomatologia_ogolna' => 'zachowawcza', 'konsultacja' => 'zachowawcza', 'endodoncja_mikroskopowa' => 'endodoncja', 'ortodoncja_nakladkowa' => 'ortodoncja', 'estetyka_licowki' => 'estetyczna', 'wybielanie' => 'estetyczna' );
			foreach ( $services_map as $sk => $sinfo ) {
				$p  = 0;
				$wk = isset( $w_aliases[ $sk ] ) ? $w_aliases[ $sk ] : $sk;
				if ( isset( $widelki_use[ $wk ] ) && ! empty( $widelki_use[ $wk ]['min'] ) ) {
					$p = floatval( $widelki_use[ $wk ]['min'] );
				}
				if ( $p <= 0 ) {
					$p = floatval( get_post_meta( $pid, 'cena_' . $sk, true ) );
				}
				if ( $p <= 0 ) {
					$labels = array(
						'Cena ' . $sk . ' od',
						'Cena ' . $sinfo['label'] . ' od',
						'Cena ' . $sk,
					);
					if ( in_array( $sk, $zach_keys, true ) ) {
						$labels[] = 'Cena konsultacja od';
						$labels[] = 'Cena wypełnienie od';
						$labels[] = 'Cena konsultacja';
						$labels[] = 'Cena wypełnienie';
					}
					if ( in_array( $sk, array( 'endodoncja', 'endodoncja_mikroskopowa' ), true ) ) {
						$labels[] = 'Cena kanałowe od';
						$labels[] = 'Cena kanałowe';
					}
					if ( in_array( $sk, array( 'estetyczna', 'estetyka_licowki', 'wybielanie', 'higienizacja' ), true ) ) {
						$labels[] = 'Cena bonding od';
						$labels[] = 'Cena bonding';
					}
					$parsed_p = dp_list_extract_content_field( $content, $labels );
					if ( is_numeric( $parsed_p ) && floatval( $parsed_p ) > 0 ) {
						$p = floatval( $parsed_p );
					}
				}
				if ( $p <= 0 && in_array( $sk, $zach_keys, true ) ) {
					$p = floatval( get_post_meta( $pid, 'cena_konsultacja_od', true ) );
				}
				if ( $p <= 0 ) {
					$p = floatval( $sinfo['fallback_price'] );
				}
				$prices_data[ $sk ] = $p;
			}

			/* v7.8 (v0.12.2): usługi z meta (backfill / formularz) mają pierwszeństwo; treść tylko fallback */
			$meta_decl     = get_post_meta( $pid, 'dp_services_declared', true );
			$meta_specs_1  = get_post_meta( $pid, 'specjalizacje', true );
			$meta_specs_2  = get_post_meta( $pid, 'zakres_zabiegow', true );
			$content_specs = dp_list_extract_content_field( $content, array( 'Specjalizacje' ) );
			$spec_sources  = array_values( array_filter( array( $meta_decl, $meta_specs_1, $meta_specs_2, $content_specs ), function ( $v ) { return ! empty( $v ); } ) );
			if ( empty( $spec_sources ) ) {
				$spec_sources = array( $content_specs );
			}
			$raw_specs = array();
			foreach ( $spec_sources as $spec_src ) {
				$keys = dp_list_parse_spec_list( $spec_src, $services_map );
				if ( ! empty( $keys ) ) {
					$raw_specs = $keys;
					break;
				}
			}
			if ( empty( $raw_specs ) ) {
        $raw_specs = array( 'zachowawcza' );
    }
    $service_keys = array();
    foreach ( (array) $raw_specs as $sp_key ) {
        $ck = sanitize_key( $sp_key );
        if ( $ck !== '' && isset( $services_map[ $ck ] ) && ! in_array( $ck, $service_keys, true ) ) {
            $service_keys[] = $ck;
        }
    }
    if ( empty( $service_keys ) ) {
        $service_keys = array( 'zachowawcza' );
    }
		/* v7.8: czytelny wyświetlacz — scal warianty podrzędne z usługą główną i ustaw kolejność */
		$parent_map = array(
			'zachowawczy'             => 'zachowawcza',
			'stomatologia_ogolna'     => 'zachowawcza',
			'endodoncja_mikroskopowa' => 'endodoncja',
			'ortodoncja_nakladkowa'   => 'ortodoncja',
			'estetyka_licowki'        => 'estetyczna',
			'wybielanie'              => 'estetyczna',
			'zachowawcza'             => 'zachowawcza',
		);
		$display_keys = array();
		foreach ( $service_keys as $sk0 ) {
			$pk = isset( $parent_map[ $sk0 ] ) ? $parent_map[ $sk0 ] : $sk0;
			if ( isset( $services_map[ $pk ] ) && ! in_array( $pk, $display_keys, true ) ) {
				$display_keys[] = $pk;
			}
		}
		$svc_prio = array( 'zachowawcza', 'endodoncja', 'chirurgia', 'periodontologia', 'higienizacja', 'implantologia', 'protetyka', 'ortodoncja', 'estetyczna', 'stomatologia_dzieciecka', 'diagnostyka_rtg_cbct', 'sedacja_podtlenek', 'nagly_bol_dyzur' );
		usort(
			$display_keys,
			function ( $a, $b ) use ( $svc_prio ) {
				$ia = array_search( $a, $svc_prio, true );
				$ib = array_search( $b, $svc_prio, true );
				$ia = false === $ia ? 99 : $ia;
				$ib = false === $ib ? 99 : $ib;
				return $ia <=> $ib;
			}
		);
		if ( empty( $display_keys ) ) {
			$display_keys = array( 'zachowawcza' );
		}

			$inferred    = dp_list_infer_hours_flags( $godziny );
			$prefer_meta = ( $owner_email !== '' );
			$m_247       = (string) get_post_meta( $pid, 'czy_24h', true );
			$m_wkd       = (string) get_post_meta( $pid, 'czynne_w_weekendy', true );
			$m_nied      = (string) get_post_meta( $pid, 'czynne_w_niedziele', true );
			$m_do16      = (string) get_post_meta( $pid, 'do_16', true );
			$m_do18      = (string) get_post_meta( $pid, 'do_18', true );
			$m_do20      = (string) get_post_meta( $pid, 'do_20', true );
			$m_do22      = (string) get_post_meta( $pid, 'do_22', true );

			$f247      = dp_list_pick_flag( $m_247, $inferred['f247'], $prefer_meta );
			$weekend   = dp_list_pick_flag( $m_wkd, $inferred['weekend'], $prefer_meta );
			$niedziela = dp_list_pick_flag( $m_nied, $inferred['niedziela'], $prefer_meta );
			$do16      = dp_list_pick_flag( $m_do16, $inferred['do16'], $prefer_meta );
			$do18      = dp_list_pick_flag( $m_do18, $inferred['do18'], $prefer_meta );
			$do20      = dp_list_pick_flag( $m_do20, $inferred['do20'], $prefer_meta );
			$do22      = dp_list_pick_flag( $m_do22, $inferred['do22'], $prefer_meta );

			$map_url    = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( trim( $title . ' ' . $adres ) );
			$manage_url = home_url( '/zarzadzaj-gabinetem/?gabinet=' . rawurlencode( $slug ) );
			$search_txt = mb_strtolower( $title . ' ' . $adres, 'UTF-8' );

			$data_attrs = 'data-txt="' . esc_attr( $search_txt ) . '" data-lat="' . esc_attr( $lat ) . '" data-lon="' . esc_attr( $lon ) . '" data-services="' . esc_attr( implode( ' ', $service_keys ) ) . '"';
			foreach ( $prices_data as $sk => $pv ) {
				$data_attrs .= ' data-price-' . esc_attr( $sk ) . '="' . esc_attr( $pv ) . '"';
			}
			$data_attrs .= ' data-f247="' . esc_attr( $f247 ) . '" data-weekend="' . esc_attr( $weekend ) . '" data-niedziela="' . esc_attr( $niedziela ) . '" data-do16="' . esc_attr( $do16 ) . '" data-do18="' . esc_attr( $do18 ) . '" data-do20="' . esc_attr( $do20 ) . '" data-do22="' . esc_attr( $do22 ) . '" data-nfz="' . esc_attr( $is_nfz ) . '"';

			$card_badges = '';
			if ( $is_nfz === '1' ) {
				$card_badges .= '<span style="background:#dcfce7; color:#166534; font-size:11px; font-weight:700; padding:3px 6px; border-radius:4px; white-space:nowrap;">Umowa z NFZ</span>';
			}
			/* v7.9 (v0.13): usunięte badge weryfikacji i programu partnerskiego — zostaje sam rabat (świadczy o programie) */
			if ( $is_partner && $card_disc > 0 ) {
				$card_badges .= '<span style="background:#fef3c7; color:#92400e; font-size:11px; font-weight:700; padding:3px 6px; border-radius:4px; white-space:nowrap;">z DentPilot nawet ' . (int) $card_disc . '% taniej</span>';
			}

			$html .= '<div class="dp-item" ' . $data_attrs . '>';
			$html .= '<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">';
			$html .= '<h3 style="margin:0;">' . esc_html( $title ) . '</h3>';
			if ( $card_badges !== '' ) {
				$html .= '<div style="display:flex;flex-wrap:wrap;gap:4px;justify-content:flex-end;">' . $card_badges . '</div>';
			}
			$html .= '</div>';

			$html .= '<p class="dp-meta"><strong>Adres:</strong> ' . esc_html( $adres ) . '</p>';
			$html .= '<p class="dp-meta"><strong>Godziny pracy:</strong> ' . $clean_hours . '</p>';
			if ( $telefon !== '' || $email !== '' || $strona !== '' ) {
				$html .= '<p class="dp-meta dp-contact">';
				if ( $telefon !== '' ) {
					$tel_href = preg_replace( '/[^0-9+]/', '', $telefon );
					$html    .= '<a href="' . esc_attr( 'tel:' . $tel_href ) . '">' . esc_html( $telefon ) . '</a>';
				}
				if ( $email !== '' ) {
					$html .= ( $telefon !== '' ? ' · ' : '' ) . '<a href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
				}
				if ( $strona !== '' ) {
					$html .= ( ( $telefon !== '' || $email !== '' ) ? ' · ' : '' ) . '<a href="' . esc_url( $strona ) . '" target="_blank" rel="noopener noreferrer">Strona WWW</a>';
				}
				$html .= '</p>';
			}

			$html .= '<div class="dp-services-list">';
			$count_items  = 0;
			$seen_service = array();
			foreach ( (array) $display_keys as $sp_key ) {
				$clean_key = sanitize_key( $sp_key );
				if ( $clean_key === '' || isset( $seen_service[ $clean_key ] ) || ! isset( $services_map[ $clean_key ] ) ) {
					continue;
				}
				$seen_service[ $clean_key ] = true;
				$s_label = $services_map[ $clean_key ]['label'];
				$s_price = isset( $prices_data[ $clean_key ] ) ? $prices_data[ $clean_key ] : $prices_data['zachowawcza'];
				$wk      = isset( $w_aliases[ $clean_key ] ) ? $w_aliases[ $clean_key ] : $clean_key;
				$s_disc  = ( $is_partner && isset( $card_discs[ $wk ] ) ) ? (int) $card_discs[ $wk ] : 0;
				/* v7.12: wiersz na flex z odstępem 8 px; nazwa po lewej, cena (+ rabat) w osobnych liniach po prawej */
				$row_bg = ( $count_items % 2 === 0 ) ? '#eef2f7' : '#f8fafc';
				$html  .= '<div class="dp-service-row" style="background:' . $row_bg . ';padding:6px 8px;border-radius:6px;display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">';
				$html  .= '<span class="dp-serv-name" style="flex:1 1 auto;min-width:0;padding-right:8px;text-align:left;">' . esc_html( $s_label ) . '</span>';
				$html  .= '<span style="flex:0 0 auto;text-align:right;">';
				$html  .= '<span class="dp-serv-price" style="display:block;color:#0284c7; font-weight:700;white-space:nowrap;text-align:right;">od ' . intval( $s_price ) . ' zł</span>';
				if ( $s_disc > 0 && intval( $s_price ) > 0 ) {
					$html .= '<span style="display:block;color:#b45309;font-weight:700;white-space:nowrap;text-align:right;">z DentPilot ' . $s_disc . '% taniej</span>';
				}
				$html .= '</span></div>';
				$count_items++;
				if ( $count_items >= 3 ) {
					break;
				}
			}
			if ( $count_items === 0 ) {
				$s_price = isset( $prices_data['zachowawcza'] ) ? $prices_data['zachowawcza'] : $services_map['zachowawcza']['fallback_price'];
				$html   .= '<div class="dp-service-row"><span class="dp-serv-name">' . esc_html( $services_map['zachowawcza']['label'] ) . '</span><span class="dp-serv-price" style="color:#0284c7; font-weight:700;">od ' . intval( $s_price ) . ' zł</span></div>';
			}
			$price_note = ( $owner_email !== '' )
				? '* Ceny minimalne gabinetu (deklaracja gabinetu) — ostateczna cena po badaniu i indywidualnej diagnozie lekarskiej.'
				: '* Prezentowane ceny są orientacyjnymi stawkami minimalnymi w regionie i mogą ulec zmianie po konsultacji oraz indywidualnej diagnozie lekarskiej.';
			$html .= '<div class="dp-price-disclaimer">' . esc_html( $price_note ) . '</div>';
			$html .= '</div>';

			$single_url = get_permalink( $pid );
			$html .= '<p class="dp-meta dp-dist-line" style="display:none; color:#0284c7; font-weight:600; margin-top:4px;"></p>';
			$html .= '<div class="dp-foot" style="display:flex;justify-content:center;align-items:center;flex-wrap:nowrap;gap:6px;">';
			$html .= '<a class="dp-map-btn" style="text-align:center;white-space:nowrap;" href="' . esc_url( $map_url ) . '" target="_blank" rel="noopener noreferrer">Dojazd</a>';
			if ( $single_url ) {
				$html .= '<a class="dp-book-btn" style="text-align:center;white-space:nowrap;background:#0f172a;color:#fff;padding:7px 10px;border-radius:7px;text-decoration:none;font-size:13px;font-weight:700;" href="' . esc_url( $single_url . '#umow' ) . '">Umów wizytę</a>';
			}
			$html .= '<a class="dp-edit-link" style="text-align:center;white-space:nowrap;display:inline-block;background:transparent;border:1px solid #64748b;color:#334155;padding:7px 10px;border-radius:7px;text-decoration:none;font-size:13px;font-weight:600;" href="' . esc_url( $manage_url ) . '" rel="nofollow">Edytuj</a></div></div>';
		}
		wp_reset_postdata();
		$html .= '</div>';
		$html .= '<div style="text-align:center;margin:18px 0 4px;"><button type="button" id="dp-more" class="dp-more-btn" style="display:none;">Pokaż więcej placówek</button></div>';
	}
	$html .= '</div>';

	$html .= '<style>
		.dp-wrap{max-width:1160px;margin:0 auto}
		.dp-counter-bar{background:#0f172a;color:#fff;padding:16px 20px;border-radius:12px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:baseline;gap:10px}
		.dp-counter-big span#dp-cnt{font-size:2.2rem;font-weight:800;color:#38bdf8;margin-right:6px}
		.dp-filter-bar{background:#f8fafc;border:1px solid #e2e8f0;padding:18px;border-radius:14px;margin-bottom:20px}
		.dp-input{width:100%;max-width:420px;padding:10px 14px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:14px;font-size:15px}
		.dp-panel-heading{font-size:13.5px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:8px}
		.dp-spec-bar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
		.dp-spec-btn{padding:8px 14px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f2a44;cursor:pointer;font-weight:600;font-size:13.5px}
		.dp-spec-btn.is-active{background:#0284c7;border-color:#0284c7;color:#fff}
		.dp-sliders-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:16px;background:#fff;border:1px solid #e2e8f0;padding:14px;border-radius:10px}
		.dp-slider-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
		.dp-range{width:100%;cursor:pointer;accent-color:#0284c7}
		.dp-range:disabled{opacity:.45;cursor:not-allowed}
		.dp-checks{display:flex;flex-wrap:wrap;gap:10px 18px;font-size:14px;color:#1e293b}
		.dp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:14px}
		.dp-item{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:16px;display:flex;flex-direction:column;gap:6px}
		.dp-item h3{margin:0;font-size:.98rem;line-height:1.35;font-weight:700;color:#0f172a}
		.dp-meta{margin:0;font-size:.9rem;color:#334155}
		.dp-services-list{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;margin:6px 0;display:flex;flex-direction:column;gap:4px;}
		.dp-service-row{display:flex;justify-content:space-between;align-items:center;font-size:13px;}
		.dp-serv-name{color:#334155;font-weight:500;}
		.dp-price-disclaimer{font-size:10.5px;color:#64748b;margin-top:6px;border-top:1px dashed #cbd5e1;padding-top:4px;text-align:left;line-height:1.3;}
		.dp-foot{margin-top:auto;padding-top:10px;display:flex;justify-content:space-between;gap:8px}
		.dp-map-btn{background:#0284c7;color:#fff;padding:7px 12px;border-radius:7px;text-decoration:none;font-size:13px;font-weight:600}
		.dp-edit-link{font-size:.82rem;color:#64748b;text-decoration:none}
		.dp-contact a{color:#0284c7;text-decoration:none;font-weight:600}
		.dp-more-btn{background:#0284c7;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-size:14px;font-weight:700;cursor:pointer}
		@media(max-width:768px){.dp-sliders-grid{grid-template-columns:1fr}}
	</style>';

	$html .= '<script>
	(function(){
		var box=document.getElementById("dp-lista-box");
		if(!box)return;

		var q=box.querySelector("#dp-q"),
			cnt=box.querySelector("#dp-cnt"),
			noun=box.querySelector("#dp-noun"),
			tabBtns=box.querySelectorAll(".dp-spec-btn"),
			priceSlider=box.querySelector("#dp-price-slider"),
			priceVal=box.querySelector("#dp-price-val"),
			priceLabel=box.querySelector("#dp-price-label"),
			distSlider=box.querySelector("#dp-dist-slider"),
			distVal=box.querySelector("#dp-dist-val"),
			geoStatus=box.querySelector("#dp-geo-status"),
			moreBtn=box.querySelector("#dp-more"),
			cbs=box.querySelectorAll(".dp-cb"),
			items=box.querySelectorAll(".dp-item");

		var userLat=0, userLon=0, activeService="", PAGE_SIZE=24, shownLimit=PAGE_SIZE, matched=[];

		function calcDist(lat1, lon1, lat2, lon2){
			var R=6371, dLat=(lat2-lat1)*Math.PI/180, dLon=(lon2-lon1)*Math.PI/180;
			var a=Math.sin(dLat/2)*Math.sin(dLat/2)+Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLon/2)*Math.sin(dLon/2);
			return R*2*Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
		}

		if(navigator.geolocation){
			navigator.geolocation.getCurrentPosition(function(pos){
				userLat=pos.coords.latitude; userLon=pos.coords.longitude;
				if(geoStatus) geoStatus.textContent="Filtrowanie po odległości aktywne (Twoja lokalizacja).";
				run();
			}, function(){
				if(geoStatus) geoStatus.textContent="Filtrowanie po odległości niedostępne — zezwól przeglądarce na lokalizację (strona musi być na HTTPS).";
				run();
			});
		} else {
			if(geoStatus) geoStatus.textContent="Filtrowanie po odległości niedostępne w tej przeglądarce.";
			run();
		}

		function pl(n){
			if(n===1)return"placówka";var m10=n%10,m100=n%100;
			if(m10>=2&&m10<=4&&(m100<12||m100>14))return"placówki";
			return"placówek";
		}

		function run(reset){
			if(reset!==false) shownLimit=PAGE_SIZE;
			var t=(q?q.value:"").toLowerCase().trim(),
				maxDist=parseFloat(distSlider?distSlider.value:20),
				maxPrice=parseFloat(priceSlider?priceSlider.value:600),
				act=[];

			cbs.forEach(function(c){if(c.checked)act.push(c.value);});
			var n=0; matched=[];

			items.forEach(function(el){
				var ok=true;
				if(t && (el.getAttribute("data-txt")||"").indexOf(t)===-1) ok=false;

				var lat=parseFloat(el.getAttribute("data-lat"))||0,
					lon=parseFloat(el.getAttribute("data-lon"))||0,
					distLine=el.querySelector(".dp-dist-line");

				if(userLat!==0 && userLon!==0 && lat!==0 && lon!==0){
					var d=calcDist(userLat, userLon, lat, lon);
					if(d>maxDist) ok=false;
					if(distLine){
						distLine.textContent = "Odległość: " + d.toFixed(1) + " km";
						distLine.style.display = "";
					}
				} else {
					if(distLine) distLine.style.display = "none";
				}

				if(activeService){
				var groupMap={zachowawcza:["zachowawcza","zachowawczy","stomatologia_ogolna","periodontologia","higienizacja","stomatologia_dzieciecka","diagnostyka_rtg_cbct"],endodoncja:["endodoncja","endodoncja_mikroskopowa"],chirurgia:["chirurgia"],implantologia:["implantologia"],protetyka:["protetyka"],ortodoncja:["ortodoncja","ortodoncja_nakladkowa"],estetyczna:["estetyczna","estetyka_licowki","wybielanie"]};
				var allowed=groupMap[activeService]||[activeService];
				var svcList=(el.getAttribute("data-services")||"").split(/\s+/);
				var hasSvc=false;
				allowed.forEach(function(k){ if(svcList.indexOf(k)!==-1) hasSvc=true; });
				if(!hasSvc) ok=false;
				var price=parseFloat(el.getAttribute("data-price-"+activeService))||0;
				if(price > 0 && price > maxPrice) ok=false;
			}

				act.forEach(function(k){
					if(el.getAttribute("data-"+k)!=="1") ok=false;
				});

				el.style.display=ok?"":"none";
				if(ok){ n++; matched.push(el); }
			});
			matched.forEach(function(el,i){ if(i>=shownLimit) el.style.display="none"; });
			if(moreBtn){
				var rest=matched.length-shownLimit;
				if(rest>0){ moreBtn.style.display=""; moreBtn.textContent="Pokaż więcej placówek ("+rest+")"; }
				else { moreBtn.style.display="none"; }
			}

			if(cnt)cnt.textContent=String(n);
			if(noun)noun.textContent=pl(n);
		}

		function setPriceSliderEnabled(enabled, btn){
			if(!priceSlider) return;
			if(enabled && btn){
				var min=btn.getAttribute("data-min"), max=btn.getAttribute("data-max"), step=btn.getAttribute("data-step"), def=btn.getAttribute("data-default"), serviceName=btn.textContent;
				priceSlider.min=min; priceSlider.max=max; priceSlider.step=step; priceSlider.value=def;
				priceSlider.disabled=false;
				if(priceVal) priceVal.textContent=def+" zł";
				if(priceLabel) priceLabel.textContent="Maks. cena za usługę ("+serviceName+"):";
			} else {
				priceSlider.disabled=true;
				if(priceVal) priceVal.textContent="—";
				if(priceLabel) priceLabel.textContent="Wybierz zabieg, aby filtrować po cenie";
			}
		}
		tabBtns.forEach(function(b){
			b.addEventListener("click",function(){
				var svc=this.getAttribute("data-service")||"all";
				if(svc==="all"){
					activeService="";
					tabBtns.forEach(function(x){x.classList.remove("is-active");});
					this.classList.add("is-active");
					setPriceSliderEnabled(false, null);
					run();
					return;
				}
				tabBtns.forEach(function(x){x.classList.remove("is-active");});
				this.classList.add("is-active");
				activeService=svc;
				setPriceSliderEnabled(true, this);
				run();
			});
		});
		setPriceSliderEnabled(false, null);if(q) q.addEventListener("input",run);
		if(priceSlider) priceSlider.addEventListener("input",function(){ priceVal.textContent=this.value+" zł"; run(); });
		if(distSlider) distSlider.addEventListener("input",function(){ distVal.textContent=this.value+" km"; run(); });
		cbs.forEach(function(c){ c.addEventListener("change",run); });
		if(moreBtn) moreBtn.addEventListener("click",function(){ shownLimit+=PAGE_SIZE; run(false); });
		run();
	})();
	</script>';

	return $html;
}
}

