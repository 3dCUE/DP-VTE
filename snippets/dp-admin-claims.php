<?php
/**
 * DP-ADMIN-CLAIMS: Kolumna, filtr i akcje akceptacji/odrzucenia zgłoszeń przejęcia
 * Status docelowy: ACTIVE
 * v0.9.1 (2026-12-29): wyraźne przyciski „Akceptuj zgłoszenie”/„Odrzuć” (nie polegamy na CSS row-actions),
 *   odporny handler approve (konflikt tylko przy INNYM właścicielu; ta sama osoba / brak e-maila nie blokują zmian),
 *   diagnostyka w kolumnie (właściciel, brak e-maila w zgłoszeniu).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'manage_placowka_posts_columns', 'dp_admin_claims_columns' );
function dp_admin_claims_columns( $columns ) {
	$columns['dp_claim_status'] = 'Zgłoszenie przejęcia';
	/* E4.5: program partnerski — podgląd i przełącznik aktywacji */
	$columns['dp_partner'] = 'Program partnerski';
	/* v0.14: panel kliniki (link z tokenem) */
	$columns['dp_clinic_panel'] = 'Panel kliniki';
	return $columns;
}

add_action( 'manage_placowka_posts_custom_column', 'dp_admin_claims_column_content', 10, 2 );
function dp_admin_claims_column_content( $column, $post_id ) {
	if ( $column === 'dp_clinic_panel' ) {
		$tok = function_exists( 'dp_clinic01_token' ) ? dp_clinic01_token( $post_id, true ) : (string) get_post_meta( $post_id, 'dp_clinic_token', true );
		if ( $tok === '' ) {
			$tok = wp_generate_password( 32, false, false );
			update_post_meta( $post_id, 'dp_clinic_token', $tok );
		}
		$slug = get_post_field( 'post_name', $post_id );
		$url  = home_url( '/panel-kliniki/?gabinet=' . rawurlencode( $slug ) . '&k=' . rawurlencode( $tok ) );
		echo '<a class="button button-small" target="_blank" rel="noopener" href="' . esc_url( $url ) . '">Panel kliniki ↗</a>';
		echo '<br><input type="text" readonly onclick="this.select()" value="' . esc_attr( $url ) . '" style="width:220px;margin-top:4px;font-size:11px;">';
		return;
	}
	if ( $column === 'dp_partner' ) {
		$is_partner = (string) get_post_meta( $post_id, 'dp_partner', true ) === '1';
		$label      = $is_partner ? 'Partner: TAK' : 'Partner: nie';
		$color      = $is_partner ? '#1e8e3e' : '#787c82';
		echo '<span style="color:' . esc_attr( $color ) . ';font-weight:600;">' . esc_html( $label ) . '</span>';
		if ( current_user_can( 'edit_post', $post_id ) ) {
			$toggle_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'  => 'dp_partner_toggle',
						'post_id' => $post_id,
					),
					admin_url( 'edit.php?post_type=placowka' )
				),
				'dp_partner_toggle_' . $post_id
			);
			echo '<br><small><a href="' . esc_url( $toggle_url ) . '">' . ( $is_partner ? 'wyłącz program' : 'włącz program' ) . '</a></small>';
		}
		return;
	}
	if ( $column !== 'dp_claim_status' ) {
		return;
	}

	$status          = get_post_meta( $post_id, 'dp_claim_status', true );
	$email           = sanitize_email( get_post_meta( $post_id, 'pending_owner_email', true ) );
	$date            = get_post_meta( $post_id, 'dp_claim_requested_at', true );
	$pending_changes = get_post_meta( $post_id, 'dp_pending_changes_json', true );
	$owner_email     = sanitize_email( get_post_meta( $post_id, 'owner_email', true ) );

	if ( $status !== 'pending_review' ) {
		if ( $status === 'approved' ) {
			echo '<span style="color:#1e8e3e;">Zaakceptowane</span>';
		} elseif ( $status === 'rejected' ) {
			echo '<span style="color:#b32d2e;">Odrzucone</span>';
		} else {
			echo '<span style="color:#787c82;">—</span>';
		}
		return;
	}

	echo '<strong style="color:#996800;">Oczekuje na przegląd</strong>';
	if ( $email ) {
		echo '<br><code>' . esc_html( $email ) . '</code>';
	}
	if ( $date ) {
		echo '<br><small>' . esc_html( $date ) . '</small>';
	}
	if ( ! empty( $pending_changes ) && $pending_changes !== '[]' ) {
		echo '<br><small style="color:#2271b1;">+ proponowane zmiany danych</small>';
	}
	if ( $owner_email !== '' ) {
		echo '<br><small>właściciel: <code>' . esc_html( $owner_email ) . '</code></small>';
	}
	if ( ! is_email( $email ) ) {
		echo '<br><small style="color:#b32d2e;">Brak e-maila w zgłoszeniu — akceptacja zastosuje zmiany bez przypisania właściciela.</small>';
	}

	/* v0.9.1: zawsze widoczne przyciski (nie polegamy na CSS row-actions) */
	if ( current_user_can( 'edit_post', $post_id ) ) {
		$approve_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'dp_claim_action',
					'dp_op'   => 'approve',
					'post_id' => $post_id,
				),
				admin_url( 'edit.php?post_type=placowka' )
			),
			'dp_claim_action_' . $post_id
		);
		$reject_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'dp_claim_action',
					'dp_op'   => 'reject',
					'post_id' => $post_id,
				),
				admin_url( 'edit.php?post_type=placowka' )
			),
			'dp_claim_action_' . $post_id
		);

		echo '<br><span style="display:inline-flex;gap:6px;margin-top:4px;flex-wrap:wrap;">';
		echo '<a class="button button-small button-primary" href="' . esc_url( $approve_url ) . '">Akceptuj zgłoszenie</a>';
		echo '<a class="button button-small" href="' . esc_url( $reject_url ) . '">Odrzuć</a>';
		echo '</span>';
	}
}
add_action( 'admin_init', 'dp_admin_claims_handle_partner_toggle' );
function dp_admin_claims_handle_partner_toggle() {
	if ( ! is_admin() ) {
		return;
	}
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	if ( $action !== 'dp_partner_toggle' ) {
		return;
	}
	$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
	if ( ! $post_id ) {
		wp_die( 'Nieprawidłowe parametry akcji.', 400 );
	}
	check_admin_referer( 'dp_partner_toggle_' . $post_id );
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( 'Brak uprawnień do edycji tej placówki.', 403 );
	}
	$post = get_post( $post_id );
	if ( ! $post || $post->post_type !== 'placowka' ) {
		wp_die( 'Nie znaleziono placówki.', 404 );
	}
	$now = (string) get_post_meta( $post_id, 'dp_partner', true ) === '1' ? '0' : '1';
	update_post_meta( $post_id, 'dp_partner', $now );
	$notice_key = 'dp_admin_claim_notice_' . get_current_user_id();
	set_transient(
		$notice_key,
		array(
			'type' => $now === '1' ? 'updated' : 'warning',
			'msg'  => $now === '1'
				? 'Placówka #' . $post_id . ' została włączona do programu partnerskiego (rabaty z cennika gabinetu są aktywne).'
				: 'Placówka #' . $post_id . ' została wyłączona z programu partnerskiego (rabaty nie są pokazywane).',
		),
		60
	);
	wp_safe_redirect( admin_url( 'edit.php?post_type=placowka' ) );
	exit;
}

add_action( 'admin_init', 'dp_admin_claims_handle_backfill_services' );
function dp_admin_claims_handle_backfill_services() {
	if ( ! is_admin() ) {
		return;
	}
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	if ( $action !== 'dp_backfill_services' ) {
		return;
	}
	check_admin_referer( 'dp_backfill_services' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Brak uprawnień.', 403 );
	}
	$ids = get_posts(
		array(
			'post_type'      => 'placowka',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	$map = array(
		'konsultacja'             => 'stomatologia_ogolna',
		'zachowawcza'             => 'stomatologia_ogolna',
		'zachowawczy'             => 'stomatologia_ogolna',
		'stomatologia_ogolna'     => 'stomatologia_ogolna',
		'endodoncja'              => 'endodoncja',
		'endodoncja_mikroskopowa' => 'endodoncja_mikroskopowa',
		'chirurgia'               => 'chirurgia',
		'periodontologia'         => 'periodontologia',
		'implantologia'           => 'implantologia',
		'protetyka'               => 'protetyka',
		'ortodoncja'              => 'ortodoncja',
		'ortodoncja_nakladkowa'   => 'ortodoncja_nakladkowa',
		'wybielanie'              => 'wybielanie',
		'estetyczna'              => 'estetyka_licowki',
		'estetyka_licowki'        => 'estetyka_licowki',
		'higienizacja'            => 'higienizacja',
		'stomatologia_dzieciecka' => 'stomatologia_dzieciecka',
		'diagnostyka_rtg_cbct'    => 'diagnostyka_rtg_cbct',
	);
	$updated = 0;
	foreach ( (array) $ids as $pid ) {
		$post = get_post( $pid );
		if ( ! $post ) {
			continue;
		}
		$decl = get_post_meta( $pid, 'dp_services_declared', true );
		$spec = get_post_meta( $pid, 'specjalizacje', true );
		if ( ( is_array( $decl ) && ! empty( $decl ) ) || ( is_array( $spec ) && ! empty( $spec ) ) ) {
			continue;
		}
		if ( is_string( $spec ) && $spec !== '' && $spec !== 'zachowawcza' ) {
			continue;
		}
		$found = array();
		if ( preg_match_all( '/Cena\s+([a-z0-9_]+)\s+od\s*:\s*(\d+)/i', (string) $post->post_content, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $row ) {
				$k = sanitize_key( $row[1] );
				if ( isset( $map[ $k ] ) && (int) $row[2] > 0 ) {
					$found[ $map[ $k ] ] = true;
				}
			}
		}
		$keys = array_keys( $found );
		if ( empty( $keys ) ) {
			continue;
		}
		update_post_meta( $pid, 'specjalizacje', $keys );
		update_post_meta( $pid, 'dp_services_declared', $keys );
		$updated++;
	}
	set_transient( 'dp_admin_claim_notice_' . get_current_user_id(), array( 'type' => 'updated', 'msg' => 'Uzupełniono „Zakres zabiegów” na podstawie cen z treści — placówki: ' . $updated . '.' ), 120 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=placowka' ) );
	exit;
}

add_action( 'admin_init', 'dp_admin_claims_handle_action' );
function dp_admin_claims_handle_action() {
	if ( ! is_admin() ) {
		return;
	}

	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	if ( $action !== 'dp_claim_action' ) {
		return;
	}

	$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
	$op      = isset( $_GET['dp_op'] ) ? sanitize_key( wp_unslash( $_GET['dp_op'] ) ) : '';

	if ( ! $post_id || ! in_array( $op, array( 'approve', 'reject' ), true ) ) {
		wp_die( 'Nieprawidłowe parametry akcji.', 400 );
	}

	check_admin_referer( 'dp_claim_action_' . $post_id );

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( 'Brak uprawnień do edycji tej placówki.', 403 );
	}

	$post = get_post( $post_id );
	if ( ! $post || $post->post_type !== 'placowka' ) {
		wp_die( 'Nie znaleziono placówki.', 404 );
	}

	$existing_owner = sanitize_email( get_post_meta( $post_id, 'owner_email', true ) );
	$pending_email  = sanitize_email( get_post_meta( $post_id, 'pending_owner_email', true ) );
	$notice_key     = 'dp_admin_claim_notice_' . get_current_user_id();

	$allowed_meta_keys = array(
		'adres',
		'kod_pocztowy',
		'telefon',
		'nfz',
		'godziny_dni_json',
		'godziny_otwarcia',
		'czy_24h',
		'czynne_w_weekendy',
		'do_20',
		'do_22',
		'specjalizacje',
		'cennik_widelki',
		/* E2 */
		'dp_services_declared',
		'dp_equipment',
		'dp_slot_days',
	);

	if ( $op === 'approve' ) {
		/* v0.9.1: akceptacja odporna — konflikt tylko gdy istnieje INNY właściciel; ta sama osoba / brak e-maila nie blokują zmian */
		$conflict = ( $existing_owner !== '' && is_email( $pending_email ) && strtolower( $existing_owner ) !== strtolower( $pending_email ) );
		if ( $conflict ) {
			set_transient( $notice_key, array( 'type' => 'warning', 'msg' => 'Placówka #' . $post_id . ' ma już przypisanego właściciela (' . $existing_owner . '). Nie nadpisano owner_email — najpierw rozstrzygnij konflikt.' ), 60 );
		} else {
			$assigned = '';
			if ( $existing_owner === '' && is_email( $pending_email ) ) {
				update_post_meta( $post_id, 'owner_email', $pending_email );
				$assigned = $pending_email;
			}

			$raw_pending_changes = get_post_meta( $post_id, 'dp_pending_changes_json', true );
			$applied_count       = 0;
			if ( is_string( $raw_pending_changes ) && $raw_pending_changes !== '' ) {
				$decoded = json_decode( $raw_pending_changes, true );
				if ( is_array( $decoded ) ) {
					foreach ( $allowed_meta_keys as $meta_key ) {
						if ( array_key_exists( $meta_key, $decoded ) ) {
							update_post_meta( $post_id, $meta_key, $decoded[ $meta_key ] );
							$applied_count++;
						}
					}
				}
			}

			delete_post_meta( $post_id, 'pending_owner_email' );
			delete_post_meta( $post_id, 'dp_pending_changes_json' );
			update_post_meta( $post_id, 'dp_claim_status', 'approved' );
			update_post_meta( $post_id, 'dp_claim_reviewed_at', current_time( 'mysql' ) );
			update_post_meta( $post_id, 'dp_claim_reviewed_by', get_current_user_id() );

			$extra = $applied_count > 0 ? ' (zastosowano zmian: ' . $applied_count . ')' : '';
			if ( $assigned !== '' ) {
				$msg  = 'Zaakceptowano zgłoszenie przejęcia i przypisano owner_email: ' . $assigned . $extra;
				$type = 'updated';
			} elseif ( $existing_owner !== '' ) {
				$msg  = 'Zaakceptowano zgłoszenie — właściciel już przypisany (' . $existing_owner . '), zmiany zastosowane' . $extra . '.';
				$type = 'updated';
			} else {
				$msg  = 'Zaakceptowano zmiany, ale nie przypisano właściciela (brak poprawnego e-maila w zgłoszeniu)' . $extra . '.';
				$type = 'warning';
			}
			set_transient( $notice_key, array( 'type' => $type, 'msg' => $msg ), 60 );
		}
	} elseif ( $op === 'reject' ) {
		delete_post_meta( $post_id, 'pending_owner_email' );
		delete_post_meta( $post_id, 'dp_pending_changes_json' );
		update_post_meta( $post_id, 'dp_claim_status', 'rejected' );
		update_post_meta( $post_id, 'dp_claim_reviewed_at', current_time( 'mysql' ) );
		update_post_meta( $post_id, 'dp_claim_reviewed_by', get_current_user_id() );
		set_transient( $notice_key, array( 'type' => 'warning', 'msg' => 'Odrzucono zgłoszenie przejęcia i usunięto oczekujące zmiany dla placówki #' . $post_id . '.' ), 60 );
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=placowka' ) );
	exit;
}

add_action( 'admin_notices', 'dp_admin_claims_show_notice' );
function dp_admin_claims_show_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->id !== 'edit-placowka' ) {
		return;
	}

	$notice_key = 'dp_admin_claim_notice_' . get_current_user_id();
	$notice     = get_transient( $notice_key );
	if ( ! is_array( $notice ) || empty( $notice['msg'] ) ) {
		return;
	}

	delete_transient( $notice_key );
	$class = ( isset( $notice['type'] ) && $notice['type'] === 'warning' ) ? 'notice notice-warning is-dismissible' : 'notice notice-success is-dismissible';
	echo '<div class="' . esc_attr( $class ) . '"><p>' . esc_html( $notice['msg'] ) . '</p></div>';
}

add_action( 'restrict_manage_posts', 'dp_admin_claims_filter_dropdown' );
function dp_admin_claims_filter_dropdown( $post_type ) {
	if ( $post_type !== 'placowka' ) {
		return;
	}

	$current = isset( $_GET['dp_claim_filter'] ) ? sanitize_key( wp_unslash( $_GET['dp_claim_filter'] ) ) : '';
	?>
	<select name="dp_claim_filter">
		<option value="">Wszystkie zgłoszenia przejęcia</option>
		<option value="pending_review" <?php selected( $current, 'pending_review' ); ?>>Tylko oczekujące (pending_review)</option>
	</select>
	<?php
	/* v0.12.1: przycisk backfill w pasku filtrów (zawsze widoczny — niezależnie od admin notices) */
	if ( current_user_can( 'manage_options' ) ) {
		$bf_url = wp_nonce_url(
			add_query_arg( array( 'action' => 'dp_backfill_services' ), admin_url( 'edit.php?post_type=placowka' ) ),
			'dp_backfill_services'
		);
		echo '<a class="button" style="margin-left:6px;" href="' . esc_url( $bf_url ) . '">Uzupełnij zabiegi z cen</a>';
	}
}

add_action( 'pre_get_posts', 'dp_admin_claims_apply_filter' );
function dp_admin_claims_apply_filter( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->get( 'post_type' ) !== 'placowka' ) {
		return;
	}

	$filter = isset( $_GET['dp_claim_filter'] ) ? sanitize_key( wp_unslash( $_GET['dp_claim_filter'] ) ) : '';
	if ( $filter !== 'pending_review' ) {
		return;
	}

	$meta_query   = (array) $query->get( 'meta_query' );
	$meta_query[] = array(
		'key'     => 'dp_claim_status',
		'value'   => 'pending_review',
		'compare' => '=',
	);
	$query->set( 'meta_query', $meta_query );
}