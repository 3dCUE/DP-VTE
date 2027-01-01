<?php
/**
 * DP-CLINIC-01: Panel kliniki (dashboard gabinetu) — token w linku, lista pacjentów z okresu, statystyki, CSV.
 * Shortcode: [dentpilot_panel_kliniki] na stronie /panel-kliniki/?gabinet=<slug>&k=<TOKEN>&okres=7|30|90
 * Liczniki: dp_stat_views / dp_stat_results / dp_stat_daily (aktualizowane przez dp_clinic01_bump z DP-WIZ-01 i DP-ENGINE-01).
 * Status docelowy: ACTIVE
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'DP_CLINIC01_VERSION' ) ) {
	define( 'DP_CLINIC01_VERSION', '1.1' );
}

if ( ! function_exists( 'dp_clinic01_period_days' ) ) {
	function dp_clinic01_period_days( $raw ) {
		$d = (int) $raw;
		return in_array( $d, array( 7, 30, 90 ), true ) ? $d : 30;
	}
}

if ( ! function_exists( 'dp_clinic01_status_label' ) ) {
	function dp_clinic01_status_label( $s ) {
		$map = array( 'nowe' => 'Nowe', 'w_kontakcie' => 'W kontakcie', 'umowione' => 'Umówione', 'odrzucone' => 'Odrzucone' );
		return isset( $map[ $s ] ) ? $map[ $s ] : 'Nowe';
	}
}

if ( ! function_exists( 'dp_clinic01_token' ) ) {
	function dp_clinic01_token( $post_id, $create = false ) {
		$t = (string) get_post_meta( $post_id, 'dp_clinic_token', true );
		if ( $t === '' && $create ) {
			$t = wp_generate_password( 32, false, false );
			update_post_meta( $post_id, 'dp_clinic_token', $t );
		}
		return $t;
	}
}

if ( ! function_exists( 'dp_clinic01_bump' ) ) {
	/** Zlicza wyświetlenie wizytówki (views) lub wyświetlenie w wynikach triage (results) + dziennik 60 dni. */
	function dp_clinic01_bump( $post_id, $key ) {
		$post_id = (int) $post_id;
		if ( ! $post_id || ! in_array( $key, array( 'views', 'results' ), true ) ) {
			return;
		}
		$views = (int) get_post_meta( $post_id, 'dp_stat_views', true );
		$res   = (int) get_post_meta( $post_id, 'dp_stat_results', true );
		if ( $key === 'views' ) {
			update_post_meta( $post_id, 'dp_stat_views', $views + 1 );
		} else {
			update_post_meta( $post_id, 'dp_stat_results', $res + 1 );
		}
		$daily = get_post_meta( $post_id, 'dp_stat_daily', true );
		$daily = is_array( $daily ) ? $daily : array();
		$day   = current_time( 'Y-m-d' );
		if ( ! isset( $daily[ $day ] ) || ! is_array( $daily[ $day ] ) ) {
			$daily[ $day ] = array( 'views' => 0, 'results' => 0 );
		}
		$daily[ $day ][ $key ] = (int) ( isset( $daily[ $day ][ $key ] ) ? $daily[ $day ][ $key ] : 0 ) + 1;
		if ( count( $daily ) > 60 ) {
			ksort( $daily );
			$daily = array_slice( $daily, -60, null, true );
		}
		update_post_meta( $post_id, 'dp_stat_daily', $daily );
	}
}

if ( ! function_exists( 'dp_clinic01_leads' ) ) {
	function dp_clinic01_leads( $clinic_id, $days ) {
		$days  = dp_clinic01_period_days( $days );
		$after = date( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - $days * DAY_IN_SECONDS );
		$q     = new WP_Query(
			array(
				'post_type'      => 'dp_lead',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'date_query'     => array(
					array(
						'after'     => $after,
						'inclusive' => true,
					),
				),
				'meta_query'     => array(
					array(
						'key'     => 'dp_clinic_id',
						'value'   => (int) $clinic_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		return $q->posts;
	}
}

if ( ! function_exists( 'dp_clinic01_row' ) ) {
	function dp_clinic01_row( $lead ) {
		$id      = (int) $lead->ID;
		$type    = (string) get_post_meta( $id, 'dp_booking', true ) === '1' ? 'Umów wizytę' : 'Dossier';
		$service = (string) get_post_meta( $id, 'dp_service', true );
		if ( $service === '' ) {
			$service = '—';
		}
		$dossier_url = '';
		$tok         = (string) get_post_meta( $id, 'dp_dossier_token', true );
		if ( $tok !== '' ) {
			$dossier_url = home_url( '/panel-gabinetu/?lead=' . $id . '&t=' . rawurlencode( $tok ) );
		}
		return array(
			'id'      => $id,
			'date'    => get_the_date( 'Y-m-d H:i', $lead ),
			'type'    => $type,
			'name'    => (string) get_post_meta( $id, 'dp_contact_name', true ),
			'phone'   => (string) get_post_meta( $id, 'dp_contact_phone', true ),
			'service' => $service,
			'status'  => dp_clinic01_status_label( (string) get_post_meta( $id, 'dp_status', true ) ),
			'disc'    => (int) get_post_meta( $id, 'dp_partner_discount', true ),
			'note'    => (string) get_post_meta( $id, 'dp_booking_note', true ),
			'url'     => $dossier_url,
		);
	}
}

add_filter( 'wp_robots', 'dp_clinic01_robots' );
function dp_clinic01_robots( $robots ) {
	if ( isset( $_GET['gabinet'], $_GET['k'] ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

if ( ! function_exists( 'dp_clinic01_csv' ) ) {
	function dp_clinic01_csv( $rows ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="pacjenci-dentpilot.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'Data', 'Typ', 'Imię', 'Telefon', 'Usługa', 'Status', 'Rabat %', 'Notatka' ) );
		foreach ( (array) $rows as $r ) {
			fputcsv( $out, array( $r['date'], $r['type'], $r['name'], $r['phone'], $r['service'], $r['status'], $r['disc'], $r['note'] ) );
		}
		fclose( $out );
		exit;
	}
}

add_shortcode( 'dentpilot_panel_kliniki', 'dp_clinic01_render' );
if ( ! function_exists( 'dp_clinic01_render' ) ) {
	function dp_clinic01_render() {
		$slug = isset( $_GET['gabinet'] ) ? sanitize_title( wp_unslash( $_GET['gabinet'] ) ) : '';
		$k    = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';
		if ( $slug === '' || $k === '' ) {
			return '<div class="dp-clinic-panel"><p><strong>Panel kliniki DentPilot</strong> — brak dostępu. Otwórz panel z linku przesłanego przez DentPilot.</p></div>';
		}
		$clinic = get_page_by_path( $slug, OBJECT, 'placowka' );
		if ( ! $clinic ) {
			return '<div class="dp-clinic-panel"><p>Nie znaleziono gabinetu dla podanego linku panelu.</p></div>';
		}
		$token = dp_clinic01_token( $clinic->ID );
		if ( $token === '' || ! hash_equals( $token, $k ) ) {
			return '<div class="dp-clinic-panel"><p>Nieprawidłowy lub wygasły link panelu. Poproś DentPilot o nowy link.</p></div>';
		}
		$days  = dp_clinic01_period_days( isset( $_GET['okres'] ) ? $_GET['okres'] : 30 );
		$leads = dp_clinic01_leads( $clinic->ID, $days );
		$rows  = array();
		foreach ( (array) $leads as $lead ) {
			$rows[] = dp_clinic01_row( $lead );
		}
		$rows_all = $rows;
		/* v1.1: filtr typu zgłoszenia (wszystkie / dossier / umów wizytę) */
		$typ = isset( $_GET['typ'] ) ? sanitize_key( wp_unslash( $_GET['typ'] ) ) : '';
		if ( $typ === 'dossier' || $typ === 'booking' ) {
			$rows = array_values(
				array_filter(
					$rows,
					function ( $r ) use ( $typ ) {
						return $typ === 'booking' ? $r['type'] === 'Umów wizytę' : $r['type'] === 'Dossier';
					}
				)
			);
		}
		if ( ! empty( $_GET['csv'] ) ) {
			dp_clinic01_csv( $rows );
		}

		$views_total  = (int) get_post_meta( $clinic->ID, 'dp_stat_views', true );
		$res_total    = (int) get_post_meta( $clinic->ID, 'dp_stat_results', true );
		$daily        = get_post_meta( $clinic->ID, 'dp_stat_daily', true );
		$daily        = is_array( $daily ) ? $daily : array();
		$period_views = 0;
		$period_res   = 0;
		for ( $i = 0; $i < $days; $i++ ) {
			$d = date( 'Y-m-d', strtotime( current_time( 'mysql' ) ) - $i * DAY_IN_SECONDS );
			if ( isset( $daily[ $d ] ) && is_array( $daily[ $d ] ) ) {
				$period_views += (int) ( isset( $daily[ $d ]['views'] ) ? $daily[ $d ]['views'] : 0 );
				$period_res   += (int) ( isset( $daily[ $d ]['results'] ) ? $daily[ $d ]['results'] : 0 );
			}
		}
		$bookings = 0;
		$done     = 0;
		foreach ( $rows_all as $r ) {
			if ( $r['type'] === 'Umów wizytę' ) {
				$bookings++;
			}
			if ( $r['status'] === 'Umówione' ) {
				$done++;
			}
		}
		$base = add_query_arg( array( 'gabinet' => $clinic->post_name, 'k' => $k ), get_permalink( get_queried_object_id() ) );
		$out  = '<style>
		.dp-clinic-panel{max-width:1100px;margin:0 auto;font-family:inherit;color:#0f2a44}
		.dp-clinic-panel h2{margin:0 0 6px;font-size:22px}
		.dp-clinic-panel h3{margin:22px 0 8px;font-size:17px}
		.dp-clinic-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 14px}
		.dp-clinic-bar a{display:inline-block;padding:6px 12px;border:1px solid #cbd5e1;border-radius:8px;text-decoration:none;color:#334155;font-weight:600;font-size:13px;background:#fff}
		.dp-clinic-bar a.is-active{background:#0284c7;border-color:#0284c7;color:#fff}
		.dp-clinic-stats{display:flex;flex-wrap:wrap;gap:12px;margin:0 0 6px}
		.dp-clinic-stat{flex:1 1 150px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 14px}
		.dp-clinic-stat b{display:block;font-size:22px;color:#0284c7}
		.dp-clinic-stat span{font-size:12.5px;color:#64748b;font-weight:600}
		.dp-clinic-table{width:100%;border-collapse:collapse;font-size:13.5px;margin-top:6px}
		.dp-clinic-table th,.dp-clinic-table td{border-bottom:1px solid #e2e8f0;padding:7px 8px;text-align:left;vertical-align:top}
		.dp-clinic-table tr:nth-child(even) td{background:#f8fafc}
		.dp-clinic-empty{background:#fff;border:1px dashed #cbd5e1;border-radius:10px;padding:16px;color:#64748b}
		.dp-clinic-daily{font-size:12.5px;color:#475569;margin-top:6px}
		</style>';
		$out .= '<div class="dp-clinic-panel">';
		$out .= '<h2>Panel gabinetu — ' . esc_html( get_the_title( $clinic ) ) . '</h2>';
		$out .= '<p class="dp-clinic-daily">Dane widzi tylko gabinet (link z tokenem). Okres: ostatnie ' . (int) $days . ' dni.</p>';
		$out .= '<div class="dp-clinic-bar">';
		foreach ( array( 7 => '7 dni', 30 => '30 dni', 90 => '90 dni' ) as $d => $lbl ) {
			$cls  = ( $days === $d ) ? ' class="is-active"' : '';
			$args = array( 'okres' => $d );
			if ( $typ !== '' ) {
				$args['typ'] = $typ;
			}
			$out .= '<a' . $cls . ' href="' . esc_url( add_query_arg( $args, $base ) ) . '">' . esc_html( $lbl ) . '</a>';
		}
		foreach ( array( '' => 'Wszystkie', 'dossier' => 'Dossier', 'booking' => 'Umów wizytę' ) as $tk => $tl ) {
			$cls  = ( $typ === $tk ) ? ' class="is-active"' : '';
			$args = array( 'okres' => $days );
			if ( $tk !== '' ) {
				$args['typ'] = $tk;
			}
			$out .= '<a' . $cls . ' href="' . esc_url( add_query_arg( $args, $base ) ) . '">' . esc_html( $tl ) . '</a>';
		}
		$args_csv = array( 'okres' => $days, 'csv' => 1 );
		if ( $typ !== '' ) {
			$args_csv['typ'] = $typ;
		}
		$out .= '<a href="' . esc_url( add_query_arg( $args_csv, $base ) ) . '">Eksport CSV</a>';
		$out .= '</div>';

		$out .= '<h3>Statystyki</h3><div class="dp-clinic-stats">';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) $period_views . '</b><span>wyświetlenia wizytówki (' . (int) $days . ' dni)</span></div>';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) $period_res . '</b><span>wyświetlenia w wynikach triage (' . (int) $days . ' dni)</span></div>';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) count( $rows_all ) . '</b><span>zgłoszenia w okresie (dossier + wizyty)</span></div>';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) $bookings . '</b><span>„Umów wizytę” w okresie</span></div>';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) $done . '</b><span>wizyty umówione</span></div>';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) $views_total . '</b><span>wyświetlenia wizytówki (łącznie)</span></div>';
		$out .= '<div class="dp-clinic-stat"><b>' . (int) $res_total . '</b><span>wyniki triage (łącznie)</span></div>';
		$out .= '</div>';

		/* v1.1: dzienna aktywność (wyświetlenia wizytówki + wyniki triage) — tylko dni z ruchem */
		$day_rows_html = '';
		$max_show      = min( $days, 30 );
		for ( $i = 0; $i < $max_show; $i++ ) {
			$d  = date( 'Y-m-d', strtotime( current_time( 'mysql' ) ) - $i * DAY_IN_SECONDS );
			$dv = isset( $daily[ $d ]['views'] ) ? (int) $daily[ $d ]['views'] : 0;
			$dr = isset( $daily[ $d ]['results'] ) ? (int) $daily[ $d ]['results'] : 0;
			if ( $dv === 0 && $dr === 0 ) {
				continue;
			}
			$day_rows_html .= '<tr><td>' . esc_html( $d ) . '</td><td>' . (int) $dv . '</td><td>' . (int) $dr . '</td></tr>';
		}
		if ( $day_rows_html !== '' ) {
			$out .= '<h3>Aktywność dzienna (ostatnie ' . (int) $max_show . ' dni)</h3>';
			$out .= '<table class="dp-clinic-table"><thead><tr><th>Dzień</th><th>Wyświetlenia wizytówki</th><th>Wyświetlenia w wynikach triage</th></tr></thead><tbody>' . $day_rows_html . '</tbody></table>';
		}

		$out .= '<h3>Pacjenci (' . (int) count( $rows ) . ')</h3>';
		if ( empty( $rows ) ) {
			$out .= '<div class="dp-clinic-empty">Brak zgłoszeń w wybranym okresie.</div>';
		} else {
			$out .= '<table class="dp-clinic-table"><thead><tr><th>Data</th><th>Typ</th><th>Imię</th><th>Telefon</th><th>Usługa</th><th>Status</th><th>Rabat</th><th>Dossier</th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$tel_href = preg_replace( '/[^0-9+]/', '', $r['phone'] );
				$out     .= '<tr>';
				$out     .= '<td>' . esc_html( $r['date'] ) . '</td>';
				$out     .= '<td>' . esc_html( $r['type'] ) . '</td>';
				$out     .= '<td>' . esc_html( $r['name'] ) . ( $r['note'] !== '' ? '<br><small style="color:#64748b;">' . esc_html( $r['note'] ) . '</small>' : '' ) . '</td>';
				$out     .= '<td>' . ( $r['phone'] !== '' ? '<a href="' . esc_attr( 'tel:' . $tel_href ) . '">' . esc_html( $r['phone'] ) . '</a>' : '—' ) . '</td>';
				$out     .= '<td>' . esc_html( $r['service'] ) . '</td>';
				$out     .= '<td>' . esc_html( $r['status'] ) . '</td>';
				$out     .= '<td>' . ( $r['disc'] > 0 ? esc_html( $r['disc'] . '%' ) : '—' ) . '</td>';
				$out     .= '<td>' . ( $r['url'] !== '' ? '<a href="' . esc_url( $r['url'] ) . '" target="_blank" rel="noopener">Otwórz ↗</a>' : '—' ) . '</td>';
				$out     .= '</tr>';
			}
			$out .= '</tbody></table>';
		}
		$out .= '</div>';
		return $out;
	}
}

